<?php

namespace Tests\Feature;

use App\Domain\Customer\Models\Customer;
use App\Domain\Customer\Models\CustomerCreditLog;
use App\Domain\Dashboard\Services\DashboardMetricsService;
use App\Domain\Organization\Models\Branch;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Product\Models\Category;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductUnit;
use App\Domain\Sales\Models\Invoice;
use App\Domain\Sales\Models\SalesOrder;
use App\Domain\Security\Models\Role;
use App\Domain\Tenant\Models\Tenant;
use App\Domain\Tenant\TenantContext;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class EnterpriseHardeningStage1To3Test extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenantA;
    protected Tenant $tenantB;
    protected Branch $branchA;
    protected Branch $branchB;
    protected Warehouse $whA;
    protected User $ownerA;
    protected User $salesmanA;
    protected User $ownerB;
    protected Category $globalCategory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = Tenant::create([
            'id' => (string) Str::uuid(),
            'code' => 'TEN-STG-A',
            'name' => 'PT Stage Alpha',
            'subdomain' => 'stage-alpha',
            'status' => 'active',
            'plan_tier' => 'enterprise',
            'max_users' => 20,
            'max_branches' => 2,
            'max_warehouses' => 10,
        ]);

        $this->tenantB = Tenant::create([
            'id' => (string) Str::uuid(),
            'code' => 'TEN-STG-B',
            'name' => 'PT Stage Beta',
            'subdomain' => 'stage-beta',
            'status' => 'active',
            'plan_tier' => 'enterprise',
            'max_users' => 20,
            'max_branches' => 5,
            'max_warehouses' => 10,
        ]);

        TenantContext::setTenant($this->tenantA);

        $this->branchA = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'code' => 'BR-A-HQ',
            'name' => 'Cabang Alpha HQ',
            'type' => 'HEAD_OFFICE',
            'address' => 'Jl. Alpha 1',
            'city' => 'Jakarta',
            'province' => 'DKI Jakarta',
            'is_active' => true,
        ]);

        $this->branchB = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->id,
            'code' => 'BR-B-HQ',
            'name' => 'Cabang Beta HQ',
            'type' => 'HEAD_OFFICE',
            'address' => 'Jl. Beta 1',
            'city' => 'Surabaya',
            'province' => 'Jawa Timur',
            'is_active' => true,
        ]);

        $this->whA = Warehouse::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA->id,
            'code' => 'WH-A-01',
            'name' => 'Gudang Alpha',
            'type' => 'CENTRAL_DC',
            'is_active' => true,
        ]);

        $this->ownerA = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA->id,
            'name' => 'Owner Alpha',
            'email' => 'owner.stage@alpha.test',
            'password' => bcrypt('OldPass123!'),
            'role_title' => 'COMPANY_OWNER',
            'is_active' => true,
        ]);

        $this->salesmanA = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA->id,
            'name' => 'Sales Alpha',
            'email' => 'sales.stage@alpha.test',
            'password' => bcrypt('SalesPass123!'),
            'role_title' => 'SALESMAN_GT',
            'is_active' => true,
        ]);

        $this->ownerB = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->id,
            'branch_id' => $this->branchB->id,
            'name' => 'Owner Beta',
            'email' => 'owner.stage@beta.test',
            'password' => bcrypt('BetaPass123!'),
            'role_title' => 'COMPANY_OWNER',
            'is_active' => true,
        ]);

        $this->globalCategory = Category::create([
            'tenant_id' => null,
            'code' => 'CAT-GLB',
            'name' => 'Kategori Umum',
            'slug' => 'kategori-umum',
            'is_active' => true,
        ]);
    }

    public function test_stage1_product_unit_cross_ownership_blocked_auto_cache_invalidation_and_role_aware_sidebar(): void
    {
        $prodA = Product::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'category_id' => $this->globalCategory->id,
            'sku' => 'SKU-A-1',
            'name' => 'Produk Alpha',
            'base_uom' => 'PCS',
            'cost_price' => 5000,
            'is_active' => true,
        ]);
        $prodB = Product::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->id,
            'category_id' => $this->globalCategory->id,
            'sku' => 'SKU-B-1',
            'name' => 'Produk Beta',
            'base_uom' => 'PCS',
            'cost_price' => 5000,
            'is_active' => true,
        ]);
        $unitB = ProductUnit::create([
            'product_id' => $prodB->id,
            'unit_name' => 'KARTON',
            'conversion_factor' => 100,
            'is_base_unit' => false,
        ]);
        $custA = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA->id,
            'code' => 'CUST-STG-1',
            'name' => 'Toko Alpha',
            'channel' => 'GT',
            'sub_channel' => 'GROSIR',
            'address' => 'Jl. 1',
            'city' => 'Jakarta',
            'credit_limit' => 10000000,
            'current_credit_used' => 0,
            'term_of_payment' => 14,
            'payment_type' => 'CREDIT',
            'is_active' => true,
        ]);

        // 1. Cross-product / cross-tenant product_unit_id MUST be rejected
        $res = $this->actingAs($this->ownerA)->post('/sales-orders', [
            'branch_id' => $this->branchA->id,
            'customer_id' => $custA->id,
            'warehouse_id' => $this->whA->id,
            'order_type' => 'TAKING_ORDER',
            'items' => [[
                'product_id' => $prodA->id,
                'product_unit_id' => $unitB->id,
                'qty_ordered' => 1,
            ]],
        ]);
        $res->assertSessionHasErrors('items.0.product_unit_id');

        // 2. Auto cache invalidation via AppServiceProvider observer on SalesOrder save
        $metrics = app(DashboardMetricsService::class);
        $keyBefore = $metrics->getCacheKey($this->tenantA->id, null, 'all_time');

        SalesOrder::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA->id,
            'warehouse_id' => $this->whA->id,
            'customer_id' => $custA->id,
            'salesman_id' => $this->salesmanA->id,
            'so_number' => 'SO-CACHE-001',
            'order_date' => Carbon::today()->toDateString(),
            'channel' => 'GT',
            'status' => 'APPROVED',
            'subtotal' => 100000,
            'tax_amount' => 0,
            'grand_total' => 100000,
        ]);

        $keyAfter = $metrics->getCacheKey($this->tenantA->id, null, 'all_time');
        $this->assertNotSame($keyBefore, $keyAfter);

        // 3. Role-aware sidebar hides Finance, Users, Inventory & Audit from SALESMAN_GT
        $salesDash = $this->actingAs($this->salesmanA)->get('/dashboard')->assertOk();
        $salesDash->assertSee('Pesanan Penjualan');
        $salesDash->assertSee('Data Pelanggan &amp; Kredit', false);
        $salesDash->assertDontSee('Faktur &amp; Tagihan Piutang', false);
        $salesDash->assertDontSee('Pengguna &amp; Hak Akses', false);
        $salesDash->assertDontSee('Jejak Audit (Audit Log)');
        $salesDash->assertDontSee('Gudang &amp; Stok Barang', false);

        // Local compiled CSS is served (zero runtime cdn.tailwindcss.com)
        $this->assertFileExists(public_path('assets/app.css'));
        $this->assertFileExists(public_path('assets/chart.umd.min.js'));
        $salesDash->assertSee('assets/app.css');
        $salesDash->assertDontSee('cdn.tailwindcss.com');
    }

    public function test_stage2_branch_category_custom_role_crud_profile_password_reset_and_onboarding(): void
    {
        // 1. New tenant onboarding checklist appears when setup incomplete
        $dashRes = $this->actingAs($this->ownerA)->get('/dashboard')->assertOk();
        $dashRes->assertSee('Panduan Setup Awal Perusahaan');
        $dashRes->assertSee('0/4 Selesai (0%)');

        // 2. Branch CRUD with index render, auto-code & quota enforcement (max_branches = 2; already has 1)
        $this->actingAs($this->ownerA)->get('/branches')->assertOk()->assertSee('Cabang Alpha HQ');

        $this->actingAs($this->ownerA)->post('/branches', [
            'name' => 'Cabang Bandung',
            'type' => 'BRANCH',
            'address' => 'Jl. Dago 12',
            'city' => 'Bandung',
            'province' => 'Jawa Barat',
        ])->assertRedirect('/branches');

        $this->assertDatabaseHas('branches', [
            'tenant_id' => $this->tenantA->id,
            'name' => 'Cabang Bandung',
        ]);

        // 3rd branch exceeds max_branches=2 quota -> blocked with error flash
        $this->actingAs($this->ownerA)->post('/branches', [
            'name' => 'Cabang Over Quota',
            'type' => 'BRANCH',
            'address' => 'Jl. Over',
            'city' => 'Medan',
            'province' => 'Sumatera Utara',
        ])->assertSessionHas('error');

        // Cross-tenant branch edit/delete blocked (404)
        $this->actingAs($this->ownerA)->delete("/branches/{$this->branchB->id}")->assertStatus(404);

        // 3. Tenant-scoped Category CRUD
        $this->actingAs($this->ownerA)->post('/categories', [
            'name' => 'Kopi Khusus Alpha',
        ])->assertRedirect('/categories');

        $catA = Category::where('tenant_id', $this->tenantA->id)->where('name', 'Kopi Khusus Alpha')->firstOrFail();

        // Tenant B (with its own clean session) cannot see or edit Tenant A's category
        $this->flushSession();
        TenantContext::setTenant($this->tenantB);
        $this->actingAs($this->ownerB)->get('/categories')->assertOk()->assertDontSee('Kopi Khusus Alpha');
        $this->actingAs($this->ownerB)->delete("/categories/{$catA->id}")->assertStatus(404);
        $this->flushSession();

        // 4. Custom Role Create & Delete
        TenantContext::setTenant($this->tenantA);
        $this->actingAs($this->ownerA)->post('/roles', [
            'name' => 'Koordinator Wilayah',
            'description' => 'Memantau penjualan wilayah barat',
        ])->assertRedirect();

        $customRole = Role::where('tenant_id', $this->tenantA->id)->where('name', 'Koordinator Wilayah')->firstOrFail();
        $this->actingAs($this->ownerA)->delete("/roles/{$customRole->id}")->assertRedirect('/roles');
        $this->assertDatabaseMissing('roles', ['id' => $customRole->id]);

        // 5. Self-Service Profile & Password Change
        $this->actingAs($this->ownerA)->put('/profile', [
            'name' => 'Owner Alpha Updated',
            'phone' => '08123456789',
        ])->assertRedirect('/profile');
        $this->assertEquals('Owner Alpha Updated', $this->ownerA->fresh()->name);

        $this->actingAs($this->ownerA)->put('/profile/password', [
            'current_password' => 'WrongPass!',
            'password' => 'NewPass123!',
            'password_confirmation' => 'NewPass123!',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($this->ownerA)->put('/profile/password', [
            'current_password' => 'OldPass123!',
            'password' => 'NewPass123!',
            'password_confirmation' => 'NewPass123!',
        ])->assertRedirect('/profile');
        $this->assertTrue(Hash::check('NewPass123!', $this->ownerA->fresh()->password));

        // 6. Self-Service Forgot & Reset Password flow
        $this->post('/logout');
        $forgotRes = $this->post('/forgot-password', ['email' => $this->ownerA->email]);
        $forgotRes->assertSessionHas('dev_reset_url');
        $resetUrl = session('dev_reset_url');
        $parsedPath = parse_url($resetUrl, PHP_URL_PATH);
        $token = basename($parsedPath);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $this->ownerA->email,
            'password' => 'ResetPass999!',
            'password_confirmation' => 'ResetPass999!',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('ResetPass999!', $this->ownerA->fresh()->password));
    }

    public function test_stage3_scheduler_commands_health_endpoint_and_mobile_bearer_token_api(): void
    {
        // 1. Health endpoint returns 200 healthy
        $this->getJson('/health')
            ->assertOk()
            ->assertJsonPath('status', 'healthy')
            ->assertJsonPath('checks.database', true)
            ->assertJsonPath('checks.cache', true)
            ->assertJsonPath('checks.storage', true);

        // 2. Daily scheduler commands: sync-overdue-invoices & expire-credit-overrides
        $custA = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA->id,
            'code' => 'CUST-MOB-01',
            'name' => 'Toko Mobile Alpha',
            'channel' => 'GT',
            'sub_channel' => 'GROSIR',
            'address' => 'Jl. Mobile 1',
            'city' => 'Jakarta',
            'latitude' => -6.200000,
            'longitude' => 106.816666,
            'credit_limit' => 10000000,
            'current_credit_used' => 0,
            'term_of_payment' => 14,
            'payment_type' => 'CREDIT',
            'is_active' => true,
        ]);

        $custB = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->id,
            'branch_id' => $this->branchB->id,
            'code' => 'CUST-MOB-B',
            'name' => 'Toko Rahasia Beta Mobile',
            'channel' => 'GT',
            'sub_channel' => 'GROSIR',
            'address' => 'Jl. Beta',
            'city' => 'Surabaya',
            'credit_limit' => 10000000,
            'current_credit_used' => 0,
            'term_of_payment' => 14,
            'payment_type' => 'CREDIT',
            'is_active' => true,
        ]);

        $soA = SalesOrder::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA->id,
            'warehouse_id' => $this->whA->id,
            'customer_id' => $custA->id,
            'salesman_id' => $this->salesmanA->id,
            'so_number' => 'SO-SCH-001',
            'order_date' => Carbon::today()->subDays(20)->toDateString(),
            'channel' => 'GT',
            'status' => 'DELIVERED',
            'subtotal' => 500000,
            'tax_amount' => 0,
            'grand_total' => 500000,
        ]);

        $pastDueInv = Invoice::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA->id,
            'sales_order_id' => $soA->id,
            'customer_id' => $custA->id,
            'invoice_number' => 'INV-SCH-PAST',
            'invoice_date' => Carbon::today()->subDays(20)->toDateString(),
            'due_date' => Carbon::today()->subDays(3)->toDateString(),
            'subtotal' => 500000,
            'tax_amount' => 0,
            'grand_total' => 500000,
            'amount_paid' => 0,
            'balance_due' => 500000,
            'status' => 'UNPAID',
        ]);

        $expiredOverride = CustomerCreditLog::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $custA->id,
            'change_type' => 'TEMPORARY_OVERRIDE',
            'previous_limit' => 10000000,
            'new_limit' => 15000000,
            'override_amount' => 5000000,
            'override_expires_at' => Carbon::today()->subDay()->toDateString(),
            'status' => 'APPROVED',
            'reason' => 'Promo minggu lalu',
            'requested_by' => $this->salesmanA->id,
            'approved_by' => $this->ownerA->id,
            'approved_at' => now()->subDays(3),
        ]);

        Artisan::call('app:sync-overdue-invoices');
        Artisan::call('app:expire-credit-overrides');

        $this->assertEquals('OVERDUE', $pastDueInv->fresh()->status);
        $this->assertEquals('EXPIRED', $expiredOverride->fresh()->status);

        // 3. Mobile Bearer Token API: issue -> authenticated tenant-isolated calls -> visit geofence -> revoke
        $tokenRes = $this->postJson('/api/v1/auth/token', [
            'email' => $this->salesmanA->email,
            'password' => 'SalesPass123!',
            'device_name' => 'Android Field Unit',
        ])->assertOk();

        $token = $tokenRes->json('token');
        $this->assertNotEmpty($token);

        // Unauthorized without token
        $this->getJson('/api/v1/mobile/me')->assertStatus(401);

        // Authenticated Mobile API pinned strictly to Tenant A even with X-Tenant-ID spoof
        $authHeaders = [
            'Authorization' => 'Bearer ' . $token,
            'X-Tenant-ID' => $this->tenantB->id,
        ];

        $this->withHeaders($authHeaders)
            ->getJson('/api/v1/mobile/me')
            ->assertOk()
            ->assertJsonPath('tenant.id', $this->tenantA->id);

        $custContent = $this->withHeaders($authHeaders)
            ->getJson('/api/v1/mobile/customers')
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Toko Mobile Alpha', $custContent);
        $this->assertStringNotContainsString('Toko Rahasia Beta Mobile', $custContent);

        // Unplanned visit > 50m rejected (422); within 50m accepted (201)
        $this->withHeaders($authHeaders)
            ->postJson('/api/v1/mobile/visits', [
                'customer_id' => $custA->id,
                'status' => 'VISITED',
                'is_unplanned' => true,
                'latitude_in' => -6.210000,
                'longitude_in' => 106.816666,
            ])->assertStatus(422);

        $this->withHeaders($authHeaders)
            ->postJson('/api/v1/mobile/visits', [
                'customer_id' => $custA->id,
                'status' => 'VISITED',
                'is_unplanned' => true,
                'has_order' => true,
                'latitude_in' => -6.200010,
                'longitude_in' => 106.816670,
            ])->assertStatus(201)
            ->assertJsonPath('is_in_radius', true);

        // Logout revokes token -> subsequent request fails with 401
        $this->withHeaders($authHeaders)->postJson('/api/v1/auth/logout')->assertOk();
        $this->withHeaders($authHeaders)->getJson('/api/v1/mobile/me')->assertStatus(401);
    }
}
