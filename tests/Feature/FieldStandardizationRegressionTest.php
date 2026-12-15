<?php

namespace Tests\Feature;

use App\Domain\Customer\Models\Customer;
use App\Domain\Inventory\Models\Stock;
use App\Domain\Inventory\Models\StockTransfer;
use App\Domain\Organization\Models\Branch;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductUnit;
use App\Domain\Sales\Models\DeliveryOrder;
use App\Domain\Sales\Models\Invoice;
use App\Domain\Sales\Models\Payment;
use App\Domain\Sales\Models\SalesOrder;
use App\Domain\Security\Models\Permission;
use App\Domain\Security\Models\Role;
use App\Domain\Tenant\Models\Tenant;
use App\Domain\Tenant\TenantContext;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class FieldStandardizationRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected Branch $branch;
    protected Warehouse $whMain;
    protected Warehouse $whDest;
    protected User $admin;
    protected int $categoryId;
    protected Customer $customerGt;
    protected Customer $customerMt;
    protected Product $product;
    protected ProductUnit $baseUnit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'id' => (string) Str::uuid(),
            'code' => 'TEN-STD',
            'name' => 'PT Distribusi Standar Indonesia',
            'subdomain' => 'dist-standar',
            'status' => 'active',
            'plan_tier' => 'enterprise',
        ]);

        TenantContext::setTenant($this->tenant);

        $this->branch = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'BR-JKT',
            'name' => 'Cabang Jakarta',
            'type' => 'BRANCH',
            'address' => 'Jl. Sudirman No. 1',
            'city' => 'Jakarta Pusat',
            'province' => 'DKI Jakarta',
            'is_active' => true,
        ]);

        $this->whMain = Warehouse::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'code' => 'WH-MAIN',
            'name' => 'Gudang Utama',
            'type' => 'BRANCH_MAIN',
            'is_active' => true,
        ]);

        $this->whDest = Warehouse::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'code' => 'WH-DEST',
            'name' => 'Gudang Tujuan',
            'type' => 'BRANCH_MAIN',
            'is_active' => true,
        ]);

        $this->admin = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'role_title' => 'SUPERADMIN',
            'name' => 'Admin Standar',
            'email' => 'admin.std@dist.co.id',
            'password' => bcrypt('password123'),
            'is_active' => true,
            'status' => 'active',
        ]);

        $this->categoryId = DB::table('categories')->insertGetId([
            'code' => 'CAT-STD',
            'name' => 'Minuman',
            'slug' => 'minuman',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->customerGt = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'code' => 'CUST-GT-01',
            'name' => 'Toko Berkah',
            'channel' => 'GT',
            'sub_channel' => 'TOKO_SEMBAKO',
            'address' => 'Jl. Pasar Baru 1',
            'city' => 'Jakarta Pusat',
            'credit_limit' => 50000000,
            'current_credit_used' => 0,
            'term_of_payment' => 14,
            'payment_type' => 'CREDIT',
            'is_active' => true,
        ]);

        $this->customerMt = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'code' => 'CUST-MT-01',
            'name' => 'Supermarket Maju',
            'channel' => 'MT',
            'sub_channel' => 'SUPERMARKET',
            'address' => 'Jl. Thamrin 99',
            'city' => 'Jakarta Pusat',
            'credit_limit' => 200000000,
            'current_credit_used' => 0,
            'term_of_payment' => 30,
            'payment_type' => 'CREDIT',
            'is_active' => true,
        ]);

        $this->product = Product::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'category_id' => $this->categoryId,
            'sku' => 'SKU-STD-001',
            'name' => 'Air Mineral 600ml',
            'base_uom' => 'BOTOL',
            'cost_price' => 2500,
            'is_active' => true,
        ]);

        $this->baseUnit = ProductUnit::create([
            'product_id' => $this->product->id,
            'unit_name' => 'BOTOL',
            'conversion_factor' => 1,
            'is_base_unit' => true,
        ]);
    }

    protected function tearDown(): void
    {
        TenantContext::clear();
        parent::tearDown();
    }

    public function test_product_rejects_unstandardized_free_text_base_uom(): void
    {
        $response = $this->actingAs($this->admin)->post(route('products.store'), [
            'sku' => 'SKU-BAD-UOM',
            'name' => 'Produk Satuan Asal',
            'category_id' => $this->categoryId,
            'base_uom' => 'BTL_NGASAL',
            'cost_price' => 5000,
            'is_active' => true,
        ]);

        $response->assertSessionHasErrors('base_uom');
        $this->assertDatabaseMissing('products', ['sku' => 'SKU-BAD-UOM']);
    }

    public function test_product_accepts_standardized_base_uom_and_packaging_uom(): void
    {
        $response = $this->actingAs($this->admin)->post(route('products.store'), [
            'sku' => 'sku-good-01',
            'name' => 'Teh Botol 350ml',
            'category_id' => $this->categoryId,
            'base_uom' => 'botol',
            'cost_price' => 3500,
            'is_active' => true,
            'units' => [
                ['unit_name' => 'DUS', 'conversion_factor' => 24],
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', [
            'sku' => 'SKU-GOOD-01',
            'base_uom' => 'BOTOL',
        ]);
    }

    public function test_price_list_rejects_unstandardized_currency(): void
    {
        $response = $this->actingAs($this->admin)->post(route('price-lists.store'), [
            'code' => 'PL-USD-TEST',
            'name' => 'Daftar Harga USD',
            'channel_type' => 'ALL',
            'currency' => 'USD',
            'is_active' => true,
        ]);

        $response->assertSessionHasErrors('currency');
        $this->assertDatabaseMissing('price_lists', ['code' => 'PL-USD-TEST']);
    }

    public function test_customer_rejects_invalid_sub_channel_and_forces_zero_top_for_cash(): void
    {
        $badResponse = $this->actingAs($this->admin)->post(route('customers.store'), [
            'branch_id' => $this->branch->id,
            'code' => 'CUST-BAD-SUB',
            'name' => 'Toko Invalid Subchannel',
            'channel' => 'GT',
            'sub_channel' => 'WARUNG_NGASAL_123',
            'address' => 'Jl. Test 1',
            'city' => 'Jakarta Pusat',
            'credit_limit' => 1000000,
            'term_of_payment' => 14,
            'payment_type' => 'CREDIT',
        ]);

        $badResponse->assertSessionHasErrors('sub_channel');

        $goodResponse = $this->actingAs($this->admin)->post(route('customers.store'), [
            'branch_id' => $this->branch->id,
            'code' => 'CUST-CASH-01',
            'name' => 'Warung Tunai',
            'channel' => 'GT',
            'sub_channel' => 'WARUNG',
            'address' => 'Jl. Tunai 1',
            'city' => 'Jakarta Pusat',
            'credit_limit' => 0,
            'term_of_payment' => 30,
            'payment_type' => 'CASH',
        ]);

        $goodResponse->assertRedirect();
        $goodResponse->assertSessionHasNoErrors();
        $this->assertDatabaseHas('customers', [
            'name' => 'Warung Tunai',
            'payment_type' => 'CASH',
            'term_of_payment' => 0,
        ]);
    }

    public function test_sales_order_rejects_invalid_order_type_and_requires_mt_po_number(): void
    {
        $invalidType = $this->actingAs($this->admin)->post(route('sales.store'), [
            'branch_id' => $this->branch->id,
            'warehouse_id' => $this->whMain->id,
            'customer_id' => $this->customerGt->id,
            'order_type' => 'ASAL_ORDER',
            'product_id' => $this->product->id,
            'product_unit_id' => $this->baseUnit->id,
            'qty_ordered' => 5,
        ]);

        $invalidType->assertSessionHasErrors('order_type');

        $missingMtPo = $this->actingAs($this->admin)->post(route('sales.store'), [
            'branch_id' => $this->branch->id,
            'warehouse_id' => $this->whMain->id,
            'customer_id' => $this->customerMt->id,
            'order_type' => 'MODERN_TRADE_PO',
            'product_id' => $this->product->id,
            'product_unit_id' => $this->baseUnit->id,
            'qty_ordered' => 5,
        ]);

        $missingMtPo->assertSessionHas('error');
    }

    public function test_cash_payment_clears_bank_metadata_and_giro_can_be_cleared_via_http(): void
    {
        $so = SalesOrder::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'warehouse_id' => $this->whMain->id,
            'customer_id' => $this->customerGt->id,
            'salesman_id' => $this->admin->id,
            'so_number' => 'SO-STD-001',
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
            'customer_id' => $this->customerGt->id,
            'invoice_number' => 'INV-STD-001',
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

        $this->customerGt->update(['current_credit_used' => 1110000]);

        // 1. CASH payment must scrub bank_name even if sent in request
        $cashResp = $this->actingAs($this->admin)->post(route('finance.payments.store'), [
            'branch_id' => $this->branch->id,
            'customer_id' => $this->customerGt->id,
            'amount' => 500000,
            'payment_method' => 'CASH',
            'bank_name' => 'Bank Central Asia (BCA)',
            'reference_no_giro' => 'SHOULD-BE-CLEARED',
        ]);

        $cashResp->assertRedirect(route('finance.index'));
        $cashPayment = Payment::where('payment_method', 'CASH')->latest('id')->first();
        $this->assertNotNull($cashPayment);
        $this->assertNull($cashPayment->bank_name);
        $this->assertNull($cashPayment->reference_no_giro);
        $this->assertEquals('CLEARED', $cashPayment->giro_status);

        $invoice->refresh();
        $this->assertEquals(610000.0, (float) $invoice->balance_due);
        $this->assertEquals('PARTIAL', $invoice->status);

        // 2. GIRO payment requires giro_due_date and stays PENDING until cleared via HTTP endpoint
        $giroResp = $this->actingAs($this->admin)->post(route('finance.payments.store'), [
            'branch_id' => $this->branch->id,
            'customer_id' => $this->customerGt->id,
            'amount' => 610000,
            'payment_method' => 'GIRO',
            'bank_name' => 'Bank Mandiri',
            'reference_no_giro' => 'BG-998877',
            'giro_due_date' => now()->addDays(7)->toDateString(),
        ]);

        $giroResp->assertRedirect(route('finance.index'));
        $giroPayment = Payment::where('payment_method', 'GIRO')->latest('id')->first();
        $this->assertNotNull($giroPayment);
        $this->assertEquals('PENDING', $giroPayment->giro_status);

        // Invoice must still be PARTIAL before Giro clears
        $invoice->refresh();
        $this->assertEquals('PARTIAL', $invoice->status);
        $this->assertEquals(610000.0, (float) $invoice->balance_due);

        // 3. Clear Giro via new HTTP endpoint
        $clearResp = $this->actingAs($this->admin)->post(route('finance.payments.clear-giro', $giroPayment->id));
        $clearResp->assertRedirect(route('finance.index'));

        $giroPayment->refresh();
        $invoice->refresh();
        $this->assertEquals('CLEARED', $giroPayment->giro_status);
        $this->assertEquals('PAID', $invoice->status);
        $this->assertEquals(0.0, (float) $invoice->balance_due);
    }

    public function test_warehouse_transfer_preserves_authoritative_stock_batch_expiry_date(): void
    {
        $realExpiry = Carbon::now()->addMonths(4)->toDateString();
        $fakeExpiry = Carbon::now()->addYears(5)->toDateString();

        Stock::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'warehouse_id' => $this->whMain->id,
            'product_id' => $this->product->id,
            'batch_number' => 'LOT-REAL-FEFO',
            'expiry_date' => $realExpiry,
            'qty_on_hand' => 100,
            'qty_reserved' => 0,
        ]);

        $response = $this->actingAs($this->admin)->post(route('transfers.store'), [
            'from_warehouse_id' => $this->whMain->id,
            'to_warehouse_id' => $this->whDest->id,
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'product_unit_id' => $this->baseUnit->id,
                    'batch_number' => 'LOT-REAL-FEFO',
                    'expiry_date' => $fakeExpiry,
                    'qty_sent' => 20,
                ],
            ],
        ]);

        $response->assertRedirect();
        $transfer = StockTransfer::with('items')->latest('id')->first();
        $this->assertNotNull($transfer);
        $this->assertEquals($realExpiry, $transfer->items->first()->expiry_date->toDateString());
    }

    public function test_tenant_registration_blocks_reserved_subdomains(): void
    {
        $response = $this->post(route('tenant.register.post'), [
            'company_name' => 'PT Reserved Test',
            'subdomain' => 'Admin',
            'address' => 'Jl. Merdeka 1',
            'city' => 'Jakarta Pusat',
            'province' => 'DKI Jakarta',
            'admin_name' => 'Owner Test',
            'admin_email' => 'owner.reserved@test.co.id',
            'admin_password' => 'password123',
            'admin_password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('subdomain');
    }
}
