<?php

namespace App\Domain\Inventory\Services;

use App\Domain\Inventory\Models\Stock;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Security\Services\AuditLoggerService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StockQuarantineService
{
    public function __construct(
        protected StockLedgerService $stockLedgerService
    ) {}

    /**
     * Atomically relocate an expired or damaged batch from a sellable warehouse into a BAD_STOCK warehouse
     * via double-entry immutable ledger entries (QUARANTINE_OUT -> QUARANTINE_IN).
     *
     * @return array{reference_number: string, qty_moved: int, source_warehouse: string, target_warehouse: string}
     */
    public function quarantineBatch(
        int $stockId,
        int $targetBadStockWarehouseId,
        ?int $qtyToMove,
        string $reason,
        int $userId
    ): array {
        $reason = trim($reason);
        if (strlen($reason) < 3) {
            throw new InvalidArgumentException('Alasan pemindahan karantina wajib diisi.');
        }

        return DB::transaction(function () use ($stockId, $targetBadStockWarehouseId, $qtyToMove, $reason, $userId) {
            /** @var Stock $sourceStock */
            $sourceStock = Stock::with(['warehouse', 'product'])
                ->where('id', $stockId)
                ->lockForUpdate()
                ->firstOrFail();

            $sourceWh = $sourceStock->warehouse;
            if ($sourceWh && $sourceWh->type === 'BAD_STOCK') {
                throw new InvalidArgumentException("Batch {$sourceStock->batch_number} sudah berada di gudang karantina BAD_STOCK.");
            }

            /** @var Warehouse $targetWh */
            $targetWh = Warehouse::where('id', $targetBadStockWarehouseId)
                ->where('is_active', true)
                ->firstOrFail();

            if ($targetWh->type !== 'BAD_STOCK') {
                throw new InvalidArgumentException("Gudang tujuan karantina harus bertipe BAD_STOCK (bukan {$targetWh->type}).");
            }

            if ($sourceStock->warehouse_id === $targetWh->id) {
                throw new InvalidArgumentException('Gudang asal dan gudang karantina tujuan tidak boleh sama.');
            }

            $available = max(0, (int) $sourceStock->qty_on_hand - (int) $sourceStock->qty_reserved);
            if ($available <= 0) {
                throw new InvalidArgumentException("Batch {$sourceStock->batch_number} tidak memiliki stok bebas untuk dikarantina (semua sedang terikat pesanan atau kosong).");
            }

            $moveQty = ($qtyToMove !== null && $qtyToMove > 0) ? $qtyToMove : $available;
            if ($moveQty > $available) {
                throw new InvalidArgumentException("Jumlah karantina ({$moveQty}) melebihi stok bebas tersedia ({$available}).");
            }

            $refNumber = app(\App\Domain\System\Services\CodeGeneratorService::class)
                ->generateQuarantineRef($tenantId ?? $sourceStock->tenant_id);
            $unitCost = (float) ($sourceStock->product?->cost_price ?? 0.0);
            $expiryDate = $sourceStock->expiry_date?->toDateString();

            // 1. Deduct from sellable warehouse
            $this->stockLedgerService->recordEntry(
                warehouseId: $sourceStock->warehouse_id,
                productId: $sourceStock->product_id,
                batchNumber: $sourceStock->batch_number,
                entryType: 'QUARANTINE_OUT',
                referenceType: 'EXPIRY_QUARANTINE',
                referenceId: $sourceStock->id,
                referenceNumber: $refNumber,
                qtyChange: -$moveQty,
                unitCost: $unitCost,
                notes: "Karantina ke {$targetWh->name}: {$reason}",
                userId: $userId,
                expiryDate: $expiryDate
            );

            // 2. Credit into BAD_STOCK warehouse preserving exact batch & expiry date
            $this->stockLedgerService->recordEntry(
                warehouseId: $targetWh->id,
                productId: $sourceStock->product_id,
                batchNumber: $sourceStock->batch_number,
                entryType: 'QUARANTINE_IN',
                referenceType: 'EXPIRY_QUARANTINE',
                referenceId: $sourceStock->id,
                referenceNumber: $refNumber,
                qtyChange: $moveQty,
                unitCost: $unitCost,
                notes: "Masuk karantina dari " . ($sourceWh?->name ?? "WH#{$sourceStock->warehouse_id}") . ": {$reason}",
                userId: $userId,
                expiryDate: $expiryDate
            );

            AuditLoggerService::log(
                action: 'STOCK_QUARANTINED',
                entityType: 'Stock',
                entityId: (string) $sourceStock->id,
                newValues: [
                    'reference_number' => $refNumber,
                    'product_id' => $sourceStock->product_id,
                    'batch_number' => $sourceStock->batch_number,
                    'qty_moved' => $moveQty,
                    'from_warehouse_id' => $sourceStock->warehouse_id,
                    'to_warehouse_id' => $targetWh->id,
                    'reason' => $reason,
                ],
                userId: $userId
            );

            return [
                'reference_number' => $refNumber,
                'qty_moved' => $moveQty,
                'source_warehouse' => $sourceWh?->name ?? "Gudang #{$sourceStock->warehouse_id}",
                'target_warehouse' => $targetWh->name,
            ];
        });
    }
}
