<?php

namespace App\Support;

/**
 * Single source of truth for Rupiah monetary rounding, Multi-UOM base quantity conversion,
 * and stepped discount calculation across UI, PDF/Print, CSV exports, and Immutable Ledgers.
 */
class MoneyMath
{
    /**
     * Standard half-up rounding to 2 decimal places (consistent with DECIMAL(15,2)).
     */
    public static function roundIdr(float $amount): float
    {
        return round($amount, 2, PHP_ROUND_HALF_UP);
    }

    /**
     * Convert transaction quantity in any UOM strictly to integer Base UOM quantity.
     */
    public static function toBaseUom(int $qty, int $conversionFactor): int
    {
        return max(0, $qty) * max(1, $conversionFactor);
    }

    /**
     * Compute effective net unit price after cascading item-level percentage discounts (d1%, d2%) and nominal discount.
     */
    public static function netUnitPrice(
        float $unitPrice,
        float $discountPercent = 0.0,
        float $discountNominal = 0.0,
        float $discountPercent2 = 0.0
    ): float {
        $base = self::roundIdr(max(0.0, $unitPrice));
        if ($discountPercent <= 0.0 && $discountPercent2 <= 0.0 && $discountNominal <= 0.0) {
            return $base;
        }

        $afterPct1 = $base * (1.0 - (min(100.0, max(0.0, $discountPercent)) / 100.0));
        $afterPct2 = $afterPct1 * (1.0 - (min(100.0, max(0.0, $discountPercent2)) / 100.0));
        return max(0.0, self::roundIdr($afterPct2 - max(0.0, $discountNominal)));
    }

    /**
     * Compute stepped line discounts: Gross * (1 - d1%) * (1 - d2%) - nominal, plus optional MT on-invoice %.
     *
     * @return array{gross: float, discount_total: float, net: float}
     */
    public static function steppedLineTotal(
        float $unitPrice,
        int $qty,
        float $discountPercent1 = 0.0,
        float $discountPercent2 = 0.0,
        float $discountNominal = 0.0,
        float $mtOnInvoiceRate = 0.0
    ): array {
        $gross = self::roundIdr($unitPrice * max(0, $qty));
        $step1 = $gross * (1.0 - (min(100.0, max(0.0, $discountPercent1)) / 100.0));
        $step2 = $step1 * (1.0 - (min(100.0, max(0.0, $discountPercent2)) / 100.0));
        $itemDiscount = ($gross - $step2) + max(0.0, $discountNominal);

        if ($mtOnInvoiceRate > 0.0) {
            $afterItem = max(0.0, $step2 - max(0.0, $discountNominal));
            $itemDiscount += $afterItem * (min(100.0, $mtOnInvoiceRate) / 100.0);
        }

        $discountTotal = self::roundIdr(min($gross, max(0.0, $itemDiscount)));
        $net = max(0.0, self::roundIdr($gross - $discountTotal));

        return [
            'gross' => $gross,
            'discount_total' => $discountTotal,
            'net' => $net,
        ];
    }

    /**
     * Format Rupiah consistently for UI and print documents.
     */
    public static function formatIdr(float $amount): string
    {
        return 'Rp ' . number_format(self::roundIdr($amount), 0, ',', '.');
    }
}
