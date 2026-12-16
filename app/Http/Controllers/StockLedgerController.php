<?php

namespace App\Http\Controllers;

use App\Domain\Inventory\Models\StockLedgerEntry;
use App\Domain\Inventory\Services\InventoryAnalyticsService;
use App\Domain\Inventory\Services\StockQuarantineService;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Tenant\TenantContext;
use App\Support\MasterOptions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StockLedgerController extends Controller
{
    public function __construct(
        protected InventoryAnalyticsService $analyticsService,
        protected StockQuarantineService $quarantineService
    ) {}

    public function ledger(Request $request)
    {
        $query = StockLedgerEntry::with(['warehouse', 'product', 'creator'])
            ->orderByDesc('id');

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->filled('entry_type')) {
            $query->where('entry_type', $request->entry_type);
        }

        if ($request->filled('reference_type')) {
            $query->where('reference_type', $request->reference_type);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', (string) $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', (string) $request->date_to);
        }

        if ($request->filled('search')) {
            $search = '%' . strtolower($request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(batch_number) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(COALESCE(reference_number, \'\')) LIKE ?', [$search]);
            });
        }

        $entries = $query->paginate(20)->withQueryString();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']);
        $entryTypes = MasterOptions::options('ledger_entry_types');
        $referenceTypes = MasterOptions::options('ledger_reference_types');

        return view('inventory.ledger.index', compact('entries', 'warehouses', 'entryTypes', 'referenceTypes'));
    }

    protected function resolveTenantWarehouseId(Request $request): ?int
    {
        if (!$request->filled('warehouse_id')) {
            return null;
        }

        $id = (int) $request->warehouse_id;
        return Warehouse::whereKey($id)->exists() ? $id : -1;
    }

    public function expiryAlerts(Request $request)
    {
        $warehouseId = $this->resolveTenantWarehouseId($request);
        $threshold = $request->filled('threshold') ? (int) $request->threshold : 90;
        $severity = $request->filled('severity') ? strtoupper((string) $request->severity) : null;
        $search = $request->filled('search') ? (string) $request->search : null;

        $alerts = $this->analyticsService->getNearExpiryStock($threshold, $warehouseId, $severity, $search);
        $valuation = $this->analyticsService->getInventoryValuationSummary($warehouseId);
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code', 'type']);
        $badStockWarehouses = $warehouses->where('type', 'BAD_STOCK')->values();

        return view('inventory.alerts.index', compact('alerts', 'valuation', 'warehouses', 'badStockWarehouses', 'threshold', 'warehouseId', 'severity', 'search'));
    }

    public function quarantineBatch(Request $request)
    {
        $tenantId = TenantContext::getTenantId();
        $validated = $request->validate([
            'stock_id' => $tenantId ? ['required', Rule::exists('stocks', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:stocks,id'],
            'target_warehouse_id' => $tenantId ? ['required', Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:warehouses,id'],
            'qty' => 'nullable|integer|min:1',
            'reason' => 'required|string|min:3|max:255',
        ]);

        try {
            $result = $this->quarantineService->quarantineBatch(
                stockId: (int) $validated['stock_id'],
                targetBadStockWarehouseId: (int) $validated['target_warehouse_id'],
                qtyToMove: !empty($validated['qty']) ? (int) $validated['qty'] : null,
                reason: $validated['reason'],
                userId: auth()->id() ?? 1
            );

            return redirect()->route('inventory.expiry-alerts')
                ->with('success', "Karantina {$result['reference_number']}: {$result['qty_moved']} unit berhasil dipindahkan dari {$result['source_warehouse']} ke {$result['target_warehouse']} dan dicatat pada Buku Besar Stok.");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', \App\Support\HumanError::translate($e, 'Pemindahan karantina belum berhasil'));
        }
    }

    public function exportExpiryAlerts(Request $request)
    {
        $warehouseId = $this->resolveTenantWarehouseId($request);
        $threshold = $request->filled('threshold') ? (int) $request->threshold : 90;
        $severity = $request->filled('severity') ? strtoupper((string) $request->severity) : null;
        $search = $request->filled('search') ? (string) $request->search : null;

        $alerts = $this->analyticsService->getNearExpiryStock($threshold, $warehouseId, $severity, $search);
        $filename = 'Laporan_Peringatan_Kadaluwarsa_' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($alerts) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Urgensi', 'Gudang', 'SKU', 'Nama Produk', 'No. Batch',
                'Tanggal Kadaluwarsa', 'Sisa Hari', 'Stok Fisik', 'Stok Bebas',
                'Nilai Batch (IDR)', 'Rekomendasi Tindakan',
            ]);
            foreach ($alerts as $a) {
                fputcsv($handle, [
                    $a['severity'],
                    $a['warehouse_name'],
                    $a['product_sku'],
                    $a['product_name'],
                    $a['batch_number'],
                    $a['expiry_date'],
                    $a['days_left'] <= 0 ? 'KADALUWARSA' : $a['days_left'] . ' Hari',
                    $a['qty_on_hand'],
                    $a['qty_available'],
                    $a['stock_value'],
                    $a['recommended_action'],
                ]);
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function printExpiryAlerts(Request $request)
    {
        $warehouseId = $this->resolveTenantWarehouseId($request);
        $threshold = $request->filled('threshold') ? (int) $request->threshold : 90;
        $severity = $request->filled('severity') ? strtoupper((string) $request->severity) : null;
        $search = $request->filled('search') ? (string) $request->search : null;

        $alerts = $this->analyticsService->getNearExpiryStock($threshold, $warehouseId, $severity, $search);

        return view('inventory.alerts.print', compact('alerts', 'threshold', 'severity'));
    }

    public function exportLedger(Request $request)
    {
        $query = StockLedgerEntry::with(['warehouse', 'product', 'creator'])
            ->orderByDesc('id');

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->filled('entry_type')) {
            $query->where('entry_type', $request->entry_type);
        }

        if ($request->filled('reference_type')) {
            $query->where('reference_type', $request->reference_type);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', (string) $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', (string) $request->date_to);
        }

        if ($request->filled('search')) {
            $search = '%' . strtolower($request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(batch_number) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(COALESCE(reference_number, \'\')) LIKE ?', [$search]);
            });
        }

        $entries = $query->get();

        $filename = 'Kartu_Stok_Ledger_' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($entries) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Waktu Transaksi',
                'Gudang',
                'SKU Produk',
                'Nama Produk',
                'No. Batch',
                'Tipe Mutasi',
                'Tipe Referensi',
                'No. Referensi',
                'Perubahan Qty',
                'Stok Awal',
                'Stok Akhir',
                'Biaya Satuan (IDR)',
                'Total Nilai (IDR)',
                'Catatan'
            ]);

            foreach ($entries as $e) {
                fputcsv($handle, [
                    $e->created_at?->toDateTimeString(),
                    $e->warehouse?->name ?? '-',
                    $e->product?->sku ?? '-',
                    $e->product?->name ?? '-',
                    $e->batch_number,
                    $e->entry_type,
                    $e->reference_type,
                    $e->reference_number ?? '-',
                    $e->qty_change,
                    $e->qty_before ?? 0,
                    $e->qty_after ?? 0,
                    $e->unit_cost,
                    $e->total_cost,
                    $e->notes ?? '-'
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}

