<?php

namespace App\Domain\Inventory\Services;

use App\Domain\Inventory\Models\Stock;
use App\Domain\Inventory\Models\StockTransfer;
use App\Domain\Inventory\Models\StockTransferItem;
use App\Domain\Product\Models\Product;
use App\Domain\Security\Services\AuditLoggerService;
use App\Domain\Tenant\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InterBranchTransferService
{
    public function __construct(
        protected StockLedgerService $stockLedgerService
    ) {}

    /**
     * Create an inter-warehouse transfer request in DRAFT status.
     *
     * @param array $items Array of [product_id, product_unit_id, batch_number, expiry_date, qty_sent]
     */
    public function createTransfer(
        int $fromWarehouseId,
        int $toWarehouseId,
        array $items,
        int $userId,
        ?string $notes = null,
        ?int $transitWarehouseId = null
    ): StockTransfer {
        if ($fromWarehouseId === $toWarehouseId) {
            throw new InvalidArgumentException("Gudang asal dan gudang tujuan tidak boleh sama.");
        }

        if (empty($items)) {
            throw new InvalidArgumentException("Daftar barang yang dikirim tidak boleh kosong.");
        }

        return DB::transaction(function () use (
            $fromWarehouseId,
            $toWarehouseId,
            $items,
            $userId,
            $notes,
            $transitWarehouseId
        ) {
            $tenantId = TenantContext::getTenantId();
            $transferNumber = $this->generateTransferNumber($fromWarehouseId);

            $transfer = StockTransfer::create([
                'tenant_id' => $tenantId,
                'transfer_number' => $transferNumber,
                'from_warehouse_id' => $fromWarehouseId,
                'to_warehouse_id' => $toWarehouseId,
                'transit_warehouse_id' => $transitWarehouseId,
                'status' => 'DRAFT',
                'approval_level' => 1,
                'notes' => $notes,
                'created_by' => $userId,
            ]);

            foreach ($items as $itemData) {
                StockTransferItem::create([
                    'stock_transfer_id' => $transfer->id,
                    'product_id' => $itemData['product_id'],
                    'product_unit_id' => $itemData['product_unit_id'],
                    'batch_number' => $itemData['batch_number'],
                    'expiry_date' => $itemData['expiry_date'],
                    'qty_sent' => (int) $itemData['qty_sent'],
                    'qty_received' => 0,
                    'discrepancy_qty' => 0,
                    'condition_status' => 'GOOD',
                ]);
            }

            AuditLoggerService::log(
                action: 'STOCK_TRANSFER_CREATED',
                entityType: 'StockTransfer',
                entityId: (string) $transfer->id,
                newValues: ['transfer_number' => $transferNumber, 'status' => 'DRAFT']
            );

            return $transfer->load('items.product');
        });
    }

    /**
     * Submit transfer request for branch manager / warehouse manager approval.
     */
    public function submitTransfer(int $transferId): StockTransfer
    {
        $transfer = StockTransfer::findOrFail($transferId);

        if (!$transfer->isSubmittable()) {
            throw new InvalidArgumentException("Hanya draf pengiriman yang dapat diajukan untuk persetujuan.");
        }

        $transfer->update(['status' => 'SUBMITTED']);

        AuditLoggerService::log(
            action: 'STOCK_TRANSFER_SUBMITTED',
            entityType: 'StockTransfer',
            entityId: (string) $transfer->id,
            newValues: ['status' => 'SUBMITTED']
        );

        return $transfer;
    }

    /**
     * Approve transfer request.
     */
    public function approveTransfer(int $transferId, int $approverId): StockTransfer
    {
        $transfer = StockTransfer::findOrFail($transferId);

        if (!$transfer->isApprovable()) {
            throw new InvalidArgumentException("Pengiriman #{$transfer->transfer_number} belum siap untuk disetujui (Status: {$transfer->status}).");
        }

        $transfer->update([
            'status' => 'APPROVED',
            'approved_by' => $approverId,
            'approved_at' => Carbon::now(),
        ]);

        AuditLoggerService::log(
            action: 'STOCK_TRANSFER_APPROVED',
            entityType: 'StockTransfer',
            entityId: (string) $transfer->id,
            newValues: ['status' => 'APPROVED', 'approved_by' => $approverId]
        );

        return $transfer;
    }

    /**
     * Dispatch stock transfer:
     * - Deducts physical stock from source warehouse and writes immutable ledger entry.
     * - Sets status to IN_TRANSIT.
     * - DOES NOT increment destination warehouse stock yet!
     */
    public function dispatchTransfer(
        int $transferId,
        ?string $driverName = null,
        ?string $vehicleNumber = null
    ): StockTransfer {
        return DB::transaction(function () use ($transferId, $driverName, $vehicleNumber) {
            $transfer = StockTransfer::with(['items.product', 'items.productUnit'])
                ->where('id', $transferId)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$transfer->isDispatchable()) {
                throw new InvalidArgumentException("Pengiriman #{$transfer->transfer_number} harus disetujui terlebih dahulu sebelum diberangkatkan.");
            }

            foreach ($transfer->items as $item) {
                $product = $item->product ?? Product::find($item->product_id);
                $unitCost = $product ? (float) $product->cost_price : 0.0;
                $conversionFactor = max(1, (int) ($item->productUnit?->conversion_factor ?? 1));
                $qtySentBaseUom = abs((int) $item->qty_sent) * $conversionFactor;

                $this->stockLedgerService->recordEntry(
                    warehouseId: $transfer->from_warehouse_id,
                    productId: $item->product_id,
                    batchNumber: $item->batch_number,
                    entryType: 'TRANSFER_OUT',
                    referenceType: 'STOCK_TRANSFER',
                    referenceId: $transfer->id,
                    referenceNumber: $transfer->transfer_number,
                    qtyChange: -$qtySentBaseUom,
                    unitCost: $unitCost,
                    notes: "Pengiriman Transfer #{$transfer->transfer_number} menuju Gudang #{$transfer->to_warehouse_id}",
                    userId: $transfer->created_by,
                    expiryDate: $item->expiry_date?->toDateString()
                );
            }

            $transfer->update([
                'status' => 'IN_TRANSIT',
                'driver_name' => $driverName ?? $transfer->driver_name,
                'vehicle_number' => $vehicleNumber ?? $transfer->vehicle_number,
                'sent_date' => Carbon::now(),
                'dispatched_at' => Carbon::now(),
            ]);

            AuditLoggerService::log(
                action: 'STOCK_TRANSFER_DISPATCHED',
                entityType: 'StockTransfer',
                entityId: (string) $transfer->id,
                newValues: ['status' => 'IN_TRANSIT', 'dispatched_at' => Carbon::now()]
            );

            return $transfer;
        });
    }

    /**
     * Receive transfer at destination warehouse:
     * - Inspects received quantities and condition.
     * - Adds stock to destination warehouse and writes immutable ledger entry.
     * - Marks transfer as COMPLETED.
     */
    public function receiveTransfer(
        int $transferId,
        int $receiverId,
        array $receivedItems,
        ?string $receivedNotes = null
    ): StockTransfer {
        return DB::transaction(function () use ($transferId, $receiverId, $receivedItems, $receivedNotes) {
            $transfer = StockTransfer::with(['items.product', 'items.productUnit'])
                ->where('id', $transferId)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$transfer->isReceivable()) {
                throw new InvalidArgumentException("Pengiriman #{$transfer->transfer_number} belum berada dalam perjalanan pengiriman.");
            }

            $hasDiscrepancy = false;

            // Map received items by item id
            $receivedMap = [];
            foreach ($receivedItems as $itemInput) {
                $itemId = $itemInput['item_id'] ?? null;
                if ($itemId) {
                    $receivedMap[$itemId] = $itemInput;
                }
            }

            foreach ($transfer->items as $transferItem) {
                $input = $receivedMap[$transferItem->id] ?? null;
                $qtyReceived = $input ? (int) $input['qty_received'] : (int) $transferItem->qty_sent;
                $condition = $input['condition_status'] ?? 'GOOD';

                if ($qtyReceived < 0 || $qtyReceived > (int) $transferItem->qty_sent) {
                    throw new InvalidArgumentException(
                        "Jumlah diterima tidak valid (tidak boleh kurang dari 0 atau melebihi jumlah dikirim sebanyak {$transferItem->qty_sent})."
                    );
                }

                $discrepancy = $qtyReceived - (int) $transferItem->qty_sent;

                if ($discrepancy !== 0 || $condition === 'DAMAGED') {
                    $hasDiscrepancy = true;
                }

                $transferItem->update([
                    'qty_received' => $qtyReceived,
                    'discrepancy_qty' => $discrepancy,
                    'condition_status' => $condition,
                ]);

                // Increment sellable stock in destination warehouse ONLY for GOOD received goods (converted to Base UOM)
                if ($qtyReceived > 0 && $condition === 'GOOD') {
                    $product = $transferItem->product ?? Product::find($transferItem->product_id);
                    $unitCost = $product ? (float) $product->cost_price : 0.0;
                    $conversionFactor = max(1, (int) ($transferItem->productUnit?->conversion_factor ?? 1));
                    $qtyReceivedBaseUom = $qtyReceived * $conversionFactor;

                    $this->stockLedgerService->recordEntry(
                        warehouseId: $transfer->to_warehouse_id,
                        productId: $transferItem->product_id,
                        batchNumber: $transferItem->batch_number,
                        entryType: 'TRANSFER_IN',
                        referenceType: 'STOCK_TRANSFER',
                        referenceId: $transfer->id,
                        referenceNumber: $transfer->transfer_number,
                        qtyChange: $qtyReceivedBaseUom,
                        unitCost: $unitCost,
                        notes: "Penerimaan Transfer #{$transfer->transfer_number} dari Gudang #{$transfer->from_warehouse_id}",
                        userId: $receiverId,
                        expiryDate: $transferItem->expiry_date?->toDateString()
                    );
                }
            }

            $status = $hasDiscrepancy ? 'RECEIVED_PARTIAL' : 'COMPLETED';

            $transfer->update([
                'status' => $status,
                'received_by' => $receiverId,
                'received_date' => Carbon::now(),
                'received_notes' => $receivedNotes,
            ]);

            AuditLoggerService::log(
                action: 'STOCK_TRANSFER_RECEIVED',
                entityType: 'StockTransfer',
                entityId: (string) $transfer->id,
                newValues: ['status' => $status, 'received_by' => $receiverId]
            );

            return $transfer;
        });
    }

    /**
     * Resolve a RECEIVED_PARTIAL transfer so documents never hang indefinitely:
     * - WRITE_OFF_CLOSED: Document variance/damage formally and close transfer as COMPLETED without altering immutable ledger.
     * - FOLLOW_UP_TRANSFER: Create a linked DRAFT replacement transfer for the exact missing/damaged quantities, then close original.
     */
    public function reconcilePartialTransfer(
        int $transferId,
        int $userId,
        string $action,
        string $notes
    ): StockTransfer {
        if (!in_array($action, ['WRITE_OFF_CLOSED', 'FOLLOW_UP_TRANSFER'], true)) {
            throw new InvalidArgumentException('Metode penyelesaian selisih transfer tidak valid.');
        }

        $notes = trim($notes);
        if (strlen($notes) < 5) {
            throw new InvalidArgumentException('Berita acara / keterangan penyelesaian selisih minimal 5 karakter.');
        }

        return DB::transaction(function () use ($transferId, $userId, $action, $notes) {
            /** @var StockTransfer $transfer */
            $transfer = StockTransfer::with(['items.product', 'items.productUnit'])
                ->where('id', $transferId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($transfer->status !== 'RECEIVED_PARTIAL') {
                throw new InvalidArgumentException("Hanya pengiriman berstatus RECEIVED_PARTIAL yang dapat direkonsiliasi (Status saat ini: {$transfer->status}).");
            }

            $followUpId = null;

            if ($action === 'FOLLOW_UP_TRANSFER') {
                $shortageItems = [];
                foreach ($transfer->items as $item) {
                    $goodReceived = ($item->condition_status === 'GOOD') ? (int) $item->qty_received : 0;
                    $shortageQty = max(0, (int) $item->qty_sent - $goodReceived);
                    if ($shortageQty <= 0) {
                        continue;
                    }

                    $conversionFactor = max(1, (int) ($item->productUnit?->conversion_factor ?? 1));
                    $neededBase = $shortageQty * $conversionFactor;

                    $sourceStock = Stock::where('warehouse_id', $transfer->from_warehouse_id)
                        ->where('product_id', $item->product_id)
                        ->where('batch_number', $item->batch_number)
                        ->lockForUpdate()
                        ->first();

                    $availableBase = $sourceStock
                        ? max(0, (int) $sourceStock->qty_on_hand - (int) $sourceStock->qty_reserved)
                        : 0;

                    if ($availableBase < $neededBase) {
                        $prodName = $item->product?->name ?? "Produk #{$item->product_id}";
                        throw new InvalidArgumentException(
                            "Stok bebas gudang asal tidak mencukupi untuk membuat transfer susulan {$prodName} batch {$item->batch_number} (Tersedia: {$availableBase}, Dibutuhkan: {$neededBase}). Gunakan opsi Tutup Final Berita Acara."
                        );
                    }

                    $shortageItems[] = [
                        'product_id' => $item->product_id,
                        'product_unit_id' => $item->product_unit_id,
                        'batch_number' => $item->batch_number,
                        'expiry_date' => $item->expiry_date?->toDateString() ?? Carbon::now()->addMonths(6)->toDateString(),
                        'qty_sent' => $shortageQty,
                    ];
                }

                if (empty($shortageItems)) {
                    throw new InvalidArgumentException('Tidak ditemukan item berselisih untuk dibuatkan transfer susulan.');
                }

                $followUp = $this->createTransfer(
                    fromWarehouseId: $transfer->from_warehouse_id,
                    toWarehouseId: $transfer->to_warehouse_id,
                    items: $shortageItems,
                    userId: $userId,
                    notes: "Transfer susulan atas selisih #{$transfer->transfer_number}: {$notes}",
                    transitWarehouseId: $transfer->transit_warehouse_id
                );
                $followUpId = $followUp->id;
            }

            $transfer->update([
                'status' => 'COMPLETED',
                'reconciliation_action' => $action,
                'reconciliation_notes' => $notes,
                'reconciled_by' => $userId,
                'reconciled_at' => Carbon::now(),
                'follow_up_transfer_id' => $followUpId,
            ]);

            AuditLoggerService::log(
                action: $action === 'FOLLOW_UP_TRANSFER' ? 'STOCK_TRANSFER_RECONCILED_FOLLOW_UP' : 'STOCK_TRANSFER_RECONCILED_CLOSED',
                entityType: 'StockTransfer',
                entityId: (string) $transfer->id,
                newValues: [
                    'transfer_number' => $transfer->transfer_number,
                    'reconciliation_action' => $action,
                    'reconciliation_notes' => $notes,
                    'follow_up_transfer_id' => $followUpId,
                    'status' => 'COMPLETED',
                ],
                userId: $userId
            );

            return $transfer->fresh(['fromWarehouse', 'toWarehouse', 'items.product', 'reconciler', 'followUpTransfer']);
        });
    }

    /**
     * Cancel an APPROVED / PICKING transfer before it is dispatched (no physical stock moved yet).
     */
    public function cancelTransfer(int $transferId, int $userId, string $reason): StockTransfer
    {
        $reason = trim($reason);
        if (strlen($reason) < 5) {
            throw new InvalidArgumentException('Alasan pembatalan pengiriman wajib diisi minimal 5 karakter.');
        }

        return DB::transaction(function () use ($transferId, $userId, $reason) {
            $transfer = StockTransfer::where('id', $transferId)->lockForUpdate()->firstOrFail();

            if (!$transfer->isCancellable()) {
                throw new InvalidArgumentException(
                    "Pengiriman #{$transfer->transfer_number} hanya dapat dibatalkan saat berstatus Disetujui (APPROVED) sebelum diberangkatkan (Status saat ini: {$transfer->status})."
                );
            }

            $transfer->update([
                'status' => 'CANCELLED',
                'cancelled_by' => $userId,
                'cancelled_at' => Carbon::now(),
                'cancellation_reason' => $reason,
            ]);

            AuditLoggerService::log(
                action: 'STOCK_TRANSFER_CANCELLED',
                entityType: 'StockTransfer',
                entityId: (string) $transfer->id,
                newValues: [
                    'transfer_number' => $transfer->transfer_number,
                    'status' => 'CANCELLED',
                    'cancellation_reason' => $reason,
                ],
                userId: $userId
            );

            return $transfer->fresh(['fromWarehouse', 'toWarehouse', 'canceller']);
        });
    }

    /**
     * Reject transfer request with mandatory reason.
     */
    public function rejectTransfer(int $transferId, int $approverId, string $reason): StockTransfer
    {
        $transfer = StockTransfer::findOrFail($transferId);

        if (!in_array($transfer->status, ['DRAFT', 'SUBMITTED', 'PENDING_APPROVAL'])) {
            throw new InvalidArgumentException("Pengiriman yang sudah diberangkatkan atau selesai tidak dapat ditolak.");
        }

        $transfer->update([
            'status' => 'REJECTED',
            'rejection_reason' => $reason,
            'approved_by' => $approverId,
            'approved_at' => Carbon::now(),
        ]);

        AuditLoggerService::log(
            action: 'STOCK_TRANSFER_REJECTED',
            entityType: 'StockTransfer',
            entityId: (string) $transfer->id,
            newValues: ['status' => 'REJECTED', 'reason' => $reason]
        );

        return $transfer;
    }

    protected function generateTransferNumber(int $fromWarehouseId): string
    {
        return app(\App\Domain\System\Services\CodeGeneratorService::class)
            ->generateTransferNumber($fromWarehouseId, TenantContext::getTenantId() ?? auth()->user()?->tenant_id);
    }
}

