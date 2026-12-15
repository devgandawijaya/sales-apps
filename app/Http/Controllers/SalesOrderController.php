<?php

namespace App\Http\Controllers;

use App\Domain\Customer\Models\Customer;
use App\Domain\Organization\Models\Branch;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductUnit;
use App\Domain\Sales\DTO\CreateSalesOrderDTO;
use App\Domain\Sales\DTO\SalesOrderItemDTO;
use App\Domain\Sales\Exceptions\CreditLimitExceededException;
use App\Domain\Sales\Exceptions\CustomerInactiveException;
use App\Domain\Sales\Exceptions\InsufficientStockException;
use App\Domain\Sales\Models\SalesOrder;
use App\Domain\Sales\Services\CreateSalesOrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class SalesOrderController extends Controller
{
    public function __construct(
        protected CreateSalesOrderService $createSalesOrderService
    ) {}

    public function index(Request $request)
    {
        $query = DB::table('sales_orders')
            ->join('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->join('branches', 'sales_orders.branch_id', '=', 'branches.id')
            ->select(
                'sales_orders.*',
                'customers.name as customer_name',
                'branches.name as branch_name'
            );

        if ($tenantId = \App\Domain\Tenant\TenantContext::getTenantId()) {
            $query->where('sales_orders.tenant_id', $tenantId);
        }

        if ($request->filled('channel') && in_array($request->channel, ['GT', 'MT'])) {
            $query->where('sales_orders.channel', $request->channel);
        }

        if ($request->filled('status')) {
            $query->where('sales_orders.status', $request->status);
        }

        if ($request->filled('search')) {
            $search = '%' . strtolower($request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(sales_orders.so_number) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(customers.name) LIKE ?', [$search]);
            });
        }

        $orders = $query->orderBy('sales_orders.id', 'desc')->paginate(15)->withQueryString();

        return view('sales.index', compact('orders'));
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
        $tenantId = \App\Domain\Tenant\TenantContext::getTenantId();
        $branchRule = $tenantId
            ? ['required', \Illuminate\Validation\Rule::exists('branches', 'id')->where('tenant_id', $tenantId)]
            : ['required', 'exists:branches,id'];
        $customerRule = $tenantId
            ? ['required', \Illuminate\Validation\Rule::exists('customers', 'id')->where('tenant_id', $tenantId)]
            : ['required', 'exists:customers,id'];
        $warehouseRule = $tenantId
            ? ['required', \Illuminate\Validation\Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId)]
            : ['required', 'exists:warehouses,id'];
        $productRule = $tenantId
            ? ['required', \Illuminate\Validation\Rule::exists('products', 'id')->where('tenant_id', $tenantId)]
            : ['required', 'exists:products,id'];

        $validated = $request->validate([
            'branch_id' => $branchRule,
            'customer_id' => $customerRule,
            'warehouse_id' => $warehouseRule,
            'order_type' => 'required|in:TAKING_ORDER,CANVASS,MODERN_TRADE_PO',
            'po_number_mt' => 'nullable|string|max:100',
            'product_id' => $productRule,
            'product_unit_id' => 'required|exists:product_units,id',
            'qty_ordered' => 'required|integer|min:1',
            'discount_percent1' => 'nullable|numeric|min:0|max:100',
            'notes' => 'nullable|string|max:1000',
        ]);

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
            $itemDto = new SalesOrderItemDTO(
                productId: (int) $validated['product_id'],
                productUnitId: (int) $validated['product_unit_id'],
                qtyOrdered: (int) $validated['qty_ordered'],
                discountPercent1: (float) ($validated['discount_percent1'] ?? 0)
            );

            $dto = new CreateSalesOrderDTO(
                branchId: (int) $validated['branch_id'],
                customerId: (int) $validated['customer_id'],
                salesmanId: auth()->id() ?? 1,
                warehouseId: (int) $validated['warehouse_id'],
                orderDate: now()->toDateString(),
                orderType: $validated['order_type'],
                poNumberMt: $poNumberMt,
                items: [$itemDto],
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
        $tenantId = \App\Domain\Tenant\TenantContext::getTenantId();

        $orderQuery = DB::table('sales_orders')
            ->join('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->join('branches', 'sales_orders.branch_id', '=', 'branches.id')
            ->join('warehouses', 'sales_orders.warehouse_id', '=', 'warehouses.id')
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
                'warehouses.name as warehouse_name'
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

        return view('sales.show', compact('order', 'items'));
    }

    public function exportOrders(Request $request)
    {
        $tenantId = \App\Domain\Tenant\TenantContext::getTenantId();

        $query = DB::table('sales_orders')
            ->join('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->join('branches', 'sales_orders.branch_id', '=', 'branches.id')
            ->select(
                'sales_orders.*',
                'customers.name as customer_name',
                'customers.channel as customer_channel',
                'branches.name as branch_name'
            )
            ->orderBy('sales_orders.id', 'desc');

        if ($tenantId) {
            $query->where('sales_orders.tenant_id', $tenantId);
        }

        if ($request->filled('channel')) {
            $query->where('sales_orders.channel', $request->channel);
        }

        if ($request->filled('status')) {
            $query->where('sales_orders.status', $request->status);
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
                'Cabang',
                'Nama Pelanggan',
                'Kanal (GT/MT)',
                'Tanggal Pesanan',
                'Tipe Pesanan',
                'Status',
                'Subtotal (IDR)',
                'Diskon On-Invoice (IDR)',
                'PPN 11% (IDR)',
                'Grand Total (IDR)'
            ]);

            foreach ($orders as $o) {
                fputcsv($handle, [
                    $o->so_number,
                    $o->branch_name,
                    $o->customer_name,
                    $o->channel,
                    $o->order_date,
                    $o->order_type,
                    $o->status,
                    $o->subtotal,
                    $o->discount_on_invoice,
                    $o->tax_amount,
                    $o->grand_total
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}

