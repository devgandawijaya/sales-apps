<?php

namespace App\Domain\Customer\Models;

use App\Domain\Organization\Models\Branch;
use App\Domain\Pricing\Models\PriceList;
use App\Domain\Sales\Models\SalesOrder;
use App\Domain\Tenant\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Customer extends Model
{
    use BelongsToTenant;

    protected $table = 'customers';

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'code',
        'name',
        'owner_name',
        'channel',
        'sub_channel',
        'tax_id_npwp',
        'nik',
        'phone',
        'email',
        'address',
        'city',
        'latitude',
        'longitude',
        'geofence_radius_meters',
        'credit_limit',
        'current_credit_used',
        'term_of_payment',
        'payment_type',
        'price_list_id',
        'is_active',
    ];

    protected $casts = [
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'geofence_radius_meters' => 'integer',
        'credit_limit' => 'decimal:2',
        'current_credit_used' => 'decimal:2',
        'term_of_payment' => 'integer',
        'is_active' => 'boolean',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function priceList(): BelongsTo
    {
        return $this->belongsTo(PriceList::class);
    }

    public function modernTradeAgreement(): HasOne
    {
        return $this->hasOne(ModernTradeAgreement::class);
    }

    public function salesOrders(): HasMany
    {
        return $this->hasMany(SalesOrder::class);
    }

    public function deliveryOrders(): HasManyThrough
    {
        return $this->hasManyThrough(
            \App\Domain\Sales\Models\DeliveryOrder::class,
            SalesOrder::class,
            'customer_id',
            'sales_order_id',
            'id',
            'id'
        );
    }

    public function salesReturns(): HasMany
    {
        return $this->hasMany(\App\Domain\Sales\Models\SalesReturn::class, 'customer_id');
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(\App\Domain\Sales\Models\SalesQuotation::class, 'customer_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(\App\Domain\Sales\Models\Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(\App\Domain\Sales\Models\Payment::class);
    }

    public function creditNotes(): HasMany
    {
        return $this->hasMany(\App\Domain\Sales\Models\CreditNote::class, 'customer_id');
    }

    public function creditLogs(): HasMany
    {
        return $this->hasMany(CustomerCreditLog::class, 'customer_id')->orderByDesc('id');
    }

    public function getBranchNameAttribute(): string
    {
        return $this->branch?->name ?? '-';
    }

    public function isModernTrade(): bool
    {
        return $this->channel === 'MT';
    }

    public function isGeneralTrade(): bool
    {
        return $this->channel === 'GT';
    }

    /**
     * Sum of currently active, approved temporary credit overrides (expires >= today).
     */
    public function activeOverrideAmount(): float
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('customer_credit_logs')) {
            return 0.0;
        }

        return (float) CustomerCreditLog::where('customer_id', $this->id)
            ->where('change_type', 'TEMPORARY_OVERRIDE')
            ->where('status', 'APPROVED')
            ->whereDate('override_expires_at', '>=', now()->toDateString())
            ->sum('override_amount');
    }

    /**
     * Effective credit limit = base credit_limit + active temporary overrides.
     */
    public function effectiveCreditLimit(): float
    {
        return \App\Support\MoneyMath::roundIdr((float) $this->credit_limit + $this->activeOverrideAmount());
    }

    public function availableCredit(): float
    {
        return (float) max(0, $this->effectiveCreditLimit() - (float) $this->current_credit_used);
    }

    public function hasAvailableCredit(float $requiredAmount): bool
    {
        $effectiveLimit = $this->effectiveCreditLimit();
        if ($effectiveLimit <= 0) {
            return false;
        }

        return ((float) $this->current_credit_used + $requiredAmount) <= $effectiveLimit;
    }
}
