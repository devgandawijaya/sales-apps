<?php

namespace App\Domain\Product\Models;

use App\Domain\Inventory\Models\Stock;
use App\Domain\Inventory\Models\WarehouseProduct;
use App\Domain\Tenant\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use BelongsToTenant;

    protected $table = 'products';

    protected $fillable = [
        'tenant_id',
        'category_id',
        'sku',
        'barcode',
        'name',
        'brand',
        'image_path',
        'base_uom',
        'cost_price',
        'is_taxable',
        'tax_category',
        'tax_rate',
        'weight_gram',
        'volume_cbm',
        'is_active',
    ];

    protected $casts = [
        'cost_price' => 'decimal:2',
        'is_taxable' => 'boolean',
        'tax_rate' => 'decimal:2',
        'weight_gram' => 'decimal:2',
        'volume_cbm' => 'decimal:4',
        'is_active' => 'boolean',
    ];

    public function category(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function units(): HasMany
    {
        return $this->hasMany(ProductUnit::class, 'product_id');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class, 'product_id');
    }

    public function priceListItems(): HasMany
    {
        return $this->hasMany(\App\Domain\Pricing\Models\PriceListItem::class, 'product_id');
    }

    public function salesOrderItems(): HasMany
    {
        return $this->hasMany(\App\Domain\Sales\Models\SalesOrderItem::class, 'product_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'product_id')->orderByDesc('is_primary')->orderBy('sort_order');
    }

    public function warehouseMappings(): HasMany
    {
        return $this->hasMany(WarehouseProduct::class, 'product_id');
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(ProductPromotion::class, 'trigger_product_id');
    }

    /**
     * Effective tax rate percentage (e.g., 11.0 for PPN, 0.0 for NON_PPN / PPN_DIBEBASKAN).
     */
    public function effectiveTaxRate(): float
    {
        if ($this->is_taxable === false || in_array(strtoupper((string) $this->tax_category), ['NON_PPN', 'PPN_DIBEBASKAN'], true)) {
            return 0.0;
        }

        return $this->tax_rate !== null ? (float) $this->tax_rate : 11.0;
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        $path = $this->image_path ?: $this->images->first()?->image_path;
        if (!$path) {
            return null;
        }
        return str_starts_with($path, 'http') || str_starts_with($path, '/') ? $path : '/storage/' . ltrim($path, '/');
    }
}
