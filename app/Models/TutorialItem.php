<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TutorialItem extends Model
{
    public const TYPE_PPT = 'PPT';
    public const TYPE_VIDEO = 'VIDEO';

    public const SOURCE_SYSTEM = 'SYSTEM';
    public const SOURCE_MANUAL = 'MANUAL';

    protected $table = 'tutorial_items';

    protected $fillable = [
        'module_no',
        'module_slug',
        'type',
        'source',
        'title',
        'subtitle',
        'description',
        'target_roles',
        'version',
        'accent_hex',
        'step_count',
        'slide_count',
        'embed_url',
        'normalized_embed_url',
        'embed_provider',
        'youtube_video_id',
        'thumbnail_url',
        'storyboard_json',
        'content_hash',
        'sort_order',
        'is_active',
        'synced_at',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'storyboard_json' => 'array',
            'is_active' => 'boolean',
            'synced_at' => 'datetime',
            'step_count' => 'integer',
            'slide_count' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopePpt(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_PPT);
    }

    public function scopeVideo(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_VIDEO);
    }

    public function scopeSystemManaged(Builder $query): Builder
    {
        return $query->where('source', self::SOURCE_SYSTEM);
    }

    public function hasEmbed(): bool
    {
        return !empty($this->normalized_embed_url);
    }

    public function isSystemManaged(): bool
    {
        return $this->source === self::SOURCE_SYSTEM;
    }

    public function isVideo(): bool
    {
        return $this->type === self::TYPE_VIDEO;
    }

    public function isPpt(): bool
    {
        return $this->type === self::TYPE_PPT;
    }

    public function resolvedThumbnailUrl(): ?string
    {
        if (!empty($this->thumbnail_url)) {
            return $this->thumbnail_url;
        }

        if ($this->isVideo() && !empty($this->youtube_video_id)) {
            return 'https://img.youtube.com/vi/' . $this->youtube_video_id . '/hqdefault.jpg';
        }

        return null;
    }
}
