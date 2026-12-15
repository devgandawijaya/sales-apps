<?php

namespace Tests\Feature;

use App\Domain\Customer\Models\Customer;
use App\Domain\Organization\Models\Branch;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Sales\Models\Invoice;
use App\Domain\Sales\Models\Payment;
use App\Domain\Sales\Models\SalesOrder;
use App\Domain\Security\Models\AuditLog;
use App\Domain\Security\Models\Role;
use App\Domain\Security\Services\AuditLoggerService;
use App\Domain\Tenant\Models\Tenant;
use App\Domain\Tenant\TenantContext;
use App\Http\Controllers\LandingSettingController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class FinanceSecurityAndPublicHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected Branch $branch;
    protected Warehouse $warehouse;
    protected User $superAdmin;
    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'id' => (string) Str::uuid(),
            'code' => 'TEN-FIN',
            'name' => 'PT Keuangan Aman Sentosa',
            'subdomain' => 'keuangan-aman',
            'status' => 'active',
            'plan_tier' => 'enterprise',
        ]);

        TenantContext::setTenant($this->tenant);

        $this->branch = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'BR-FIN',
            'name' => 'Cabang Utama',
            'type' => 'HEAD_OFFICE',
            'address' => 'Jl. Jenderal Sudirman 88',
            'city' => 'Jakarta Pusat',
            'province' => 'DKI Jakarta',
            'is_active' => true,
        ]);

        $this->warehouse = Warehouse::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'code' => 'WH-FIN',
            'name' => 'Gudang Utama',
            'type' => 'BRANCH_MAIN',
            'is_active' => true,
        ]);

        $this->superAdmin = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'role_title' => 'SUPERADMIN',
            'name' => 'Super Admin Test',
            'email' => 'sa.fin@aman.co.id',
            'password' => bcrypt('password123'),
            'is_active' => true,
            'status' => 'active',
        ]);

        $this->customer = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'code' => 'CUST-FIN-01',
            'name' => 'Toko Rezeki Lancar',
            'channel' => 'GT',
            'sub_channel' => 'GROSIR',
            'address' => 'Jl. Mangga Dua 12',
            'city' => 'Jakarta Utara',
            'credit_limit' => 50000000,
            'current_credit_used' => 1110000,
            'term_of_payment' => 14,
            'payment_type' => 'CREDIT',
            'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        TenantContext::clear();
        parent::tearDown();
    }

    public function test_finance_index_renders_200_with_pending_giro_and_void_invoice_restores_credit(): void
    {
        $so = SalesOrder::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'warehouse_id' => $this->warehouse->id,
            'customer_id' => $this->customer->id,
            'salesman_id' => $this->superAdmin->id,
            'so_number' => 'SO-FIN-01',
            'order_date' => now()->toDateString(),
            'channel' => 'GT',
            'order_type' => 'TAKING_ORDER',
            'status' => 'APPROVED',
            'subtotal' => 1000000,
            'discount_on_invoice' => 0,
            'tax_amount' => 110000,
            'grand_total' => 1110000,
        ]);

        $invoice = Invoice::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'sales_order_id' => $so->id,
            'customer_id' => $this->customer->id,
            'invoice_number' => 'INV-FIN-01',
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(14)->toDateString(),
            'subtotal' => 1000000,
            'discount_amount' => 0,
            'tax_amount' => 110000,
            'grand_total' => 1110000,
            'paid_amount' => 0,
            'balance_due' => 1110000,
            'status' => 'UNPAID',
        ]);

        // Create a PENDING Giro (previously triggered ArgumentCountError 500 on /finance!)
        Payment::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'customer_id' => $this->customer->id,
            'payment_number' => 'PAY-GIRO-01',
            'payment_date' => now()->toDateString(),
            'payment_method' => 'GIRO',
            'amount' => 500000,
            'bank_name' => 'Bank Mandiri',
            'reference_no_giro' => 'BG-555111',
            'giro_due_date' => now()->addDays(7)->toDateString(),
            'giro_status' => 'PENDING',
            'created_by' => $this->superAdmin->id,
        ]);

        // Verify /finance renders cleanly with HTTP 200 (zero 500!)
        $this->actingAs($this->superAdmin)
            ->get(route('finance.index'))
            ->assertStatus(200)
            ->assertSee('Cairkan Giro');

        // Verify voiding an unpaid invoice sets status=VOID and restores customer credit
        $this->actingAs($this->superAdmin)
            ->post(route('finance.invoices.void', $invoice->id), [
                'void_reason' => 'Kesalahan input alamat pajak pelanggan',
            ])
            ->assertRedirect(route('finance.invoices.show', $invoice->id));

        $invoice->refresh();
        $this->customer->refresh();
        $this->assertEquals('VOID', $invoice->status);
        $this->assertEquals(0.0, (float) $invoice->balance_due);
        $this->assertEquals(0.0, (float) $this->customer->current_credit_used);
    }

    public function test_tenant_profile_update_and_user_edit_and_deactivation_revoke_token(): void
    {
        $this->actingAs($this->superAdmin)
            ->put(route('tenant.settings.update'), [
                'name' => 'PT Keuangan Aman Sentosa Tbk',
                'custom_domain' => 'erp.keuanganaman.co.id',
            ])
            ->assertRedirect(route('tenant.settings'));

        $this->assertDatabaseHas('tenants', [
            'id' => $this->tenant->id,
            'name' => 'PT Keuangan Aman Sentosa Tbk',
            'custom_domain' => 'erp.keuanganaman.co.id',
        ]);

        $role = Role::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Sales Admin',
            'slug' => 'sales-admin',
            'is_system' => false,
        ]);

        $staff = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'role_title' => 'SALESMAN_GT',
            'name' => 'Staff Lama',
            'email' => 'staff.lama@aman.co.id',
            'password' => bcrypt('password123'),
            'remember_token' => 'OLDTOKEN123',
            'is_active' => true,
            'status' => 'active',
        ]);

        $this->actingAs($this->superAdmin)
            ->put(route('users.update', $staff->id), [
                'name' => 'Staff Diperbarui',
                'email' => 'staff.baru@aman.co.id',
                'branch_id' => $this->branch->id,
                'channel_assignment' => 'MT',
                'role_id' => $role->id,
            ])
            ->assertRedirect();

        $staff->refresh();
        $this->assertEquals('Staff Diperbarui', $staff->name);
        $this->assertEquals('SALES_ADMIN', $staff->role_title);

        $this->actingAs($this->superAdmin)->post(route('users.toggle-status', $staff->id));
        $staff->refresh();
        $this->assertFalse($staff->is_active);
        $this->assertNotEquals('OLDTOKEN123', $staff->remember_token);
    }

    public function test_audit_log_is_immutable_and_redacts_sensitive_credentials(): void
    {
        $entry = AuditLoggerService::log(
            action: 'USER_SECURITY_TEST',
            entityType: 'User',
            entityId: (string) $this->superAdmin->id,
            newValues: [
                'email' => 'sa.fin@aman.co.id',
                'password' => 'SuperSecret123!',
                'mfa_secret' => 'TOTP-SECRET-XYZ',
                'nested' => ['api_token' => 'tok_live_999'],
            ]
        );

        $this->assertNotNull($entry);
        $this->assertEquals('[REDACTED]', $entry->new_values['password']);
        $this->assertEquals('[REDACTED]', $entry->new_values['mfa_secret']);
        $this->assertEquals('[REDACTED]', $entry->new_values['nested']['api_token']);
        $this->assertEquals('sa.fin@aman.co.id', $entry->new_values['email']);

        $this->expectException(RuntimeException::class);
        $entry->update(['action' => 'TAMPERED']);
    }

    public function test_landing_settings_blocks_xss_url_and_invalidates_public_cache(): void
    {
        // Reject javascript: XSS protocol
        $badResp = $this->actingAs($this->superAdmin)->post(route('landing-settings.slides.store'), [
            'title' => 'XSS Attempt',
            'image_url' => 'javascript:alert(1)',
        ]);
        $badResp->assertSessionHasErrors('image_url');

        // Prime public cache, then update content and confirm cache invalidated
        Cache::put(LandingSettingController::CACHE_KEY_SETTINGS, ['hero_title' => 'Stale Title'], 600);

        $this->actingAs($this->superAdmin)->post(route('landing-settings.content.update'), [
            'hero_title' => 'Judul Baru Terpublikasi',
            'hero_description' => 'Deskripsi baru halaman beranda publik.',
        ])->assertRedirect(route('landing-settings.index'));

        $this->assertFalse(Cache::has(LandingSettingController::CACHE_KEY_SETTINGS));

        $this->get('/')->assertStatus(200)->assertSee('Judul Baru Terpublikasi');
    }
}
