<?php

namespace App\Domain\Inventory\Models;

use App\Domain\Organization\Models\Branch;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Tenant\Traits\BelongsToTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InboundGrn extends Model
{
    use BelongsToTenant;

    protected $table = 'inbound_grns';

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'warehouse_id',
        'grn_number',
        'supplier_name',
        'supplier_po_number',
        'supplier_do_number',
        'received_date',
        'status',
        'total_cost',
        'notes',
        'received_by',
    ];

    protected $casts = [
        'received_date' => 'date',
        'total_cost' => 'decimal:2',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InboundGrnItem::class, 'inbound_grn_id');
    }
}
