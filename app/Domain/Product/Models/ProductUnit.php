<?php

namespace App\Domain\Product\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductUnit extends Model
{
    protected $table = 'product_units';

    protected $fillable = [
        'product_id',
        'parent_unit_id',
        'unit_name',
        'conversion_factor',
        'conversion_to_parent',
        'barcode',
        'is_base_unit',
        'hierarchy_level',
    ];

    protected $casts = [
        'conversion_factor' => 'integer',
        'conversion_to_parent' => 'integer',
        'is_base_unit' => 'boolean',
        'hierarchy_level' => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function parentUnit(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_unit_id');
    }

    public function getIsBaseAttribute(): bool
    {
        return (bool) $this->is_base_unit;
    }
}

