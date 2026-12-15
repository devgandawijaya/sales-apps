<?php

namespace Tests\Feature;

use App\Domain\Customer\Models\Customer;
use App\Domain\Customer\Services\CreditLimitService;
use App\Domain\Inventory\Models\Stock;
use App\Domain\Inventory\Services\StockLedgerService;
use App\Domain\Organization\Models\Branch;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Product\Models\Category;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductUnit;
use App\Domain\Sales\Models\DeliveryOrder;
use App\Domain\Sales\Models\SalesOrder;
use App\Domain\Sales\Models\SalesOrderItem;
use App\Domain\Sales\Models\SalesQuotation;
use App\Domain\Sales\Models\SalesReturn;
use App\Domain\Sales\Services\ApproveSalesOrderService;
use App\Domain\Sales\Services\CreateDeliveryOrderService;
use App\Domain\Tenant\Models\Tenant;
use App\Domain\Tenant\TenantContext;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

class SalesO2cEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected Branch $branchA;
    protected Branch $branchB;
    protected Warehouse $warehouse;
    protected User $admin;
    protected Category $category;
    protected Product $prodPpn;
    protected ProductUnit $unitPpn;
    protected Product $prodNonPpn;
    protected ProductUnit $unitNonPpn;
    protected Customer $customerGt;
    protected Customer $customerMt;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'id' => (string) Str::uuid(),
            'code' => 'TEN-O2C',
            'name' => 'PT Penjualan Distribusi Prima',
            'subdomain' => 'o2c-prima',
            'status' => 'active',
            'plan_tier' => 'enterprise',
        ]);
        TenantContext::setTenant($this->tenant);

        $this->branchA = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'BR-A',
            'name' => 'Cabang Barat',
            'type' => 'HEAD_OFFICE',
            'address' => 'Jl. Barat 1',
            'city' => 'Jakarta Barat',
            'province' => 'DKI Jakarta',
            'is_active' => true,
        ]);

        $this->branchB = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'BR-B',
            'name' => 'Cabang Timur',
            'type' => 'BRANCH',
            'address' => 'Jl. Timur 2',
            'city' => 'Jakarta Timur',
            'province' => 'DKI Jakarta',
            'is_active' => true,
        ]);

        $this->warehouse = Warehouse::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branchA->id,
            'code' => 'WH-O2C',
            'name' => 'Gudang O2C Utama',
            'type' => 'CENTRAL_DC',
            'is_active' => true,
        ]);

        $this->admin = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branchA->id,
            'role_title' => 'SUPERADMIN',
            'name' => 'Budi Sales Manager',
            'email' => 'budi@o2c-prima.co.id',
            'password' => bcrypt('password123'),
            'is_active' => true,
            'status' => 'active',
        ]);

        $this->category = Category::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'FOOD',
            'name' => 'Sembako & Makanan',
            'slug' => 'sembako-makanan',
            'is_active' => true,
        ]);

        $this->prodPpn = Product::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'category_id' => $this->category->id,
            'sku' => 'SKU-PPN-01',
            'name' => 'Biskuit Kaleng PPN',
            'base_uom' => 'KALENG',
            'cost_price' => 8000,
            'is_taxable' => true,
            'tax_category' => 'PPN',
            'tax_rate' => 11.00,
            'is_active' => true,
        ]);
        $this->unitPpn = ProductUnit::create([
            'product_id' => $this->prodPpn->id,
            'unit_name' => 'KALENG',
            'conversion_factor' => 1,
            'is_base_unit' => true,
            'hierarchy_level' => 1,
        ]);

        $this->prodNonPpn = Product::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'category_id' => $this->category->id,
            'sku' => 'SKU-NONPPN-01',
            'name' => 'Beras Premium Bebas PPN',
            'base_uom' => 'SAK',
            'cost_price' => 40000,
            'is_taxable' => false,
            'tax_category' => 'NON_PPN',
            'tax_rate' => 0.00,
            'is_active' => true,
        ]);
        $this->unitNonPpn = ProductUnit::create([
            'product_id' => $this->prodNonPpn->id,
            'unit_name' => 'SAK',
            'conversion_factor' => 1,
            'is_base_unit' => true,
            'hierarchy_level' => 1,
        ]);

        $this->customerGt = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branchA->id,
            'code' => 'CUST-O2C-GT',
            'name' => 'Toko Barokah GT',
            'channel' => 'GT',
            'sub_channel' => 'GROSIR',
            'address' => 'Jl. Raya 1',
            'city' => 'Jakarta Barat',
            'credit_limit' => 2000000,
            'current_credit_used' => 0,
            'term_of_payment' => 14,
            'payment_type' => 'CREDIT',
            'is_active' => true,
        ]);

        $this->customerMt = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branchB->id,
            'code' => 'CUST-O2C-MT',
            'name' => 'Supermarket Maju MT',
            'channel' => 'MT',
            'sub_channel' => 'SUPERMARKET',
            'address' => 'Jl. Raya 2',
            'city' => 'Jakarta Timur',
            'credit_limit' => 50000000,
            'current_credit_used' => 0,
            'term_of_payment' => 30,
            'payment_type' => 'CREDIT',
            'is_active' => true,
        ]);

        // Seed inventory for both products
        $ledger = app(StockLedgerService::class);
        $ledger->recordEntry(
            warehouseId: $this->warehouse->id,
            productId: $this->prodPpn->id,
            batchNumber: 'LOT-PPN-01',
            entryType: 'IN',
            referenceType: 'INITIAL_STOCK',
            referenceId: 1,
            referenceNumber: 'INIT-PPN',
            qtyChange: 100,
            unitCost: 8000,
            userId: $this->admin->id,
            expiryDate: Carbon::now()->addMonths(8)->toDateString()
        );
        $ledger->recordEntry(
            warehouseId: $this->warehouse->id,
            productId: $this->prodNonPpn->id,
            batchNumber: 'LOT-NONPPN-01',
            entryType: 'IN',
            referenceType: 'INITIAL_STOCK',
            referenceId: 2,
            referenceNumber: 'INIT-NONPPN',
            qtyChange: 100,
            unitCost: 40000,
            userId: $this->admin->id,
            expiryDate: Carbon::now()->addMonths(8)->toDateString()
        );
    }

    protected function tearDown(): void
    {
        TenantContext::clear();
        parent::tearDown();
    }

    public function test_multi_item_sales_order_filter_and_csv_export_with_po_mt_and_salesman(): void
    {
        // Create Multi-Item Sales Order for MT customer via HTTP items[]
        $this->actingAs($this->admin)->post(route('sales.store'), [
            'branch_id' => $this->branchB->id,
            'customer_id' => $this->customerMt->id,
            'warehouse_id' => $this->warehouse->id,
            'order_type' => 'MODERN_TRADE_PO',
            'po_number_mt' => 'PO-MT-2026-888',
            'items' => [
                [
                    'product_id' => $this->prodPpn->id,
                    'product_unit_id' => $this->unitPpn->id,
                    'qty_ordered' => 10, // cost 8000 * 1.25 = 10000 * 10 = 100000 -> PPN 11% = 11000
                    'discount_percent_1' => 0,
                ],
                [
                    'product_id' => $this->prodNonPpn->id,
                    'product_unit_id' => $this->unitNonPpn->id,
                    'qty_ordered' => 5, // cost 40000 * 1.25 = 50000 * 5 = 250000 -> NON_PPN = 0
                    'discount_percent_1' => 0,
                ],
            ],
        ])->assertRedirect();

        $so = SalesOrder::with('items')->where('po_number_mt', 'PO-MT-2026-888')->firstOrFail();
        $this->assertCount(2, $so->items);
        $this->assertEquals(350000.0, (float) $so->subtotal);
        $this->assertEquals(11000.0, (float) $so->tax_amount); // Only PPN SKU taxed!
        $this->assertEquals(361000.0, (float) $so->grand_total);

        // Filter SO list by branch_id and date_from/date_to
        $this->actingAs($this->admin)
            ->get(route('sales.index', ['branch_id' => $this->branchB->id, 'date_from' => now()->toDateString(), 'date_to' => now()->toDateString()]))
            ->assertStatus(200)
            ->assertSee($so->so_number);

        $this->actingAs($this->admin)
            ->get(route('sales.index', ['branch_id' => $this->branchA->id]))
            ->assertStatus(200)
            ->assertDontSee($so->so_number);

        // Filter Approvals queue by branch_id
        $this->actingAs($this->admin)
            ->get(route('sales.approvals.index', ['branch_id' => $this->branchB->id]))
            ->assertStatus(200)
            ->assertSee($so->so_number);

        // CSV Export includes po_number_mt and salesman_name
        $csvResponse = $this->actingAs($this->admin)
            ->get(route('sales.export', ['branch_id' => $this->branchB->id]));
        $csvResponse->assertStatus(200);
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString('No. PO Modern Trade', $csvContent);
        $this->assertStringContainsString('PO-MT-2026-888', $csvContent);
        $this->assertStringContainsString('Budi Sales Manager', $csvContent);
    }

    public function test_quotation_uses_per_sku_tax_rate_matching_sales_order(): void
    {
        $this->actingAs($this->admin)->post(route('quotations.store'), [
            'branch_id' => $this->branchA->id,
            'customer_id' => $this->customerGt->id,
            'quotation_date' => now()->toDateString(),
            'expiry_date' => now()->addDays(7)->toDateString(),
            'items' => [
                [
                    'product_id' => $this->prodPpn->id,
                    'product_unit_id' => $this->unitPpn->id,
                    'qty_ordered' => 10,
                    'custom_unit_price' => 10000, // 100.000 -> tax 11.000
                ],
                [
                    'product_id' => $this->prodNonPpn->id,
                    'product_unit_id' => $this->unitNonPpn->id,
                    'qty_ordered' => 4,
                    'custom_unit_price' => 50000, // 200.000 -> tax 0
                ],
            ],
        ])->assertRedirect();

        $quote = SalesQuotation::latest('id')->firstOrFail();
        $this->assertEquals(300000.0, (float) $quote->subtotal);
        $this->assertEquals(11000.0, (float) $quote->tax_amount); // NOT 33.000!
        $this->assertEquals(311000.0, (float) $quote->grand_total);
    }

    public function test_draft_so_approval_respects_effective_credit_limit_with_temporary_override(): void
    {
        // Customer base limit = 2.000.000, order grand_total = 3.000.000 -> must FAIL before override
        $draftSo = SalesOrder::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branchA->id,
            'warehouse_id' => $this->warehouse->id,
            'customer_id' => $this->customerGt->id,
            'salesman_id' => $this->admin->id,
            'so_number' => 'SO-DRAFT-OVR-1',
            'order_date' => now()->toDateString(),
            'channel' => 'GT',
            'order_type' => 'TAKING_ORDER',
            'status' => 'DRAFT',
            'payment_term_days' => 14,
            'subtotal' => 3000000,
            'discount_on_invoice' => 0,
            'tax_amount' => 0,
            'grand_total' => 3000000,
        ]);
        SalesOrderItem::create([
            'sales_order_id' => $draftSo->id,
            'product_id' => $this->prodNonPpn->id,
            'product_unit_id' => $this->unitNonPpn->id,
            'conversion_factor' => 1,
            'qty_ordered' => 10,
            'qty_in_base_uom' => 10,
            'qty_delivered_base_uom' => 0,
            'unit_price' => 300000,
            'gross_amount' => 3000000,
            'net_amount' => 3000000,
        ]);

        // Approve temporary override +1.500.000 -> effectiveCreditLimit = 3.500.000
        $creditSvc = app(CreditLimitService::class);
        $ovr = $creditSvc->requestTemporaryOverride(
            $this->customerGt->id,
            1500000,
            now()->addDays(5)->toDateString(),
            'Kenaikan plafon sementara event lebaran',
            $this->admin->id
        );
        $creditSvc->approveTemporaryOverride($ovr->id, $this->admin->id);

        // Now approving DRAFT SO succeeds cleanly using effectiveCreditLimit()!
        $approved = app(ApproveSalesOrderService::class)->execute($draftSo->id, $this->admin->id, 'Approved via override');
        $this->assertEquals('APPROVED', $approved->status);
    }

    public function test_partial_delivery_order_and_so_cancellation_before_and_after_do(): void
    {
        // Create SO with 20 units
        $this->actingAs($this->admin)->post(route('sales.store'), [
            'branch_id' => $this->branchA->id,
            'customer_id' => $this->customerGt->id,
            'warehouse_id' => $this->warehouse->id,
            'order_type' => 'TAKING_ORDER',
            'items' => [[
                'product_id' => $this->prodPpn->id,
                'product_unit_id' => $this->unitPpn->id,
                'qty_ordered' => 20,
            ]],
        ])->assertRedirect();

        $so1 = SalesOrder::with('items')->latest('id')->firstOrFail();
        app(ApproveSalesOrderService::class)->execute($so1->id, $this->admin->id);

        // 1. Cancel APPROVED SO #1 before any DO exists -> releases stock & credit!
        $this->actingAs($this->admin)->post(route('sales.cancel', $so1->id), [
            'cancellation_reason' => 'Pelanggan meminta pembatalan pesanan sebelum kirim',
        ])->assertRedirect(route('sales.show', $so1->id));

        $so1->refresh();
        $this->customerGt->refresh();
        $stock = Stock::where('warehouse_id', $this->warehouse->id)->where('product_id', $this->prodPpn->id)->first();
        $this->assertEquals('CANCELLED', $so1->status);
        $this->assertEquals(0, (int) $stock->qty_reserved);
        $this->assertEquals(0.0, (float) $this->customerGt->current_credit_used);

        // 2. Create SO #2 (20 units), approve, then ship PARTIAL DO #1 (8 units) -> PROCESSING
        $this->actingAs($this->admin)->post(route('sales.store'), [
            'branch_id' => $this->branchA->id,
            'customer_id' => $this->customerGt->id,
            'warehouse_id' => $this->warehouse->id,
            'order_type' => 'TAKING_ORDER',
            'items' => [[
                'product_id' => $this->prodPpn->id,
                'product_unit_id' => $this->unitPpn->id,
                'qty_ordered' => 20,
            ]],
        ])->assertRedirect();

        $so2 = SalesOrder::with('items')->latest('id')->firstOrFail();
        app(ApproveSalesOrderService::class)->execute($so2->id, $this->admin->id);
        $so2Item = $so2->items->first();

        $do1 = app(CreateDeliveryOrderService::class)->execute(
            salesOrderId: $so2->id,
            driverName: 'Supir 1',
            vehiclePlateNumber: 'B 1111 AA',
            itemQuantities: [$so2Item->id => 8]
        );
        $so2->refresh();
        $so2Item->refresh();
        $this->assertEquals('PROCESSING', $so2->status);
        $this->assertEquals(8, (int) $so2Item->qty_delivered_base_uom);

        // Attempt to cancel SO #2 after DO exists MUST be blocked!
        $blocked = false;
        try {
            app(ApproveSalesOrderService::class)->cancelSalesOrder($so2->id, $this->admin->id, 'Coba batal setelah DO');
        } catch (InvalidArgumentException) {
            $blocked = true;
        }
        $this->assertTrue($blocked);

        // Ship remaining 12 units -> DO #2 completes SO -> DELIVERED
        $do2 = app(CreateDeliveryOrderService::class)->execute(
            salesOrderId: $so2->id,
            driverName: 'Supir 2',
            vehiclePlateNumber: 'B 2222 BB',
            itemQuantities: [$so2Item->id => 12]
        );
        $so2->refresh();
        $this->assertEquals('DELIVERED', $so2->status);
        $this->assertEquals(2, DeliveryOrder::where('sales_order_id', $so2->id)->count());
    }

    public function test_multi_item_sales_return_and_reject_return_with_audit_log(): void
    {
        // Create Multi-Item Sales Return via HTTP items[]
        $this->actingAs($this->admin)->post(route('returns.store'), [
            'branch_id' => $this->branchA->id,
            'customer_id' => $this->customerGt->id,
            'warehouse_id' => $this->warehouse->id,
            'return_type' => 'GOOD_STOCK',
            'items' => [
                [
                    'product_id' => $this->prodPpn->id,
                    'product_unit_id' => $this->unitPpn->id,
                    'batch_number' => 'LOT-PPN-01',
                    'qty' => 2,
                    'unit_price' => 10000,
                    'reason' => 'Kelebihan kirim dari pesanan',
                ],
                [
                    'product_id' => $this->prodNonPpn->id,
                    'product_unit_id' => $this->unitNonPpn->id,
                    'batch_number' => 'LOT-NONPPN-01',
                    'qty' => 1,
                    'unit_price' => 50000,
                    'reason' => 'Salah kirim produk atau varian',
                ],
            ],
        ])->assertRedirect();

        $ret = SalesReturn::with('items')->latest('id')->firstOrFail();
        $this->assertCount(2, $ret->items);
        $this->assertEquals(70000.0, (float) $ret->total_amount);
        $this->assertEquals('PENDING', $ret->status);

        // Reject Return with mandatory reason + audit log
        $this->actingAs($this->admin)->post(route('returns.reject', $ret->id), [
            'reason' => 'Segel kemasan sudah dibuka oleh toko pelanggan',
        ])->assertRedirect(route('returns.show', $ret->id));

        $ret->refresh();
        $this->assertEquals('REJECTED', $ret->status);
        $this->assertEquals('Segel kemasan sudah dibuka oleh toko pelanggan', $ret->rejection_reason);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'SALES_RETURN_REJECTED',
            'entity_type' => 'SalesReturn',
            'entity_id' => (string) $ret->id,
        ]);
    }
}
