<?php

namespace Tests\Feature;

use App\Domain\Customer\Models\Customer;
use App\Domain\Customer\Models\CustomerCreditLog;
use App\Domain\Dashboard\Services\DashboardMetricsService;
use App\Domain\Inventory\Models\Stock;
use App\Domain\Inventory\Models\StockTransfer;
use App\Domain\Inventory\Models\WarehouseProduct;
use App\Domain\Organization\Models\Branch;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Product\Models\Product;
use App\Domain\Sales\Models\Invoice;
use App\Domain\Sales\Models\Payment;
use App\Domain\Sales\Models\SalesOrder;
use App\Domain\Tenant\Models\Tenant;
use App\Domain\Tenant\TenantContext;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardMetricsAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenantA;
    protected Tenant $tenantB;
    protected Branch $branchA1;
    protected Branch $branchA2;
    protected Branch $branchB1;
    protected Warehouse $whA1;
    protected Warehouse $whA1Bad;
    protected Warehouse $whA2;
    protected User $ownerA;
    protected User $salesmanA;
    protected User $ownerB;
    protected Product $productA;
    protected Customer $customerA1;
    protected Customer $customerA2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = Tenant::create([
            'id' => (string) Str::uuid(),
            'code' => 'TEN-DASH-A',
            'name' => 'PT Nusantara Distribusi',
            'subdomain' => 'nusantara-dash',
            'status' => 'active',
            'plan_tier' => 'enterprise',
            'max_users' => 50,
            'max_branches' => 10,
            'max_warehouses' => 10,
        ]);

        $this->tenantB = Tenant::create([
            'id' => (string) Str::uuid(),
            'code' => 'TEN-DASH-B',
            'name' => 'PT Samudra Logistik',
            'subdomain' => 'samudra-dash',
            'status' => 'active',
            'plan_tier' => 'enterprise',
            'max_users' => 50,
            'max_branches' => 10,
            'max_warehouses' => 10,
        ]);

        TenantContext::setTenant($this->tenantA);

        $this->branchA1 = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'code' => 'BR-JKT',
            'name' => 'Cabang Jakarta',
            'type' => 'HEAD_OFFICE',
            'address' => 'Jl. Sudirman No. 1',
            'city' => 'Jakarta',
            'province' => 'DKI Jakarta',
            'is_active' => true,
        ]);

        $this->branchA2 = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'code' => 'BR-SBY',
            'name' => 'Cabang Surabaya',
            'type' => 'BRANCH',
            'address' => 'Jl. Basuki Rahmat No. 5',
            'city' => 'Surabaya',
            'province' => 'Jawa Timur',
            'is_active' => true,
        ]);

        $this->branchB1 = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->id,
            'code' => 'BR-BDG',
            'name' => 'Cabang Bandung',
            'type' => 'HEAD_OFFICE',
            'address' => 'Jl. Asia Afrika No. 8',
            'city' => 'Bandung',
            'province' => 'Jawa Barat',
            'is_active' => true,
        ]);

        $this->whA1 = Warehouse::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA1->id,
            'code' => 'WH-JKT-01',
            'name' => 'Gudang Utama Jakarta',
            'type' => 'CENTRAL_DC',
            'is_active' => true,
        ]);

        $this->whA1Bad = Warehouse::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA1->id,
            'code' => 'WH-JKT-BS',
            'name' => 'Gudang Karantina Jakarta',
            'type' => 'BAD_STOCK',
            'is_active' => true,
        ]);

        $this->whA2 = Warehouse::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA2->id,
            'code' => 'WH-SBY-01',
            'name' => 'Gudang Cabang Surabaya',
            'type' => 'BRANCH_MAIN',
            'is_active' => true,
        ]);

        $this->ownerA = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA1->id,
            'name' => 'Owner Nusantara',
            'email' => 'owner@nusantara.co.id',
            'password' => bcrypt('Password123!'),
            'role_title' => 'COMPANY_OWNER',
            'is_active' => true,
        ]);

        $this->salesmanA = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA1->id,
            'name' => 'Salesman Lapangan',
            'email' => 'sales@nusantara.co.id',
            'password' => bcrypt('Password123!'),
            'role_title' => 'SALESMAN_GT',
            'is_active' => true,
        ]);

        $this->ownerB = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->id,
            'branch_id' => $this->branchB1->id,
            'name' => 'Owner Samudra',
            'email' => 'owner@samudra.co.id',
            'password' => bcrypt('Password123!'),
            'role_title' => 'COMPANY_OWNER',
            'is_active' => true,
        ]);

        $catId = DB::table('categories')->insertGetId([
            'code' => 'CAT-FOOD',
            'slug' => 'makanan-ringan',
            'name' => 'Makanan Ringan',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->productA = Product::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'category_id' => $catId,
            'sku' => 'SKU-DASH-001',
            'name' => 'Biskuit Kelapa 200g',
            'base_uom' => 'PCS',
            'cogs_standard' => 5000,
            'tax_type' => 'TAXABLE_11',
            'is_active' => true,
        ]);

        $this->customerA1 = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA1->id,
            'code' => 'CUST-JKT-01',
            'name' => 'Toko Berkah Jakarta',
            'channel' => 'GT',
            'sub_channel' => 'GROSIR',
            'address' => 'Jl. Pasar Baru 10',
            'city' => 'Jakarta',
            'credit_limit' => 50000000,
            'current_credit_used' => 0,
            'term_of_payment' => 14,
            'payment_type' => 'CREDIT',
            'is_active' => true,
        ]);

        $this->customerA2 = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA2->id,
            'code' => 'CUST-SBY-01',
            'name' => 'Supermarket Makmur Surabaya',
            'channel' => 'MT',
            'sub_channel' => 'SUPERMARKET',
            'address' => 'Jl. Tunjungan 22',
            'city' => 'Surabaya',
            'credit_limit' => 100000000,
            'current_credit_used' => 0,
            'term_of_payment' => 30,
            'payment_type' => 'CREDIT',
            'is_active' => true,
        ]);
    }

    public function test_dashboard_and_api_share_exact_kpi_definitions_and_separate_verified_vs_pipeline(): void
    {
        $today = Carbon::today()->toDateString();

        // 1. APPROVED GT -> counts in active & verified_omset
        SalesOrder::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA1->id,
            'warehouse_id' => $this->whA1->id,
            'customer_id' => $this->customerA1->id,
            'salesman_id' => $this->salesmanA->id,
            'so_number' => 'SO-DASH-001',
            'order_date' => $today,
            'channel' => 'GT',
            'status' => 'APPROVED',
            'subtotal' => 1000000,
            'tax_amount' => 110000,
            'grand_total' => 1110000,
        ]);

        // 2. COMPLETED MT -> counts in active & verified_omset
        SalesOrder::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA2->id,
            'warehouse_id' => $this->whA2->id,
            'customer_id' => $this->customerA2->id,
            'salesman_id' => $this->salesmanA->id,
            'so_number' => 'SO-DASH-002',
            'order_date' => $today,
            'channel' => 'MT',
            'status' => 'COMPLETED',
            'subtotal' => 2000000,
            'tax_amount' => 220000,
            'grand_total' => 2220000,
        ]);

        // 3. PENDING_APPROVAL -> counts in active & pipeline_pending_omset, NOT verified_omset
        SalesOrder::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA1->id,
            'warehouse_id' => $this->whA1->id,
            'customer_id' => $this->customerA1->id,
            'salesman_id' => $this->salesmanA->id,
            'so_number' => 'SO-DASH-003',
            'order_date' => $today,
            'channel' => 'GT',
            'status' => 'PENDING_APPROVAL',
            'subtotal' => 500000,
            'tax_amount' => 55000,
            'grand_total' => 555000,
        ]);

        // 4. REJECTED & CANCELLED -> completely excluded from active SO & verified omset
        SalesOrder::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA1->id,
            'warehouse_id' => $this->whA1->id,
            'customer_id' => $this->customerA1->id,
            'salesman_id' => $this->salesmanA->id,
            'so_number' => 'SO-DASH-004',
            'order_date' => $today,
            'channel' => 'GT',
            'status' => 'REJECTED',
            'subtotal' => 9000000,
            'tax_amount' => 990000,
            'grand_total' => 9990000,
        ]);

        SalesOrder::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA1->id,
            'warehouse_id' => $this->whA1->id,
            'customer_id' => $this->customerA1->id,
            'salesman_id' => $this->salesmanA->id,
            'so_number' => 'SO-DASH-005',
            'order_date' => $today,
            'channel' => 'MT',
            'status' => 'CANCELLED',
            'subtotal' => 8000000,
            'tax_amount' => 880000,
            'grand_total' => 8880000,
        ]);

        // Hit Web Dashboard & API Dashboard
        $webResponse = $this->actingAs($this->ownerA)->get('/dashboard');
        $webResponse->assertStatus(200);
        $webResponse->assertSee('Bruto + Pajak (PPN/Non-PPN)');
        $webResponse->assertSee('Ritel Modern / Minimarket &amp; Supermarket', false);
        $webResponse->assertDontSee('Bruto + PPN 11%');
        $webResponse->assertDontSee('Super Indo');

        $apiResponse = $this->actingAs($this->ownerA)->getJson('/api/dashboard');
        $apiResponse->assertStatus(200);

        $json = $apiResponse->json();
        $this->assertEquals(3, $json['kpi_summary']['total_sales_orders']);
        $this->assertEquals(2, $json['kpi_summary']['verified_sales_orders']);
        $this->assertEquals(3330000.0, (float) $json['kpi_summary']['verified_omset']);
        $this->assertEquals(3330000.0, (float) $json['kpi_summary']['total_omset']);
        $this->assertEquals(1, $json['kpi_summary']['pipeline_pending_count']);
        $this->assertEquals(555000.0, (float) $json['kpi_summary']['pipeline_pending_omset']);
        $this->assertEquals(1110000.0, (float) $json['kpi_summary']['channel_breakdown']['general_trade']['omset']);
        $this->assertEquals(2220000.0, (float) $json['kpi_summary']['channel_breakdown']['modern_trade']['omset']);

        // Exact parity between view data and API response
        $webKpi = $webResponse->viewData('kpi');
        $this->assertEquals($json['kpi_summary'], $webKpi);
        $this->assertEquals($json['ar_aging_schedule'], $webResponse->viewData('aging'));
        $this->assertEquals($json['operational_alerts'], $webResponse->viewData('alerts'));
    }

    public function test_branch_and_period_filters_synchronize_kpi_and_sql_ar_aging(): void
    {
        $today = Carbon::today();
        $oldDate = $today->copy()->subDays(75);

        // Current month order on Branch A1
        $so1 = SalesOrder::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA1->id,
            'warehouse_id' => $this->whA1->id,
            'customer_id' => $this->customerA1->id,
            'salesman_id' => $this->salesmanA->id,
            'so_number' => 'SO-FILT-001',
            'order_date' => $today->toDateString(),
            'channel' => 'GT',
            'status' => 'APPROVED',
            'subtotal' => 1000000,
            'tax_amount' => 0,
            'grand_total' => 1000000,
        ]);

        // Historical order (75 days ago) on Branch A2
        $so2 = SalesOrder::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA2->id,
            'warehouse_id' => $this->whA2->id,
            'customer_id' => $this->customerA2->id,
            'salesman_id' => $this->salesmanA->id,
            'so_number' => 'SO-FILT-002',
            'order_date' => $oldDate->toDateString(),
            'channel' => 'MT',
            'status' => 'DELIVERED',
            'subtotal' => 4000000,
            'tax_amount' => 0,
            'grand_total' => 4000000,
        ]);

        // 4 Invoices across all 4 AR Aging buckets
        Invoice::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA1->id,
            'sales_order_id' => $so1->id,
            'customer_id' => $this->customerA1->id,
            'invoice_number' => 'INV-AG-01',
            'invoice_date' => $today->toDateString(),
            'due_date' => $today->copy()->addDays(10)->toDateString(), // 0-30
            'subtotal' => 100000,
            'tax_amount' => 0,
            'grand_total' => 100000,
            'amount_paid' => 0,
            'balance_due' => 100000,
            'status' => 'UNPAID',
        ]);

        Invoice::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA1->id,
            'sales_order_id' => $so1->id,
            'customer_id' => $this->customerA1->id,
            'invoice_number' => 'INV-AG-02',
            'invoice_date' => $today->copy()->subDays(50)->toDateString(),
            'due_date' => $today->copy()->subDays(45)->toDateString(), // 31-60
            'subtotal' => 200000,
            'tax_amount' => 0,
            'grand_total' => 200000,
            'amount_paid' => 0,
            'balance_due' => 200000,
            'status' => 'OVERDUE',
        ]);

        Invoice::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA2->id,
            'sales_order_id' => $so2->id,
            'customer_id' => $this->customerA2->id,
            'invoice_number' => 'INV-AG-03',
            'invoice_date' => $today->copy()->subDays(80)->toDateString(),
            'due_date' => $today->copy()->subDays(75)->toDateString(), // 61-90
            'subtotal' => 300000,
            'tax_amount' => 0,
            'grand_total' => 300000,
            'amount_paid' => 0,
            'balance_due' => 300000,
            'status' => 'PARTIAL',
        ]);

        Invoice::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA2->id,
            'sales_order_id' => $so2->id,
            'customer_id' => $this->customerA2->id,
            'invoice_number' => 'INV-AG-04',
            'invoice_date' => $today->copy()->subDays(120)->toDateString(),
            'due_date' => $today->copy()->subDays(105)->toDateString(), // >90
            'subtotal' => 400000,
            'tax_amount' => 0,
            'grand_total' => 400000,
            'amount_paid' => 0,
            'balance_due' => 400000,
            'status' => 'OVERDUE',
        ]);

        // All branches + all_time -> sees all 4 aging buckets & both SOs
        $allRes = $this->actingAs($this->ownerA)->getJson('/api/dashboard?period=all_time')->assertOk()->json();
        $this->assertEquals(5000000.0, (float) $allRes['kpi_summary']['verified_omset']);
        $this->assertEquals(100000.0, (float) $allRes['ar_aging_schedule']['current_0_to_30_days']);
        $this->assertEquals(200000.0, (float) $allRes['ar_aging_schedule']['overdue_31_to_60_days']);
        $this->assertEquals(300000.0, (float) $allRes['ar_aging_schedule']['overdue_61_to_90_days']);
        $this->assertEquals(400000.0, (float) $allRes['ar_aging_schedule']['overdue_over_90_days']);
        $this->assertEquals(1000000.0, (float) $allRes['ar_aging_schedule']['total_outstanding_ar']);

        // Branch A1 only -> sees only Branch A1 omset (1M) & AR (100k + 200k = 300k)
        $b1Res = $this->actingAs($this->ownerA)
            ->getJson('/api/dashboard?period=all_time&branch_id=' . $this->branchA1->id)
            ->assertOk()
            ->json();
        $this->assertEquals(1000000.0, (float) $b1Res['kpi_summary']['verified_omset']);
        $this->assertEquals(300000.0, (float) $b1Res['ar_aging_schedule']['total_outstanding_ar']);
        $this->assertEquals(0.0, (float) $b1Res['ar_aging_schedule']['overdue_over_90_days']);

        // Period this_month -> excludes 75-day-old SO & historical invoices
        $monthRes = $this->actingAs($this->ownerA)
            ->getJson('/api/dashboard?period=this_month')
            ->assertOk()
            ->json();
        $this->assertEquals(1000000.0, (float) $monthRes['kpi_summary']['verified_omset']);
        $this->assertEquals(100000.0, (float) $monthRes['ar_aging_schedule']['total_outstanding_ar']);
    }

    public function test_operational_alerts_count_all_action_items_and_exclude_bad_stock_quarantine(): void
    {
        $today = Carbon::today();

        // 1. Pending SO Approval
        SalesOrder::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA1->id,
            'warehouse_id' => $this->whA1->id,
            'customer_id' => $this->customerA1->id,
            'salesman_id' => $this->salesmanA->id,
            'so_number' => 'SO-ALRT-001',
            'order_date' => $today->toDateString(),
            'channel' => 'GT',
            'status' => 'PENDING_APPROVAL',
            'subtotal' => 250000,
            'tax_amount' => 0,
            'grand_total' => 250000,
        ]);

        // 2. Pending Giro (1 due in 3 days, 1 due in 20 days)
        Payment::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA1->id,
            'customer_id' => $this->customerA1->id,
            'payment_number' => 'PAY-GIRO-01',
            'payment_date' => $today->toDateString(),
            'payment_method' => 'GIRO',
            'amount' => 500000,
            'bank_name' => 'BCA',
            'reference_no_giro' => 'BG-001',
            'giro_due_date' => $today->copy()->addDays(3)->toDateString(),
            'giro_status' => 'PENDING',
            'created_by' => $this->ownerA->id,
        ]);

        Payment::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA1->id,
            'customer_id' => $this->customerA1->id,
            'payment_number' => 'PAY-GIRO-02',
            'payment_date' => $today->toDateString(),
            'payment_method' => 'GIRO',
            'amount' => 700000,
            'bank_name' => 'Mandiri',
            'reference_no_giro' => 'BG-002',
            'giro_due_date' => $today->copy()->addDays(20)->toDateString(),
            'giro_status' => 'PENDING',
            'created_by' => $this->ownerA->id,
        ]);

        // 3. Stock batches: 1 EXPIRED in sellable warehouse, 1 EXPIRED in BAD_STOCK (must be ignored!), 1 CRITICAL (<= 30 days)
        Stock::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'warehouse_id' => $this->whA1->id,
            'product_id' => $this->productA->id,
            'batch_number' => 'LOT-EXP-SELL',
            'expiry_date' => $today->copy()->subDays(2)->toDateString(),
            'qty_on_hand' => 10,
            'qty_reserved' => 0,
            'qty_allocated' => 0,
            'cogs_unit' => 5000,
        ]);

        Stock::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'warehouse_id' => $this->whA1Bad->id,
            'product_id' => $this->productA->id,
            'batch_number' => 'LOT-EXP-QUAR',
            'expiry_date' => $today->copy()->subDays(5)->toDateString(),
            'qty_on_hand' => 50,
            'qty_reserved' => 0,
            'qty_allocated' => 0,
            'cogs_unit' => 5000,
        ]);

        Stock::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'warehouse_id' => $this->whA1->id,
            'product_id' => $this->productA->id,
            'batch_number' => 'LOT-CRIT-15D',
            'expiry_date' => $today->copy()->addDays(15)->toDateString(),
            'qty_on_hand' => 5,
            'qty_reserved' => 0,
            'qty_allocated' => 0,
            'cogs_unit' => 5000,
        ]);

        // 4. Low stock mapping (total qty in whA1 = 15 < min_stock 50)
        WarehouseProduct::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'warehouse_id' => $this->whA1->id,
            'product_id' => $this->productA->id,
            'min_stock' => 50,
            'max_stock' => 500,
            'is_active' => true,
        ]);

        // 5. Stock Transfers: 1 PENDING_APPROVAL + 1 RECEIVED_PARTIAL
        StockTransfer::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'transfer_number' => 'TRF-ALRT-01',
            'from_warehouse_id' => $this->whA1->id,
            'to_warehouse_id' => $this->whA2->id,
            'status' => 'PENDING_APPROVAL',
            'created_by' => $this->ownerA->id,
        ]);

        StockTransfer::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'transfer_number' => 'TRF-ALRT-02',
            'from_warehouse_id' => $this->whA1->id,
            'to_warehouse_id' => $this->whA2->id,
            'status' => 'RECEIVED_PARTIAL',
            'created_by' => $this->ownerA->id,
        ]);

        // 6. Pending Temporary Credit Override
        CustomerCreditLog::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $this->customerA1->id,
            'change_type' => 'TEMPORARY_OVERRIDE',
            'previous_limit' => 50000000,
            'new_limit' => 75000000,
            'override_amount' => 25000000,
            'override_expires_at' => $today->copy()->addDays(7)->toDateString(),
            'status' => 'PENDING',
            'reason' => 'Lonjakan order lebaran',
            'requested_by' => $this->salesmanA->id,
        ]);

        $alerts = $this->actingAs($this->ownerA)
            ->getJson('/api/dashboard')
            ->assertOk()
            ->json('operational_alerts');

        $this->assertEquals(1, $alerts['pending_so_approvals']);
        $this->assertEquals(2, $alerts['pending_giro']);
        $this->assertEquals(1, $alerts['giro_due_soon']);
        $this->assertEquals(1, $alerts['expired_batches']); // BAD_STOCK excluded
        $this->assertEquals(1, $alerts['critical_batches']);
        $this->assertEquals(1, $alerts['low_stock_items']);
        $this->assertEquals(1, $alerts['pending_transfers']);
        $this->assertEquals(1, $alerts['partial_transfers']);
        $this->assertEquals(1, $alerts['pending_credit_overrides']);
    }

    public function test_tenant_isolation_and_rbac_enforcement_on_dashboard_and_api(): void
    {
        // Create Tenant A order
        SalesOrder::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA1->id,
            'warehouse_id' => $this->whA1->id,
            'customer_id' => $this->customerA1->id,
            'salesman_id' => $this->salesmanA->id,
            'so_number' => 'SO-TENANT-A-SECRET',
            'order_date' => Carbon::today()->toDateString(),
            'channel' => 'GT',
            'status' => 'APPROVED',
            'subtotal' => 7500000,
            'tax_amount' => 0,
            'grand_total' => 7500000,
        ]);

        // Tenant B cannot see Tenant A metrics even when passing Tenant A's branch_id
        TenantContext::setTenant($this->tenantB);
        $tenantBApi = $this->actingAs($this->ownerB)
            ->getJson('/api/dashboard?branch_id=' . $this->branchA1->id)
            ->assertOk()
            ->json();

        $this->assertNull($tenantBApi['filters']['branch_id']);
        $this->assertEquals(0, $tenantBApi['kpi_summary']['total_sales_orders']);
        $this->assertEquals(0.0, (float) $tenantBApi['kpi_summary']['verified_omset']);

        $tenantBWeb = $this->actingAs($this->ownerB)->get('/dashboard')->assertOk();
        $tenantBWeb->assertDontSee('SO-TENANT-A-SECRET');
        $tenantBWeb->assertDontSee('Toko Berkah Jakarta');

        // RBAC: User without reports.view gets 403 on /api/dashboard
        TenantContext::setTenant($this->tenantA);
        $restrictedUser = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA1->id,
            'name' => 'Staff Terbatas',
            'email' => 'restricted@nusantara.co.id',
            'password' => bcrypt('Password123!'),
            'role_title' => 'RESTRICTED_STAFF',
            'is_active' => true,
        ]);
        $this->actingAs($restrictedUser)->getJson('/api/dashboard')->assertStatus(403);

        // Role-aware Web Dashboard hides Finance AR Aging & Inventory Alerts for salesman without finance/inventory permissions
        $salesWeb = $this->actingAs($this->salesmanA)->get('/dashboard')->assertOk();
        $salesWeb->assertDontSee('Jadwal Penuaan Piutang Usaha');
        $salesWeb->assertDontSee('Peringatan Kedaluwarsa FEFO');
        $salesWeb->assertDontSee('Bilyet Giro Pending Kliring');
        $salesWeb->assertSee('Buat Sales Order Baru');
    }

    public function test_cache_invalidation_bumps_version_and_legacy_dashboard_view_is_removed(): void
    {
        $service = app(DashboardMetricsService::class);
        $beforeKey = $service->getCacheKey($this->tenantA->id, null, 'all_time');

        DashboardMetricsService::invalidate($this->tenantA->id);

        $afterKey = $service->getCacheKey($this->tenantA->id, null, 'all_time');
        $this->assertNotSame($beforeKey, $afterKey);

        $this->assertFileDoesNotExist(resource_path('views/dashboard.blade.php'));
    }
}
