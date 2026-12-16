<?php

namespace App\Support;

use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductUnit;
use Illuminate\Validation\ValidationException;

class TenantValidation
{
    /**
     * Strictly verify that product_unit_id belongs to product_id AND product_id belongs to the active tenant.
     * Prevents cross-product / cross-tenant UOM conversion factor spoofing.
     */
    public static function assertUnitBelongsToProduct(int $productId, int $productUnitId, string $field = 'product_unit_id'): void
    {
        if (!Product::whereKey($productId)->exists()) {
            throw ValidationException::withMessages([
                $field => 'Produk tidak ditemukan pada perusahaan Anda.',
            ]);
        }

        $matches = ProductUnit::whereKey($productUnitId)
            ->where('product_id', $productId)
            ->exists();

        if (!$matches) {
            throw ValidationException::withMessages([
                $field => 'Satuan produk yang dipilih tidak sesuai dengan produk terkait.',
            ]);
        }
    }

    /**
     * Verify every item row in an array has a product_unit_id (when present) matching its product_id.
     */
    public static function assertItemsUnitsMatchProducts(array $items, string $itemsKey = 'items'): void
    {
        foreach ($items as $idx => $row) {
            if (!is_array($row)) {
                continue;
            }
            $productId = isset($row['product_id']) ? (int) $row['product_id'] : 0;
            $unitId = isset($row['product_unit_id']) && $row['product_unit_id'] !== '' ? (int) $row['product_unit_id'] : 0;

            if ($productId > 0 && $unitId > 0) {
                self::assertUnitBelongsToProduct($productId, $unitId, "{$itemsKey}.{$idx}.product_unit_id");
            }
        }
    }
}
