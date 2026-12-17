<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LandingSlide extends Model
{
    use HasFactory;

    protected $table = 'landing_slides';

    protected $fillable = [
        'title',
        'subtitle',
        'badge_text',
        'image_url',
        'cta_text',
        'cta_link',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected static function booted(): void
    {
        $flush = static function (): void {
            \Illuminate\Support\Facades\Cache::forget(\App\Http\Controllers\LandingSettingController::CACHE_KEY_SLIDES);
        };
        static::saved($flush);
        static::deleted($flush);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order', 'asc')->orderBy('id', 'asc');
    }
}

