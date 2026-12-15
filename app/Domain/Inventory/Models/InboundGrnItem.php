<?php

namespace App\Domain\Inventory\Models;

use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InboundGrnItem extends Model
{
    protected $table = 'inbound_grn_items';

    protected $fillable = [
        'inbound_grn_id',
        'product_id',
        'product_unit_id',
        'qty_received',
        'qty_base',
        'batch_number',
        'expiry_date',
        'unit_cost',
        'zone_code',
    ];

    protected $casts = [
        'qty_received' => 'integer',
        'qty_base' => 'integer',
        'expiry_date' => 'date',
        'unit_cost' => 'decimal:2',
    ];

    public function grn(): BelongsTo
    {
        return $this->belongsTo(InboundGrn::class, 'inbound_grn_id');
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
