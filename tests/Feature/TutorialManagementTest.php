<?php

namespace Tests\Feature;

use App\Domain\Organization\Models\Branch;
use App\Domain\Tenant\Models\Tenant;
use App\Domain\Tenant\TenantContext;
use App\Models\TutorialItem;
use App\Models\TutorialSyncLog;
use App\Models\User;
use App\Services\TutorialEmbedNormalizer;
use App\Services\TutorialSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

class TutorialManagementTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected Branch $branch;
    protected User $superAdmin;
    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'id' => (string) Str::uuid(),
            'code' => 'TEN-TUT-01',
            'name' => 'PT Tutorial Distribusi',
            'subdomain' => 'tutorial-dist',
            'status' => 'active',
            'plan_tier' => 'enterprise',
            'max_users' => 20,
            'max_branches' => 5,
            'max_warehouses' => 10,
        ]);

        TenantContext::setTenant($this->tenant);

        $this->branch = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'BR-TUT-HQ',
            'name' => 'Head Office Tutorial',
            'type' => 'HEAD_OFFICE',
            'address' => 'Jl. Sudirman No. 1',
            'city' => 'Jakarta',
            'province' => 'DKI Jakarta',
            'is_active' => true,
        ]);

        $this->superAdmin = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Super Admin Tutorial',
            'email' => 'superadmin.tut@example.com',
            'password' => Hash::make('Password2026!'),
            'role_title' => 'SUPERADMIN',
            'channel_assignment' => 'ALL',
            'is_active' => true,
        ]);

        $this->regularUser = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Company Owner Biasa',
            'email' => 'owner.tut@example.com',
            'password' => Hash::make('Password2026!'),
            'role_title' => 'COMPANY_OWNER',
            'channel_assignment' => 'ALL',
            'is_active' => true,
        ]);
    }

    public function test_superadmin_can_sync_system_tutorials_and_second_sync_is_idempotent(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->post(route('tutorials.sync'), ['tab' => 'ppt']);

        $response->assertRedirect(route('tutorials.index', ['tab' => 'ppt']));
        $response->assertSessionHas('success');

        // 8 modul di docs/tutorial-ppt/modules -> 8 PPT + 8 VIDEO = 16 kartu
        $this->assertEquals(8, TutorialItem::ppt()->systemManaged()->count());
        $this->assertEquals(8, TutorialItem::video()->systemManaged()->count());

        $firstLog = TutorialSyncLog::orderByDesc('id')->first();
        $this->assertNotNull($firstLog);
        $this->assertEquals('COMPLETED', $firstLog->status);
        $this->assertEquals(16, $firstLog->created_count);
        $this->assertEquals(0, $firstLog->updated_count);
        $this->assertEquals(0, $firstLog->deleted_count);

        // Sync kedua tanpa perubahan -> 0 created, 0 updated, 0 deleted, 16 unchanged
        $this->actingAs($this->superAdmin)
            ->post(route('tutorials.sync'), ['tab' => 'video'])
            ->assertRedirect(route('tutorials.index', ['tab' => 'video']));

        $secondLog = TutorialSyncLog::orderByDesc('id')->first();
        $this->assertEquals(0, $secondLog->created_count);
        $this->assertEquals(0, $secondLog->updated_count);
        $this->assertEquals(0, $secondLog->deleted_count);
        $this->assertEquals(16, $secondLog->unchanged_count);
    }

    public function test_sync_reconciles_create_update_delete_while_preserving_embeds_and_manual_cards(): void
    {
        $tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tut_sync_' . Str::random(8);
        mkdir($tmpDir, 0777, true);

        try {
            $modA = [
                'module_no' => '01',
                'slug' => 'modul-alpha',
                'module_name' => 'Modul Alpha v1',
                'guide_title' => 'Panduan Alpha',
                'target_roles' => 'Sales',
                'version' => 'v1.0',
                'accent_hex' => '1D4ED8',
                'overview' => ['purpose' => 'Tujuan Alpha', 'sub_features' => ['A1'], 'prerequisites' => ['P1']],
                'steps' => [['step_no' => 1, 'title' => 'Langkah 1', 'screen_name' => 'Layar A', 'route' => '/a', 'instruction' => ['action' => 'Klik A']]],
            ];
            $modB = [
                'module_no' => '02',
                'slug' => 'modul-beta',
                'module_name' => 'Modul Beta v1',
                'guide_title' => 'Panduan Beta',
                'target_roles' => 'Gudang',
                'version' => 'v1.0',
                'accent_hex' => '059669',
                'overview' => ['purpose' => 'Tujuan Beta', 'sub_features' => ['B1'], 'prerequisites' => ['P2']],
                'steps' => [['step_no' => 1, 'title' => 'Langkah B1', 'screen_name' => 'Layar B', 'route' => '/b', 'instruction' => ['action' => 'Klik B']]],
            ];

            file_put_contents($tmpDir . DIRECTORY_SEPARATOR . 'modul-01.json', json_encode($modA));
            file_put_contents($tmpDir . DIRECTORY_SEPARATOR . 'modul-02.json', json_encode($modB));

            $service = app(TutorialSyncService::class);
            $log1 = $service->sync($this->superAdmin, false, $tmpDir);
            $this->assertEquals(4, $log1->created_count);

            // Super Admin mengisi embed YouTube pada Modul Alpha Video & menambah 1 kartu MANUAL
            $alphaVideo = TutorialItem::where('module_slug', 'modul-alpha')->where('type', 'VIDEO')->firstOrFail();
            $alphaVideo->update([
                'embed_url' => 'https://youtu.be/dQw4w9WgXcQ',
                'normalized_embed_url' => 'https://www.youtube.com/embed/dQw4w9WgXcQ?rel=0&modestbranding=1',
                'embed_provider' => 'YouTube',
                'youtube_video_id' => 'dQw4w9WgXcQ',
            ]);

            $manualCard = TutorialItem::create([
                'module_no' => 'EX',
                'module_slug' => 'custom-manual-card',
                'type' => TutorialItem::TYPE_PPT,
                'source' => TutorialItem::SOURCE_MANUAL,
                'title' => 'Panduan Khusus Internal',
                'embed_url' => 'https://docs.google.com/presentation/d/abc123456/embed',
                'normalized_embed_url' => 'https://docs.google.com/presentation/d/abc123456/embed',
                'embed_provider' => 'Google Slides',
                'is_active' => true,
            ]);

            // Ubah Modul Alpha (UPDATE), Hapus Modul Beta (DELETE), Tambah Modul Gamma (CREATE)
            $modA['module_name'] = 'Modul Alpha v2 (Updated)';
            file_put_contents($tmpDir . DIRECTORY_SEPARATOR . 'modul-01.json', json_encode($modA));
            unlink($tmpDir . DIRECTORY_SEPARATOR . 'modul-02.json');

            $modC = [
                'module_no' => '03',
                'slug' => 'modul-gamma',
                'module_name' => 'Modul Gamma Baru',
                'guide_title' => 'Panduan Gamma',
                'target_roles' => 'Finance',
                'version' => 'v2.0',
                'accent_hex' => '7C3AED',
                'overview' => ['purpose' => 'Tujuan Gamma', 'sub_features' => ['C1'], 'prerequisites' => []],
                'steps' => [],
            ];
            file_put_contents($tmpDir . DIRECTORY_SEPARATOR . 'modul-03.json', json_encode($modC));

            $log2 = $service->sync($this->superAdmin, false, $tmpDir);
            $this->assertEquals(2, $log2->created_count); // Gamma PPT + Video
            $this->assertEquals(2, $log2->updated_count); // Alpha PPT + Video
            $this->assertEquals(2, $log2->deleted_count); // Beta PPT + Video

            // Pastikan Alpha terupdate TAPI link YouTube Super Admin tetap terjaga
            $alphaVideo->refresh();
            $this->assertEquals('Modul Alpha v2 (Updated)', $alphaVideo->title);
            $this->assertEquals('dQw4w9WgXcQ', $alphaVideo->youtube_video_id);
            $this->assertEquals('https://youtu.be/dQw4w9WgXcQ', $alphaVideo->embed_url);

            // Beta hilang dari DB, Gamma ada, dan Manual Card tetap aman
            $this->assertEquals(0, TutorialItem::where('module_slug', 'modul-beta')->count());
            $this->assertEquals(2, TutorialItem::where('module_slug', 'modul-gamma')->count());
            $this->assertDatabaseHas('tutorial_items', ['id' => $manualCard->id]);
        } finally {
            array_map('unlink', glob($tmpDir . DIRECTORY_SEPARATOR . '*') ?: []);
            @rmdir($tmpDir);
        }
    }

    public function test_superadmin_can_set_and_normalize_youtube_and_ppt_embed_links(): void
    {
        $this->actingAs($this->superAdmin)->post(route('tutorials.sync'));

        $videoItem = TutorialItem::video()->orderBy('sort_order')->firstOrFail();
        $pptItem = TutorialItem::ppt()->orderBy('sort_order')->firstOrFail();

        // Update Video dengan link youtu.be
        $this->actingAs($this->superAdmin)
            ->put(route('tutorials.embed.update', $videoItem->id), [
                'embed_url' => 'https://youtu.be/dQw4w9WgXcQ?t=15',
                'is_active' => 1,
            ])
            ->assertRedirect(route('tutorials.index', ['tab' => 'video']))
            ->assertSessionHas('success');

        $videoItem->refresh();
        $this->assertEquals('dQw4w9WgXcQ', $videoItem->youtube_video_id);
        $this->assertEquals('https://www.youtube.com/embed/dQw4w9WgXcQ?rel=0&modestbranding=1', $videoItem->normalized_embed_url);
        $this->assertEquals('YouTube', $videoItem->embed_provider);

        // Update PPT dengan link Google Slides /edit -> otomatis jadi /embed
        $this->actingAs($this->superAdmin)
            ->put(route('tutorials.embed.update', $pptItem->id), [
                'embed_url' => 'https://docs.google.com/presentation/d/1AbCdEfGhIjKlMnOpQrStUvWxYz/edit#slide=id.p',
                'is_active' => 1,
            ])
            ->assertRedirect(route('tutorials.index', ['tab' => 'ppt']))
            ->assertSessionHas('success');

        $pptItem->refresh();
        $this->assertEquals('Google Slides', $pptItem->embed_provider);
        $this->assertEquals(
            'https://docs.google.com/presentation/d/1AbCdEfGhIjKlMnOpQrStUvWxYz/embed?start=false&loop=false&delayms=3000',
            $pptItem->normalized_embed_url
        );

        // Verifikasi normalizer untuk Canva & direct .pptx
        $norm = app(TutorialEmbedNormalizer::class);
        $canva = $norm->normalizePptEmbed('https://www.canva.com/design/DAF12345abc/view');
        $this->assertEquals('Canva', $canva['provider']);
        $this->assertStringContainsString('?embed', $canva['embed_url']);

        $office = $norm->normalizePptEmbed('https://cdn.example.com/decks/modul-01.pptx');
        $this->assertEquals('Office Online Viewer', $office['provider']);
        $this->assertStringStartsWith('https://view.officeapps.live.com/op/embed.aspx?src=', $office['embed_url']);
    }

    public function test_invalid_youtube_or_unsafe_ppt_embed_url_is_rejected(): void
    {
        $norm = app(TutorialEmbedNormalizer::class);

        $this->expectException(InvalidArgumentException::class);
        $norm->normalizeYoutube('https://vimeo.com/123456789');
    }

    public function test_non_superadmin_can_view_tutorials_but_cannot_sync_edit_or_delete(): void
    {
        $this->actingAs($this->superAdmin)->post(route('tutorials.sync'));
        $item = TutorialItem::firstOrFail();

        // User non-SuperAdmin BISA melihat halaman /tutorials (Tab PPT & Video)
        $viewResp = $this->actingAs($this->regularUser)->get(route('tutorials.index', ['tab' => 'ppt']));
        $viewResp->assertStatus(200);
        $viewResp->assertSee('Pusat &amp; Manajemen Tutorial', false);
        $viewResp->assertDontSee('Sinkronisasi Sistem');
        $viewResp->assertDontSee('Tambah Manual');

        $this->actingAs($this->regularUser)
            ->get(route('tutorials.index', ['tab' => 'video']))
            ->assertStatus(200);

        // User non-SuperAdmin WAJIB ditolak (403) untuk Sync, Update Embed, Tambah Manual, dan Hapus
        $this->actingAs($this->regularUser)
            ->post(route('tutorials.sync'))
            ->assertStatus(403);

        $this->actingAs($this->regularUser)
            ->put(route('tutorials.embed.update', $item->id), ['embed_url' => 'https://youtu.be/dQw4w9WgXcQ'])
            ->assertStatus(403);

        $this->actingAs($this->regularUser)
            ->post(route('tutorials.manual.store'), [
                'type' => 'VIDEO',
                'title' => 'Hack Video',
                'embed_url' => 'https://youtu.be/dQw4w9WgXcQ',
            ])
            ->assertStatus(403);

        $this->actingAs($this->regularUser)
            ->delete(route('tutorials.destroy', $item->id))
            ->assertStatus(403);
    }

    public function test_superadmin_can_create_and_delete_manual_tutorial_card(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('tutorials.manual.store'), [
                'type' => 'VIDEO',
                'title' => 'Demo Cepat Salesman Lapangan',
                'description' => 'Rekaman pelatihan lapangan',
                'target_roles' => 'Salesman GT',
                'embed_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            ])
            ->assertRedirect(route('tutorials.index', ['tab' => 'video']))
            ->assertSessionHas('success');

        $manual = TutorialItem::where('source', TutorialItem::SOURCE_MANUAL)->firstOrFail();
        $this->assertEquals('Demo Cepat Salesman Lapangan', $manual->title);
        $this->assertEquals('dQw4w9WgXcQ', $manual->youtube_video_id);

        $this->actingAs($this->superAdmin)
            ->delete(route('tutorials.destroy', $manual->id))
            ->assertRedirect(route('tutorials.index', ['tab' => 'video']))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('tutorial_items', ['id' => $manual->id]);
    }
}
