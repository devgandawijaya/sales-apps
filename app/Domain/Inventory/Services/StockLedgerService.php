<?php

namespace App\Domain\Inventory\Services;

use App\Domain\Inventory\Models\Stock;
use App\Domain\Inventory\Models\StockLedgerEntry;
use App\Domain\Inventory\Models\StockMutation;
use App\Domain\Product\Models\Product;
use App\Domain\Tenant\TenantContext;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StockLedgerService
{
    /**
     * Record a verified stock transaction in the immutable double-entry ledger.
     * Updates physical stock on hand atomically with pessimistic locking.
     *
     * @throws InvalidArgumentException
     */
    public function recordEntry(
        int $warehouseId,
        int $productId,
        string $batchNumber,
        string $entryType,
        string $referenceType,
        ?int $referenceId,
        ?string $referenceNumber,
        int $qtyChange, // positive (in) or negative (out) in Base UOM
        float $unitCost = 0.0,
        ?string $notes = null,
        ?int $userId = null,
        ?string $expiryDate = null
    ): StockLedgerEntry {
        if ($qtyChange === 0) {
            throw new InvalidArgumentException("Jumlah perubahan stok tidak boleh nol (0).");
        }

        return DB::transaction(function () use (
            $warehouseId,
            $productId,
            $batchNumber,
            $entryType,
            $referenceType,
            $referenceId,
            $referenceNumber,
            $qtyChange,
            $unitCost,
            $notes,
            $userId,
            $expiryDate
        ) {
            $tenantId = TenantContext::getTenantId();

            // Enforce Wall-to-Wall Stock Opname freeze lock on warehouse (blocks non-opname mutations)
            $warehouse = \App\Domain\Organization\Models\Warehouse::withoutGlobalScopes()->find($warehouseId);
            if ($warehouse && $warehouse->is_frozen && $referenceType !== 'STOCK_OPNAME') {
                throw new InvalidArgumentException(
                    "Gudang {$warehouse->name} sedang dibekukan sementara (Wall-to-Wall Stock Opname berlangsung). Transaksi mutasi stok ditangguhkan hingga opname selesai."
                );
            }

            // Enforce explicit per-user warehouse access restriction if configured
            $actor = $userId ? User::withoutGlobalScopes()->find($userId) : auth()->user();
            if ($actor && !$actor->canAccessWarehouse($warehouseId)) {
                $whLabel = $warehouse ? $warehouse->name : "Gudang #{$warehouseId}";
                throw new InvalidArgumentException(
                    "Anda tidak memiliki hak akses transaksi untuk {$whLabel}."
                );
            }

            // Lock physical stock row
            $stock = Stock::where('warehouse_id', $warehouseId)
                ->where('product_id', $productId)
                ->where('batch_number', $batchNumber)
                ->lockForUpdate()
                ->first();

            $qtyBefore = $stock ? (int) $stock->qty_on_hand : 0;
            $qtyReserved = $stock ? (int) $stock->qty_reserved : 0;
            $qtyAfter = $qtyBefore + $qtyChange;

            if ($qtyAfter < 0) {
                $product = Product::find($productId);
                $label = $product ? $product->name : "barang ini";
                throw new InvalidArgumentException(
                    "Stok tidak mencukupi untuk {$label} (Lot {$batchNumber}). Tersedia: {$qtyBefore}, dibutuhkan: " . abs($qtyChange) . "."
                );
            }

            // Protect reserved stock from being stolen by non-DeliveryOrder outbound movements
            if ($qtyChange < 0 && $referenceType !== 'DELIVERY_ORDER' && $qtyAfter < $qtyReserved) {
                $availableUnreserved = max(0, $qtyBefore - $qtyReserved);
                $product = Product::find($productId);
                $label = $product ? $product->name : "barang ini";
                throw new InvalidArgumentException(
                    "Stok bebas untuk {$label} (Lot {$batchNumber}) tidak mencukupi karena sebagian sedang dipesan. Stok bebas: {$availableUnreserved}, dibutuhkan: " . abs($qtyChange) . "."
                );
            }

            // Update or create physical Stock record
            if ($stock) {
                $stock->qty_on_hand = $qtyAfter;
                if ($expiryDate && !$stock->expiry_date) {
                    $stock->expiry_date = $expiryDate;
                }
                $stock->save();
            } else {
                $stock = Stock::create([
                    'tenant_id' => $tenantId,
                    'warehouse_id' => $warehouseId,
                    'product_id' => $productId,
                    'batch_number' => $batchNumber,
                    'expiry_date' => $expiryDate ?? Carbon::now()->addYear()->toDateString(),
                    'qty_on_hand' => $qtyAfter,
                    'qty_reserved' => 0,
                ]);
            }

            $totalCost = round(abs($qtyChange) * $unitCost, 2);

            $ledgerEntry = StockLedgerEntry::create([
                'tenant_id' => $tenantId,
                'warehouse_id' => $warehouseId,
                'product_id' => $productId,
                'batch_number' => $batchNumber,
                'entry_type' => $entryType,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'reference_number' => $referenceNumber,
                'qty_change' => $qtyChange,
                'qty_before' => $qtyBefore,
                'qty_after' => $qtyAfter,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'notes' => $notes,
                'created_by' => $userId,
                'created_at' => Carbon::now(),
            ]);

            // Synchronize legacy StockMutation scoped strictly to current tenant's users
            $creatorId = $userId ?: User::value('id');
            if ($creatorId) {
                StockMutation::create([
                    'warehouse_id' => $warehouseId,
                    'product_id' => $productId,
                    'batch_number' => $batchNumber,
                    'transaction_type' => $entryType,
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId ?? 0,
                    'qty_in' => $qtyChange > 0 ? $qtyChange : 0,
                    'qty_out' => $qtyChange < 0 ? abs($qtyChange) : 0,
                    'balance_after' => $qtyAfter,
                    'notes' => $notes,
                    'created_by' => $creatorId,
                    'created_at' => Carbon::now(),
                ]);
            }

            return $ledgerEntry;
        });
    }
}
