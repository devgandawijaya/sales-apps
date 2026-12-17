<?php

namespace App\Http\Controllers;

use App\Domain\Security\Models\AuditLog;
use App\Models\TutorialItem;
use App\Models\TutorialSyncLog;
use App\Services\TutorialEmbedNormalizer;
use App\Services\TutorialSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;

class TutorialController extends Controller
{
    public function __construct(
        private readonly TutorialSyncService $syncService,
        private readonly TutorialEmbedNormalizer $embedNormalizer,
    ) {
    }

    /**
     * Halaman Pusat & Manajemen Tutorial (Tab PPT & Tab Video dalam bentuk Card per Modul).
     * Dapat diakses semua pengguna login (read-only); fitur Sinkronisasi & Edit Embed khusus Super Admin.
     */
    public function index(Request $request): View
    {
        $activeTab = strtolower((string) $request->query('tab', 'ppt')) === 'video' ? 'video' : 'ppt';
        $search = trim((string) $request->query('search', ''));
        $isSuperAdmin = (bool) $request->user()?->isSuperAdmin();

        $baseQuery = TutorialItem::query()
            ->when(!$isSuperAdmin, fn ($q) => $q->active())
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . mb_strtolower($search) . '%';
                $q->where(function ($sub) use ($like) {
                    $sub->whereRaw('LOWER(title) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(subtitle, \'\')) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(target_roles, \'\')) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(module_no) LIKE ?', [$like]);
                });
            })
            ->orderBy('sort_order')
            ->orderBy('module_no')
            ->orderBy('id');

        $allItems = $baseQuery->get();
        $pptItems = $allItems->where('type', TutorialItem::TYPE_PPT)->values();
        $videoItems = $allItems->where('type', TutorialItem::TYPE_VIDEO)->values();

        $latestSync = TutorialSyncLog::with('triggeredBy')->orderByDesc('id')->first();
        $syncLogs = $isSuperAdmin
            ? TutorialSyncLog::with('triggeredBy')->orderByDesc('id')->limit(15)->get()
            : collect();

        $stats = [
            'ppt_total' => $pptItems->count(),
            'ppt_ready' => $pptItems->filter(fn (TutorialItem $i) => $i->hasEmbed())->count(),
            'video_total' => $videoItems->count(),
            'video_ready' => $videoItems->filter(fn (TutorialItem $i) => $i->hasEmbed())->count(),
        ];

        return view('tutorials.index', compact(
            'activeTab',
            'search',
            'isSuperAdmin',
            'pptItems',
            'videoItems',
            'latestSync',
            'syncLogs',
            'stats'
        ));
    }

    /**
     * Sinkronisasi otomatis konten PPT & Video yang dikelola sistem (Create / Update / Delete).
     * Khusus Super Admin.
     */
    public function sync(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isSuperAdmin(), 403, 'Hanya Super Admin yang berwenang menjalankan sinkronisasi tutorial.');

        $forceRebuild = $request->boolean('force_rebuild', false);
        $activeTab = strtolower((string) $request->input('tab', 'ppt')) === 'video' ? 'video' : 'ppt';

        try {
            $log = $this->syncService->sync($user, $forceRebuild);

            $msg = sprintf(
                'Sinkronisasi selesai: %d dibuat, %d diperbarui, %d dihapus, %d tidak berubah.',
                $log->created_count,
                $log->updated_count,
                $log->deleted_count,
                $log->unchanged_count
            );

            return redirect()
                ->route('tutorials.index', ['tab' => $activeTab])
                ->with('success', $msg);
        } catch (\Throwable $e) {
            return redirect()
                ->route('tutorials.index', ['tab' => $activeTab])
                ->with('error', 'Gagal menyinkronkan tutorial: ' . $e->getMessage());
        }
    }

    /**
     * Isi, ubah, atau kosongkan link embed YouTube (Video) / link embed PPT pada sebuah modul.
     * Khusus Super Admin.
     */
    public function updateEmbed(Request $request, TutorialItem $tutorial): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isSuperAdmin(), 403, 'Hanya Super Admin yang dapat mengisi atau mengubah tautan embed tutorial.');

        $validated = $request->validate([
            'embed_url' => ['nullable', 'string', 'max:2000'],
            'title' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $rawUrl = trim((string) ($validated['embed_url'] ?? ''));
        $oldValues = [
            'embed_url' => $tutorial->embed_url,
            'normalized_embed_url' => $tutorial->normalized_embed_url,
            'is_active' => $tutorial->is_active,
        ];

        $updateData = [
            'updated_by' => $user->id,
        ];

        if (!$tutorial->isSystemManaged() && !empty($validated['title'])) {
            $updateData['title'] = trim((string) $validated['title']);
        }
        if (!$tutorial->isSystemManaged() && array_key_exists('description', $validated)) {
            $updateData['description'] = $validated['description'];
        }
        if (array_key_exists('is_active', $validated)) {
            $updateData['is_active'] = (bool) $validated['is_active'];
        }

        if ($rawUrl === '') {
            $updateData['embed_url'] = null;
            $updateData['normalized_embed_url'] = null;
            $updateData['embed_provider'] = null;
            $updateData['youtube_video_id'] = null;
            $updateData['thumbnail_url'] = null;
        } else {
            try {
                if ($tutorial->isVideo()) {
                    $norm = $this->embedNormalizer->normalizeYoutube($rawUrl);
                    $updateData['embed_url'] = $rawUrl;
                    $updateData['normalized_embed_url'] = $norm['embed_url'];
                    $updateData['embed_provider'] = $norm['provider'];
                    $updateData['youtube_video_id'] = $norm['youtube_video_id'];
                    $updateData['thumbnail_url'] = $norm['thumbnail_url'];
                } else {
                    $norm = $this->embedNormalizer->normalizePptEmbed($rawUrl);
                    $updateData['embed_url'] = $rawUrl;
                    $updateData['normalized_embed_url'] = $norm['embed_url'];
                    $updateData['embed_provider'] = $norm['provider'];
                    $updateData['youtube_video_id'] = null;
                }
            } catch (InvalidArgumentException $e) {
                return redirect()
                    ->route('tutorials.index', ['tab' => $tutorial->isVideo() ? 'video' : 'ppt'])
                    ->with('error', $e->getMessage());
            }
        }

        $tutorial->update($updateData);

        AuditLog::create([
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
            'action' => 'UPDATE_TUTORIAL_EMBED',
            'entity_type' => 'TutorialItem',
            'entity_id' => $tutorial->id,
            'old_values' => $oldValues,
            'new_values' => [
                'embed_url' => $tutorial->embed_url,
                'normalized_embed_url' => $tutorial->normalized_embed_url,
                'embed_provider' => $tutorial->embed_provider,
                'is_active' => $tutorial->is_active,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $statusMsg = $rawUrl === ''
            ? 'Tautan embed berhasil dikosongkan.'
            : 'Tautan embed ' . ($tutorial->isVideo() ? 'YouTube' : 'PPT') . ' untuk ' . $tutorial->title . ' berhasil disimpan.';

        return redirect()
            ->route('tutorials.index', ['tab' => $tutorial->isVideo() ? 'video' : 'ppt'])
            ->with('success', $statusMsg);
    }

    /**
     * Tambah kartu tutorial manual (di luar hasil sync sistem). Khusus Super Admin.
     */
    public function storeManual(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isSuperAdmin(), 403, 'Hanya Super Admin yang dapat menambah konten tutorial.');

        $validated = $request->validate([
            'type' => ['required', 'in:PPT,VIDEO'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'target_roles' => ['nullable', 'string', 'max:255'],
            'embed_url' => ['required', 'string', 'max:2000'],
        ]);

        $type = strtoupper((string) $validated['type']);
        $rawUrl = trim((string) $validated['embed_url']);

        try {
            if ($type === TutorialItem::TYPE_VIDEO) {
                $norm = $this->embedNormalizer->normalizeYoutube($rawUrl);
                $normalizedUrl = $norm['embed_url'];
                $provider = $norm['provider'];
                $ytId = $norm['youtube_video_id'];
                $thumb = $norm['thumbnail_url'];
            } else {
                $norm = $this->embedNormalizer->normalizePptEmbed($rawUrl);
                $normalizedUrl = $norm['embed_url'];
                $provider = $norm['provider'];
                $ytId = null;
                $thumb = null;
            }
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('tutorials.index', ['tab' => strtolower($type)])
                ->with('error', $e->getMessage());
        }

        $maxSort = (int) TutorialItem::max('sort_order');
        $slug = 'custom-' . Str::slug($validated['title']) . '-' . Str::lower(Str::random(5));

        $item = TutorialItem::create([
            'module_no' => 'EX',
            'module_slug' => $slug,
            'type' => $type,
            'source' => TutorialItem::SOURCE_MANUAL,
            'title' => trim((string) $validated['title']),
            'subtitle' => 'Materi Tambahan Super Admin',
            'description' => $validated['description'] ?? null,
            'target_roles' => $validated['target_roles'] ?? 'Semua Pengguna',
            'version' => 'Custom',
            'accent_hex' => $type === TutorialItem::TYPE_VIDEO ? 'DC2626' : '2563EB',
            'embed_url' => $rawUrl,
            'normalized_embed_url' => $normalizedUrl,
            'embed_provider' => $provider,
            'youtube_video_id' => $ytId,
            'thumbnail_url' => $thumb,
            'sort_order' => $maxSort + 1,
            'is_active' => true,
            'updated_by' => $user->id,
        ]);

        AuditLog::create([
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
            'action' => 'CREATE_TUTORIAL_MANUAL',
            'entity_type' => 'TutorialItem',
            'entity_id' => $item->id,
            'new_values' => ['title' => $item->title, 'type' => $item->type, 'embed_url' => $item->embed_url],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()
            ->route('tutorials.index', ['tab' => strtolower($type)])
            ->with('success', 'Kartu tutorial tambahan berhasil dibuat.');
    }

    /**
     * Hapus kartu tutorial (khusus Super Admin).
     */
    public function destroy(Request $request, TutorialItem $tutorial): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isSuperAdmin(), 403, 'Hanya Super Admin yang berwenang menghapus konten tutorial.');

        $tab = $tutorial->isVideo() ? 'video' : 'ppt';
        $title = $tutorial->title;
        $id = $tutorial->id;

        $tutorial->delete();

        AuditLog::create([
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
            'action' => 'DELETE_TUTORIAL_ITEM',
            'entity_type' => 'TutorialItem',
            'entity_id' => $id,
            'old_values' => ['title' => $title, 'type' => strtoupper($tab)],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()
            ->route('tutorials.index', ['tab' => $tab])
            ->with('success', 'Kartu tutorial "' . $title . '" berhasil dihapus.');
    }
}
