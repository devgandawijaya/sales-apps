<?php

namespace App\Http\Controllers;

use App\Domain\Customer\Models\Customer;
use App\Domain\Organization\Models\Branch;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductUnit;
use App\Domain\Sales\DTO\CreateSalesOrderDTO;
use App\Domain\Sales\DTO\SalesOrderItemDTO;
use App\Domain\Sales\Models\SalesOrder;
use App\Domain\Sales\Services\ApproveSalesOrderService;
use App\Domain\Sales\Services\CreateSalesOrderService;
use App\Domain\Tenant\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SalesOrderController extends Controller
{
    public function __construct(
        protected CreateSalesOrderService $createSalesOrderService,
        protected ApproveSalesOrderService $approveSalesOrderService
    ) {}

    public function index(Request $request)
    {
        $query = DB::table('sales_orders')
            ->join('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->join('branches', 'sales_orders.branch_id', '=', 'branches.id')
            ->leftJoin('users', 'sales_orders.salesman_id', '=', 'users.id')
            ->select(
                'sales_orders.*',
                'customers.name as customer_name',
                'branches.name as branch_name',
                'users.name as salesman_name'
            );

        $tenantId = TenantContext::getTenantId() ?? auth()->user()?->tenant_id;
        if ($tenantId) {
            $query->where('sales_orders.tenant_id', $tenantId);
        }

        if ($request->filled('branch_id')) {
            $query->where('sales_orders.branch_id', (int) $request->branch_id);
        }

        if ($request->filled('channel') && in_array($request->channel, ['GT', 'MT'])) {
            $query->where('sales_orders.channel', $request->channel);
        }

        if ($request->filled('status')) {
            $query->where('sales_orders.status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('sales_orders.order_date', '>=', (string) $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('sales_orders.order_date', '<=', (string) $request->date_to);
        }

        if ($request->filled('search')) {
            $search = '%' . strtolower($request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(sales_orders.so_number) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(COALESCE(sales_orders.po_number_mt, \'\')) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(customers.name) LIKE ?', [$search]);
            });
        }

        $orders = $query->orderBy('sales_orders.id', 'desc')->paginate(15)->withQueryString();
        $branches = Branch::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);

        return view('sales.index', compact('orders', 'branches'));
    }

    public function create()
    {
        $branches = Branch::where('is_active', true)->get();
        $warehouses = Warehouse::where('is_active', true)->get();
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        $products = Product::where('is_active', true)->with('units')->get();

        return view('sales.create', compact('branches', 'warehouses', 'customers', 'products'));
    }

    public function store(Request $request)
    {
        $tenantId = TenantContext::getTenantId();
        $branchRule = $tenantId
            ? ['required', Rule::exists('branches', 'id')->where('tenant_id', $tenantId)]
            : ['required', 'exists:branches,id'];
        $customerRule = $tenantId
            ? ['required', Rule::exists('customers', 'id')->where('tenant_id', $tenantId)]
            : ['required', 'exists:customers,id'];
        $warehouseRule = $tenantId
            ? ['required', Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId)]
            : ['required', 'exists:warehouses,id'];
        $productRule = $tenantId
            ? ['required', Rule::exists('products', 'id')->where('tenant_id', $tenantId)]
            : ['required', 'exists:products,id'];

        $isMultiItem = is_array($request->input('items')) && count($request->input('items')) > 0;

        $baseRules = [
            'branch_id' => $branchRule,
            'customer_id' => $customerRule,
            'warehouse_id' => $warehouseRule,
            'order_type' => 'required|in:TAKING_ORDER,CANVASS,MODERN_TRADE_PO',
            'po_number_mt' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:1000',
        ];

        if ($isMultiItem) {
            $itemRules = [
                'items' => 'required|array|min:1',
                'items.*.product_id' => $productRule,
                'items.*.product_unit_id' => 'required|exists:product_units,id',
                'items.*.qty_ordered' => 'required|integer|min:1',
                'items.*.discount_percent_1' => 'nullable|numeric|min:0|max:100',
                'items.*.discount_percent_2' => 'nullable|numeric|min:0|max:100',
                'items.*.discount_nominal' => 'nullable|numeric|min:0',
            ];
        } else {
            $itemRules = [
                'product_id' => $productRule,
                'product_unit_id' => 'required|exists:product_units,id',
                'qty_ordered' => 'required|integer|min:1',
                'discount_percent1' => 'nullable|numeric|min:0|max:100',
                'discount_percent_2' => 'nullable|numeric|min:0|max:100',
                'discount_nominal' => 'nullable|numeric|min:0',
            ];
        }

        $validated = $request->validate(array_merge($baseRules, $itemRules));

        if ($isMultiItem) {
            \App\Support\TenantValidation::assertItemsUnitsMatchProducts($validated['items'], 'items');
        } else {
            \App\Support\TenantValidation::assertUnitBelongsToProduct(
                (int) $validated['product_id'],
                (int) $validated['product_unit_id'],
                'product_unit_id'
            );
        }

        $customer = Customer::findOrFail($validated['customer_id']);
        $poNumberMt = !empty($validated['po_number_mt']) ? strtoupper(trim($validated['po_number_mt'])) : null;

        // Enforce channel-appropriate order type & MT PO uniqueness
        if ($customer->isModernTrade()) {
            $validated['order_type'] = 'MODERN_TRADE_PO';
            if (empty($poNumberMt)) {
                return back()->withInput()->with('error', 'Pesanan Modern Trade harus menyertakan Nomor Surat Pesanan (PO).');
            }
            $duplicatePo = SalesOrder::where('customer_id', $customer->id)
                ->where('po_number_mt', $poNumberMt)
                ->whereNotIn('status', ['REJECTED', 'CANCELLED'])
                ->exists();
            if ($duplicatePo) {
                return back()->withInput()->with('error', "Nomor PO '{$poNumberMt}' sudah pernah digunakan untuk pelanggan ini.");
            }
        } else {
            if ($validated['order_type'] === 'MODERN_TRADE_PO') {
                $validated['order_type'] = 'TAKING_ORDER';
            }
            $poNumberMt = null;
        }

        try {
            $itemDtos = [];
            if ($isMultiItem) {
                foreach ($validated['items'] as $row) {
                    $itemDtos[] = new SalesOrderItemDTO(
                        productId: (int) $row['product_id'],
                        productUnitId: (int) $row['product_unit_id'],
                        qtyOrdered: (int) $row['qty_ordered'],
                        discountPercent1: (float) ($row['discount_percent_1'] ?? 0),
                        discountPercent2: (float) ($row['discount_percent_2'] ?? 0),
                        discountNominal: (float) ($row['discount_nominal'] ?? 0)
                    );
                }
            } else {
                $itemDtos[] = new SalesOrderItemDTO(
                    productId: (int) $validated['product_id'],
                    productUnitId: (int) $validated['product_unit_id'],
                    qtyOrdered: (int) $validated['qty_ordered'],
                    discountPercent1: (float) ($validated['discount_percent1'] ?? 0),
                    discountPercent2: (float) ($validated['discount_percent_2'] ?? 0),
                    discountNominal: (float) ($validated['discount_nominal'] ?? 0)
                );
            }

            $dto = new CreateSalesOrderDTO(
                branchId: (int) $validated['branch_id'],
                customerId: (int) $validated['customer_id'],
                salesmanId: auth()->id() ?? 1,
                warehouseId: (int) $validated['warehouse_id'],
                orderDate: now()->toDateString(),
                orderType: $validated['order_type'],
                poNumberMt: $poNumberMt,
                items: $itemDtos,
                notes: $validated['notes'] ?? 'Dibuat melalui Web Sales Portal'
            );

            $salesOrder = $this->createSalesOrderService->execute($dto);

            return redirect()->route('sales.show', $salesOrder->id)
                ->with('success', 'Pesanan #' . $salesOrder->so_number . ' berhasil dibuat dengan total Rp ' . number_format($salesOrder->grand_total, 0, ',', '.') . '.');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', \App\Support\HumanError::translate($e));
        }
    }

    public function show($id)
    {
        $tenantId = TenantContext::getTenantId() ?? auth()->user()?->tenant_id;

        $orderQuery = DB::table('sales_orders')
            ->join('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->join('branches', 'sales_orders.branch_id', '=', 'branches.id')
            ->join('warehouses', 'sales_orders.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('users', 'sales_orders.salesman_id', '=', 'users.id')
            ->where('sales_orders.id', $id);

        if ($tenantId) {
            $orderQuery->where('sales_orders.tenant_id', $tenantId);
        }

        $order = $orderQuery->select(
                'sales_orders.*',
                'customers.name as customer_name',
                'customers.code as customer_code',
                'customers.channel as customer_channel',
                'customers.credit_limit',
                'customers.current_credit_used',
                'customers.term_of_payment',
                'branches.name as branch_name',
                'warehouses.name as warehouse_name',
                'users.name as salesman_name'
            )
            ->first();

        if (!$order) {
            abort(404, 'Data pesanan penjualan tidak ditemukan.');
        }

        $items = DB::table('sales_order_items')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->join('product_units', 'sales_order_items.product_unit_id', '=', 'product_units.id')
            ->where('sales_order_items.sales_order_id', $id)
            ->select(
                'sales_order_items.*',
                'products.sku as product_sku',
                'products.name as product_name',
                'product_units.unit_name'
            )
            ->get();

        $hasDeliveryOrders = DB::table('delivery_orders')
            ->where('sales_order_id', $id)
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->exists();
        $canCancel = in_array($order->status, ['APPROVED', 'PENDING_APPROVAL', 'DRAFT'], true) && !$hasDeliveryOrders;

        return view('sales.show', compact('order', 'items', 'hasDeliveryOrders', 'canCancel'));
    }

    public function cancel(Request $request, int $id)
    {
        $validated = $request->validate([
            'cancellation_reason' => 'required|string|min:5|max:500',
        ]);

        try {
            $order = $this->approveSalesOrderService->cancelSalesOrder(
                salesOrderId: $id,
                userId: auth()->id() ?? 1,
                reason: $validated['cancellation_reason']
            );

            return redirect()->route('sales.show', $order->id)
                ->with('warning', "Pesanan #{$order->so_number} berhasil dibatalkan (CANCELLED). Reservasi stok dan plafon kredit pelanggan telah dipulihkan.");
        } catch (\Throwable $e) {
            return back()->with('error', \App\Support\HumanError::translate($e, 'Pembatalan pesanan belum berhasil'));
        }
    }

    public function exportOrders(Request $request)
    {
        $tenantId = TenantContext::getTenantId() ?? auth()->user()?->tenant_id;

        $query = DB::table('sales_orders')
            ->join('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->join('branches', 'sales_orders.branch_id', '=', 'branches.id')
            ->leftJoin('users', 'sales_orders.salesman_id', '=', 'users.id')
            ->select(
                'sales_orders.*',
                'customers.name as customer_name',
                'customers.channel as customer_channel',
                'branches.name as branch_name',
                'users.name as salesman_name'
            )
            ->orderBy('sales_orders.id', 'desc');

        if ($tenantId) {
            $query->where('sales_orders.tenant_id', $tenantId);
        }

        if ($request->filled('branch_id')) {
            $query->where('sales_orders.branch_id', (int) $request->branch_id);
        }

        if ($request->filled('channel')) {
            $query->where('sales_orders.channel', $request->channel);
        }

        if ($request->filled('status')) {
            $query->where('sales_orders.status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('sales_orders.order_date', '>=', (string) $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('sales_orders.order_date', '<=', (string) $request->date_to);
        }

        $orders = $query->get();

        $filename = 'Rekap_Sales_Orders_' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($orders) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No. Sales Order',
                'No. PO Modern Trade',
                'Cabang',
                'Nama Salesman',
                'Nama Pelanggan',
                'Kanal (GT/MT)',
                'Tanggal Pesanan',
                'Tipe Pesanan',
                'Status',
                'Subtotal (IDR)',
                'Diskon On-Invoice (IDR)',
                'Pajak PPN (IDR)',
                'Grand Total (IDR)',
            ]);

            foreach ($orders as $o) {
                fputcsv($handle, [
                    $o->so_number,
                    $o->po_number_mt ?? '-',
                    $o->branch_name,
                    $o->salesman_name ?? '-',
                    $o->customer_name,
                    $o->channel,
                    $o->order_date,
                    $o->order_type,
                    $o->status,
                    $o->subtotal,
                    $o->discount_on_invoice,
                    $o->tax_amount,
                    $o->grand_total,
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
