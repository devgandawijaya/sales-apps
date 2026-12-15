<?php

namespace Tests\Feature;

use App\Domain\Customer\Models\Customer;
use App\Domain\Inventory\Models\Stock;
use App\Domain\Inventory\Models\StockOpname;
use App\Domain\Inventory\Models\StockTransfer;
use App\Domain\Organization\Models\Branch;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Pricing\Models\PriceList;
use App\Domain\Pricing\Models\PriceListItem;
use App\Domain\Pricing\Services\PricingEngineService;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductUnit;
use App\Domain\Tenant\Models\Tenant;
use App\Domain\Tenant\TenantContext;
use App\Models\User;
use App\Support\SpreadsheetHelper;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class CatalogAndLogisticsEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected Branch $branch;
    protected Warehouse $whMain;
    protected Warehouse $whDest;
    protected User $admin;
    protected int $categoryId;
    protected Product $product;
    protected ProductUnit $baseUnit;
    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'id' => (string) Str::uuid(),
            'code' => 'TEN-CAT',
            'name' => 'PT Katalog Logistik Nusantara',
            'subdomain' => 'katalog-logistik',
            'status' => 'active',
            'plan_tier' => 'enterprise',
        ]);

        TenantContext::setTenant($this->tenant);

        $this->branch = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'BR-HQ',
            'name' => 'Cabang Pusat',
            'type' => 'HEAD_OFFICE',
            'address' => 'Jl. Industri Raya 10',
            'city' => 'Jakarta Pusat',
            'province' => 'DKI Jakarta',
            'is_active' => true,
        ]);

        $this->whMain = Warehouse::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'code' => 'WH-CENT-01',
            'name' => 'Gudang Pusat Utama',
            'type' => 'CENTRAL_DC',
            'is_active' => true,
        ]);

        $this->whDest = Warehouse::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'code' => 'WH-BR-02',
            'name' => 'Gudang Cabang Barat',
            'type' => 'BRANCH_MAIN',
            'is_active' => true,
        ]);

        $this->admin = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'role_title' => 'SUPERADMIN',
            'name' => 'Arsitek Sistem',
            'email' => 'arsitek@katalog.co.id',
            'password' => bcrypt('password123'),
            'is_active' => true,
            'status' => 'active',
        ]);

        $this->categoryId = DB::table('categories')->insertGetId([
            'code' => 'CAT-FMCG',
            'name' => 'Makanan & Minuman',
            'slug' => 'makanan-minuman',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->product = Product::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'category_id' => $this->categoryId,
            'sku' => 'SKU-ENH-001',
            'name' => 'Kopi Susu Kaleng 240ml',
            'brand' => 'Kopi Jaya',
            'base_uom' => 'KALENG',
            'cost_price' => 5000,
            'is_active' => true,
        ]);

        $this->baseUnit = ProductUnit::create([
            'product_id' => $this->product->id,
            'unit_name' => 'KALENG',
            'conversion_factor' => 1,
            'is_base_unit' => true,
        ]);

        $this->customer = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'code' => 'CUST-RT-01',
            'name' => 'Toko Makmur Jaya',
            'channel' => 'GT',
            'sub_channel' => 'TOKO_SEMBAKO',
            'address' => 'Jl. Raya Bogor 55',
            'city' => 'Jakarta Timur',
            'credit_limit' => 25000000,
            'current_credit_used' => 0,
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

    public function test_transfer_create_and_return_create_pages_render_without_500_error(): void
    {
        Stock::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'warehouse_id' => $this->whMain->id,
            'product_id' => $this->product->id,
            'batch_number' => 'LOT-2026-OK',
            'expiry_date' => Carbon::now()->addMonths(8)->toDateString(),
            'qty_on_hand' => 120,
            'qty_reserved' => 0,
        ]);

        $this->actingAs($this->admin)->get(route('transfers.create'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('returns.create'))->assertStatus(200);
    }

    public function test_transfer_blocks_insufficient_stock_and_prints_surat_jalan(): void
    {
        Stock::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'warehouse_id' => $this->whMain->id,
            'product_id' => $this->product->id,
            'batch_number' => 'LOT-LIMIT-10',
            'expiry_date' => Carbon::now()->addMonths(6)->toDateString(),
            'qty_on_hand' => 10,
            'qty_reserved' => 0,
        ]);

        // Over-transfer should return validation error (not 500)
        $badResp = $this->actingAs($this->admin)->post(route('transfers.store'), [
            'from_warehouse_id' => $this->whMain->id,
            'to_warehouse_id' => $this->whDest->id,
            'items' => [[
                'product_id' => $this->product->id,
                'product_unit_id' => $this->baseUnit->id,
                'batch_number' => 'LOT-LIMIT-10',
                'qty_sent' => 25,
            ]],
        ]);
        $badResp->assertSessionHasErrors('items.0.qty_sent');

        // Valid transfer + print Surat Jalan
        $okResp = $this->actingAs($this->admin)->post(route('transfers.store'), [
            'from_warehouse_id' => $this->whMain->id,
            'to_warehouse_id' => $this->whDest->id,
            'items' => [[
                'product_id' => $this->product->id,
                'product_unit_id' => $this->baseUnit->id,
                'batch_number' => 'LOT-LIMIT-10',
                'qty_sent' => 5,
            ]],
        ]);
        $okResp->assertRedirect();
        $transfer = StockTransfer::latest('id')->firstOrFail();

        $this->actingAs($this->admin)
            ->get(route('transfers.print', $transfer->id))
            ->assertStatus(200)
            ->assertSee($transfer->transfer_number);
    }

    public function test_product_excel_xlsx_import_upserts_valid_rows_and_reports_invalid_rows(): void
    {
        $binary = SpreadsheetHelper::buildXlsxBinary(
            ['sku', 'name', 'category_code', 'brand', 'base_uom', 'cost_price', 'barcode', 'package_uom', 'conversion_factor'],
            [
                ['SKU-XLS-NEW', 'Susu UHT 1L', 'CAT-FMCG', 'Dairy Fresh', 'PCS', 14500, '8991112223334', 'KARTON', 12],
                ['SKU-XLS-BAD', 'Produk UOM Salah', 'CAT-FMCG', 'Test', 'SATUAN_ASAL', 5000, '', '', ''],
            ]
        );

        $tmpPath = tempnam(sys_get_temp_dir(), 'prod_imp_') . '.xlsx';
        file_put_contents($tmpPath, $binary);

        $upload = new UploadedFile($tmpPath, 'produk.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $resp = $this->actingAs($this->admin)->post(route('products.import'), [
            'import_file' => $upload,
        ]);

        @unlink($tmpPath);

        $resp->assertRedirect(route('products.index'));
        $resp->assertSessionHas('import_errors');
        $this->assertDatabaseHas('products', ['sku' => 'SKU-XLS-NEW', 'base_uom' => 'PCS']);
        $this->assertDatabaseMissing('products', ['sku' => 'SKU-XLS-BAD']);
    }

    public function test_product_image_upload_stores_thumbnail_and_gallery(): void
    {
        Storage::fake('public');

        $resp = $this->actingAs($this->admin)->post(route('products.store'), [
            'sku' => 'SKU-IMG-01',
            'name' => 'Produk Dengan Foto',
            'category_id' => $this->categoryId,
            'base_uom' => 'BOTOL',
            'cost_price' => 4000,
            'image' => UploadedFile::fake()->image('utama.jpg', 400, 400),
        ]);

        $resp->assertRedirect(route('products.index'));
        $created = Product::where('sku', 'SKU-IMG-01')->firstOrFail();
        $this->assertNotNull($created->image_path);
        $this->assertCount(1, $created->images);
    }

    public function test_price_list_tiered_discount_and_excel_import_work_with_pricing_engine(): void
    {
        $priceList = PriceList::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'PL-GT-STD',
            'name' => 'Harga GT Standar',
            'channel_type' => 'GT',
            'currency' => 'IDR',
            'valid_from' => now()->subDay()->toDateString(),
            'is_active' => true,
        ]);

        $binary = SpreadsheetHelper::buildXlsxBinary(
            ['sku', 'unit_name', 'min_quantity', 'unit_price', 'discount_percent', 'discount_nominal'],
            [
                ['SKU-ENH-001', 'KALENG', 1, 10000, 10, 500],
            ]
        );
        $tmpPath = tempnam(sys_get_temp_dir(), 'price_imp_') . '.xlsx';
        file_put_contents($tmpPath, $binary);
        $upload = new UploadedFile($tmpPath, 'harga.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $resp = $this->actingAs($this->admin)->post(route('price-lists.items.import', $priceList->id), [
            'import_file' => $upload,
        ]);
        @unlink($tmpPath);

        $resp->assertRedirect(route('price-lists.show', $priceList->id));
        $this->assertDatabaseHas('price_list_items', [
            'price_list_id' => $priceList->id,
            'product_id' => $this->product->id,
            'unit_price' => 10000,
            'discount_percent' => 10,
            'discount_nominal' => 500,
        ]);

        // PricingEngineService should resolve net price: 10000 * (1 - 10%) - 500 = 8500
        $resolved = app(PricingEngineService::class)->resolvePriceFromList($this->customer, $this->product, $this->baseUnit, 1);
        $this->assertEquals(8500.0, $resolved);
    }

    public function test_route_plan_creation_and_store_mapping_workflow(): void
    {
        $this->actingAs($this->admin)->post(route('routes.store'), [
            'branch_id' => $this->branch->id,
            'salesman_id' => $this->admin->id,
            'route_code' => 'RT-SENIN-01',
            'route_name' => 'Rute Jakarta Timur',
            'day_of_week' => 'MONDAY',
            'visit_frequency' => 'WEEKLY',
        ])->assertRedirect(route('routes.index'));

        $routeId = DB::table('sales_routes')->where('route_code', 'RT-SENIN-01')->value('id');
        $this->assertNotNull($routeId);

        $this->actingAs($this->admin)->post(route('routes.customers.attach', $routeId), [
            'customer_id' => $this->customer->id,
            'sequence_order' => 1,
        ])->assertRedirect(route('routes.index'));

        $this->assertDatabaseHas('route_customers', [
            'route_id' => $routeId,
            'customer_id' => $this->customer->id,
            'sequence_order' => 1,
        ]);

        $this->actingAs($this->admin)->get(route('routes.index'))
            ->assertStatus(200)
            ->assertSee('Toko Makmur Jaya');
    }

    public function test_warehouse_crud_product_assignment_and_autocomplete_api(): void
    {
        // Create Warehouse
        $this->actingAs($this->admin)->post(route('warehouses.store'), [
            'branch_id' => $this->branch->id,
            'code' => 'WH-SBY-NEW',
            'name' => 'Gudang Baru Surabaya',
            'type' => 'BRANCH_MAIN',
            'pic_name' => 'Budi Gudang',
            'pic_phone' => '08123456789',
            'address' => 'Jl. Rungkut Industri 1',
        ])->assertRedirect(route('warehouses.index'));

        $newWh = Warehouse::where('code', 'WH-SBY-NEW')->firstOrFail();

        // Autocomplete API
        $this->actingAs($this->admin)
            ->getJson(route('api.warehouses.search', ['q' => 'SBY']))
            ->assertStatus(200)
            ->assertJsonFragment(['code' => 'WH-SBY-NEW', 'name' => 'Gudang Baru Surabaya']);

        // Assign product + initial stock via immutable ledger
        $this->actingAs($this->admin)->post(route('inventory.assign-product'), [
            'warehouse_id' => $newWh->id,
            'product_id' => $this->product->id,
            'min_stock' => 20,
            'max_stock' => 200,
            'rack_location' => 'RACK-A1',
            'initial_qty' => 50,
            'batch_number' => 'LOT-INIT-01',
            'expiry_date' => Carbon::now()->addDays(25)->toDateString(),
        ])->assertRedirect();

        $this->assertDatabaseHas('warehouse_products', [
            'warehouse_id' => $newWh->id,
            'product_id' => $this->product->id,
            'min_stock' => 20,
            'rack_location' => 'RACK-A1',
        ]);
        $this->assertDatabaseHas('stocks', [
            'warehouse_id' => $newWh->id,
            'product_id' => $this->product->id,
            'batch_number' => 'LOT-INIT-01',
            'qty_on_hand' => 50,
        ]);

        // Expiry alerts filter, print & export
        $this->actingAs($this->admin)
            ->get(route('inventory.expiry-alerts', ['severity' => 'CRITICAL', 'search' => 'LOT-INIT-01']))
            ->assertStatus(200)
            ->assertSee('Prioritas Ekstrem FEFO');

        $this->actingAs($this->admin)
            ->get(route('inventory.expiry-alerts.print'))
            ->assertStatus(200);

        $this->actingAs($this->admin)
            ->get(route('inventory.expiry-alerts.export'))
            ->assertStatus(200);
    }
}
