<?php

namespace App\Domain\Product\Models;

use App\Domain\Tenant\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductPromotion extends Model
{
    use BelongsToTenant;

    protected $table = 'product_promotions';

    protected $fillable = [
        'tenant_id',
        'code',
        'name',
        'promo_type',
        'trigger_product_id',
        'trigger_unit_id',
        'min_qty',
        'bonus_product_id',
        'bonus_unit_id',
        'bonus_qty',
        'bundle_price',
        'valid_from',
        'valid_to',
        'is_active',
    ];

    protected $casts = [
        'min_qty' => 'integer',
        'bonus_qty' => 'integer',
        'bundle_price' => 'decimal:2',
        'valid_from' => 'date',
        'valid_to' => 'date',
        'is_active' => 'boolean',
    ];

    public function triggerProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'trigger_product_id');
    }

    public function triggerUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class, 'trigger_unit_id');
    }

    public function bonusProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'bonus_product_id');
    }

    public function bonusUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class, 'bonus_unit_id');
    }
}
