<?php

namespace App\Domain\Pricing\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductUnit;

class PriceListItem extends Model
{
    protected $table = 'price_list_items';

    protected $fillable = [
        'price_list_id',
        'product_id',
        'product_unit_id',
        'min_quantity',
        'unit_price',
        'discount_percent',
        'discount_percent_2',
        'discount_nominal',
    ];

    protected $casts = [
        'min_quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'discount_percent_2' => 'decimal:2',
        'discount_nominal' => 'decimal:2',
    ];

    public function getNetEffectivePriceAttribute(): float
    {
        return \App\Support\MoneyMath::netUnitPrice(
            unitPrice: (float) $this->unit_price,
            discountPercent: (float) ($this->discount_percent ?? 0),
            discountNominal: (float) ($this->discount_nominal ?? 0),
            discountPercent2: (float) ($this->discount_percent_2 ?? 0)
        );
    }

    public function priceList(): BelongsTo
    {
        return $this->belongsTo(PriceList::class, 'price_list_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class, 'product_unit_id');
    }
}

