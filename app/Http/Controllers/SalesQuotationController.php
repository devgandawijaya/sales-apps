<?php

namespace App\Http\Controllers;

use App\Domain\Customer\Models\Customer;
use App\Domain\Organization\Models\Branch;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Pricing\Services\PricingEngineService;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductUnit;
use App\Domain\Sales\Models\SalesOrder;
use App\Domain\Sales\Models\SalesQuotation;
use App\Domain\Sales\Models\SalesQuotationItem;
use App\Domain\Sales\Services\ConvertQuotationToSalesOrderService;
use App\Domain\Security\Services\AuditLoggerService;
use App\Domain\Tenant\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SalesQuotationController extends Controller
{
    public function __construct(
        protected PricingEngineService $pricingEngine,
        protected ConvertQuotationToSalesOrderService $convertService
    ) {}

    /**
     * List all Sales Quotations.
     */
    public function index(Request $request)
    {
        $query = SalesQuotation::with(['customer', 'salesman', 'branch']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = '%' . strtolower($request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(quotation_number) LIKE ?', [$search])
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->whereRaw('LOWER(name) LIKE ?', [$search]);
                    });
            });
        }

        $quotations = $query->latest('quotation_date')->paginate(15)->withQueryString();

        return view('sales.quotations.index', compact('quotations'));
    }

    /**
     * Show form to create a new quotation.
     */
    public function create()
    {
        $customers = Customer::where('is_active', true)->orderBy('name')->get(['id', 'name', 'channel', 'branch_id']);
        $branches = Branch::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
        $products = Product::with('units:id,product_id,unit_name,conversion_factor')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'sku', 'name', 'base_uom', 'cost_price']);

        return view('sales.quotations.create', compact('customers', 'branches', 'products'));
    }

    /**
     * Store new quotation with price snapshotting.
     */
    public function store(Request $request)
    {
        $tenantId = TenantContext::getTenantId();
        $validated = $request->validate([
            'branch_id' => $tenantId ? ['required', Rule::exists('branches', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:branches,id'],
            'customer_id' => $tenantId ? ['required', Rule::exists('customers', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:customers,id'],
            'quotation_date' => 'required|date',
            'expiry_date' => 'required|date|after_or_equal:quotation_date',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => $tenantId ? ['required', Rule::exists('products', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:products,id'],
            'items.*.product_unit_id' => 'required|exists:product_units,id',
            'items.*.qty_ordered' => 'required|integer|min:1',
            'items.*.custom_unit_price' => 'nullable|numeric|min:0',
            'items.*.discount_percent_1' => 'nullable|numeric|min:0|max:100',
            'items.*.discount_percent_2' => 'nullable|numeric|min:0|max:100',
            'items.*.discount_nominal' => 'nullable|numeric|min:0',
        ]);

        \App\Support\TenantValidation::assertItemsUnitsMatchProducts($validated['items'], 'items');

        try {
            $quotation = DB::transaction(function () use ($validated) {
                $customer = Customer::findOrFail($validated['customer_id']);
                $branch = Branch::findOrFail($validated['branch_id']);
                $salesmanId = auth()->id() ?? 1;

                $quotationNumber = app(\App\Domain\System\Services\CodeGeneratorService::class)
                    ->generateQuotationNumber($branch->id, TenantContext::getTenantId() ?? auth()->user()?->tenant_id);

                $subtotal = 0.0;
                $totalDiscount = 0.0;
                $taxAmount = 0.0;
                $itemsToCreate = [];

                foreach ($validated['items'] as $item) {
                    $product = Product::findOrFail($item['product_id']);
                    // Strictly verify selected unit belongs to the selected product
                    $unit = ProductUnit::where('id', $item['product_unit_id'])
                        ->where('product_id', $product->id)
                        ->firstOrFail();

                    $pricing = $this->pricingEngine->calculateItemPricing(
                        customer: $customer,
                        product: $product,
                        unit: $unit,
                        qtyOrdered: (int) $item['qty_ordered'],
                        customUnitPrice: !empty($item['custom_unit_price']) ? (float)$item['custom_unit_price'] : null,
                        discountPercent1: (float) ($item['discount_percent_1'] ?? 0),
                        discountPercent2: (float) ($item['discount_percent_2'] ?? 0),
                        discountNominal: (float) ($item['discount_nominal'] ?? 0)
                    );

                    $qtyInBase = (int) $item['qty_ordered'] * $unit->conversion_factor;
                    $subtotal = \App\Support\MoneyMath::roundIdr($subtotal + $pricing->grossAmount);
                    $totalDiscount = \App\Support\MoneyMath::roundIdr($totalDiscount + $pricing->itemDiscountTotal);

                    // Synchronize per-SKU tax calculation (PPN / NON_PPN / PPN_DIBEBASKAN)
                    $skuTaxRate = $product->effectiveTaxRate();
                    $skuTaxAmount = \App\Support\MoneyMath::roundIdr($pricing->netAmount * ($skuTaxRate / 100.0));
                    $taxAmount = \App\Support\MoneyMath::roundIdr($taxAmount + $skuTaxAmount);

                    $itemsToCreate[] = [
                        'product_id' => $product->id,
                        'product_unit_id' => $unit->id,
                        'conversion_factor' => $unit->conversion_factor,
                        'qty_ordered' => (int) $item['qty_ordered'],
                        'qty_in_base_uom' => $qtyInBase,
                        'unit_price' => $pricing->unitPrice,
                        'gross_amount' => $pricing->grossAmount,
                        'discount_percent_1' => (float) ($item['discount_percent_1'] ?? 0),
                        'discount_percent_2' => (float) ($item['discount_percent_2'] ?? 0),
                        'discount_nominal' => (float) ($item['discount_nominal'] ?? 0),
                        'net_amount' => $pricing->netAmount,
                    ];
                }

                $taxableBase = max(0.0, \App\Support\MoneyMath::roundIdr($subtotal - $totalDiscount));
                $grandTotal = \App\Support\MoneyMath::roundIdr($taxableBase + $taxAmount);

                $quotation = SalesQuotation::create([
                    'tenant_id' => TenantContext::getTenantId(),
                    'branch_id' => $branch->id,
                    'customer_id' => $customer->id,
                    'salesman_id' => $salesmanId,
                    'quotation_number' => $quotationNumber,
                    'quotation_date' => $validated['quotation_date'],
                    'expiry_date' => $validated['expiry_date'],
                    'channel' => $customer->channel,
                    'status' => 'SENT',
                    'subtotal' => $subtotal,
                    'discount_amount' => $totalDiscount,
                    'tax_amount' => $taxAmount,
                    'grand_total' => $grandTotal,
                    'notes' => $validated['notes'] ?? null,
                ]);

                foreach ($itemsToCreate as $itemData) {
                    $quotation->items()->create($itemData);
                }

                AuditLoggerService::log(
                    action: 'QUOTATION_CREATED',
                    entityType: 'SalesQuotation',
                    entityId: (string) $quotation->id,
                    newValues: ['quotation_number' => $quotation->quotation_number, 'grand_total' => $grandTotal]
                );

                return $quotation;
            });

            return redirect()->route('quotations.show', $quotation->id)
                ->with('success', "Penawaran harga #{$quotation->quotation_number} berhasil dibuat.");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', \App\Support\HumanError::translate($e, 'Pembuatan penawaran harga belum berhasil'));
        }
    }

    /**
     * Show quotation details.
     */
    public function show(int $id)
    {
        $quotation = SalesQuotation::with(['customer', 'salesman', 'branch', 'items.product', 'items.productUnit', 'convertedSalesOrder'])
            ->findOrFail($id);

        $warehouses = Warehouse::where('branch_id', $quotation->branch_id)->where('is_active', true)->get();

        return view('sales.quotations.show', compact('quotation', 'warehouses'));
    }

    /**
     * Convert quotation to Sales Order.
     */
    public function convertToSalesOrder(Request $request, int $id)
    {
        $quotation = SalesQuotation::with('items')->findOrFail($id);
        $tenantId = TenantContext::getTenantId();

        if ($request->filled('po_number_mt')) {
            $request->merge(['po_number_mt' => strtoupper(trim((string) $request->input('po_number_mt')))]);
        }

        $validated = $request->validate([
            'warehouse_id' => $tenantId ? ['required', Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:warehouses,id'],
            'po_number_mt' => 'nullable|string|max:100',
        ]);

        if ($quotation->channel === 'MT' && !empty($validated['po_number_mt'])) {
            $duplicatePo = SalesOrder::where('customer_id', $quotation->customer_id)
                ->where('po_number_mt', $validated['po_number_mt'])
                ->whereNotIn('status', ['REJECTED', 'CANCELLED'])
                ->exists();
            if ($duplicatePo) {
                return back()->withInput()->withErrors([
                    'po_number_mt' => "Nomor PO '{$validated['po_number_mt']}' sudah pernah digunakan pada pesanan aktif pelanggan ini.",
                ]);
            }
        }

        try {
            $salesOrder = $this->convertService->execute(
                quotation: $quotation,
                warehouseId: (int) $validated['warehouse_id'],
                poNumberMt: $validated['po_number_mt'] ?? null
            );

            return redirect()->route('sales.show', $salesOrder->id)
                ->with('success', "Penawaran #{$quotation->quotation_number} berhasil diproses menjadi Pesanan #{$salesOrder->so_number}.");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', \App\Support\HumanError::translate($e, 'Pemrosesan pesanan dari penawaran belum berhasil'));
        }
    }
}

