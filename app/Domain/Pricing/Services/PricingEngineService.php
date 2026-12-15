<?php

namespace App\Domain\Pricing\Services;

use App\Domain\Customer\Models\Customer;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductUnit;
use App\Domain\Pricing\Models\PriceListItem;
use App\Domain\Sales\DTO\DiscountCalculationResultDTO;
use App\Domain\Sales\Exceptions\PriceNotFoundException;
use App\Support\MoneyMath;

class PricingEngineService
{
    /**
     * Resolve unit price and calculate tiered discounts according to GT vs MT channels.
     */
    public function calculateItemPricing(
        Customer $customer,
        Product $product,
        ProductUnit $unit,
        int $qtyOrdered,
        ?float $customUnitPrice = null,
        float $discountPercent1 = 0.0,
        float $discountPercent2 = 0.0,
        float $discountNominal = 0.0
    ): DiscountCalculationResultDTO {
        // 1. Determine Base Unit Price
        $unitPrice = $customUnitPrice;
        if ($unitPrice === null || $unitPrice <= 0) {
            $unitPrice = $this->resolvePriceFromList($customer, $product, $unit, $qtyOrdered);
        }

        $grossAmount = $unitPrice * $qtyOrdered;

        // 2. Channel-based discount rules
        $onInvoiceRate = 0.0;
        $offInvoiceRebateRate = 0.0;

        if ($customer->isModernTrade()) {
            // Modern Trade: Apply ONLY active and date-valid Modern Trade Agreement
            $agreement = $customer->modernTradeAgreement;
            $today = now()->toDateString();
            if ($agreement
                && strtoupper((string) $agreement->status) === 'ACTIVE'
                && (!$agreement->start_date || $agreement->start_date->toDateString() <= $today)
                && (!$agreement->end_date || $agreement->end_date->toDateString() >= $today)) {
                $onInvoiceRate = (float) $agreement->on_invoice_discount_rate;
                $offInvoiceRebateRate = (float) $agreement->off_invoice_rebate_rate;
            }
        }

        // Apply stepped line discounts consistently via MoneyMath
        $line = MoneyMath::steppedLineTotal(
            unitPrice: (float) $unitPrice,
            qty: $qtyOrdered,
            discountPercent1: $discountPercent1,
            discountPercent2: $discountPercent2,
            discountNominal: $discountNominal,
            mtOnInvoiceRate: $onInvoiceRate
        );

        return new DiscountCalculationResultDTO(
            unitPrice: MoneyMath::roundIdr((float) $unitPrice),
            grossAmount: $line['gross'],
            itemDiscountTotal: $line['discount_total'],
            netAmount: $line['net'],
            onInvoiceDiscountRate: $onInvoiceRate,
            offInvoiceRebateRate: $offInvoiceRebateRate
        );
    }

    /**
     * Resolve the price list item with volume tiering and fallback.
     */
    public function resolvePriceFromList(
        Customer $customer,
        Product $product,
        ProductUnit $unit,
        int $qtyOrdered
    ): float {
        // Priority 1: Customer's dedicated price list
        $priceListId = $customer->price_list_id;

        $query = PriceListItem::where('product_id', $product->id)
            ->where('product_unit_id', $unit->id)
            ->where('min_quantity', '<=', $qtyOrdered)
            ->orderBy('min_quantity', 'desc');

        if ($priceListId) {
            $item = (clone $query)->where('price_list_id', $priceListId)
                ->whereHas('priceList', function ($q) {
                    $q->where('is_active', true)
                      ->where(function ($aq) {
                          $aq->whereNull('approval_status')->orWhere('approval_status', 'APPROVED');
                      })
                      ->where('valid_from', '<=', now())
                      ->where(function ($w) {
                          $w->whereNull('valid_to')->orWhere('valid_to', '>=', now());
                      });
                })
                ->first();
            if ($item) {
                return $this->applyPriceListItemDiscount($item);
            }
        }

        // Priority 2: Channel default price list (GT or MT)
        $channelPriceItem = (clone $query)->whereHas('priceList', function ($q) use ($customer) {
            $q->where('channel_type', $customer->channel)
              ->where('is_active', true)
              ->where(function ($aq) {
                  $aq->whereNull('approval_status')->orWhere('approval_status', 'APPROVED');
              })
              ->where('valid_from', '<=', now())
              ->where(function ($w) {
                  $w->whereNull('valid_to')->orWhere('valid_to', '>=', now());
              });
        })->first();

        if ($channelPriceItem) {
            return $this->applyPriceListItemDiscount($channelPriceItem);
        }

        // Priority 3: Fallback across any active, date-valid price list for this exact unit
        $anyActivePrice = (clone $query)->whereHas('priceList', function ($q) {
            $q->where('is_active', true)
              ->where(function ($aq) {
                  $aq->whereNull('approval_status')->orWhere('approval_status', 'APPROVED');
              })
              ->where('valid_from', '<=', now())
              ->where(function ($w) {
                  $w->whereNull('valid_to')->orWhere('valid_to', '>=', now());
              });
        })->first();

        if ($anyActivePrice) {
            return $this->applyPriceListItemDiscount($anyActivePrice);
        }

        // Priority 4: Proportional conversion from another priced unit of this product
        $otherPricedItem = PriceListItem::where('product_id', $product->id)
            ->whereHas('priceList', function ($q) {
                $q->where('is_active', true)
                  ->where(function ($aq) {
                      $aq->whereNull('approval_status')->orWhere('approval_status', 'APPROVED');
                  })
                  ->where('valid_from', '<=', now())
                  ->where(function ($w) {
                      $w->whereNull('valid_to')->orWhere('valid_to', '>=', now());
                  });
            })
            ->with('productUnit')
            ->first();

        if ($otherPricedItem && $otherPricedItem->productUnit) {
            $otherFactor = max(1, (int) $otherPricedItem->productUnit->conversion_factor);
            $basePrice = (float) $otherPricedItem->unit_price / $otherFactor;
            $currentFactor = max(1, (int) $unit->conversion_factor);
            return round($basePrice * $currentFactor, 2);
        }

        // Priority 5: Cost-Plus markup fallback (only when actual cost_price > 0)
        $cogs = (float) ($product->cost_price ?? 0);
        $currentFactor = max(1, (int) $unit->conversion_factor);
        if ($cogs > 0) {
            return round($cogs * 1.25 * $currentFactor, 2);
        }

        // Final fallback: Throw PriceNotFoundException when no price or valid cost exists
        throw new PriceNotFoundException($product->sku, $unit->unit_name);
    }

    /**
     * Apply item-level tiered price list percentage and nominal discounts cleanly.
     */
    protected function applyPriceListItemDiscount(PriceListItem $item): float
    {
        return MoneyMath::netUnitPrice(
            unitPrice: (float) $item->unit_price,
            discountPercent: (float) ($item->discount_percent ?? 0),
            discountNominal: (float) ($item->discount_nominal ?? 0),
            discountPercent2: (float) ($item->discount_percent_2 ?? 0)
        );
    }
}

