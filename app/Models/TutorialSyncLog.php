<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TutorialSyncLog extends Model
{
    protected $table = 'tutorial_sync_logs';

    protected $fillable = [
        'triggered_by',
        'status',
        'force_rebuild',
        'created_count',
        'updated_count',
        'deleted_count',
        'unchanged_count',
        'details_json',
        'error_message',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'force_rebuild' => 'boolean',
            'details_json' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'created_count' => 'integer',
            'updated_count' => 'integer',
            'deleted_count' => 'integer',
            'unchanged_count' => 'integer',
        ];
    }

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }
}
