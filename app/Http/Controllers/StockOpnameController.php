<?php

namespace App\Http\Controllers;

use App\Domain\Inventory\Models\StockOpname;
use App\Domain\Inventory\Services\StockOpnameService;
use App\Domain\Organization\Models\Branch;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Tenant\TenantContext;
use App\Support\MasterOptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StockOpnameController extends Controller
{
    public function __construct(
        protected StockOpnameService $opnameService
    ) {}

    public function index(Request $request)
    {
        $query = StockOpname::with(['branch', 'warehouse', 'creator', 'approver'])
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        $opnames = $query->paginate(15)->withQueryString();
        $warehouses = Warehouse::where('is_active', true)->get();

        return view('inventory.opname.index', compact('opnames', 'warehouses'));
    }

    public function create()
    {
        $branches = Branch::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'branch_id', 'code', 'name', 'type']);

        return view('inventory.opname.create', compact('branches', 'warehouses'));
    }

    public function store(Request $request)
    {
        $tenantId = TenantContext::getTenantId();
        $validated = $request->validate([
            'branch_id' => $tenantId ? ['required', Rule::exists('branches', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:branches,id'],
            'warehouse_id' => $tenantId ? ['required', Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:warehouses,id'],
            'title' => 'required|string|max:150',
            'count_type' => 'required|in:CYCLE_COUNT,WALL_TO_WALL,SPOT_CHECK',
            'blind_count' => 'nullable|boolean',
            'freeze_warehouse' => 'nullable|boolean',
            'variance_tolerance_pct' => 'nullable|numeric|min:0|max:100',
            'notes' => 'nullable|string|max:500',
        ]);

        // Ensure chosen warehouse belongs to chosen branch
        $warehouse = Warehouse::find($validated['warehouse_id']);
        if ($warehouse && (int) $warehouse->branch_id !== (int) $validated['branch_id']) {
            return back()->withInput()->withErrors([
                'warehouse_id' => 'Gudang yang dipilih tidak berada di bawah kantor cabang tersebut.',
            ]);
        }

        $userId = Auth::id() ?? 1;

        try {
            $opname = $this->opnameService->startOpname(
                branchId: (int) $validated['branch_id'],
                warehouseId: (int) $validated['warehouse_id'],
                title: $validated['title'],
                userId: $userId,
                countType: $validated['count_type'],
                blindCount: (bool) ($validated['blind_count'] ?? false),
                notes: $validated['notes'] ?? null,
                freezeWarehouse: (bool) ($validated['freeze_warehouse'] ?? false),
                varianceTolerancePct: isset($validated['variance_tolerance_pct']) ? (float) $validated['variance_tolerance_pct'] : 2.0
            );

            return redirect()->route('opname.show', $opname->id)
                ->with('success', "Pemeriksaan stok fisik #{$opname->opname_number} berhasil dimulai.");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', \App\Support\HumanError::translate($e, 'Gagal memulai pemeriksaan stok'));
        }
    }

    public function show(int $id)
    {
        $opname = StockOpname::with(['branch', 'warehouse', 'items.product', 'creator', 'approver'])
            ->findOrFail($id);

        $opnameReasons = MasterOptions::options('opname_reasons');
        $rejectionReasons = MasterOptions::options('opname_rejection_reasons');

        return view('inventory.opname.show', compact('opname', 'opnameReasons', 'rejectionReasons'));
    }

    public function requestRecount(Request $request, int $id)
    {
        $validated = $request->validate([
            'recount_notes' => 'required|string|min:5|max:500',
        ]);

        $userId = Auth::id() ?? 1;
        try {
            $opname = $this->opnameService->requestRecount($id, $userId, $validated['recount_notes']);

            return redirect()->route('opname.show', $opname->id)
                ->with('warning', "Instruksi Hitung Ulang (Recount) untuk #{$opname->opname_number} telah dikirim. Tim gudang wajib menghitung ulang sebelum persetujuan.");
        } catch (\Throwable $e) {
            return back()->with('error', \App\Support\HumanError::translate($e, 'Permintaan hitung ulang belum berhasil'));
        }
    }

    public function recordCount(Request $request, int $id)
    {
        $opname = StockOpname::findOrFail($id);
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.item_id' => ['required', Rule::exists('stock_opname_items', 'id')->where('stock_opname_id', $opname->id)],
            'items.*.physical_qty' => 'required|integer|min:0',
            'items.*.reason_code' => ['nullable', 'string', Rule::in(array_keys(MasterOptions::OPNAME_REASONS))],
            'items.*.notes' => 'nullable|string|max:255',
        ]);

        try {
            $opname = $this->opnameService->recordCount($id, $validated['items']);

            return redirect()->route('opname.show', $opname->id)
                ->with('success', "Hasil hitung fisik berhasil disimpan dan sedang menunggu persetujuan.");
        } catch (\Throwable $e) {
            return back()->with('error', \App\Support\HumanError::translate($e, 'Gagal menyimpan hasil hitung fisik'));
        }
    }

    public function postAdjustment(int $id)
    {
        $userId = Auth::id() ?? 1;
        try {
            $opname = $this->opnameService->approveAndPost($id, $userId);

            return redirect()->route('opname.show', $opname->id)
                ->with('success', "Pemeriksaan stok #{$opname->opname_number} telah disetujui dan jumlah stok telah diperbarui.");
        } catch (\Throwable $e) {
            return back()->with('error', \App\Support\HumanError::translate($e, 'Penyesuaian stok belum berhasil'));
        }
    }

    public function reject(Request $request, int $id)
    {
        $validated = $request->validate([
            'reason' => 'required|string|min:5|max:500',
        ]);

        $userId = Auth::id() ?? 1;
        try {
            $opname = $this->opnameService->rejectOpname($id, $userId, $validated['reason']);

            return redirect()->route('opname.show', $opname->id)
                ->with('warning', "Pemeriksaan stok #{$opname->opname_number} telah ditolak.");
        } catch (\Throwable $e) {
            return back()->with('error', \App\Support\HumanError::translate($e, 'Penolakan pemeriksaan stok belum berhasil'));
        }
    }

    public function print(int $id)
    {
        $opname = StockOpname::with(['branch', 'warehouse', 'items.product', 'creator', 'approver'])
            ->findOrFail($id);

        return view('inventory.opname.print', compact('opname'));
    }
}

