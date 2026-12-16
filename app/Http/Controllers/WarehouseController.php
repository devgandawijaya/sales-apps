<?php

namespace App\Http\Controllers;

use App\Domain\Organization\Models\Branch;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Security\Services\AuditLoggerService;
use App\Domain\System\Services\CodeGeneratorService;
use App\Domain\Tenant\TenantContext;
use App\Models\User;
use App\Support\MasterOptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WarehouseController extends Controller
{
    public const WAREHOUSE_TYPES = MasterOptions::WAREHOUSE_TYPES;

    public function __construct(
        protected CodeGeneratorService $codeGenerator
    ) {}

    public function index(Request $request)
    {
        $query = Warehouse::with('branch:id,code,name')
            ->withCount(['stocks', 'productMappings'])
            ->withSum('stocks as total_qty_on_hand', 'qty_on_hand');

        if ($request->filled('branch_id')) {
            $query->where('branch_id', (int) $request->branch_id);
        }

        if ($request->filled('type')) {
            $query->where('type', strtoupper((string) $request->type));
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        if ($request->filled('search')) {
            $search = '%' . strtolower($request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(code) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(name) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(COALESCE(pic_name, \'\')) LIKE ?', [$search]);
            });
        }

        $warehouses = $query->orderBy('id', 'asc')->paginate(15)->withQueryString();
        $branches = Branch::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
        $warehouseTypes = MasterOptions::options('warehouse_types');
        $users = User::where('is_active', true)->orderBy('name')->get(['id', 'name', 'role_title']);

        return view('warehouses.index', compact('warehouses', 'branches', 'warehouseTypes', 'users'));
    }

    public function store(Request $request)
    {
        $tenantId = TenantContext::getTenantId();
        $rawCode = strtoupper(trim((string) $request->input('code', '')));
        if ($rawCode === '') {
            $rawCode = $this->codeGenerator->generateWarehouseCode(
                $request->filled('branch_id') ? (int) $request->input('branch_id') : null,
                $tenantId
            );
        }
        $request->merge(['code' => $rawCode]);

        $codeUnique = $tenantId
            ? Rule::unique('warehouses', 'code')->where('tenant_id', $tenantId)
            : Rule::unique('warehouses', 'code');

        $warehouseTypes = MasterOptions::options('warehouse_types');

        $validated = $request->validate([
            'branch_id' => $tenantId ? ['required', Rule::exists('branches', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:branches,id'],
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9\-_]+$/', $codeUnique],
            'name' => 'required|string|max:100',
            'type' => ['required', Rule::in(array_keys($warehouseTypes))],
            'address' => 'nullable|string|max:500',
            'pic_name' => 'nullable|string|max:100',
            'pic_phone' => 'nullable|string|max:30',
            'zones_text' => 'nullable|string|max:500',
        ]);

        $zones = !empty($validated['zones_text'])
            ? array_values(array_filter(array_map(fn ($z) => strtoupper(trim($z)), explode(',', $validated['zones_text']))))
            : null;

        $warehouse = Warehouse::create([
            'tenant_id' => $tenantId,
            'branch_id' => (int) $validated['branch_id'],
            'code' => $validated['code'],
            'name' => trim($validated['name']),
            'type' => $validated['type'],
            'address' => $validated['address'] ?? null,
            'pic_name' => $validated['pic_name'] ?? null,
            'pic_phone' => $validated['pic_phone'] ?? null,
            'zones' => $zones,
            'is_active' => true,
        ]);

        AuditLoggerService::log(
            action: 'WAREHOUSE_CREATED',
            entityType: 'Warehouse',
            entityId: (string) $warehouse->id,
            newValues: ['code' => $warehouse->code, 'name' => $warehouse->name, 'type' => $warehouse->type]
        );

        return redirect()->route('warehouses.index')->with('success', "Gudang {$warehouse->name} ({$warehouse->code}) berhasil ditambahkan.");
    }

    public function update(Request $request, int $id)
    {
        $warehouse = Warehouse::findOrFail($id);
        $tenantId = TenantContext::getTenantId();
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code', ''))),
        ]);

        $codeUnique = $tenantId
            ? Rule::unique('warehouses', 'code')->where('tenant_id', $tenantId)->ignore($id)
            : Rule::unique('warehouses', 'code')->ignore($id);

        $warehouseTypes = MasterOptions::options('warehouse_types');
        $validated = $request->validate([
            'branch_id' => $tenantId ? ['required', Rule::exists('branches', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:branches,id'],
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9\-_]+$/', $codeUnique],
            'name' => 'required|string|max:100',
            'type' => ['required', Rule::in(array_keys($warehouseTypes))],
            'address' => 'nullable|string|max:500',
            'pic_name' => 'nullable|string|max:100',
            'pic_phone' => 'nullable|string|max:30',
            'zones_text' => 'nullable|string|max:500',
            'is_active' => 'required|boolean',
        ]);

        $zones = array_key_exists('zones_text', $validated)
            ? array_values(array_filter(array_map(fn ($z) => strtoupper(trim($z)), explode(',', (string) ($validated['zones_text'] ?? '')))))
            : $warehouse->zones;

        $warehouse->update([
            'branch_id' => (int) $validated['branch_id'],
            'code' => $validated['code'],
            'name' => trim($validated['name']),
            'type' => $validated['type'],
            'address' => $validated['address'] ?? null,
            'pic_name' => $validated['pic_name'] ?? null,
            'pic_phone' => $validated['pic_phone'] ?? null,
            'zones' => !empty($zones) ? $zones : null,
            'is_active' => (bool) $validated['is_active'],
        ]);

        AuditLoggerService::log(
            action: 'WAREHOUSE_UPDATED',
            entityType: 'Warehouse',
            entityId: (string) $warehouse->id,
            newValues: ['code' => $warehouse->code, 'name' => $warehouse->name, 'is_active' => $warehouse->is_active]
        );

        return redirect()->route('warehouses.index')->with('success', "Data gudang {$warehouse->name} berhasil diperbarui.");
    }

    public function toggleStatus(int $id)
    {
        $warehouse = Warehouse::findOrFail($id);
        $warehouse->update(['is_active' => !$warehouse->is_active]);

        return redirect()->route('warehouses.index')->with(
            'success',
            "Status gudang {$warehouse->name} diubah menjadi " . ($warehouse->is_active ? 'Aktif' : 'Nonaktif') . '.'
        );
    }

    public function destroy(int $id)
    {
        $warehouse = Warehouse::findOrFail($id);
        $tenantId = TenantContext::getTenantId() ?? auth()->user()?->tenant_id;
        $hasHistory = $warehouse->stocks()->exists()
            || DB::table('stock_transfers')
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where(fn ($q) => $q->where('from_warehouse_id', $id)->orWhere('to_warehouse_id', $id))
                ->exists()
            || DB::table('sales_orders')
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('warehouse_id', $id)
                ->exists()
            || DB::table('stock_ledger_entries')
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('warehouse_id', $id)
                ->exists();

        if ($hasHistory) {
            $warehouse->update(['is_active' => false]);
            return redirect()->route('warehouses.index')
                ->with('info', "Gudang {$warehouse->name} memiliki riwayat stok atau transaksi, sehingga statusnya dinonaktifkan secara aman.");
        }

        $name = $warehouse->name;
        $warehouse->delete();

        return redirect()->route('warehouses.index')->with('success', "Gudang {$name} berhasil dihapus.");
    }

    /**
     * Assign or restrict user transaction access to a specific warehouse.
     */
    public function syncUserAccess(Request $request, int $id)
    {
        $warehouse = Warehouse::findOrFail($id);
        $tenantId = TenantContext::getTenantId();
        $validated = $request->validate([
            'user_ids' => 'nullable|array',
            'user_ids.*' => $tenantId ? ['integer', Rule::exists('users', 'id')->where('tenant_id', $tenantId)] : ['integer', 'exists:users,id'],
        ]);

        DB::transaction(function () use ($warehouse, $tenantId, $validated) {
            DB::table('warehouse_user_access')->where('warehouse_id', $warehouse->id)->delete();
            foreach (array_unique($validated['user_ids'] ?? []) as $uid) {
                DB::table('warehouse_user_access')->insert([
                    'tenant_id' => $tenantId ?? $warehouse->tenant_id,
                    'warehouse_id' => $warehouse->id,
                    'user_id' => (int) $uid,
                    'can_transact' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return redirect()->route('warehouses.index')->with('success', "Hak akses pengguna untuk gudang {$warehouse->name} berhasil diperbarui.");
    }

    /**
     * Lightweight, tenant-scoped autocomplete endpoint for searching warehouses by code or name.
     */
    public function searchApi(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $query = Warehouse::with('branch:id,name')
            ->where('is_active', true);

        if ($q !== '') {
            $like = '%' . strtolower($q) . '%';
            $query->where(function ($sub) use ($like) {
                $sub->whereRaw('LOWER(code) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(name) LIKE ?', [$like]);
            });
        }

        $results = $query->orderBy('code')
            ->limit(20)
            ->get(['id', 'branch_id', 'code', 'name', 'type'])
            ->map(fn (Warehouse $wh) => [
                'id' => $wh->id,
                'code' => $wh->code,
                'name' => $wh->name,
                'type' => $wh->type,
                'branch_name' => $wh->branch?->name ?? '-',
            ])
            ->values();

        return response()->json($results);
    }
}
