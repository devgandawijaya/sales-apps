<?php

namespace App\Http\Controllers;

use App\Domain\Inventory\Models\Stock;
use App\Domain\Inventory\Models\StockTransfer;
use App\Domain\Inventory\Models\WarehouseProduct;
use App\Domain\Inventory\Services\StockLedgerService;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Product\Models\Product;
use App\Domain\System\Services\CodeGeneratorService;
use App\Domain\Tenant\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    public function __construct(
        protected StockLedgerService $stockLedgerService,
        protected CodeGeneratorService $codeGenerator
    ) {}

    public function index(Request $request)
    {
        $tenantId = TenantContext::getTenantId() ?? auth()->user()?->tenant_id;

        $query = DB::table('stocks')
            ->join('warehouses', 'stocks.warehouse_id', '=', 'warehouses.id')
            ->join('products', 'stocks.product_id', '=', 'products.id')
            ->leftJoin('warehouse_products', function ($join) {
                $join->on('warehouse_products.warehouse_id', '=', 'stocks.warehouse_id')
                     ->on('warehouse_products.product_id', '=', 'stocks.product_id')
                     ->on('warehouse_products.tenant_id', '=', 'stocks.tenant_id');
            })
            ->select(
                'stocks.*',
                'warehouses.name as warehouse_name',
                'warehouses.code as warehouse_code',
                'warehouses.type as warehouse_type',
                'warehouses.is_frozen as warehouse_is_frozen',
                'products.sku as product_sku',
                'products.name as product_name',
                'products.base_uom',
                'warehouse_products.min_stock',
                'warehouse_products.max_stock',
                'warehouse_products.rack_location',
                'warehouse_products.zone_code',
                'warehouse_products.aisle_code'
            );

        if ($tenantId) {
            $query->where('stocks.tenant_id', $tenantId);
        }

        if ($request->filled('warehouse_id')) {
            $query->where('stocks.warehouse_id', (int) $request->warehouse_id);
        }

        if ($request->filled('search')) {
            $search = '%' . strtolower($request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(products.name) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(products.sku) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(stocks.batch_number) LIKE ?', [$search]);
            });
        }

        $stocks = $query->orderBy('stocks.expiry_date', 'asc')->paginate(12)->withQueryString();

        $warehouses = Warehouse::where('is_active', true)->orderBy('code')->get(['id', 'code', 'name', 'type', 'zones', 'is_frozen']);
        $selectedWarehouse = $request->filled('warehouse_id')
            ? $warehouses->firstWhere('id', (int) $request->warehouse_id)
            : null;
        $products = Product::where('is_active', true)->orderBy('name')->get(['id', 'sku', 'name', 'base_uom', 'cost_price']);

        $transfers = StockTransfer::with(['fromWarehouse:id,name', 'toWarehouse:id,name'])
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(function (StockTransfer $t) {
                $t->from_warehouse_name = $t->fromWarehouse?->name ?? '-';
                $t->to_warehouse_name = $t->toWarehouse?->name ?? '-';
                return $t;
            });

        return view('inventory.index', compact('stocks', 'warehouses', 'selectedWarehouse', 'products', 'transfers'));
    }

    /**
     * JSON API: Check existing stock balance for (warehouse_id, product_id) + auto-generate Batch/Lot number.
     * Used by the Assign Product modal to auto-fill & lock initial_qty when existing stock is present.
     */
    public function productStockStatusApi(Request $request)
    {
        $warehouseId = (int) $request->query('warehouse_id', 0);
        $productId = (int) $request->query('product_id', 0);
        $tenantId = TenantContext::getTenantId() ?? auth()->user()?->tenant_id;

        if ($warehouseId <= 0 || $productId <= 0) {
            return response()->json([
                'existing_warehouse_qty' => 0,
                'existing_system_qty' => 0,
                'has_existing_stock' => false,
                'suggested_batch_number' => null,
                'mapping' => null,
            ]);
        }

        // Strictly verify warehouse & product belong to active tenant (blocks cross-tenant probing)
        if (!Warehouse::whereKey($warehouseId)->exists() || !Product::whereKey($productId)->exists()) {
            return response()->json([
                'existing_warehouse_qty' => 0,
                'existing_system_qty' => 0,
                'has_existing_stock' => false,
                'suggested_batch_number' => null,
                'mapping' => null,
            ], 404);
        }

        $existingWarehouseQty = (int) Stock::where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->sum('qty_on_hand');

        $existingSystemQty = (int) Stock::where('product_id', $productId)
            ->sum('qty_on_hand');

        $mapping = WarehouseProduct::where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->first(['min_stock', 'max_stock', 'rack_location', 'zone_code', 'aisle_code']);

        $suggestedBatch = $existingWarehouseQty > 0
            ? Stock::where('warehouse_id', $warehouseId)
                ->where('product_id', $productId)
                ->orderBy('expiry_date')
                ->value('batch_number')
            : $this->codeGenerator->generateBatchNumber($warehouseId, $productId, null, $tenantId);

        return response()->json([
            'existing_warehouse_qty' => $existingWarehouseQty,
            'existing_system_qty' => $existingSystemQty,
            'has_existing_stock' => $existingWarehouseQty > 0,
            'suggested_batch_number' => $suggestedBatch,
            'mapping' => $mapping,
        ]);
    }

    /**
     * JSON API: Drill-down breakdown of active Sales Orders locking qty_reserved for a (warehouse_id, product_id).
     */
    public function reservedBreakdownApi(Request $request)
    {
        $warehouseId = (int) $request->query('warehouse_id', 0);
        $productId = (int) $request->query('product_id', 0);
        $tenantId = TenantContext::getTenantId() ?? auth()->user()?->tenant_id;

        if ($warehouseId > 0 && !Warehouse::whereKey($warehouseId)->exists()) {
            return response()->json([
                'warehouse_id' => $warehouseId,
                'product_id' => $productId,
                'total_reserved_orders' => 0,
                'orders' => [],
            ], 404);
        }
        if ($productId > 0 && !Product::whereKey($productId)->exists()) {
            return response()->json([
                'warehouse_id' => $warehouseId,
                'product_id' => $productId,
                'total_reserved_orders' => 0,
                'orders' => [],
            ], 404);
        }

        $rows = DB::table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->where('sales_orders.warehouse_id', $warehouseId)
            ->where('sales_order_items.product_id', $productId)
            ->whereIn('sales_orders.status', ['PENDING_APPROVAL', 'APPROVED', 'PROCESSING'])
            ->when($tenantId, fn ($q) => $q->where('sales_orders.tenant_id', $tenantId))
            ->select(
                'sales_orders.id as sales_order_id',
                'sales_orders.so_number',
                'sales_orders.order_date',
                'sales_orders.status',
                'customers.name as customer_name',
                'sales_order_items.qty_in_base_uom',
                'sales_order_items.qty_delivered_base_uom'
            )
            ->orderByDesc('sales_orders.id')
            ->get()
            ->map(function ($row) {
                $reserved = max(0, (int) $row->qty_in_base_uom - (int) $row->qty_delivered_base_uom);
                return [
                    'sales_order_id' => $row->sales_order_id,
                    'so_number' => $row->so_number,
                    'order_date' => $row->order_date,
                    'status' => $row->status,
                    'customer_name' => $row->customer_name,
                    'qty_reserved_base' => $reserved,
                    'url' => route('sales.show', $row->sales_order_id),
                ];
            })
            ->filter(fn ($r) => $r['qty_reserved_base'] > 0)
            ->values();

        return response()->json([
            'warehouse_id' => $warehouseId,
            'product_id' => $productId,
            'total_reserved_orders' => $rows->sum('qty_reserved_base'),
            'orders' => $rows,
        ]);
    }

    /**
     * Map a product to a warehouse (min/max stock, rack/zone/aisle) and record initial stock ONLY when no existing
     * stock balance exists in that warehouse. Auto-generates Batch/Lot number if omitted.
     */
    public function assignProduct(Request $request)
    {
        $tenantId = TenantContext::getTenantId();
        $validated = $request->validate([
            'warehouse_id' => $tenantId ? ['required', Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:warehouses,id'],
            'product_id' => $tenantId ? ['required', Rule::exists('products', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:products,id'],
            'min_stock' => 'required|integer|min:0',
            'max_stock' => 'required|integer|min:0|gte:min_stock',
            'rack_location' => 'nullable|string|max:60',
            'zone_code' => 'nullable|string|max:30',
            'aisle_code' => 'nullable|string|max:30',
            'initial_qty' => 'nullable|integer|min:0',
            'batch_number' => 'nullable|string|max:60',
            'expiry_date' => 'nullable|date',
        ]);

        try {
            $usedExistingStock = false;
            $effectiveQty = 0;

            DB::transaction(function () use ($validated, $tenantId, &$usedExistingStock, &$effectiveQty) {
                $warehouseId = (int) $validated['warehouse_id'];
                $productId = (int) $validated['product_id'];

                // Lock existing stock balance for this warehouse + product
                $existingWarehouseQty = (int) Stock::where('warehouse_id', $warehouseId)
                    ->where('product_id', $productId)
                    ->lockForUpdate()
                    ->sum('qty_on_hand');

                $submittedQty = isset($validated['initial_qty']) && $validated['initial_qty'] !== ''
                    ? (int) $validated['initial_qty']
                    : 0;

                // Enforce strict business rule: manual initial_qty is ONLY allowed when product has 0 existing stock in this warehouse
                if ($existingWarehouseQty > 0) {
                    if ($requestQtyMismatch = ($submittedQty > 0 && $submittedQty !== $existingWarehouseQty)) {
                        throw new \InvalidArgumentException(
                            "Produk ini sudah memiliki saldo stok eksisting sebesar {$existingWarehouseQty} di gudang terkait. Input manual stok awal dikunci—gunakan Penerimaan Barang (GRN) atau Transfer Antar-Gudang untuk menambah stok."
                        );
                    }
                    $usedExistingStock = true;
                    $effectiveQty = $existingWarehouseQty;
                }

                WarehouseProduct::updateOrCreate(
                    [
                        'warehouse_id' => $warehouseId,
                        'product_id' => $productId,
                    ],
                    [
                        'tenant_id' => $tenantId,
                        'min_stock' => (int) $validated['min_stock'],
                        'max_stock' => (int) $validated['max_stock'],
                        'rack_location' => !empty($validated['rack_location']) ? strtoupper(trim($validated['rack_location'])) : null,
                        'zone_code' => !empty($validated['zone_code']) ? strtoupper(trim($validated['zone_code'])) : null,
                        'aisle_code' => !empty($validated['aisle_code']) ? strtoupper(trim($validated['aisle_code'])) : null,
                        'is_active' => true,
                    ]
                );

                // Only post INITIAL_STOCK when warehouse truly has 0 existing stock and user specifies positive qty
                if ($existingWarehouseQty === 0 && $submittedQty > 0) {
                    $product = Product::findOrFail($productId);
                    $batchNumber = !empty($validated['batch_number'])
                        ? strtoupper(trim((string) $validated['batch_number']))
                        : $this->codeGenerator->generateBatchNumber($warehouseId, $productId, null, $tenantId);
                    $expiryDate = !empty($validated['expiry_date'])
                        ? (string) $validated['expiry_date']
                        : now()->addYear()->toDateString();

                    $this->stockLedgerService->recordEntry(
                        warehouseId: $warehouseId,
                        productId: $product->id,
                        batchNumber: $batchNumber,
                        entryType: 'INITIAL_STOCK',
                        referenceType: 'INITIAL_STOCK',
                        referenceId: $product->id,
                        referenceNumber: 'INIT-' . date('Ymd'),
                        qtyChange: $submittedQty,
                        unitCost: (float) $product->cost_price,
                        notes: 'Pemetaan produk baru & saldo awal gudang (batch terkelola)',
                        userId: auth()->id() ?? 1,
                        expiryDate: $expiryDate
                    );
                    $effectiveQty = $submittedQty;
                }
            });

            $msg = $usedExistingStock
                ? "Pemetaan gudang diperbarui. Saldo stok otomatis mengikuti stok eksisting ({$effectiveQty} unit) tanpa duplikasi saldo awal."
                : 'Produk berhasil dipetakan ke gudang dan saldo stok awal dicatat ke Buku Besar Stok.';

            return redirect()->route('inventory.index', ['warehouse_id' => $validated['warehouse_id']])
                ->with('success', $msg);
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', \App\Support\HumanError::translate($e, 'Gagal memetakan produk ke gudang'));
        }
    }
}
