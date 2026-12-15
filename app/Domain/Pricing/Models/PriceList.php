<?php

namespace App\Domain\Pricing\Models;

use App\Domain\Tenant\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PriceList extends Model
{
    use BelongsToTenant;

    protected $table = 'price_lists';

    protected $fillable = [
        'tenant_id',
        'code',
        'name',
        'channel_type',
        'currency',
        'valid_from',
        'valid_to',
        'is_active',
    ];

    protected $casts = [
        'valid_from' => 'date',
        'valid_to' => 'date',
        'is_active' => 'boolean',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(PriceListItem::class, 'price_list_id');
    }

    public function customers(): HasMany
    {
        return $this->hasMany(\App\Domain\Customer\Models\Customer::class, 'price_list_id');
    }
}
