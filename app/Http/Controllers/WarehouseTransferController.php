<?php

namespace App\Http\Controllers;

use App\Domain\Inventory\Models\Stock;
use App\Domain\Inventory\Models\StockTransfer;
use App\Domain\Inventory\Services\InterBranchTransferService;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductUnit;
use App\Domain\Sales\Models\DeliveryOrder;
use App\Domain\Tenant\TenantContext;
use App\Support\MasterOptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class WarehouseTransferController extends Controller
{
    public function __construct(
        protected InterBranchTransferService $transferService
    ) {}

    public function index(Request $request)
    {
        $query = StockTransfer::with(['fromWarehouse', 'toWarehouse', 'creator', 'approver', 'receiver'])
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = '%' . strtolower($request->search) . '%';
            $query->whereRaw('LOWER(transfer_number) LIKE ?', [$search]);
        }

        $transfers = $query->paginate(15)->withQueryString();

        return view('inventory.transfers.index', compact('transfers'));
    }

    public function create()
    {
        $warehouses = Warehouse::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'type', 'branch_id']);
        $products = Product::where('is_active', true)
            ->with('units:id,product_id,unit_name,conversion_factor')
            ->orderBy('name')
            ->get(['id', 'sku', 'name', 'base_uom']);

        // Lightweight batch list for real FEFO selection without N+1 queries
        $availableStocks = Stock::where('qty_on_hand', '>', 0)
            ->orderBy('expiry_date')
            ->get(['warehouse_id', 'product_id', 'batch_number', 'expiry_date', 'qty_on_hand', 'qty_reserved']);

        // Pre-serialize clean JSON payloads in PHP so Blade @json never breaks on complex closures
        $unitMapPayload = $products->mapWithKeys(function ($p) {
            return [
                $p->id => $p->units->map(fn ($u) => [
                    'id' => $u->id,
                    'label' => $u->unit_name . ' (x' . $u->conversion_factor . ')',
                    'factor' => (int) $u->conversion_factor,
                ])->values()->all(),
            ];
        })->all();

        $stocksPayload = $availableStocks->map(fn ($s) => [
            'warehouse_id' => (string) $s->warehouse_id,
            'product_id' => (string) $s->product_id,
            'batch_number' => $s->batch_number,
            'expiry_date' => $s->expiry_date ? $s->expiry_date->toDateString() : '',
            'available' => max(0, (int) $s->qty_on_hand - (int) $s->qty_reserved),
        ])->values()->all();

        return view('inventory.transfers.create', compact('warehouses', 'products', 'availableStocks', 'unitMapPayload', 'stocksPayload'));
    }

    public function store(Request $request)
    {
        $tenantId = TenantContext::getTenantId();
        $validated = $request->validate([
            'from_warehouse_id' => $tenantId ? ['required', Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:warehouses,id'],
            'to_warehouse_id' => $tenantId ? ['required', 'different:from_warehouse_id', Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:warehouses,id', 'different:from_warehouse_id'],
            'transit_warehouse_id' => $tenantId ? ['nullable', Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId)] : ['nullable', 'exists:warehouses,id'],
            'notes' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.product_id' => $tenantId ? ['required', Rule::exists('products', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:products,id'],
            'items.*.product_unit_id' => 'required|exists:product_units,id',
            'items.*.batch_number' => 'required|string|max:50',
            'items.*.expiry_date' => 'nullable|date',
            'items.*.qty_sent' => 'required|integer|min:1',
        ]);

        // Enforce strict unit-to-product ownership, stock sufficiency check & authoritative FEFO expiry_date
        $normalizedItems = [];
        foreach ($validated['items'] as $idx => $item) {
            $unit = ProductUnit::where('id', $item['product_unit_id'])
                ->where('product_id', $item['product_id'])
                ->first(['id', 'unit_name', 'conversion_factor']);
            if (!$unit) {
                return back()->withInput()->withErrors([
                    "items.{$idx}.product_unit_id" => 'Satuan yang dipilih tidak sesuai dengan produk tersebut.',
                ]);
            }

            $batchNumber = trim($item['batch_number']);
            $stockRecord = Stock::where('warehouse_id', (int) $validated['from_warehouse_id'])
                ->where('product_id', (int) $item['product_id'])
                ->where('batch_number', $batchNumber)
                ->first(['expiry_date', 'qty_on_hand', 'qty_reserved']);

            if ($stockRecord) {
                $availableBase = max(0, (int) $stockRecord->qty_on_hand - (int) $stockRecord->qty_reserved);
                $neededBase = (int) $item['qty_sent'] * max(1, (int) $unit->conversion_factor);
                if ($neededBase > $availableBase) {
                    return back()->withInput()->withErrors([
                        "items.{$idx}.qty_sent" => "Stok tersedia batch {$batchNumber} tidak mencukupi (tersedia {$availableBase} unit dasar, dibutuhkan {$neededBase}).",
                    ]);
                }
            }

            $resolvedExpiry = $stockRecord?->expiry_date
                ? $stockRecord->expiry_date->toDateString()
                : ($item['expiry_date'] ?? null);

            if (!$resolvedExpiry) {
                return back()->withInput()->withErrors([
                    "items.{$idx}.expiry_date" => "Tanggal kedaluwarsa untuk batch {$batchNumber} wajib diisi.",
                ]);
            }

            $item['batch_number'] = $batchNumber;
            $item['expiry_date'] = $resolvedExpiry;
            $normalizedItems[] = $item;
        }

        $userId = Auth::id() ?? 1;

        try {
            $transfer = $this->transferService->createTransfer(
                fromWarehouseId: (int) $validated['from_warehouse_id'],
                toWarehouseId: (int) $validated['to_warehouse_id'],
                items: $normalizedItems,
                userId: $userId,
                notes: $validated['notes'] ?? null,
                transitWarehouseId: !empty($validated['transit_warehouse_id']) ? (int) $validated['transit_warehouse_id'] : null
            );

            return redirect()->route('transfers.show', $transfer->id)
                ->with('success', "Pengiriman antar-gudang #{$transfer->transfer_number} berhasil dibuat dalam draf.");
        } catch (\Throwable $e) {
            Log::error('WarehouseTransferController::store failed', [
                'tenant_id' => $tenantId,
                'user_id' => $userId,
                'from_warehouse_id' => $validated['from_warehouse_id'] ?? null,
                'to_warehouse_id' => $validated['to_warehouse_id'] ?? null,
                'error' => $e->getMessage(),
            ]);
            return back()->withInput()->with('error', \App\Support\HumanError::translate($e, 'Gagal membuat pengiriman antar-gudang'));
        }
    }

    public function print(int $id)
    {
        $transfer = StockTransfer::with([
            'fromWarehouse.branch',
            'toWarehouse.branch',
            'items.product',
            'items.productUnit',
            'creator',
            'approver',
            'receiver',
        ])->findOrFail($id);

        return view('inventory.transfers.print', compact('transfer'));
    }

    public function show(int $id)
    {
        $transfer = StockTransfer::with(['fromWarehouse', 'toWarehouse', 'transitWarehouse', 'items.product', 'items.productUnit', 'creator', 'approver', 'receiver', 'reconciler', 'followUpTransfer'])
            ->findOrFail($id);

        $recentDrivers = StockTransfer::whereNotNull('driver_name')->where('driver_name', '!=', '')->distinct()->limit(25)->pluck('driver_name')
            ->merge(DeliveryOrder::whereNotNull('driver_name')->where('driver_name', '!=', '')->distinct()->limit(25)->pluck('driver_name'))
            ->unique()->sort()->values();

        $recentVehicles = StockTransfer::whereNotNull('vehicle_number')->where('vehicle_number', '!=', '')->distinct()->limit(25)->pluck('vehicle_number')
            ->merge(DeliveryOrder::whereNotNull('vehicle_plate_number')->where('vehicle_plate_number', '!=', '')->distinct()->limit(25)->pluck('vehicle_plate_number'))
            ->unique()->sort()->values();

        $rejectionReasons = MasterOptions::options('transfer_rejection_reasons');
        $reconciliationReasons = MasterOptions::options('transfer_reconciliation_reasons');

        return view('inventory.transfers.show', compact('transfer', 'recentDrivers', 'recentVehicles', 'rejectionReasons', 'reconciliationReasons'));
    }

    public function submit(int $id)
    {
        try {
            $transfer = $this->transferService->submitTransfer($id);

            return redirect()->route('transfers.show', $transfer->id)
                ->with('success', "Pengiriman #{$transfer->transfer_number} berhasil diajukan untuk persetujuan.");
        } catch (\Throwable $e) {
            return back()->with('error', \App\Support\HumanError::translate($e, 'Pengajuan pengiriman belum berhasil'));
        }
    }

    public function approve(int $id)
    {
        $userId = Auth::id() ?? 1;
        try {
            $transfer = $this->transferService->approveTransfer($id, $userId);

            return redirect()->route('transfers.show', $transfer->id)
                ->with('success', "Pengiriman #{$transfer->transfer_number} telah disetujui dan siap dikirimkan.");
        } catch (\Throwable $e) {
            return back()->with('error', \App\Support\HumanError::translate($e, 'Persetujuan pengiriman belum berhasil'));
        }
    }

    public function cancel(Request $request, int $id)
    {
        $validated = $request->validate([
            'cancellation_reason' => 'required|string|min:5|max:500',
        ]);

        $userId = Auth::id() ?? 1;
        try {
            $transfer = $this->transferService->cancelTransfer($id, $userId, $validated['cancellation_reason']);

            return redirect()->route('transfers.show', $transfer->id)
                ->with('warning', "Pengiriman #{$transfer->transfer_number} berhasil dibatalkan sebelum diberangkatkan.");
        } catch (\Throwable $e) {
            return back()->with('error', \App\Support\HumanError::translate($e, 'Pembatalan pengiriman belum berhasil'));
        }
    }

    public function dispatch(Request $request, int $id)
    {
        $request->merge([
            'driver_name' => $request->filled('driver_name') ? trim((string) $request->input('driver_name')) : null,
            'vehicle_number' => $request->filled('vehicle_number') ? strtoupper(trim((string) $request->input('vehicle_number'))) : null,
        ]);

        $validated = $request->validate([
            'driver_name' => 'nullable|string|max:100',
            'vehicle_number' => 'nullable|string|max:30',
        ]);

        try {
            $transfer = $this->transferService->dispatchTransfer(
                transferId: $id,
                driverName: $validated['driver_name'] ?? null,
                vehicleNumber: $validated['vehicle_number'] ?? null
            );

            return redirect()->route('transfers.show', $transfer->id)
                ->with('success', "Pengiriman #{$transfer->transfer_number} berhasil diberangkatkan dan sedang dalam perjalanan.");
        } catch (\Throwable $e) {
            return back()->with('error', \App\Support\HumanError::translate($e, 'Pemberangkatan pengiriman belum berhasil'));
        }
    }

    public function receive(Request $request, int $id)
    {
        $transfer = StockTransfer::findOrFail($id);
        $validated = $request->validate([
            'received_notes' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.item_id' => ['required', Rule::exists('stock_transfer_items', 'id')->where('stock_transfer_id', $transfer->id)],
            'items.*.qty_received' => 'required|integer|min:0',
            'items.*.condition_status' => 'required|in:GOOD,DAMAGED',
        ]);

        $userId = Auth::id() ?? 1;

        try {
            $transfer = $this->transferService->receiveTransfer(
                transferId: $id,
                receiverId: $userId,
                receivedItems: $validated['items'],
                receivedNotes: $validated['received_notes'] ?? null
            );

            return redirect()->route('transfers.show', $transfer->id)
                ->with('success', "Barang kiriman #{$transfer->transfer_number} berhasil diterima di gudang tujuan.");
        } catch (\Throwable $e) {
            return back()->with('error', \App\Support\HumanError::translate($e, 'Penerimaan pengiriman belum berhasil'));
        }
    }

    public function reject(Request $request, int $id)
    {
        $validated = $request->validate([
            'reason' => 'required|string|min:5|max:500',
        ]);

        $userId = Auth::id() ?? 1;

        try {
            $transfer = $this->transferService->rejectTransfer(
                transferId: $id,
                approverId: $userId,
                reason: $validated['reason']
            );

            return redirect()->route('transfers.show', $transfer->id)
                ->with('warning', "Pengiriman #{$transfer->transfer_number} telah ditolak.");
        } catch (\Throwable $e) {
            return back()->with('error', \App\Support\HumanError::translate($e, 'Penolakan pengiriman belum berhasil'));
        }
    }

    public function reconcile(Request $request, int $id)
    {
        $validated = $request->validate([
            'reconciliation_action' => 'required|in:WRITE_OFF_CLOSED,FOLLOW_UP_TRANSFER',
            'reconciliation_notes' => 'required|string|min:5|max:500',
        ]);

        $userId = Auth::id() ?? 1;

        try {
            $transfer = $this->transferService->reconcilePartialTransfer(
                transferId: $id,
                userId: $userId,
                action: $validated['reconciliation_action'],
                notes: $validated['reconciliation_notes']
            );

            $extra = $transfer->followUpTransfer
                ? " Draft transfer susulan #{$transfer->followUpTransfer->transfer_number} telah dibuat."
                : ' Berita acara selisih telah dicatat permanen.';

            return redirect()->route('transfers.show', $transfer->id)
                ->with('success', "Selisih pengiriman #{$transfer->transfer_number} berhasil direkonsiliasi dan ditutup (COMPLETED).{$extra}");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', \App\Support\HumanError::translate($e, 'Rekonsiliasi selisih transfer belum berhasil'));
        }
    }
}

