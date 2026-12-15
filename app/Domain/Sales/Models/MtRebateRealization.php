<?php

namespace App\Domain\Sales\Models;

use App\Domain\Customer\Models\Customer;
use App\Domain\Customer\Models\ModernTradeAgreement;
use App\Domain\Organization\Models\Branch;
use App\Domain\Tenant\Traits\BelongsToTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MtRebateRealization extends Model
{
    use BelongsToTenant;

    protected $table = 'mt_rebate_realizations';

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'customer_id',
        'agreement_id',
        'applied_invoice_id',
        'rebate_number',
        'period_month',
        'basis_amount',
        'rebate_rate',
        'rebate_amount',
        'status',
        'settled_at',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'basis_amount' => 'decimal:2',
        'rebate_rate' => 'decimal:2',
        'rebate_amount' => 'decimal:2',
        'settled_at' => 'datetime',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(ModernTradeAgreement::class, 'agreement_id');
    }

    public function appliedInvoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'applied_invoice_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
