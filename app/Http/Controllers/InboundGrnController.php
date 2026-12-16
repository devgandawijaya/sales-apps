<?php

namespace App\Http\Controllers;

use App\Domain\Inventory\Models\InboundGrn;
use App\Domain\Inventory\Services\InboundGrnService;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Product\Models\Product;
use App\Domain\Tenant\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InboundGrnController extends Controller
{
    public function __construct(
        protected InboundGrnService $grnService
    ) {}

    public function index(Request $request)
    {
        $query = InboundGrn::with(['warehouse:id,code,name', 'branch:id,name', 'receiver:id,name'])
            ->withCount('items')
            ->orderByDesc('id');

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', (int) $request->warehouse_id);
        }

        if ($request->filled('search')) {
            $search = '%' . strtolower($request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(grn_number) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(supplier_name) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(COALESCE(supplier_po_number, \'\')) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(COALESCE(supplier_do_number, \'\')) LIKE ?', [$search]);
            });
        }

        $grns = $query->paginate(15)->withQueryString();
        $warehouses = Warehouse::where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']);

        return view('inventory.grn.index', compact('grns', 'warehouses'));
    }

    public function create()
    {
        $warehouses = Warehouse::where('is_active', true)->orderBy('code')->get(['id', 'code', 'name', 'type', 'zones']);
        $products = Product::where('is_active', true)->with('units')->orderBy('name')->get();
        $productsJson = $products->map(fn ($p) => [
            'id' => $p->id,
            'sku' => $p->sku,
            'name' => $p->name,
            'cost_price' => (float) $p->cost_price,
            'units' => $p->units->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->unit_name,
                'factor' => (int) $u->conversion_factor,
            ])->values()->all(),
        ])->values()->all();

        return view('inventory.grn.create', compact('warehouses', 'products', 'productsJson'));
    }

    public function store(Request $request)
    {
        $tenantId = TenantContext::getTenantId();
        $validated = $request->validate([
            'warehouse_id' => $tenantId ? ['required', Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:warehouses,id'],
            'supplier_name' => 'required|string|max:150',
            'supplier_po_number' => 'nullable|string|max:80',
            'supplier_do_number' => 'nullable|string|max:80',
            'received_date' => 'required|date',
            'notes' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.product_id' => $tenantId ? ['required', Rule::exists('products', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:products,id'],
            'items.*.product_unit_id' => 'nullable|exists:product_units,id',
            'items.*.qty_received' => 'required|integer|min:1',
            'items.*.batch_number' => 'nullable|string|max:60',
            'items.*.expiry_date' => 'required|date',
            'items.*.unit_cost' => 'nullable|numeric|min:0',
            'items.*.zone_code' => 'nullable|string|max:30',
        ]);

        \App\Support\TenantValidation::assertItemsUnitsMatchProducts($validated['items'], 'items');

        try {
            $grn = $this->grnService->receiveGoods(
                warehouseId: (int) $validated['warehouse_id'],
                supplierName: $validated['supplier_name'],
                supplierPoNumber: $validated['supplier_po_number'] ?? null,
                supplierDoNumber: $validated['supplier_do_number'] ?? null,
                receivedDate: $validated['received_date'],
                items: $validated['items'],
                notes: $validated['notes'] ?? null,
                userId: auth()->id() ?? 1
            );

            return redirect()->route('inventory.grn.show', $grn->id)
                ->with('success', "Penerimaan Barang #{$grn->grn_number} berhasil diposting ke Buku Besar Stok (IN).");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', \App\Support\HumanError::translate($e, 'Gagal mencatat penerimaan barang (GRN)'));
        }
    }

    public function show(int $id)
    {
        $grn = InboundGrn::with(['warehouse', 'branch', 'receiver', 'items.product', 'items.productUnit'])
            ->findOrFail($id);

        return view('inventory.grn.show', compact('grn'));
    }
}
