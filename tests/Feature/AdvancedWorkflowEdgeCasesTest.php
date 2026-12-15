<?php

namespace Tests\Feature;

use App\Domain\Customer\Models\Customer;
use App\Domain\Customer\Models\ModernTradeAgreement;
use App\Domain\Inventory\Models\Stock;
use App\Domain\Inventory\Models\StockLedgerEntry;
use App\Domain\Inventory\Models\StockTransfer;
use App\Domain\Inventory\Services\InterBranchTransferService;
use App\Domain\Organization\Models\Branch;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductUnit;
use App\Domain\Sales\Models\Invoice;
use App\Domain\Sales\Models\MtRebateRealization;
use App\Domain\Sales\Models\Payment;
use App\Domain\Sales\Models\SalesOrder;
use App\Domain\Sales\Services\RecordPaymentService;
use App\Domain\Tenant\Models\Tenant;
use App\Domain\Tenant\TenantContext;
use App\Models\User;
use App\Support\MoneyMath;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdvancedWorkflowEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected Branch $branch;
    protected Warehouse $whMain;
    protected Warehouse $whDest;
    protected Warehouse $whBad;
    protected User $admin;
    protected Customer $customerGt;
    protected Customer $customerMt;
    protected Product $product;
    protected ProductUnit $baseUnit;
    protected ProductUnit $dusUnit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'id' => (string) Str::uuid(),
            'code' => 'TEN-EDGE',
            'name' => 'PT Edge Case Distribusi',
            'subdomain' => 'edge-distribusi',
            'status' => 'active',
            'plan_tier' => 'enterprise',
        ]);

        TenantContext::setTenant($this->tenant);

        $this->branch = Branch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'BR-EDGE',
            'name' => 'Cabang Pusat Edge',
            'type' => 'HEAD_OFFICE',
            'address' => 'Jl. Sudirman 10',
            'city' => 'Jakarta Pusat',
            'province' => 'DKI Jakarta',
            'is_active' => true,
        ]);

        $this->whMain = Warehouse::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'code' => 'WH-EDGE-01',
            'name' => 'Gudang Utama Edge',
            'type' => 'BRANCH_MAIN',
            'is_active' => true,
        ]);

        $this->whDest = Warehouse::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'code' => 'WH-EDGE-02',
            'name' => 'Gudang Cabang Edge',
            'type' => 'BRANCH_MAIN',
            'is_active' => true,
        ]);

        $this->whBad = Warehouse::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'code' => 'WH-EDGE-BAD',
            'name' => 'Gudang Karantina Bad Stock',
            'type' => 'BAD_STOCK',
            'is_active' => true,
        ]);

        $this->admin = User::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'role_title' => 'SUPERADMIN',
            'name' => 'Admin Edge',
            'email' => 'admin.edge@dist.co.id',
            'password' => bcrypt('password123'),
            'is_active' => true,
            'status' => 'active',
        ]);

        $categoryId = DB::table('categories')->insertGetId([
            'code' => 'CAT-EDGE',
            'name' => 'FMCG',
            'slug' => 'fmcg-edge',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->product = Product::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'category_id' => $categoryId,
            'sku' => 'SKU-EDGE-001',
            'name' => 'Susu Kaleng 370g',
            'base_uom' => 'KALENG',
            'cost_price' => 10000,
            'is_active' => true,
        ]);

        $this->baseUnit = ProductUnit::create([
            'product_id' => $this->product->id,
            'unit_name' => 'KALENG',
            'conversion_factor' => 1,
            'is_base_unit' => true,
        ]);

        $this->dusUnit = ProductUnit::create([
            'product_id' => $this->product->id,
            'unit_name' => 'DUS',
            'conversion_factor' => 12,
            'is_base_unit' => false,
        ]);

        $this->customerGt = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'code' => 'CUST-EDGE-GT',
            'name' => 'Toko Sembako Jaya',
            'channel' => 'GT',
            'sub_channel' => 'TOKO_SEMBAKO',
            'address' => 'Jl. Raya Pasar 1',
            'city' => 'Jakarta Selatan',
            'latitude' => -6.2088000,
            'longitude' => 106.8456000,
            'geofence_radius_meters' => 100,
            'credit_limit' => 50000000,
            'current_credit_used' => 0,
            'term_of_payment' => 14,
            'payment_type' => 'CREDIT',
            'is_active' => true,
        ]);

        $this->customerMt = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'code' => 'CUST-EDGE-MT',
            'name' => 'Supermarket Nusantara',
            'channel' => 'MT',
            'sub_channel' => 'SUPERMARKET',
            'address' => 'Jl. Thamrin 88',
            'city' => 'Jakarta Pusat',
            'credit_limit' => 200000000,
            'current_credit_used' => 0,
            'term_of_payment' => 30,
            'payment_type' => 'CREDIT',
            'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        TenantContext::clear();
        parent::tearDown();
    }

    protected function makeInvoice(Customer $customer, float $grandTotal, string $dueDate, string $status = 'UNPAID', float $paid = 0.0): Invoice
    {
        $so = SalesOrder::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'warehouse_id' => $this->whMain->id,
            'customer_id' => $customer->id,
            'salesman_id' => $this->admin->id,
            'so_number' => 'SO-EDGE-' . strtoupper(Str::random(5)),
            'order_date' => now()->toDateString(),
            'channel' => $customer->channel,
            'order_type' => $customer->channel === 'MT' ? 'MODERN_TRADE_PO' : 'TAKING_ORDER',
            'status' => 'APPROVED',
            'subtotal' => round($grandTotal / 1.11, 2),
            'discount_on_invoice' => 0,
            'tax_amount' => round($grandTotal - ($grandTotal / 1.11), 2),
            'grand_total' => $grandTotal,
        ]);

        return Invoice::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'sales_order_id' => $so->id,
            'customer_id' => $customer->id,
            'invoice_number' => 'INV-EDGE-' . strtoupper(Str::random(5)),
            'invoice_date' => now()->toDateString(),
            'due_date' => $dueDate,
            'subtotal' => round($grandTotal / 1.11, 2),
            'tax_amount' => round($grandTotal - ($grandTotal / 1.11), 2),
            'grand_total' => $grandTotal,
            'paid_amount' => $paid,
            'balance_due' => round($grandTotal - $paid, 2),
            'status' => $status,
        ]);
    }

    public function test_bounced_giro_reverts_overdue_invoice_state_and_prevents_double_bounce(): void
    {
        $invoice = $this->makeInvoice($this->customerGt, 2000000, Carbon::yesterday()->toDateString(), 'UNPAID', 0);
        $this->customerGt->update(['current_credit_used' => 2000000]);

        $paymentService = app(RecordPaymentService::class);
        $giro = $paymentService->execute(
            branchId: $this->branch->id,
            customerId: $this->customerGt->id,
            amount: 2000000,
            paymentMethod: 'GIRO',
            bankName: 'Bank Mandiri',
            referenceNoGiro: 'BG-BOUNCE-01',
            giroDueDate: Carbon::now()->addDays(5)->toDateString(),
            userId: $this->admin->id
        );

        $this->assertEquals('PENDING', $giro->giro_status);

        // Attempt to void invoice while Giro is PENDING -> must be BLOCKED
        $this->actingAs($this->admin)
            ->post(route('finance.invoices.void', $invoice->id), ['void_reason' => 'Coba void saat giro pending'])
            ->assertSessionHas('error');

        $invoice->refresh();
        $this->assertNotEquals('VOID', $invoice->status);

        // Bounce Giro via HTTP route
        $this->actingAs($this->admin)
            ->post(route('finance.payments.bounce-giro', $giro->id), [
                'reason' => 'Saldo rekening penarik tidak mencukupi (Dana Kosong)',
            ])
            ->assertRedirect(route('finance.index'));

        $giro->refresh();
        $invoice->refresh();
        $this->customerGt->refresh();

        $this->assertEquals('BOUNCED', $giro->giro_status);
        $this->assertNotNull($giro->giro_rejected_at);
        $this->assertEquals('OVERDUE', $invoice->status); // due_date was yesterday!
        $this->assertEquals(2000000.0, (float) $invoice->balance_due);
        $this->assertEquals(2000000.0, (float) $this->customerGt->current_credit_used);

        // Double bounce must be rejected
        $this->actingAs($this->admin)
            ->post(route('finance.payments.bounce-giro', $giro->id), [
                'reason' => 'Coba tolak giro dua kali',
            ])
            ->assertSessionHas('error');

        // After Giro is BOUNCED and paid_amount is 0, voiding invoice is now permitted cleanly
        $this->actingAs($this->admin)
            ->post(route('finance.invoices.void', $invoice->id), ['void_reason' => 'Pembatalan setelah giro tolak'])
            ->assertRedirect(route('finance.invoices.show', $invoice->id));

        $invoice->refresh();
        $this->assertEquals('VOID', $invoice->status);
    }

    public function test_void_invoice_blocked_when_partially_paid_and_partial_overdue_effective_status_consistent(): void
    {
        $invoice = $this->makeInvoice($this->customerGt, 1000000, Carbon::now()->subDays(5)->toDateString(), 'PARTIAL', 400000);
        $this->customerGt->update(['current_credit_used' => 600000]);

        // Effective status must explicitly distinguish PARTIAL_OVERDUE
        $this->assertTrue($invoice->isOverdue());
        $this->assertEquals('PARTIAL_OVERDUE', $invoice->effective_status);

        // Voiding partially paid invoice MUST be blocked
        $this->actingAs($this->admin)
            ->post(route('finance.invoices.void', $invoice->id), ['void_reason' => 'Coba void faktur cicilan'])
            ->assertSessionHas('error');

        $invoice->refresh();
        $this->assertEquals('PARTIAL', $invoice->status);
        $this->assertEquals(600000.0, (float) $invoice->balance_due);

        // Verify /finance?status=OVERDUE includes partially-paid overdue invoices
        $this->actingAs($this->admin)
            ->get(route('finance.index', ['status' => 'OVERDUE']))
            ->assertStatus(200)
            ->assertSee($invoice->invoice_number)
            ->assertSee('Sebagian');
    }

    public function test_partial_transfer_reconciliation_supports_write_off_and_follow_up_transfer(): void
    {
        Stock::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'warehouse_id' => $this->whMain->id,
            'product_id' => $this->product->id,
            'batch_number' => 'LOT-TRF-REC',
            'expiry_date' => Carbon::now()->addMonths(9)->toDateString(),
            'qty_on_hand' => 240, // 20 DUS
            'qty_reserved' => 0,
        ]);

        $svc = app(InterBranchTransferService::class);
        $transfer = $svc->createTransfer(
            fromWarehouseId: $this->whMain->id,
            toWarehouseId: $this->whDest->id,
            items: [[
                'product_id' => $this->product->id,
                'product_unit_id' => $this->dusUnit->id,
                'batch_number' => 'LOT-TRF-REC',
                'expiry_date' => Carbon::now()->addMonths(9)->toDateString(),
                'qty_sent' => 10, // 120 base units
            ]],
            userId: $this->admin->id
        );

        $svc->submitTransfer($transfer->id);
        $svc->approveTransfer($transfer->id, $this->admin->id);
        $svc->dispatchTransfer($transfer->id, 'Supir A', 'B 1234 XY');

        $item = $transfer->items()->firstOrFail();
        // Receive only 7 DUS (3 DUS missing) -> RECEIVED_PARTIAL
        $partial = $svc->receiveTransfer($transfer->id, $this->admin->id, [[
            'item_id' => $item->id,
            'qty_received' => 7,
            'condition_status' => 'GOOD',
        ]], 'Kurang 3 dus saat bongkar');

        $this->assertEquals('RECEIVED_PARTIAL', $partial->status);

        // Reconcile via HTTP with FOLLOW_UP_TRANSFER
        $this->actingAs($this->admin)
            ->post(route('transfers.reconcile', $partial->id), [
                'reconciliation_action' => 'FOLLOW_UP_TRANSFER',
                'reconciliation_notes' => 'Selisih muat 3 dus — dibuatkan pengiriman susulan',
            ])
            ->assertRedirect(route('transfers.show', $partial->id));

        $partial->refresh();
        $this->assertEquals('COMPLETED', $partial->status);
        $this->assertEquals('FOLLOW_UP_TRANSFER', $partial->reconciliation_action);
        $this->assertNotNull($partial->follow_up_transfer_id);

        $followUp = StockTransfer::with('items')->findOrFail($partial->follow_up_transfer_id);
        $this->assertEquals('DRAFT', $followUp->status);
        $this->assertEquals(3, $followUp->items->first()->qty_sent);

        // Test WRITE_OFF_CLOSED path on damaged receipt
        $transfer2 = $svc->createTransfer(
            fromWarehouseId: $this->whMain->id,
            toWarehouseId: $this->whDest->id,
            items: [[
                'product_id' => $this->product->id,
                'product_unit_id' => $this->baseUnit->id,
                'batch_number' => 'LOT-TRF-REC',
                'expiry_date' => Carbon::now()->addMonths(9)->toDateString(),
                'qty_sent' => 10,
            ]],
            userId: $this->admin->id
        );
        $svc->submitTransfer($transfer2->id);
        $svc->approveTransfer($transfer2->id, $this->admin->id);
        $svc->dispatchTransfer($transfer2->id);
        $item2 = $transfer2->items()->firstOrFail();
        $svc->receiveTransfer($transfer2->id, $this->admin->id, [[
            'item_id' => $item2->id,
            'qty_received' => 10,
            'condition_status' => 'DAMAGED',
        ]]);

        $this->actingAs($this->admin)
            ->post(route('transfers.reconcile', $transfer2->id), [
                'reconciliation_action' => 'WRITE_OFF_CLOSED',
                'reconciliation_notes' => '10 kaleng penyok berat — berita acara klaim ekspedisi BA-009',
            ])
            ->assertRedirect(route('transfers.show', $transfer2->id));

        $transfer2->refresh();
        $this->assertEquals('COMPLETED', $transfer2->status);
        $this->assertEquals('WRITE_OFF_CLOSED', $transfer2->reconciliation_action);
        $this->assertNull($transfer2->follow_up_transfer_id);
    }

    public function test_expiry_alert_quick_quarantine_relocates_expired_batch_to_bad_stock_via_ledger(): void
    {
        $expiredDate = Carbon::yesterday()->toDateString();
        $expiredStock = Stock::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id,
            'warehouse_id' => $this->whMain->id,
            'product_id' => $this->product->id,
            'batch_number' => 'LOT-EXP-999',
            'expiry_date' => $expiredDate,
            'qty_on_hand' => 40,
            'qty_reserved' => 0,
        ]);

        $this->actingAs($this->admin)
            ->post(route('inventory.expiry-alerts.quarantine'), [
                'stock_id' => $expiredStock->id,
                'target_warehouse_id' => $this->whBad->id,
                'qty' => 40,
                'reason' => 'Kedaluwarsa H-1 dipindah ke gudang karantina',
            ])
            ->assertRedirect(route('inventory.expiry-alerts'));

        $expiredStock->refresh();
        $this->assertEquals(0, $expiredStock->qty_on_hand);

        $badStock = Stock::where('warehouse_id', $this->whBad->id)
            ->where('product_id', $this->product->id)
            ->where('batch_number', 'LOT-EXP-999')
            ->firstOrFail();
        $this->assertEquals(40, $badStock->qty_on_hand);
        $this->assertEquals($expiredDate, $badStock->expiry_date->toDateString());

        $this->assertDatabaseHas('stock_ledger_entries', [
            'warehouse_id' => $this->whMain->id,
            'batch_number' => 'LOT-EXP-999',
            'entry_type' => 'QUARANTINE_OUT',
            'qty_change' => -40,
        ]);
        $this->assertDatabaseHas('stock_ledger_entries', [
            'warehouse_id' => $this->whBad->id,
            'batch_number' => 'LOT-EXP-999',
            'entry_type' => 'QUARANTINE_IN',
            'qty_change' => 40,
        ]);
    }

    public function test_mt_off_invoice_rebate_accrual_settlement_and_no_order_visit_geofence(): void
    {
        $agreement = ModernTradeAgreement::create([
            'customer_id' => $this->customerMt->id,
            'contract_number' => 'MTA-2026-001',
            'start_date' => now()->startOfYear()->toDateString(),
            'end_date' => now()->endOfYear()->toDateString(),
            'on_invoice_discount_rate' => 2.0,
            'off_invoice_rebate_rate' => 5.0,
            'payment_terms_days' => 30,
            'status' => 'ACTIVE',
        ]);

        $mtInvoice = $this->makeInvoice($this->customerMt, 11100000, Carbon::now()->addDays(30)->toDateString(), 'UNPAID', 0);
        $this->customerMt->update(['current_credit_used' => 11100000]);

        $period = now()->format('Y-m');
        $this->actingAs($this->admin)
            ->post(route('finance.rebates.accrue'), ['period_month' => $period])
            ->assertRedirect(route('finance.index'));

        $rebate = MtRebateRealization::where('agreement_id', $agreement->id)
            ->where('period_month', $period)
            ->firstOrFail();
        $this->assertEquals('ACCRUED', $rebate->status);
        $this->assertEquals(500000.0, (float) $rebate->rebate_amount); // 5% of 10,000,000 subtotal

        // Settle rebate applied as Credit Note on open MT invoice
        $this->actingAs($this->admin)
            ->post(route('finance.rebates.settle', $rebate->id), [
                'applied_invoice_id' => $mtInvoice->id,
                'notes' => 'Pemotongan Credit Note rebate kuartalan',
            ])
            ->assertRedirect(route('finance.index'));

        $rebate->refresh();
        $mtInvoice->refresh();
        $this->assertEquals('SETTLED', $rebate->status);
        $this->assertEquals(10600000.0, (float) $mtInvoice->balance_due);

        // No-order store visit with GPS inside geofence (<100m)
        $this->actingAs($this->admin)
            ->post(route('routes.visits.store'), [
                'customer_id' => $this->customerGt->id,
                'status' => 'NOT_VISITED',
                'reason_code' => 'TOKO_TUTUP',
                'latitude_in' => -6.2088100,
                'longitude_in' => 106.8456100,
                'notes' => 'Toko sedang renovasi',
            ])
            ->assertRedirect(route('routes.index'));

        $this->assertDatabaseHas('customer_visits', [
            'customer_id' => $this->customerGt->id,
            'status' => 'NOT_VISITED',
            'reason_code' => 'TOKO_TUTUP',
            'is_in_radius' => true,
        ]);

        // Verify MoneyMath rounding & Multi-UOM consistency
        $this->assertEquals(24, MoneyMath::toBaseUom(2, 12));
        $calc = MoneyMath::steppedLineTotal(10000, 3, 10, 5, 1500, 2);
        // Gross=30000 -> -10%=27000 -> -5%=25650 -> -1500=24150 -> -2%(483)=23667
        $this->assertEquals(30000.0, $calc['gross']);
        $this->assertEquals(6333.0, $calc['discount_total']);
        $this->assertEquals(23667.0, $calc['net']);
    }
}
