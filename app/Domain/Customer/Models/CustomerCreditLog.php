<?php

namespace App\Domain\Customer\Models;

use App\Domain\Tenant\Traits\BelongsToTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerCreditLog extends Model
{
    use BelongsToTenant;

    protected $table = 'customer_credit_logs';

    protected $fillable = [
        'tenant_id',
        'customer_id',
        'change_type',
        'previous_limit',
        'new_limit',
        'override_amount',
        'override_expires_at',
        'status',
        'reason',
        'requested_by',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'previous_limit' => 'decimal:2',
        'new_limit' => 'decimal:2',
        'override_amount' => 'decimal:2',
        'override_expires_at' => 'date',
        'approved_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
