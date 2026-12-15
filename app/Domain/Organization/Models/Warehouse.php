<?php

namespace App\Domain\Organization\Models;

use App\Domain\Inventory\Models\Stock;
use App\Domain\Tenant\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    use BelongsToTenant;

    protected $table = 'warehouses';

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'code',
        'name',
        'type',
        'address',
        'pic_name',
        'pic_phone',
        'zones',
        'is_active',
        'is_frozen',
    ];

    protected $casts = [
        'zones' => 'array',
        'is_active' => 'boolean',
        'is_frozen' => 'boolean',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class, 'warehouse_id');
    }

    public function productMappings(): HasMany
    {
        return $this->hasMany(\App\Domain\Inventory\Models\WarehouseProduct::class, 'warehouse_id');
    }
}
