<?php

namespace App\Domain\System\Models;

use Illuminate\Database\Eloquent\Model;

class SystemOption extends Model
{
    protected $table = 'system_options';

    protected $fillable = [
        'tenant_id',
        'group_key',
        'code',
        'label',
        'meta',
        'sort_order',
        'is_active',
        'is_system',
    ];

    protected $casts = [
        'meta' => 'array',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
        'is_system' => 'boolean',
    ];
}
