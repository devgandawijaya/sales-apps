<?php

namespace App\Services;

use App\Domain\Security\Models\AuditLog;
use App\Models\TutorialItem;
use App\Models\TutorialSyncLog;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class TutorialSyncService
{
    public const SYNC_LOCK_KEY = 'tutorials:system-sync-lock';

    /**
     * Sinkronisasi 3-arah (Create / Update / Delete) konten PPT & Video yang dikelola sistem
     * berdasarkan spesifikasi modul resmi pada docs/tutorial-ppt/modules/modul-*.json.
     *
     * Penting:
     * - Hanya menyentuh item dengan source = 'SYSTEM' (konten 'MANUAL' tidak pernah disentuh).
     * - Saat UPDATE modul yang masih ada, link embed YouTube / PPT yang sudah diisi Super Admin TETAP DIPERTAHANKAN.
     * - Jika modul dihapus dari registry sistem, record 'SYSTEM' terkait otomatis dihapus.
     */
    public function sync(?User $actor = null, bool $forceRebuild = false, ?string $modulesDir = null): TutorialSyncLog
    {
        $lock = Cache::lock(self::SYNC_LOCK_KEY, 60);
        if (!$lock->get()) {
            throw new RuntimeException('Sinkronisasi tutorial sedang berjalan oleh pengguna lain. Silakan tunggu beberapa saat.');
        }

        $startedAt = now();
        $sourceDir = $modulesDir ?? base_path('docs/tutorial-ppt/modules');

        try {
            $registryModules = $this->loadRegistryModules($sourceDir);

            $summary = [
                'created' => [],
                'updated' => [],
                'deleted' => [],
                'unchanged' => [],
            ];

            DB::transaction(function () use ($registryModules, $forceRebuild, $actor, &$summary) {
                $desiredKeys = [];
                $sortIndex = 0;

                foreach ($registryModules as $mod) {
                    $sortIndex++;
                    $slug = (string) ($mod['slug'] ?? ('modul-' . ($mod['module_no'] ?? $sortIndex)));
                    $moduleNo = str_pad((string) ($mod['module_no'] ?? $sortIndex), 2, '0', STR_PAD_LEFT);
                    $steps = is_array($mod['steps'] ?? null) ? $mod['steps'] : [];
                    $overview = is_array($mod['overview'] ?? null) ? $mod['overview'] : [];

                    $storyboard = [
                        'purpose' => (string) ($overview['purpose'] ?? ''),
                        'sub_features' => array_values((array) ($overview['sub_features'] ?? [])),
                        'prerequisites' => array_values((array) ($overview['prerequisites'] ?? [])),
                        'steps' => array_map(static fn (array $s) => [
                            'step_no' => (int) ($s['step_no'] ?? 0),
                            'title' => (string) ($s['title'] ?? ''),
                            'screen_name' => (string) ($s['screen_name'] ?? ''),
                            'route' => (string) ($s['route'] ?? ''),
                            'action' => (string) ($s['instruction']['action'] ?? ''),
                        ], $steps),
                    ];

                    foreach ([TutorialItem::TYPE_PPT, TutorialItem::TYPE_VIDEO] as $type) {
                        $compositeKey = $slug . '::' . $type;
                        $desiredKeys[$compositeKey] = true;

                        $payload = [
                            'module_no' => $moduleNo,
                            'module_slug' => $slug,
                            'type' => $type,
                            'source' => TutorialItem::SOURCE_SYSTEM,
                            'title' => (string) ($mod['module_name'] ?? 'Modul ' . $moduleNo),
                            'subtitle' => (string) ($mod['guide_title'] ?? ''),
                            'description' => (string) ($overview['purpose'] ?? ''),
                            'target_roles' => (string) ($mod['target_roles'] ?? ''),
                            'version' => (string) ($mod['version'] ?? 'v2.0'),
                            'accent_hex' => ltrim((string) ($mod['accent_hex'] ?? '1D4ED8'), '#'),
                            'step_count' => count($steps),
                            'slide_count' => count($steps) + 2,
                            'storyboard_json' => $storyboard,
                            'sort_order' => $sortIndex,
                            'is_active' => true,
                        ];

                        $contentHash = hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

                        /** @var TutorialItem|null $existing */
                        $existing = TutorialItem::where('module_slug', $slug)
                            ->where('type', $type)
                            ->where('source', TutorialItem::SOURCE_SYSTEM)
                            ->lockForUpdate()
                            ->first();

                        $label = sprintf('[%s] Modul %s - %s', $type, $moduleNo, $payload['title']);

                        if (!$existing) {
                            TutorialItem::create(array_merge($payload, [
                                'content_hash' => $contentHash,
                                'synced_at' => now(),
                                'updated_by' => $actor?->id,
                            ]));
                            $summary['created'][] = $label;
                        } elseif ($forceRebuild || $existing->content_hash !== $contentHash) {
                            // Pertahankan embed_url, normalized_embed_url, embed_provider, youtube_video_id & thumbnail_url yang sudah diisi Super Admin
                            $existing->update(array_merge($payload, [
                                'content_hash' => $contentHash,
                                'synced_at' => now(),
                                'updated_by' => $actor?->id,
                            ]));
                            $summary['updated'][] = $label;
                        } else {
                            $summary['unchanged'][] = $label;
                        }
                    }
                }

                // DELETE otomatis untuk konten SYSTEM yang modulnya sudah tidak ada di registry
                $staleItems = TutorialItem::systemManaged()->lockForUpdate()->get();
                foreach ($staleItems as $item) {
                    $key = $item->module_slug . '::' . $item->type;
                    if (!isset($desiredKeys[$key])) {
                        $summary['deleted'][] = sprintf('[%s] Modul %s - %s', $item->type, $item->module_no, $item->title);
                        $item->delete();
                    }
                }
            });

            $syncLog = TutorialSyncLog::create([
                'triggered_by' => $actor?->id,
                'status' => 'COMPLETED',
                'force_rebuild' => $forceRebuild,
                'created_count' => count($summary['created']),
                'updated_count' => count($summary['updated']),
                'deleted_count' => count($summary['deleted']),
                'unchanged_count' => count($summary['unchanged']),
                'details_json' => $summary,
                'started_at' => $startedAt,
                'finished_at' => now(),
            ]);

            if ($actor) {
                AuditLog::create([
                    'tenant_id' => $actor->tenant_id,
                    'user_id' => $actor->id,
                    'action' => 'SYNC_TUTORIALS',
                    'entity_type' => 'TutorialSyncLog',
                    'entity_id' => $syncLog->id,
                    'new_values' => [
                        'created' => $syncLog->created_count,
                        'updated' => $syncLog->updated_count,
                        'deleted' => $syncLog->deleted_count,
                        'unchanged' => $syncLog->unchanged_count,
                        'force_rebuild' => $forceRebuild,
                    ],
                    'ip_address' => request()?->ip(),
                    'user_agent' => request()?->userAgent(),
                ]);
            }

            return $syncLog;
        } catch (\Throwable $e) {
            Log::error('Tutorial sync failed: ' . $e->getMessage(), ['exception' => $e]);

            TutorialSyncLog::create([
                'triggered_by' => $actor?->id,
                'status' => 'FAILED',
                'force_rebuild' => $forceRebuild,
                'error_message' => $e->getMessage(),
                'started_at' => $startedAt,
                'finished_at' => now(),
            ]);

            throw $e;
        } finally {
            $lock->release();
        }
    }

    /**
     * Memuat seluruh file spesifikasi modul (modul-*.json) secara terurut.
     *
     * @return array<int, array<string, mixed>>
     */
    private function loadRegistryModules(string $sourceDir): array
    {
        if (!is_dir($sourceDir)) {
            return [];
        }

        $files = glob(rtrim($sourceDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'modul-*.json') ?: [];
        sort($files);

        $modules = [];
        foreach ($files as $file) {
            $raw = @file_get_contents($file);
            if ($raw === false) {
                continue;
            }
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && !empty($decoded['slug'])) {
                $modules[] = $decoded;
            }
        }

        return $modules;
    }
}
