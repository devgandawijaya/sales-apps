<?php

namespace App\Http\Controllers;

use App\Domain\Security\Services\AuditLoggerService;
use App\Models\LandingSetting;
use App\Models\LandingSlide;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class LandingSettingController extends Controller
{
    public const CACHE_KEY_SLIDES = 'public:landing:slides';
    public const CACHE_KEY_SETTINGS = 'public:landing:settings';
    public const CACHE_KEY_STATS = 'public:landing:stats';

    /**
     * Display a listing of landing page slides & content settings.
     */
    public function index()
    {
        $slides = LandingSlide::orderBy('sort_order', 'asc')->orderBy('id', 'asc')->get();
        $settings = LandingSetting::getAllSettings();

        return view('landing_settings.index', compact('slides', 'settings'));
    }

    /**
     * Store a newly created slide with URL XSS validation, audit logging & public cache invalidation.
     */
    public function storeSlide(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:150',
            'subtitle' => 'nullable|string|max:500',
            'badge_text' => 'nullable|string|max:50',
            'image_url' => 'nullable|string|max:1000',
            'image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'cta_text' => 'nullable|string|max:50',
            'cta_link' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $this->assertSafeUrl($validated['image_url'] ?? null, 'image_url', allowAnchor: false);
        $this->assertSafeUrl($validated['cta_link'] ?? null, 'cta_link', allowAnchor: true);

        $imageUrl = $validated['image_url'] ?? null;

        if ($request->hasFile('image_file')) {
            $path = $request->file('image_file')->store('slides', 'public');
            $imageUrl = '/storage/' . $path;
        }

        if (empty($imageUrl)) {
            $imageUrl = '';
        }

        $highestOrder = LandingSlide::max('sort_order') ?? 0;

        $slide = LandingSlide::create([
            'title' => trim($validated['title']),
            'subtitle' => $validated['subtitle'] ?? null,
            'badge_text' => $validated['badge_text'] ?? null,
            'image_url' => $imageUrl,
            'cta_text' => $validated['cta_text'] ?? null,
            'cta_link' => $validated['cta_link'] ?? '#fitur',
            'sort_order' => isset($validated['sort_order']) ? (int) $validated['sort_order'] : ($highestOrder + 1),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        self::clearPublicCache();

        AuditLoggerService::log(
            action: 'LANDING_SLIDE_CREATED',
            entityType: 'LandingSlide',
            entityId: (string) $slide->id,
            newValues: ['title' => $slide->title, 'sort_order' => $slide->sort_order, 'is_active' => $slide->is_active]
        );

        return redirect()->route('landing-settings.index')->with('success', 'Slide gambar berhasil ditambahkan ke halaman landing.');
    }

    /**
     * Update an existing slide.
     */
    public function updateSlide(Request $request, int $id)
    {
        $slide = LandingSlide::findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:150',
            'subtitle' => 'nullable|string|max:500',
            'badge_text' => 'nullable|string|max:50',
            'image_url' => 'nullable|string|max:1000',
            'image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'cta_text' => 'nullable|string|max:50',
            'cta_link' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $this->assertSafeUrl($validated['image_url'] ?? null, 'image_url', allowAnchor: false);
        $this->assertSafeUrl($validated['cta_link'] ?? null, 'cta_link', allowAnchor: true);

        $imageUrl = !empty($validated['image_url']) ? trim($validated['image_url']) : $slide->image_url;

        if ($request->hasFile('image_file')) {
            $path = $request->file('image_file')->store('slides', 'public');
            $imageUrl = '/storage/' . $path;
        }

        $slide->update([
            'title' => trim($validated['title']),
            'subtitle' => $validated['subtitle'] ?? null,
            'badge_text' => $validated['badge_text'] ?? null,
            'image_url' => $imageUrl,
            'cta_text' => $validated['cta_text'] ?? null,
            'cta_link' => $validated['cta_link'] ?? '#fitur',
            'sort_order' => isset($validated['sort_order']) ? (int) $validated['sort_order'] : $slide->sort_order,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : false,
        ]);

        self::clearPublicCache();

        AuditLoggerService::log(
            action: 'LANDING_SLIDE_UPDATED',
            entityType: 'LandingSlide',
            entityId: (string) $slide->id,
            newValues: ['title' => $slide->title, 'sort_order' => $slide->sort_order, 'is_active' => $slide->is_active]
        );

        return redirect()->route('landing-settings.index')->with('success', "Slide '{$slide->title}' berhasil diperbarui.");
    }

    /**
     * Toggle slide active status.
     */
    public function toggleSlide(int $id)
    {
        $slide = LandingSlide::findOrFail($id);
        $slide->update(['is_active' => !$slide->is_active]);

        self::clearPublicCache();

        AuditLoggerService::log(
            action: 'LANDING_SLIDE_TOGGLED',
            entityType: 'LandingSlide',
            entityId: (string) $slide->id,
            newValues: ['title' => $slide->title, 'is_active' => $slide->is_active]
        );

        $statusText = $slide->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return redirect()->route('landing-settings.index')->with('success', "Slide '{$slide->title}' berhasil {$statusText}.");
    }

    /**
     * Remove the specified slide.
     */
    public function destroySlide(int $id)
    {
        $slide = LandingSlide::findOrFail($id);
        $title = $slide->title;
        $slideId = (string) $slide->id;

        if ($slide->image_url && str_starts_with($slide->image_url, '/storage/slides/')) {
            Storage::disk('public')->delete(str_replace('/storage/', '', $slide->image_url));
        }
        $slide->delete();

        self::clearPublicCache();

        AuditLoggerService::log(
            action: 'LANDING_SLIDE_DELETED',
            entityType: 'LandingSlide',
            entityId: $slideId,
            newValues: ['title' => $title]
        );

        return redirect()->route('landing-settings.index')->with('success', "Slide '{$title}' berhasil dihapus.");
    }

    /**
     * Update landing page hero content and stats atomically with cache invalidation.
     */
    public function updateContent(Request $request)
    {
        $validated = $request->validate([
            'hero_badge' => 'nullable|string|max:100',
            'hero_title' => 'required|string|max:250',
            'hero_description' => 'required|string|max:1500',
            'hero_cta_primary' => 'nullable|string|max:50',
            'hero_cta_secondary' => 'nullable|string|max:50',
            'stats_label_1' => 'nullable|string|max:50',
            'stats_value_1' => 'nullable|string|max:50',
            'stats_desc_1' => 'nullable|string|max:100',
            'stats_label_2' => 'nullable|string|max:50',
            'stats_value_2' => 'nullable|string|max:50',
            'stats_desc_2' => 'nullable|string|max:100',
            'stats_label_3' => 'nullable|string|max:50',
            'stats_value_3' => 'nullable|string|max:50',
            'stats_desc_3' => 'nullable|string|max:100',
        ]);

        DB::transaction(function () use ($validated) {
            foreach ($validated as $key => $value) {
                LandingSetting::set($key, $value);
            }
        });

        self::clearPublicCache();

        AuditLoggerService::log(
            action: 'LANDING_CONTENT_UPDATED',
            entityType: 'LandingSetting',
            entityId: 'hero',
            newValues: ['hero_title' => $validated['hero_title']]
        );

        return redirect()->route('landing-settings.index')->with('success', 'Konten teks halaman beranda berhasil disimpan dan cache publik telah diperbarui.');
    }

    /**
     * Clear public landing page caches safely without failing when cache backend is degraded.
     */
    public static function clearPublicCache(): void
    {
        try {
            Cache::forget(self::CACHE_KEY_SLIDES);
            Cache::forget(self::CACHE_KEY_SETTINGS);
            Cache::forget(self::CACHE_KEY_STATS);
        } catch (Throwable $e) {
            Log::warning('Failed to clear public landing cache: ' . $e->getMessage());
        }
    }

    /**
     * Reject unsafe URL protocols (javascript:, data:, vbscript:) to prevent stored XSS on public landing page.
     */
    protected function assertSafeUrl(?string $url, string $field, bool $allowAnchor): void
    {
        $url = trim((string) $url);
        if ($url === '') {
            return;
        }

        if ($allowAnchor && str_starts_with($url, '#')) {
            return;
        }

        $isSafePrefix = str_starts_with($url, 'https://')
            || str_starts_with($url, 'http://')
            || str_starts_with($url, '/');

        if (!$isSafePrefix || preg_match('/^(javascript|vbscript|data):/i', $url)) {
            throw ValidationException::withMessages([
                $field => 'Tautan harus menggunakan protokol aman (https://, http://, atau path lokal diawali /).',
            ]);
        }
    }
}
