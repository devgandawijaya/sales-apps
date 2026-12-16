<?php

namespace App\Domain\Product\Models;

use App\Domain\Tenant\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $table = 'categories';

    protected $fillable = [
        'tenant_id',
        'parent_id',
        'code',
        'name',
        'slug',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Scope categories visible to the active tenant: tenant-owned OR global baseline (tenant_id IS NULL).
     */
    public function scopeVisibleToTenant(Builder $query, ?string $tenantId = null): Builder
    {
        $tid = $tenantId ?? TenantContext::getTenantId() ?? auth()->user()?->tenant_id;
        if (!$tid) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($tid) {
            $q->whereNull('categories.tenant_id')
              ->orWhere('categories.tenant_id', $tid);
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category_id');
    }
}
