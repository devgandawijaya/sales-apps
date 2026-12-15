<?php

namespace App\Domain\Sales\Services;

use App\Domain\Sales\DTO\CreateSalesOrderDTO;
use App\Domain\Sales\DTO\SalesOrderItemDTO;
use App\Domain\Sales\Models\SalesOrder;
use App\Domain\Sales\Models\SalesQuotation;
use App\Domain\Security\Services\AuditLoggerService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ConvertQuotationToSalesOrderService
{
    public function __construct(
        protected CreateSalesOrderService $createSalesOrderService
    ) {}

    /**
     * Convert an approved / accepted quotation directly into a Sales Order.
     *
     * @throws InvalidArgumentException
     */
    public function execute(SalesQuotation $quotation, int $warehouseId, ?string $poNumberMt = null): SalesOrder
    {
        return DB::transaction(function () use ($quotation, $warehouseId, $poNumberMt) {
            /** @var SalesQuotation $lockedQuotation */
            $lockedQuotation = SalesQuotation::with('items')
                ->where('id', $quotation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedQuotation->isExpired()) {
                throw new InvalidArgumentException("Penawaran #{$lockedQuotation->quotation_number} sudah melewati batas masa berlaku sehingga tidak dapat diproses.");
            }

            if (!$lockedQuotation->isConvertible()) {
                throw new InvalidArgumentException("Penawaran #{$lockedQuotation->quotation_number} sudah tidak dapat diproses menjadi pesanan.");
            }

            // Build item DTOs with frozen price snapshot from quotation
            $itemDTOs = [];
            foreach ($lockedQuotation->items as $item) {
                $itemDTOs[] = new SalesOrderItemDTO(
                    productId: $item->product_id,
                    productUnitId: $item->product_unit_id,
                    qtyOrdered: $item->qty_ordered,
                    customUnitPrice: (float) $item->unit_price, // Preserves exact snapshot price
                    discountPercent1: (float) $item->discount_percent_1,
                    discountPercent2: (float) $item->discount_percent_2,
                    discountNominal: (float) $item->discount_nominal
                );
            }

            $orderType = $lockedQuotation->channel === 'MT' ? 'MODERN_TRADE_PO' : 'TAKING_ORDER';

            $createOrderDto = new CreateSalesOrderDTO(
                branchId: $lockedQuotation->branch_id,
                customerId: $lockedQuotation->customer_id,
                salesmanId: $lockedQuotation->salesman_id,
                warehouseId: $warehouseId,
                orderDate: now()->toDateString(),
                orderType: $orderType,
                poNumberMt: $poNumberMt,
                notes: "Dikonversi dari Penawaran Harga #{$lockedQuotation->quotation_number}. " . ($lockedQuotation->notes ?? ''),
                items: $itemDTOs
            );

            // Execute SO creation
            $salesOrder = $this->createSalesOrderService->execute($createOrderDto);

            // Link quotation to sales order
            $lockedQuotation->update([
                'status' => 'CONVERTED_TO_SO',
                'converted_sales_order_id' => $salesOrder->id,
            ]);

            $salesOrder->update([
                'quotation_id' => $lockedQuotation->id,
            ]);

            AuditLoggerService::log(
                action: 'QUOTATION_CONVERTED_TO_SO',
                entityType: 'SalesQuotation',
                entityId: (string) $lockedQuotation->id,
                newValues: [
                    'quotation_number' => $lockedQuotation->quotation_number,
                    'sales_order_id' => $salesOrder->id,
                    'so_number' => $salesOrder->so_number,
                ]
            );

            return $salesOrder;
        });
    }
}

