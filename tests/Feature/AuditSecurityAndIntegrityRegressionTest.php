<?php

namespace Tests\Feature;

use App\Domain\Customer\Models\Customer;
use App\Domain\Inventory\Models\Stock;
use App\Domain\Organization\Models\Branch;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductUnit;
use App\Domain\Sales\Models\DeliveryOrder;
use App\Domain\Sales\Models\Invoice;
use App\Domain\Sales\Models\SalesOrder;
use App\Domain\Sales\Models\SalesOrderItem;
use App\Domain\Sales\Models\SalesQuotation;
use App\Domain\Sales\Services\CreateDeliveryOrderService;
use App\Domain\Sales\Services\GenerateInvoiceService;
use App\Domain\Sales\Services\ProcessSalesReturnService;
use App\Domain\Sales\Services\RecordPaymentService;
use App\Domain\Tenant\Models\Tenant;
use App\Domain\Tenant\TenantContext;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

class AuditSecurityAndIntegrityRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenantA;
    protected Tenant $tenantB;
    protected Branch $branchA1;
    protected Branch $branchA2;
    protected Branch $branchB1;
    protected Warehouse $whA1;
    protected Warehouse $whA2;
    protected User $salesUserA;
    protected User $ownerUserA;
    protected User $ownerUserB;
    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = Tenant::create([
            'id' => (string) Str::uuid(),
            'code' => 'TEN-SEC-A',
            'name' => 'PT Alpha Distribusi',
            'subdomain' => 'alpha-dist',
            'status' => 'active',
            'plan_tier' => 'enterprise',
            'max_users' => 20,
            'max_branches' => 5,
            'max_warehouses' => 5,
        ]);

        $this->tenantB = Tenant::create([
            'id' => (string) Str::uuid(),
            'code' => 'TEN-SEC-B',
            'name' => 'PT Beta Distribusi',
            'subdomain' => 'beta-dist',
            'status' => 'active',
            'plan_tier' => 'enterprise',
            'max_users' => 20,
            'max_branches' => 5,
            'max_warehouses' => 5,
        ]);

        $this->branchA1 = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'code' => 'BR-A1',
            'name' => 'Cabang Alpha Jakarta',
            'type' => 'HEAD_OFFICE',
            'address' => 'Jl. Alpha 1',
            'city' => 'Jakarta',
            'province' => 'DKI Jakarta',
            'is_active' => true,
        ]);

        $this->branchA2 = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'code' => 'BR-A2',
            'name' => 'Cabang Alpha Surabaya',
            'type' => 'BRANCH',
            'address' => 'Jl. Alpha 2',
            'city' => 'Surabaya',
            'province' => 'Jawa Timur',
            'is_active' => true,
        ]);

        $this->branchB1 = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->id,
            'code' => 'BR-B1',
            'name' => 'Cabang Beta Bandung',
            'type' => 'HEAD_OFFICE',
            'address' => 'Jl. Beta 1',
            'city' => 'Bandung',
            'province' => 'Jawa Barat',
            'is_active' => true,
        ]);

        $this->whA1 = Warehouse::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA1->id,
            'code' => 'WH-A1',
            'name' => 'Gudang Alpha 1',
            'type' => 'CENTRAL_DC',
            'is_active' => true,
        ]);

        $this->whA2 = Warehouse::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA2->id,
            'code' => 'WH-A2',
            'name' => 'Gudang Alpha 2',
            'type' => 'BRANCH_MAIN',
            'is_active' => true,
        ]);

        $this->salesUserA = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA1->id,
            'name' => 'Sales Alpha',
            'email' => 'sales@alpha.co.id',
            'password' => bcrypt('Password123!'),
            'role_title' => 'SALESMAN_GT',
            'is_active' => true,
        ]);

        $this->ownerUserA = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA1->id,
            'name' => 'Owner Alpha',
            'email' => 'owner@alpha.co.id',
            'password' => bcrypt('Password123!'),
            'role_title' => 'COMPANY_OWNER',
            'is_active' => true,
        ]);

        $this->ownerUserB = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->id,
            'branch_id' => $this->branchB1->id,
            'name' => 'Owner Beta',
            'email' => 'owner@beta.co.id',
            'password' => bcrypt('Password123!'),
            'role_title' => 'COMPANY_OWNER',
            'is_active' => true,
        ]);

        $this->superAdmin = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA1->id,
            'name' => 'Super Platform Admin',
            'email' => 'super@platform.co.id',
            'password' => bcrypt('Password123!'),
            'role_title' => 'SUPERADMIN',
            'is_active' => true,
        ]);
    }

    public function test_non_superadmin_is_blocked_from_superadmin_and_landing_routes(): void
    {
        $this->actingAs($this->salesUserA)->get('/superadmin/dashboard')->assertStatus(403);
        $this->actingAs($this->ownerUserA)->get('/superadmin/tenants')->assertStatus(403);
        $this->actingAs($this->ownerUserA)->post("/superadmin/tenants/{$this->tenantB->id}/toggle-status", [
            'status' => 'suspended',
        ])->assertStatus(403);
        $this->actingAs($this->ownerUserA)->get('/landing-settings')->assertStatus(403);

        // Salesman cannot approve orders or access users admin
        $this->actingAs($this->salesUserA)->get('/sales-approvals')->assertStatus(403);
        $this->actingAs($this->salesUserA)->get('/users')->assertStatus(403);

        // SuperAdmin can still access
        $this->actingAs($this->superAdmin)->get('/superadmin/dashboard')->assertStatus(200);
    }

    public function test_regular_user_cannot_escalate_to_superadmin_via_user_creation(): void
    {
        $response = $this->actingAs($this->ownerUserA)->post('/users', [
            'name' => 'Fake Super',
            'email' => 'fake.super@alpha.co.id',
            'password' => 'SecretPass2026!',
            'branch_id' => $this->branchA1->id,
            'role_title' => 'SUPERADMIN',
            'channel_assignment' => 'ALL',
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('users', ['email' => 'fake.super@alpha.co.id']);
    }

    public function test_authenticated_tenant_user_cannot_hijack_other_tenant_via_header_or_api(): void
    {
        Customer::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA1->id,
            'code' => 'CUST-ALPHA-1',
            'name' => 'Toko Rahasia Alpha',
            'channel' => 'GT',
            'sub_channel' => 'WARUNG',
            'address' => 'Jl. Alpha',
            'city' => 'Jakarta',
            'credit_limit' => 5000000,
        ]);

        Customer::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->id,
            'branch_id' => $this->branchB1->id,
            'code' => 'CUST-BETA-1',
            'name' => 'Toko Rahasia Beta',
            'channel' => 'GT',
            'sub_channel' => 'WARUNG',
            'address' => 'Jl. Beta',
            'city' => 'Bandung',
            'credit_limit' => 5000000,
        ]);

        // Attempt to hijack Tenant B using X-Tenant-ID header while logged in as Owner A
        $res = $this->actingAs($this->ownerUserA)
            ->withHeaders(['X-Tenant-ID' => $this->tenantB->id])
            ->getJson('/api/customers');

        $res->assertStatus(200);
        $res->assertSee('Toko Rahasia Alpha');
        $res->assertDontSee('Toko Rahasia Beta');
    }

    public function test_second_tenant_user_can_login_and_inactive_user_is_blocked(): void
    {
        // Tenant B user can log in from root domain even though Tenant A is first in DB
        $res = $this->post('/login', [
            'email' => 'owner@beta.co.id',
            'password' => 'Password123!',
        ]);
        $res->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->ownerUserB);

        // Inactive user is rejected
        $this->post('/logout');
        $this->ownerUserB->update(['is_active' => false]);

        $resInactive = $this->post('/login', [
            'email' => 'owner@beta.co.id',
            'password' => 'Password123!',
        ]);
        $resInactive->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_multi_branch_document_numbers_do_not_collide_and_eloquent_relations_work(): void
    {
        TenantContext::setTenant($this->tenantA);

        $catId = DB::table('categories')->insertGetId([
            'code' => 'CAT-MB',
            'slug' => 'cat-mb',
            'name' => 'Kategori Multi Cabang',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $product = Product::create([
            'category_id' => $catId,
            'sku' => 'SKU-MB-01',
            'name' => 'Produk Multi Cabang',
            'base_uom' => 'PCS',
            'cost_price' => 5000,
            'is_active' => true,
        ]);

        $unit = ProductUnit::create([
            'product_id' => $product->id,
            'unit_name' => 'PCS',
            'conversion_factor' => 1,
            'is_base_unit' => true,
        ]);

        foreach ([$this->whA1, $this->whA2] as $wh) {
            Stock::create([
                'warehouse_id' => $wh->id,
                'product_id' => $product->id,
                'batch_number' => 'LOT-MB-1',
                'expiry_date' => Carbon::now()->addMonths(6)->toDateString(),
                'qty_on_hand' => 100,
                'qty_reserved' => 10,
            ]);
        }

        $customer = Customer::create([
            'branch_id' => $this->branchA1->id,
            'code' => 'CUST-MB-1',
            'name' => 'Pelanggan Multi Cabang',
            'channel' => 'GT',
            'sub_channel' => 'GROSIR',
            'address' => 'Jl. Test',
            'city' => 'Jakarta',
            'credit_limit' => 50000000,
            'current_credit_used' => 2000000,
            'term_of_payment' => 14,
            'payment_type' => 'CREDIT',
            'is_active' => true,
        ]);

        $doService = app(CreateDeliveryOrderService::class);
        $invService = app(GenerateInvoiceService::class);
        $payService = app(RecordPaymentService::class);
        $retService = app(ProcessSalesReturnService::class);

        $dos = [];
        $invoices = [];

        foreach ([[$this->branchA1, $this->whA1, 'SO-B1-001'], [$this->branchA2, $this->whA2, 'SO-B2-001']] as [$br, $wh, $soNum]) {
            $so = SalesOrder::create([
                'branch_id' => $br->id,
                'customer_id' => $customer->id,
                'salesman_id' => $this->salesUserA->id,
                'warehouse_id' => $wh->id,
                'so_number' => $soNum,
                'order_date' => now()->toDateString(),
                'channel' => 'GT',
                'status' => 'APPROVED',
                'subtotal' => 100000,
                'tax_amount' => 11000,
                'grand_total' => 111000,
            ]);

            SalesOrderItem::create([
                'sales_order_id' => $so->id,
                'product_id' => $product->id,
                'product_unit_id' => $unit->id,
                'conversion_factor' => 1,
                'qty_ordered' => 10,
                'qty_in_base_uom' => 10,
                'qty_delivered_base_uom' => 0,
                'unit_price' => 10000,
                'gross_amount' => 100000,
                'net_amount' => 100000,
            ]);

            $do = $doService->execute($so->id, 'Supir', 'B 1234 XY', 'DIRECT_STORE', null, $this->ownerUserA->id);
            $inv = $invService->execute($do->id);
            $pay = $payService->execute($br->id, $customer->id, 50000, 'BANK_TRANSFER', 'BCA', 'REF-' . $br->id, null, null, $this->ownerUserA->id, [$inv->id]);
            $ret = $retService->createReturn($br->id, $customer->id, $wh->id, 'GOOD_STOCK', [[
                'product_id' => $product->id,
                'product_unit_id' => $unit->id,
                'batch_number' => 'LOT-MB-1',
                'qty' => 1,
                'unit_price' => 10000,
                'reason' => 'Test retur',
            ]], $inv->id, null, $this->ownerUserA->id);

            $retService->approveReturn($ret->id, $this->ownerUserA->id);

            $dos[] = $do;
            $invoices[] = $inv->fresh();
        }

        // Branch 1 & Branch 2 generated distinct numbers without colliding
        $this->assertNotEquals($dos[0]->do_number, $dos[1]->do_number);
        $this->assertNotEquals($invoices[0]->invoice_number, $invoices[1]->invoice_number);

        // Sales return reduced the linked invoice balance_due (111,000 - 50,000 paid - 10,000 return = 51,000)
        $this->assertEquals(51000.0, (float) $invoices[0]->balance_due);

        // Fixed Eloquent relations execute cleanly without SQL column errors
        $this->assertCount(2, $customer->deliveryOrders()->get());
        $this->assertCount(1, $dos[0]->salesOrder->returns()->get());
    }

    public function test_pending_giro_does_not_mark_invoice_paid_until_cleared_and_overpayment_is_blocked(): void
    {
        TenantContext::setTenant($this->tenantA);

        $customer = Customer::create([
            'branch_id' => $this->branchA1->id,
            'code' => 'CUST-GIRO-1',
            'name' => 'Toko Giro Test',
            'channel' => 'GT',
            'sub_channel' => 'GROSIR',
            'address' => 'Jl. Giro',
            'city' => 'Jakarta',
            'credit_limit' => 5000000,
            'current_credit_used' => 1000000,
            'term_of_payment' => 14,
            'payment_type' => 'CREDIT',
            'is_active' => true,
        ]);

        $so = SalesOrder::create([
            'branch_id' => $this->branchA1->id,
            'customer_id' => $customer->id,
            'salesman_id' => $this->salesUserA->id,
            'warehouse_id' => $this->whA1->id,
            'so_number' => 'SO-GIRO-001',
            'order_date' => now()->toDateString(),
            'channel' => 'GT',
            'status' => 'DELIVERED',
            'grand_total' => 1000000,
        ]);

        $inv = Invoice::create([
            'branch_id' => $this->branchA1->id,
            'customer_id' => $customer->id,
            'sales_order_id' => $so->id,
            'invoice_number' => 'INV-GIRO-001',
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(14)->toDateString(),
            'status' => 'UNPAID',
            'subtotal' => 900900,
            'tax_amount' => 99100,
            'grand_total' => 1000000,
            'paid_amount' => 0,
            'balance_due' => 1000000,
        ]);

        $payService = app(RecordPaymentService::class);

        // Overpayment must be rejected
        try {
            $payService->execute($this->branchA1->id, $customer->id, 1500000, 'BANK_TRANSFER');
            $this->fail('Expected InvalidArgumentException on overpayment.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('melebihi total sisa tagihan', $e->getMessage());
        }

        // Pending GIRO must NOT settle invoice or restore credit yet
        $giro = $payService->execute($this->branchA1->id, $customer->id, 1000000, 'GIRO', 'BCA', 'BG-001', now()->addDays(7)->toDateString());
        $this->assertEquals('PENDING', $giro->giro_status);
        $this->assertEquals('UNPAID', $inv->fresh()->status);
        $this->assertEquals(1000000.0, (float) $customer->fresh()->current_credit_used);

        // Clearing GIRO settles invoice and restores credit
        $payService->clearGiro($giro->id);
        $this->assertEquals('CLEARED', $giro->fresh()->giro_status);
        $this->assertEquals('PAID', $inv->fresh()->status);
        $this->assertEquals(0.0, (float) $inv->fresh()->balance_due);
        $this->assertEquals(0.0, (float) $customer->fresh()->current_credit_used);
    }

    public function test_not_found_model_returns_human_indonesian_error_without_internal_class_paths(): void
    {
        // JSON request
        $jsonRes = $this->actingAs($this->ownerUserA)->getJson('/customers/999999');
        $jsonRes->assertStatus(404);
        $this->assertStringNotContainsString('App\\Domain', $jsonRes->getContent());
        $this->assertStringContainsString('Data pelanggan tidak ditemukan', $jsonRes->getContent());

        // Web request renders custom Indonesian 404 page (not English "NOT FOUND")
        $webRes = $this->actingAs($this->ownerUserA)->get('/customers/999999');
        $webRes->assertStatus(404);
        $webRes->assertSee('Data pelanggan tidak ditemukan');
        $webRes->assertDontSee('App\\Domain');
    }

    public function test_expired_quotation_is_not_convertible(): void
    {
        TenantContext::setTenant($this->tenantA);

        $customer = Customer::create([
            'branch_id' => $this->branchA1->id,
            'code' => 'CUST-EXP-1',
            'name' => 'Toko Expired Quote',
            'channel' => 'GT',
            'sub_channel' => 'WARUNG',
            'address' => 'Jl. Exp',
            'city' => 'Jakarta',
            'credit_limit' => 5000000,
        ]);

        $quote = SalesQuotation::create([
            'branch_id' => $this->branchA1->id,
            'customer_id' => $customer->id,
            'salesman_id' => $this->salesUserA->id,
            'quotation_number' => 'QUO-EXP-001',
            'quotation_date' => now()->subDays(20)->toDateString(),
            'expiry_date' => now()->subDays(1)->toDateString(),
            'channel' => 'GT',
            'status' => 'SENT',
            'subtotal' => 100000,
            'discount_amount' => 0,
            'tax_amount' => 11000,
            'grand_total' => 111000,
        ]);

        $this->assertTrue($quote->isExpired());
        $this->assertFalse($quote->isConvertible());
    }
}
