<?php

namespace Tests\Feature;

use App\Domain\Customer\Models\Customer;
use App\Domain\Dashboard\Services\DashboardMetricsService;
use App\Domain\Inventory\Models\Stock;
use App\Domain\Inventory\Models\StockLedgerEntry;
use App\Domain\Inventory\Models\StockOpname;
use App\Domain\Inventory\Models\StockTransfer;
use App\Domain\Organization\Models\Branch;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Pricing\Models\PriceList;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductUnit;
use App\Domain\Sales\Models\DeliveryOrder;
use App\Domain\Sales\Models\Invoice;
use App\Domain\Sales\Models\SalesOrder;
use App\Domain\System\Services\CodeGeneratorService;
use App\Domain\System\Services\SystemOptionService;
use App\Domain\Tenant\Models\Tenant;
use App\Domain\Tenant\TenantContext;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class MultiTenantStrictIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenantA;
    protected Tenant $tenantB;
    protected Branch $branchA;
    protected Branch $branchB;
    protected Warehouse $whA;
    protected Warehouse $whB1;
    protected Warehouse $whB2;
    protected User $ownerA;
    protected User $ownerB;
    protected int $categoryId;
    protected Product $productA;
    protected Product $productB;
    protected Customer $customerA;
    protected Customer $customerB;
    protected PriceList $priceListB;
    protected SalesOrder $orderB;
    protected DeliveryOrder $doB;
    protected Invoice $invoiceB;
    protected StockTransfer $transferB;
    protected StockOpname $opnameB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = Tenant::create([
            'id' => (string) Str::uuid(),
            'code' => 'TEN-ISO-A',
            'name' => 'PT Alpha Mandiri',
            'subdomain' => 'alpha-iso',
            'status' => 'active',
            'plan_tier' => 'enterprise',
            'max_users' => 50,
            'max_branches' => 10,
            'max_warehouses' => 10,
        ]);

        $this->tenantB = Tenant::create([
            'id' => (string) Str::uuid(),
            'code' => 'TEN-ISO-B',
            'name' => 'PT Beta Rahasia',
            'subdomain' => 'beta-iso',
            'status' => 'active',
            'plan_tier' => 'enterprise',
            'max_users' => 50,
            'max_branches' => 10,
            'max_warehouses' => 10,
        ]);

        $this->branchA = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'code' => 'BR-HQ-01',
            'name' => 'Cabang Alpha Pusat',
            'type' => 'HEAD_OFFICE',
            'address' => 'Jl. Alpha 1',
            'city' => 'Jakarta',
            'province' => 'DKI Jakarta',
            'is_active' => true,
        ]);

        // Tenant B intentionally uses the EXACT SAME branch code 'BR-HQ-01' to verify composite unique
        $this->branchB = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->id,
            'code' => 'BR-HQ-01',
            'name' => 'Cabang Beta Rahasia',
            'type' => 'HEAD_OFFICE',
            'address' => 'Jl. Beta 99',
            'city' => 'Bandung',
            'province' => 'Jawa Barat',
            'is_active' => true,
        ]);

        $this->whA = Warehouse::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA->id,
            'code' => 'WH-MAIN-01',
            'name' => 'Gudang Alpha Utama',
            'type' => 'CENTRAL_DC',
            'is_active' => true,
        ]);

        $this->whB1 = Warehouse::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->id,
            'branch_id' => $this->branchB->id,
            'code' => 'WH-MAIN-01',
            'name' => 'Gudang Beta Rahasia 1',
            'type' => 'CENTRAL_DC',
            'is_active' => true,
        ]);

        $this->whB2 = Warehouse::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->id,
            'branch_id' => $this->branchB->id,
            'code' => 'WH-MAIN-02',
            'name' => 'Gudang Beta Rahasia 2',
            'type' => 'BRANCH_MAIN',
            'is_active' => true,
        ]);

        $this->ownerA = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA->id,
            'name' => 'Owner Alpha',
            'email' => 'owner.alpha@iso.test',
            'password' => bcrypt('Password123!'),
            'role_title' => 'COMPANY_OWNER',
            'is_active' => true,
        ]);

        $this->ownerB = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->id,
            'branch_id' => $this->branchB->id,
            'name' => 'Owner Beta',
            'email' => 'owner.beta@iso.test',
            'password' => bcrypt('Password123!'),
            'role_title' => 'COMPANY_OWNER',
            'is_active' => true,
        ]);

        $this->categoryId = DB::table('categories')->insertGetId([
            'code' => 'CAT-ISO',
            'slug' => 'kategori-iso',
            'name' => 'Minuman',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Same SKU & barcode across both tenants (verifies DB composite unique per tenant_id)
        $this->productA = Product::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'category_id' => $this->categoryId,
            'sku' => 'SKU-SHARED-001',
            'barcode' => '8991234567893',
            'name' => 'Air Mineral Alpha',
            'base_uom' => 'PCS',
            'cost_price' => 2500,
            'is_active' => true,
        ]);

        $this->productB = Product::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->id,
            'category_id' => $this->categoryId,
            'sku' => 'SKU-SHARED-001',
            'barcode' => '8991234567893',
            'name' => 'Produk Rahasia Beta',
            'base_uom' => 'PCS',
            'cost_price' => 3000,
            'is_active' => true,
        ]);

        ProductUnit::create([
            'product_id' => $this->productB->id,
            'unit_name' => 'PCS',
            'conversion_factor' => 1,
            'is_base_unit' => true,
        ]);

        $this->customerA = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA->id,
            'code' => 'CUST-SHARED-01',
            'name' => 'Toko Alpha Terbuka',
            'channel' => 'GT',
            'sub_channel' => 'GROSIR',
            'address' => 'Jl. Alpha 10',
            'city' => 'Jakarta',
            'credit_limit' => 20000000,
            'current_credit_used' => 0,
            'term_of_payment' => 14,
            'payment_type' => 'CREDIT',
            'is_active' => true,
        ]);

        $this->customerB = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->id,
            'branch_id' => $this->branchB->id,
            'code' => 'CUST-SHARED-01',
            'name' => 'Toko Rahasia Beta',
            'channel' => 'GT',
            'sub_channel' => 'GROSIR',
            'address' => 'Jl. Beta 99',
            'city' => 'Bandung',
            'credit_limit' => 30000000,
            'current_credit_used' => 5000000,
            'term_of_payment' => 14,
            'payment_type' => 'CREDIT',
            'is_active' => true,
        ]);

        $this->priceListB = PriceList::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->id,
            'code' => 'PL-BETA-SECRET',
            'name' => 'Daftar Harga Rahasia Beta',
            'channel_type' => 'GT',
            'currency' => 'IDR',
            'valid_from' => Carbon::today()->toDateString(),
            'is_active' => true,
        ]);

        Stock::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->id,
            'warehouse_id' => $this->whB1->id,
            'product_id' => $this->productB->id,
            'batch_number' => 'LOT-BETA-EXPIRED',
            'expiry_date' => Carbon::today()->subDays(5)->toDateString(),
            'qty_on_hand' => 100,
            'qty_reserved' => 10,
            'qty_allocated' => 0,
            'cogs_unit' => 3000,
        ]);

        StockLedgerEntry::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->id,
            'warehouse_id' => $this->whB1->id,
            'product_id' => $this->productB->id,
            'batch_number' => 'LOT-BETA-EXPIRED',
            'entry_type' => 'IN',
            'reference_type' => 'INITIAL_STOCK',
            'reference_id' => 1,
            'reference_number' => 'REF-BETA-SECRET',
            'qty_change' => 100,
            'qty_before' => 0,
            'qty_after' => 100,
            'unit_cost' => 3000,
            'notes' => 'Stok rahasia Beta',
            'created_by' => $this->ownerB->id,
            'created_at' => now(),
        ]);

        $this->orderB = SalesOrder::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->id,
            'branch_id' => $this->branchB->id,
            'warehouse_id' => $this->whB1->id,
            'customer_id' => $this->customerB->id,
            'salesman_id' => $this->ownerB->id,
            'so_number' => 'SO-BETA-SECRET-0001',
            'order_date' => Carbon::today()->toDateString(),
            'channel' => 'GT',
            'status' => 'APPROVED',
            'subtotal' => 5000000,
            'tax_amount' => 550000,
            'grand_total' => 5550000,
        ]);

        $this->doB = DeliveryOrder::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->id,
            'branch_id' => $this->branchB->id,
            'sales_order_id' => $this->orderB->id,
            'warehouse_id' => $this->whB1->id,
            'do_number' => 'DO-BETA-SECRET-0001',
            'delivery_date' => Carbon::today()->toDateString(),
            'delivery_type' => 'DIRECT_STORE',
            'driver_name' => 'Supir Rahasia Beta',
            'vehicle_plate_number' => 'D 9999 XX',
            'status' => 'DISPATCHED',
            'created_by' => $this->ownerB->id,
        ]);

        $this->invoiceB = Invoice::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->id,
            'branch_id' => $this->branchB->id,
            'sales_order_id' => $this->orderB->id,
            'delivery_order_id' => $this->doB->id,
            'customer_id' => $this->customerB->id,
            'invoice_number' => 'INV-BETA-SECRET-0001',
            'invoice_date' => Carbon::today()->toDateString(),
            'due_date' => Carbon::today()->addDays(14)->toDateString(),
            'subtotal' => 5000000,
            'tax_amount' => 550000,
            'grand_total' => 5550000,
            'amount_paid' => 0,
            'balance_due' => 5550000,
            'status' => 'UNPAID',
        ]);

        $this->transferB = StockTransfer::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->id,
            'transfer_number' => 'TRF-BETA-SECRET-0001',
            'from_warehouse_id' => $this->whB1->id,
            'to_warehouse_id' => $this->whB2->id,
            'status' => 'APPROVED',
            'created_by' => $this->ownerB->id,
        ]);

        $this->opnameB = StockOpname::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantB->id,
            'branch_id' => $this->branchB->id,
            'warehouse_id' => $this->whB1->id,
            'opname_number' => 'OPN-BETA-SECRET-0001',
            'title' => 'Opname Rahasia Beta',
            'period_date' => Carbon::today()->toDateString(),
            'count_type' => 'CYCLE_COUNT',
            'status' => 'DRAFT',
            'created_by' => $this->ownerB->id,
        ]);
    }

    public function test_tenant_a_cannot_view_print_export_update_or_delete_tenant_b_records(): void
    {
        TenantContext::setTenant($this->tenantA);

        // 1. Direct View / Show / Print endpoints MUST return 404
        $blockedGetRoutes = [
            "/customers/{$this->customerB->id}",
            "/customers/{$this->customerB->id}/edit",
            "/products/{$this->productB->id}",
            "/products/{$this->productB->id}/edit",
            "/price-lists/{$this->priceListB->id}",
            "/sales-orders/{$this->orderB->id}",
            "/delivery-orders/{$this->doB->id}",
            "/delivery-orders/{$this->doB->id}/print",
            "/finance/invoices/{$this->invoiceB->id}",
            "/finance/invoices/{$this->invoiceB->id}/print",
            "/warehouse-transfers/{$this->transferB->id}",
            "/warehouse-transfers/{$this->transferB->id}/print",
            "/stock-opname/{$this->opnameB->id}",
            "/stock-opname/{$this->opnameB->id}/print",
        ];

        foreach ($blockedGetRoutes as $url) {
            $res = $this->actingAs($this->ownerA)->get($url);
            $res->assertStatus(404, "Expected 404 for cross-tenant GET {$url}, got {$res->getStatusCode()}");
        }

        // 2. Exports & Prints with cross-tenant filter IDs MUST NEVER leak Tenant B data
        $soExport = $this->actingAs($this->ownerA)
            ->get('/sales-orders-export?branch_id=' . $this->branchB->id)
            ->assertOk()
            ->streamedContent();
        $this->assertStringNotContainsString('SO-BETA-SECRET-0001', $soExport);
        $this->assertStringNotContainsString('Toko Rahasia Beta', $soExport);

        $arExport = $this->actingAs($this->ownerA)
            ->get('/finance/ar-aging/export')
            ->assertOk()
            ->streamedContent();
        $this->assertStringNotContainsString('INV-BETA-SECRET-0001', $arExport);

        $ledgerExport = $this->actingAs($this->ownerA)
            ->get('/inventory/ledger/export?warehouse_id=' . $this->whB1->id)
            ->assertOk()
            ->streamedContent();
        $this->assertStringNotContainsString('REF-BETA-SECRET', $ledgerExport);

        $expiryExport = $this->actingAs($this->ownerA)
            ->get('/inventory/expiry-alerts/export?warehouse_id=' . $this->whB1->id)
            ->assertOk()
            ->streamedContent();
        $this->assertStringNotContainsString('LOT-BETA-EXPIRED', $expiryExport);

        $expiryPrint = $this->actingAs($this->ownerA)
            ->get('/inventory/expiry-alerts/print?warehouse_id=' . $this->whB1->id)
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString('LOT-BETA-EXPIRED', $expiryPrint);

        // 3. Cross-tenant Update / Delete / Void / Credit Note injection MUST fail (404 or 302 validation error)
        $this->actingAs($this->ownerA)->delete("/customers/{$this->customerB->id}")->assertStatus(404);
        $this->actingAs($this->ownerA)->delete("/products/{$this->productB->id}")->assertStatus(404);
        $this->actingAs($this->ownerA)->delete("/warehouses/{$this->whB1->id}")->assertStatus(404);
        $this->actingAs($this->ownerA)->post("/finance/invoices/{$this->invoiceB->id}/void", [
            'reason' => 'Percobaan lintas tenant',
        ])->assertRedirect();
        $this->assertEquals('UNPAID', Invoice::withoutGlobalScopes()->find($this->invoiceB->id)->status);

        // Credit note targeting Tenant B's invoice MUST be rejected by tenant-scoped exists validation
        $cnRes = $this->actingAs($this->ownerA)->post('/finance/credit-notes', [
            'customer_id' => $this->customerA->id,
            'source_type' => 'MANUAL_ADJUSTMENT',
            'amount' => 100000,
            'applied_invoice_id' => $this->invoiceB->id,
        ]);
        $cnRes->assertSessionHasErrors('applied_invoice_id');
    }

    public function test_api_endpoints_and_header_spoofing_cannot_access_other_tenant_data(): void
    {
        TenantContext::setTenant($this->tenantA);

        $spoofHeaders = [
            'X-Tenant-ID' => $this->tenantB->id,
            'X-Tenant-Domain' => $this->tenantB->subdomain,
        ];

        // 1. /api/v1/tenant/current remains strictly pinned to Tenant A despite spoof headers + query param
        $this->actingAs($this->ownerA)
            ->withHeaders($spoofHeaders)
            ->getJson('/api/v1/tenant/current?tenant_id=' . $this->tenantB->id)
            ->assertOk()
            ->assertJsonPath('tenant.id', $this->tenantA->id);

        // 2. /api/customers, /api/sales-orders, /api/stocks, /api/warehouses/search return ZERO Tenant B rows
        $custJson = $this->actingAs($this->ownerA)->withHeaders($spoofHeaders)->getJson('/api/customers')->assertOk()->getContent();
        $this->assertStringNotContainsString('Toko Rahasia Beta', $custJson);

        $soJson = $this->actingAs($this->ownerA)->withHeaders($spoofHeaders)->getJson('/api/sales-orders')->assertOk()->getContent();
        $this->assertStringNotContainsString('SO-BETA-SECRET-0001', $soJson);

        $stockJson = $this->actingAs($this->ownerA)->withHeaders($spoofHeaders)->getJson('/api/stocks')->assertOk()->getContent();
        $this->assertStringNotContainsString('LOT-BETA-EXPIRED', $stockJson);

        $whJson = $this->actingAs($this->ownerA)->withHeaders($spoofHeaders)->getJson('/api/warehouses/search?q=Beta')->assertOk()->getContent();
        $this->assertStringNotContainsString('Gudang Beta Rahasia', $whJson);

        // 3. Cross-tenant probing on stock status, reserved breakdown, and code generator returns 404
        $this->actingAs($this->ownerA)
            ->getJson("/api/inventory/product-stock-status?warehouse_id={$this->whB1->id}&product_id={$this->productB->id}")
            ->assertStatus(404);

        $this->actingAs($this->ownerA)
            ->getJson("/api/inventory/reserved-breakdown?warehouse_id={$this->whB1->id}&product_id={$this->productB->id}")
            ->assertStatus(404);

        $this->actingAs($this->ownerA)
            ->getJson("/api/generate-code?type=batch&warehouse_id={$this->whB1->id}&product_id={$this->productB->id}")
            ->assertStatus(404);

        $this->actingAs($this->ownerA)
            ->getJson("/api/generate-code?type=warehouse&branch_id={$this->branchB->id}")
            ->assertStatus(404);

        // 4. Non-SuperAdmin user without tenant_id is strictly rejected (403), never falls back to another tenant
        TenantContext::clear();
        $orphanUser = User::withoutGlobalScopes()->create([
            'tenant_id' => null,
            'branch_id' => null,
            'name' => 'Orphan Staff',
            'email' => 'orphan@iso.test',
            'password' => bcrypt('Password123!'),
            'role_title' => 'SALESMAN_GT',
            'is_active' => true,
        ]);
        $this->assertNull($orphanUser->tenant_id);

        $this->actingAs($orphanUser)
            ->withHeaders($spoofHeaders)
            ->getJson('/api/customers')
            ->assertStatus(403);
    }

    public function test_independent_sequences_tenant_cache_and_tenant_prefixed_storage(): void
    {
        $generator = app(CodeGeneratorService::class);

        // 1. Both tenants get independent sequence #1 for SKU, Price List, Customer, Warehouse, and Route
        $skuA = $generator->generateProductSku($this->categoryId, $this->tenantA->id);
        $skuB = $generator->generateProductSku($this->categoryId, $this->tenantB->id);
        $this->assertStringEndsWith('-0001', $skuA);
        $this->assertStringEndsWith('-0001', $skuB);
        $this->assertSame($skuA, $skuB); // Independent sequence per tenant!

        $custA = $generator->generateCustomerCode('GT', $this->tenantA->id);
        $custB = $generator->generateCustomerCode('GT', $this->tenantB->id);
        $this->assertSame($custA, $custB);

        // Both tenants can store identical SKU & route code without DB or validation collision
        TenantContext::setTenant($this->tenantA);
        $this->actingAs($this->ownerA)->post('/routes', [
            'branch_id' => $this->branchA->id,
            'salesman_id' => $this->ownerA->id,
            'route_code' => 'RT-SAME-001',
            'route_name' => 'Rute Alpha Senin',
            'day_of_week' => 'MONDAY',
            'visit_frequency' => 'WEEKLY',
        ])->assertRedirect('/routes');

        TenantContext::setTenant($this->tenantB);
        $this->actingAs($this->ownerB)->post('/routes', [
            'branch_id' => $this->branchB->id,
            'salesman_id' => $this->ownerB->id,
            'route_code' => 'RT-SAME-001',
            'route_name' => 'Rute Beta Senin',
            'day_of_week' => 'MONDAY',
            'visit_frequency' => 'WEEKLY',
        ])->assertRedirect('/routes');

        $this->assertEquals(2, DB::table('sales_routes')->where('route_code', 'RT-SAME-001')->count());

        // 2. Redis/Laravel Cache isolation: DashboardMetricsService keys & SystemOptionService overrides
        $dashService = app(DashboardMetricsService::class);
        $keyA = $dashService->getCacheKey($this->tenantA->id, null, 'all_time');
        $keyB = $dashService->getCacheKey($this->tenantB->id, null, 'all_time');
        $this->assertNotSame($keyA, $keyB);
        $this->assertStringContainsString($this->tenantA->id, $keyA);
        $this->assertStringContainsString($this->tenantB->id, $keyB);

        SystemOptionService::upsertOption('base_uoms', 'GALON_ALPHA', 'Galon Khusus Alpha', $this->tenantA->id);
        $optsA = SystemOptionService::getOptions('base_uoms', $this->tenantA->id);
        $optsB = SystemOptionService::getOptions('base_uoms', $this->tenantB->id);
        $this->assertArrayHasKey('GALON_ALPHA', $optsA);
        $this->assertArrayNotHasKey('GALON_ALPHA', $optsB);

        // 3. Storage path isolation: Product images stored strictly under products/{tenant_id}/
        Storage::fake('public');
        TenantContext::setTenant($this->tenantA);
        $this->actingAs($this->ownerA)->post('/products', [
            'name' => 'Produk Gambar Tenant A',
            'sku' => 'SKU-IMG-ISO-01',
            'category_id' => $this->categoryId,
            'base_uom' => 'PCS',
            'cost_price' => 5000,
            'image' => UploadedFile::fake()->image('produk-a.jpg', 200, 200),
        ])->assertRedirect('/products');

        $savedProduct = Product::where('sku', 'SKU-IMG-ISO-01')->firstOrFail();
        $this->assertNotNull($savedProduct->image_path);
        $this->assertStringStartsWith('products/' . $this->tenantA->id . '/', $savedProduct->image_path);
        Storage::disk('public')->assertExists($savedProduct->image_path);
    }
}
