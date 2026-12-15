<?php

namespace App\Http\Controllers;

use App\Domain\Inventory\Models\StockTransfer;
use App\Domain\Inventory\Models\WarehouseProduct;
use App\Domain\Inventory\Services\StockLedgerService;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Product\Models\Product;
use App\Domain\Tenant\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    public function __construct(
        protected StockLedgerService $stockLedgerService
    ) {}

    public function index(Request $request)
    {
        $tenantId = TenantContext::getTenantId();

        $query = DB::table('stocks')
            ->join('warehouses', 'stocks.warehouse_id', '=', 'warehouses.id')
            ->join('products', 'stocks.product_id', '=', 'products.id')
            ->leftJoin('warehouse_products', function ($join) {
                $join->on('warehouse_products.warehouse_id', '=', 'stocks.warehouse_id')
                     ->on('warehouse_products.product_id', '=', 'stocks.product_id');
            })
            ->select(
                'stocks.*',
                'warehouses.name as warehouse_name',
                'warehouses.code as warehouse_code',
                'warehouses.type as warehouse_type',
                'products.sku as product_sku',
                'products.name as product_name',
                'products.base_uom',
                'warehouse_products.min_stock',
                'warehouse_products.max_stock',
                'warehouse_products.rack_location'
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

        $warehouses = Warehouse::where('is_active', true)->orderBy('code')->get(['id', 'code', 'name', 'type']);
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
     * Map a product to a warehouse (min/max stock & rack location) and optionally record initial batch stock via immutable ledger.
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
            'initial_qty' => 'nullable|integer|min:0',
            'batch_number' => 'nullable|required_with:initial_qty|string|max:50',
            'expiry_date' => 'nullable|required_with:initial_qty|date',
        ]);

        try {
            DB::transaction(function () use ($validated, $tenantId) {
                WarehouseProduct::updateOrCreate(
                    [
                        'warehouse_id' => (int) $validated['warehouse_id'],
                        'product_id' => (int) $validated['product_id'],
                    ],
                    [
                        'tenant_id' => $tenantId,
                        'min_stock' => (int) $validated['min_stock'],
                        'max_stock' => (int) $validated['max_stock'],
                        'rack_location' => !empty($validated['rack_location']) ? strtoupper(trim($validated['rack_location'])) : null,
                        'is_active' => true,
                    ]
                );

                $initialQty = (int) ($validated['initial_qty'] ?? 0);
                if ($initialQty > 0) {
                    $product = Product::findOrFail($validated['product_id']);
                    $this->stockLedgerService->recordEntry(
                        warehouseId: (int) $validated['warehouse_id'],
                        productId: $product->id,
                        batchNumber: strtoupper(trim((string) $validated['batch_number'])),
                        entryType: 'IN',
                        referenceType: 'INITIAL_STOCK',
                        referenceId: $product->id,
                        referenceNumber: 'INIT-' . date('Ymd'),
                        qtyChange: $initialQty,
                        unitCost: (float) $product->cost_price,
                        notes: 'Pemetaan produk & penambahan saldo awal gudang',
                        userId: auth()->id() ?? 1,
                        expiryDate: $validated['expiry_date']
                    );
                }
            });

            return redirect()->route('inventory.index', ['warehouse_id' => $validated['warehouse_id']])
                ->with('success', 'Produk berhasil dipetakan ke gudang dan saldo stok diperbarui.');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', \App\Support\HumanError::translate($e, 'Gagal memetakan produk ke gudang'));
        }
    }
}
