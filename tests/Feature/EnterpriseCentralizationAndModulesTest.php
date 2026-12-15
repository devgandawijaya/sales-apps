<?php

namespace Tests\Feature;

use App\Domain\Customer\Models\Customer;
use App\Domain\Customer\Models\CustomerCreditLog;
use App\Domain\Inventory\Models\Stock;
use App\Domain\Inventory\Models\StockLedgerEntry;
use App\Domain\Inventory\Models\StockTransfer;
use App\Domain\Inventory\Services\InterBranchTransferService;
use App\Domain\Inventory\Services\StockLedgerService;
use App\Domain\Inventory\Services\StockOpnameService;
use App\Domain\Organization\Models\Branch;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Pricing\Models\PriceList;
use App\Domain\Pricing\Models\PriceListItem;
use App\Domain\Pricing\Services\PricingEngineService;
use App\Domain\Product\Models\Category;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductPromotion;
use App\Domain\Product\Models\ProductUnit;
use App\Domain\Sales\DTO\CreateSalesOrderDTO;
use App\Domain\Sales\DTO\SalesOrderItemDTO;
use App\Domain\Sales\Models\CreditNote;
use App\Domain\Sales\Models\Invoice;
use App\Domain\Sales\Models\SalesOrder;
use App\Domain\Sales\Services\CreateSalesOrderService;
use App\Domain\Sales\Services\CreditNoteService;
use App\Domain\Sales\Services\RecordPaymentService;
use App\Domain\System\Services\CodeGeneratorService;
use App\Domain\System\Services\SystemOptionService;
use App\Domain\Tenant\Models\Tenant;
use App\Domain\Tenant\TenantContext;
use App\Models\User;
use App\Support\MasterOptions;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

class EnterpriseCentralizationAndModulesTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected Branch $branch;
    protected Warehouse $whMain;
    protected Warehouse $whSecondary;
    protected User $admin;
    protected Category $category;
    protected Product $product;
    protected ProductUnit $baseUnit;
    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'id' => (string) Str::uuid(),
            'code' => 'TEN-ENT',
            'name' => 'PT Enterprise Distribusi Terpusat',
            'subdomain' => 'enterprise-central',
            'status' => 'active',
            'plan_tier' => 'enterprise',
        ]);
        TenantContext::setTenant($this->tenant);

        $this->branch = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'BR-JKT',
            'name' => 'Cabang Jakarta',
            'type' => 'HEAD_OFFICE',
            'address' => 'Jl. Sudirman 10',
            'city' => 'Jakarta Pusat',
            'province' => 'DKI Jakarta',
            'is_active' => true,
        ]);

        $this->whMain = Warehouse::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'code' => 'WH-MAIN',
            'name' => 'Gudang Utama',
            'type' => 'CENTRAL_DC',
            'zones' => ['ZONA-A', 'ZONA-B'],
            'is_active' => true,
        ]);

        $this->whSecondary = Warehouse::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'code' => 'WH-SEC',
            'name' => 'Gudang Cabang 2',
            'type' => 'BRANCH_MAIN',
            'is_active' => true,
        ]);

        $this->admin = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'role_title' => 'SUPERADMIN',
            'name' => 'Admin Enterprise',
            'email' => 'admin@enterprise-central.co.id',
            'password' => bcrypt('password123'),
            'is_active' => true,
            'status' => 'active',
        ]);

        $this->category = Category::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'BEV',
            'name' => 'Minuman',
            'slug' => 'minuman',
            'is_active' => true,
        ]);

        $this->product = Product::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'category_id' => $this->category->id,
            'sku' => 'SKU-BASE-01',
            'barcode' => '8990001000017',
            'name' => 'Air Mineral 600ml',
            'base_uom' => 'BOTOL',
            'cost_price' => 3000,
            'is_taxable' => true,
            'tax_category' => 'PPN',
            'tax_rate' => 11.00,
            'is_active' => true,
        ]);

        $this->baseUnit = ProductUnit::create([
            'product_id' => $this->product->id,
            'unit_name' => 'BOTOL',
            'conversion_factor' => 1,
            'is_base_unit' => true,
            'hierarchy_level' => 1,
        ]);

        $this->customer = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'code' => 'CUST-ENT-01',
            'name' => 'Toko Sejahtera Pusat',
            'channel' => 'GT',
            'sub_channel' => 'GROSIR',
            'address' => 'Jl. Kebon Jeruk 5',
            'city' => 'Jakarta Barat',
            'latitude' => -6.2000000,
            'longitude' => 106.8000000,
            'geofence_radius_meters' => 100,
            'credit_limit' => 5000000,
            'current_credit_used' => 0,
            'term_of_payment' => 14,
            'payment_type' => 'CREDIT',
            'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        SystemOptionService::invalidateAll($this->tenant->id);
        TenantContext::clear();
        parent::tearDown();
    }

    public function test_centralized_dropdown_options_auto_sku_valid_ean13_barcode_and_batch_generator(): void
    {
        // 1. Add centralized custom UOM via /master-options and confirm instant cache refresh
        $this->actingAs($this->admin)->post(route('master-options.store'), [
            'group_key' => 'base_uoms',
            'code' => 'GALON',
            'label' => 'GALON (Galon 19L)',
            'sort_order' => 50,
            'is_active' => 1,
        ])->assertRedirect(route('master-options.index', ['group' => 'base_uoms']));

        $uoms = MasterOptions::options('base_uoms');
        $this->assertArrayHasKey('GALON', $uoms);
        $this->assertEquals('GALON (Galon 19L)', $uoms['GALON']);

        // 2. Create product leaving SKU and Barcode blank -> auto-generates unique SKU + valid GS1 EAN-13
        $this->actingAs($this->admin)->post(route('products.store'), [
            'name' => 'Air Galon 19L Otomatis',
            'sku' => '',
            'barcode' => '',
            'category_id' => $this->category->id,
            'base_uom' => 'GALON',
            'cost_price' => 15000,
            'tax_category' => 'NON_PPN',
            'tax_rate' => 0,
            'units' => [
                ['unit_name' => 'PAK', 'parent_unit_name' => 'GALON', 'conversion_to_parent' => 4],
                ['unit_name' => 'PALET', 'parent_unit_name' => 'PAK', 'conversion_to_parent' => 10],
            ],
        ])->assertRedirect(route('products.index'));

        $created = Product::with('units')->where('name', 'Air Galon 19L Otomatis')->firstOrFail();
        $this->assertStringStartsWith('PRD-BEV-', $created->sku);
        $this->assertNotNull($created->barcode);
        $this->assertTrue(CodeGeneratorService::isValidEan13($created->barcode));
        $this->assertFalse($created->is_taxable);
        $this->assertEquals(0.0, $created->effectiveTaxRate());

        // 3. Multi-UOM > 2 levels: GALON (1) -> PAK (4) -> PALET (10 * 4 = 40)
        $pak = $created->units->firstWhere('unit_name', 'PAK');
        $palet = $created->units->firstWhere('unit_name', 'PALET');
        $this->assertEquals(4, $pak->conversion_factor);
        $this->assertEquals(2, $pak->hierarchy_level);
        $this->assertEquals(40, $palet->conversion_factor);
        $this->assertEquals(3, $palet->hierarchy_level);
        $this->assertEquals($pak->id, $palet->parent_unit_id);

        // 4. Auto-generate batch numbers are formatted consistently and unique across calls
        $gen = app(CodeGeneratorService::class);
        $b1 = $gen->generateBatchNumber($this->whMain->id, $created->id);
        $b2 = $gen->generateBatchNumber($this->whMain->id, $created->id);
        $this->assertStringStartsWith('BCH-WHMAIN-', $b1);
        $this->assertNotEquals($b1, $b2);
    }

    public function test_assign_product_locks_existing_stock_allows_new_product_manual_initial_stock_grn_and_reserved_drilldown(): void
    {
        // 1. Product has 0 stock in whMain -> manual initial_qty allowed + auto-generated batch + INITIAL_STOCK ledger entry
        $this->actingAs($this->admin)->post(route('inventory.assign-product'), [
            'warehouse_id' => $this->whMain->id,
            'product_id' => $this->product->id,
            'min_stock' => 15,
            'max_stock' => 300,
            'zone_code' => 'ZONA-A',
            'rack_location' => 'RACK-A1',
            'initial_qty' => 80,
            'batch_number' => '', // Auto-generate batch!
            'expiry_date' => Carbon::now()->addMonths(8)->toDateString(),
        ])->assertRedirect();

        $stock = Stock::where('warehouse_id', $this->whMain->id)->where('product_id', $this->product->id)->firstOrFail();
        $this->assertEquals(80, $stock->qty_on_hand);
        $this->assertStringStartsWith('BCH-WHMAIN-', $stock->batch_number);
        $this->assertDatabaseHas('stock_ledger_entries', [
            'warehouse_id' => $this->whMain->id,
            'product_id' => $this->product->id,
            'entry_type' => 'INITIAL_STOCK',
            'reference_type' => 'INITIAL_STOCK',
            'qty_change' => 80,
        ]);

        // 2. API reports existing stock = 80 (has_existing_stock = true)
        $this->actingAs($this->admin)
            ->getJson(route('api.inventory.product-stock-status', [
                'warehouse_id' => $this->whMain->id,
                'product_id' => $this->product->id,
            ]))
            ->assertStatus(200)
            ->assertJson([
                'existing_warehouse_qty' => 80,
                'has_existing_stock' => true,
            ]);

        // 3. Attempt to inject different manual initial_qty (e.g. 50) when existing stock (80) exists MUST be blocked!
        $this->actingAs($this->admin)->post(route('inventory.assign-product'), [
            'warehouse_id' => $this->whMain->id,
            'product_id' => $this->product->id,
            'min_stock' => 20,
            'max_stock' => 400,
            'initial_qty' => 50,
        ])->assertSessionHas('error');

        $this->assertEquals(80, (int) Stock::where('warehouse_id', $this->whMain->id)->where('product_id', $this->product->id)->sum('qty_on_hand'));

        // 4. Inbound GRN posts supplier delivery (IN, INBOUND_GRN) with auto-generated GRN & Batch
        $this->actingAs($this->admin)->post(route('inventory.grn.store'), [
            'warehouse_id' => $this->whMain->id,
            'supplier_name' => 'PT Principal Nusantara',
            'supplier_po_number' => 'PO-SUP-991',
            'supplier_do_number' => 'SJ-SUP-991',
            'received_date' => now()->toDateString(),
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'product_unit_id' => $this->baseUnit->id,
                    'qty_received' => 40,
                    'batch_number' => '',
                    'expiry_date' => Carbon::now()->addMonths(10)->toDateString(),
                    'unit_cost' => 3000,
                ],
            ],
        ])->assertRedirect();

        $this->assertEquals(120, (int) Stock::where('warehouse_id', $this->whMain->id)->where('product_id', $this->product->id)->sum('qty_on_hand'));
        $this->assertDatabaseHas('stock_ledger_entries', [
            'warehouse_id' => $this->whMain->id,
            'entry_type' => 'IN',
            'reference_type' => 'INBOUND_GRN',
            'qty_change' => 40,
        ]);

        // 5. Create Sales Order reserving 10 units and verify qty_reserved drill-down API
        $soService = app(CreateSalesOrderService::class);
        $so = $soService->execute(new CreateSalesOrderDTO(
            branchId: $this->branch->id,
            customerId: $this->customer->id,
            salesmanId: $this->admin->id,
            warehouseId: $this->whMain->id,
            orderDate: now()->toDateString(),
            orderType: 'TAKING_ORDER',
            items: [
                new SalesOrderItemDTO(
                    productId: $this->product->id,
                    productUnitId: $this->baseUnit->id,
                    qtyOrdered: 10,
                    customUnitPrice: 5000
                ),
            ]
        ));

        $this->actingAs($this->admin)
            ->getJson(route('api.inventory.reserved-breakdown', [
                'warehouse_id' => $this->whMain->id,
                'product_id' => $this->product->id,
            ]))
            ->assertStatus(200)
            ->assertJsonFragment(['so_number' => $so->so_number, 'qty_reserved_base' => 10]);
    }

    public function test_transfer_cancel_before_dispatch_opname_freeze_recount_and_ledger_date_filter(): void
    {
        $ledger = app(StockLedgerService::class);
        $ledger->recordEntry(
            warehouseId: $this->whMain->id,
            productId: $this->product->id,
            batchNumber: 'LOT-OPN-01',
            entryType: 'IN',
            referenceType: 'INITIAL_STOCK',
            referenceId: 1,
            referenceNumber: 'INIT-OPN',
            qtyChange: 100,
            unitCost: 3000,
            userId: $this->admin->id,
            expiryDate: Carbon::now()->addMonths(6)->toDateString()
        );

        // 1. Transfer APPROVED -> CANCELLED before dispatch
        $transferService = app(InterBranchTransferService::class);
        $transfer = $transferService->createTransfer(
            fromWarehouseId: $this->whMain->id,
            toWarehouseId: $this->whSecondary->id,
            items: [[
                'product_id' => $this->product->id,
                'product_unit_id' => $this->baseUnit->id,
                'batch_number' => 'LOT-OPN-01',
                'expiry_date' => Carbon::now()->addMonths(6)->toDateString(),
                'qty_sent' => 20,
            ]],
            userId: $this->admin->id
        );
        $transferService->submitTransfer($transfer->id);
        $transferService->approveTransfer($transfer->id, $this->admin->id);

        $cancelled = $transferService->cancelTransfer($transfer->id, $this->admin->id, 'Armada batal berangkat');
        $this->assertEquals('CANCELLED', $cancelled->status);
        $this->assertFalse($cancelled->isDispatchable());

        // 2. Wall-to-Wall Stock Opname with Freeze Warehouse + Mandatory Recount flow
        $opnameService = app(StockOpnameService::class);
        $opname = $opnameService->startOpname(
            branchId: $this->branch->id,
            warehouseId: $this->whMain->id,
            title: 'Wall-to-Wall Audit',
            userId: $this->admin->id,
            countType: 'WALL_TO_WALL',
            blindCount: false,
            freezeWarehouse: true,
            varianceTolerancePct: 2.0
        );

        $this->whMain->refresh();
        $this->assertTrue($this->whMain->is_frozen);

        // Non-opname mutation must be blocked while frozen!
        $frozenBlocked = false;
        try {
            $ledger->recordEntry(
                warehouseId: $this->whMain->id,
                productId: $this->product->id,
                batchNumber: 'LOT-OPN-01',
                entryType: 'OUT',
                referenceType: 'DELIVERY_ORDER',
                referenceId: 99,
                referenceNumber: 'DO-FROZEN',
                qtyChange: -5,
                unitCost: 3000,
                userId: $this->admin->id
            );
        } catch (InvalidArgumentException $e) {
            $frozenBlocked = str_contains($e->getMessage(), 'dibekukan');
        }
        $this->assertTrue($frozenBlocked);

        // Submit initial count -> manager requests Recount -> direct approval blocked -> recount submitted -> approved & unfrozen
        $item = $opname->items->first();
        $opnameService->recordCount($opname->id, [[
            'item_id' => $item->id,
            'physical_qty' => 90,
            'reason_code' => 'MISCOUNT',
        ]]);
        $opnameService->requestRecount($opname->id, $this->admin->id, 'Selisih -10% melebihi batas toleransi, wajib hitung ulang');

        $recountBlocked = false;
        try {
            $opnameService->approveAndPost($opname->id, $this->admin->id);
        } catch (InvalidArgumentException) {
            $recountBlocked = true;
        }
        $this->assertTrue($recountBlocked);

        // Perform recount and approve -> unfreezes warehouse!
        $opnameService->recordCount($opname->id, [[
            'item_id' => $item->id,
            'physical_qty' => 98,
            'reason_code' => 'DAMAGED',
        ]]);
        $posted = $opnameService->approveAndPost($opname->id, $this->admin->id);
        $this->assertEquals('POSTED', $posted->status);
        $this->assertEquals(1, $posted->recount_count);

        $this->whMain->refresh();
        $this->assertFalse($this->whMain->is_frozen);

        // 3. Stock Ledger date_from / date_to filter
        $this->actingAs($this->admin)
            ->get(route('inventory.ledger', ['date_from' => now()->toDateString(), 'date_to' => now()->toDateString()]))
            ->assertStatus(200)
            ->assertSee('LOT-OPN-01');

        $this->actingAs($this->admin)
            ->get(route('inventory.ledger', ['date_from' => now()->addDays(2)->toDateString()]))
            ->assertStatus(200)
            ->assertDontSee('LOT-OPN-01');
    }

    public function test_cascading_price_list_clone_approval_free_goods_and_route_gps_optimization_and_kpi(): void
    {
        // 1. Price List with cascading discount (10% + 5% + Rp 500 on Rp 100.000 = Rp 85.000)
        $pl = PriceList::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'PL-CASC-01',
            'name' => 'Daftar Harga Bertingkat',
            'channel_type' => 'GT',
            'currency' => 'IDR',
            'valid_from' => now()->subDay()->toDateString(),
            'is_active' => true,
            'approval_status' => 'APPROVED',
        ]);

        PriceListItem::create([
            'price_list_id' => $pl->id,
            'product_id' => $this->product->id,
            'product_unit_id' => $this->baseUnit->id,
            'min_quantity' => 1,
            'unit_price' => 100000,
            'discount_percent' => 10,
            'discount_percent_2' => 5,
            'discount_nominal' => 500,
        ]);

        $resolved = app(PricingEngineService::class)->resolvePriceFromList($this->customer, $this->product, $this->baseUnit, 1);
        $this->assertEquals(85000.0, $resolved);

        // Clone Price List -> creates DRAFT copy with all items, then Approve
        $this->actingAs($this->admin)->post(route('price-lists.clone', $pl->id), [
            'name' => 'Daftar Harga Q2',
            'valid_from' => now()->toDateString(),
            'require_approval' => 1,
        ])->assertRedirect();

        $cloned = PriceList::where('name', 'Daftar Harga Q2')->firstOrFail();
        $this->assertEquals('DRAFT', $cloned->approval_status);
        $this->assertFalse($cloned->is_active);
        $this->assertEquals(1, $cloned->items()->count());

        $this->actingAs($this->admin)->post(route('price-lists.approve', $cloned->id))->assertRedirect();
        $cloned->refresh();
        $this->assertEquals('APPROVED', $cloned->approval_status);
        $this->assertTrue($cloned->is_active);

        // 2. Free Goods promo auto-attaches bonus line on Sales Order
        app(StockLedgerService::class)->recordEntry(
            warehouseId: $this->whMain->id,
            productId: $this->product->id,
            batchNumber: 'LOT-PROMO-01',
            entryType: 'IN',
            referenceType: 'INITIAL_STOCK',
            referenceId: 2,
            referenceNumber: 'INIT-PRM',
            qtyChange: 50,
            unitCost: 3000,
            userId: $this->admin->id,
            expiryDate: Carbon::now()->addMonths(6)->toDateString()
        );

        ProductPromotion::create([
            'tenant_id' => $this->tenant->id,
            'code' => 'PRM-FREE-1',
            'name' => 'Beli 10 Gratis 1',
            'promo_type' => 'FREE_GOODS',
            'trigger_product_id' => $this->product->id,
            'min_qty' => 10,
            'bonus_product_id' => $this->product->id,
            'bonus_qty' => 1,
            'is_active' => true,
        ]);

        $so = app(CreateSalesOrderService::class)->execute(new CreateSalesOrderDTO(
            branchId: $this->branch->id,
            customerId: $this->customer->id,
            salesmanId: $this->admin->id,
            warehouseId: $this->whMain->id,
            orderDate: now()->toDateString(),
            orderType: 'TAKING_ORDER',
            items: [
                new SalesOrderItemDTO(
                    productId: $this->product->id,
                    productUnitId: $this->baseUnit->id,
                    qtyOrdered: 10,
                    customUnitPrice: 10000
                ),
            ]
        ));

        $this->assertCount(2, $so->items);
        $freeLine = $so->items->firstWhere('is_free_good', true);
        $this->assertNotNull($freeLine);
        $this->assertEquals(1, $freeLine->qty_ordered);
        $this->assertEquals(0.0, (float) $freeLine->net_amount);

        // 3. Route GPS sequence optimization & Unplanned visit < 50m geofence enforcement
        $custFar = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'code' => 'CUST-FAR',
            'name' => 'Toko Jauh',
            'channel' => 'GT',
            'sub_channel' => 'WARUNG',
            'address' => 'Jl. Jauh',
            'city' => 'Jakarta',
            'latitude' => -6.3000000,
            'longitude' => 106.9000000,
            'credit_limit' => 1000000,
            'term_of_payment' => 0,
            'payment_type' => 'CASH',
            'is_active' => true,
        ]);
        $custMid = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'code' => 'CUST-MID',
            'name' => 'Toko Tengah',
            'channel' => 'GT',
            'sub_channel' => 'WARUNG',
            'address' => 'Jl. Tengah',
            'city' => 'Jakarta',
            'latitude' => -6.2050000,
            'longitude' => 106.8050000,
            'credit_limit' => 1000000,
            'term_of_payment' => 0,
            'payment_type' => 'CASH',
            'is_active' => true,
        ]);

        // Auto-generate route_code when omitted
        $this->actingAs($this->admin)->post(route('routes.store'), [
            'branch_id' => $this->branch->id,
            'salesman_id' => $this->admin->id,
            'route_code' => '',
            'route_name' => 'Rute GPS Barat',
            'day_of_week' => 'MONDAY',
            'visit_frequency' => 'WEEKLY',
        ])->assertRedirect(route('routes.index'));

        $route = DB::table('sales_routes')->where('route_name', 'Rute GPS Barat')->first();
        $this->assertStringStartsWith('RT-BRJK-MON-', $route->route_code);

        DB::table('route_customers')->insert([
            ['route_id' => $route->id, 'customer_id' => $this->customer->id, 'sequence_order' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['route_id' => $route->id, 'customer_id' => $custFar->id, 'sequence_order' => 2, 'created_at' => now(), 'updated_at' => now()],
            ['route_id' => $route->id, 'customer_id' => $custMid->id, 'sequence_order' => 3, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->actingAs($this->admin)->post(route('routes.optimize-sequence', $route->id))->assertRedirect();
        $seqMid = DB::table('route_customers')->where('route_id', $route->id)->where('customer_id', $custMid->id)->value('sequence_order');
        $seqFar = DB::table('route_customers')->where('route_id', $route->id)->where('customer_id', $custFar->id)->value('sequence_order');
        $this->assertEquals(2, $seqMid);
        $this->assertEquals(3, $seqFar);

        // Unplanned visit > 50m away must be blocked
        $this->actingAs($this->admin)->post(route('routes.visits.store'), [
            'customer_id' => $this->customer->id,
            'status' => 'VISITED',
            'is_unplanned' => 1,
            'latitude_in' => -6.2050000,
            'longitude_in' => 106.8050000,
        ])->assertSessionHas('error');

        // Unplanned visit within 50m succeeds with has_order = true
        $this->actingAs($this->admin)->post(route('routes.visits.store'), [
            'customer_id' => $this->customer->id,
            'status' => 'VISITED',
            'is_unplanned' => 1,
            'has_order' => 1,
            'latitude_in' => -6.2000100,
            'longitude_in' => 106.8000100,
        ])->assertRedirect(route('routes.index'));

        $this->actingAs($this->admin)->get(route('routes.index'))
            ->assertStatus(200)
            ->assertSee('Strike Rate')
            ->assertSee('Effective Call');
    }

    public function test_credit_note_manual_payment_allocation_exchange_receipt_and_credit_override_workflow(): void
    {
        $so = SalesOrder::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'warehouse_id' => $this->whMain->id,
            'customer_id' => $this->customer->id,
            'salesman_id' => $this->admin->id,
            'so_number' => 'SO-FIN-MAN-1',
            'order_date' => now()->toDateString(),
            'channel' => 'GT',
            'order_type' => 'TAKING_ORDER',
            'status' => 'APPROVED',
            'subtotal' => 2000000,
            'discount_on_invoice' => 0,
            'tax_amount' => 0,
            'grand_total' => 2000000,
        ]);

        $inv1 = Invoice::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'sales_order_id' => $so->id,
            'customer_id' => $this->customer->id,
            'invoice_number' => 'INV-MAN-001',
            'invoice_date' => now()->subDays(10)->toDateString(),
            'due_date' => now()->addDays(4)->toDateString(),
            'subtotal' => 1000000,
            'tax_amount' => 0,
            'grand_total' => 1000000,
            'paid_amount' => 0,
            'balance_due' => 1000000,
            'status' => 'UNPAID',
        ]);

        $inv2 = Invoice::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'sales_order_id' => $so->id,
            'customer_id' => $this->customer->id,
            'invoice_number' => 'INV-MAN-002',
            'invoice_date' => now()->subDays(2)->toDateString(),
            'due_date' => now()->addDays(12)->toDateString(),
            'subtotal' => 1000000,
            'tax_amount' => 0,
            'grand_total' => 1000000,
            'paid_amount' => 0,
            'balance_due' => 1000000,
            'status' => 'UNPAID',
        ]);

        $this->customer->update(['current_credit_used' => 2000000]);

        // 1. Manual payment allocation pays Invoice #2 directly (skipping earlier-due Invoice #1!)
        $paymentService = app(RecordPaymentService::class);
        $paymentService->execute(
            branchId: $this->branch->id,
            customerId: $this->customer->id,
            amount: 600000,
            paymentMethod: 'BANK_TRANSFER',
            bankName: 'Bank Mandiri',
            referenceNoGiro: 'TRF-MAN-02',
            userId: $this->admin->id,
            manualAllocations: [$inv2->id => 600000]
        );

        $inv1->refresh();
        $inv2->refresh();
        $this->assertEquals(1000000.0, (float) $inv1->balance_due);
        $this->assertEquals(400000.0, (float) $inv2->balance_due);
        $this->assertEquals('PARTIAL', $inv2->status);

        // 2. Credit Note applied against Invoice #2 finishes settling remaining Rp 400.000
        $cnService = app(CreditNoteService::class);
        $cn = $cnService->issue(
            branchId: $this->branch->id,
            customerId: $this->customer->id,
            sourceType: 'SALES_RETURN',
            sourceId: 10,
            amount: 400000,
            notes: 'Potongan retur barang rusak',
            userId: $this->admin->id,
            applyImmediatelyToInvoiceId: $inv2->id
        );

        $inv2->refresh();
        $this->assertEquals('APPLIED', $cn->status);
        $this->assertEquals('PAID', $inv2->status);
        $this->assertEquals(0.0, (float) $inv2->balance_due);

        // 3. Printable Tanda Terima Tukar Faktur renders cleanly
        $this->actingAs($this->admin)
            ->get(route('finance.invoices.exchange-receipt', ['customer_id' => $this->customer->id]))
            ->assertStatus(200)
            ->assertSee('Tanda Terima Tukar Faktur')
            ->assertSee('INV-MAN-001');

        // 4. Credit Limit change log + Temporary Credit Override approval raises effectiveCreditLimit()
        $this->actingAs($this->admin)->put(route('customers.update', $this->customer->id), [
            'name' => $this->customer->name,
            'channel' => 'GT',
            'sub_channel' => 'GROSIR',
            'branch_id' => $this->branch->id,
            'address' => $this->customer->address,
            'city' => $this->customer->city,
            'credit_limit' => 6000000,
            'term_of_payment' => 14,
            'payment_type' => 'CREDIT',
            'is_active' => 1,
        ])->assertRedirect(route('customers.index'));

        $this->assertDatabaseHas('customer_credit_logs', [
            'customer_id' => $this->customer->id,
            'change_type' => 'LIMIT_CHANGE',
            'previous_limit' => 5000000,
            'new_limit' => 6000000,
        ]);

        // Request & Approve Temporary Credit Override +2.500.000
        $this->actingAs($this->admin)->post(route('customers.credit-override.request', $this->customer->id), [
            'override_amount' => 2500000,
            'override_expires_at' => now()->addDays(7)->toDateString(),
            'reason' => 'Lonjakan pesanan promo Lebaran',
        ])->assertRedirect(route('customers.show', $this->customer->id));

        $overrideLog = CustomerCreditLog::where('customer_id', $this->customer->id)
            ->where('change_type', 'TEMPORARY_OVERRIDE')
            ->firstOrFail();

        $this->actingAs($this->admin)->post(route('customers.credit-override.approve', $overrideLog->id))
            ->assertRedirect();

        $this->customer->refresh();
        $this->assertEquals(8500000.0, $this->customer->effectiveCreditLimit());
    }
}
