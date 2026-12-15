<?php

namespace App\Domain\Sales\Services;

use App\Domain\Inventory\Models\Stock;
use App\Domain\Inventory\Services\StockLedgerService;
use App\Domain\Sales\Exceptions\InsufficientStockException;
use App\Domain\Sales\Models\DeliveryOrder;
use App\Domain\Sales\Models\DeliveryOrderItem;
use App\Domain\Sales\Models\SalesOrder;
use App\Domain\Security\Services\AuditLoggerService;
use App\Domain\Tenant\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CreateDeliveryOrderService
{
    public function __construct(
        protected StockLedgerService $stockLedgerService
    ) {}

    /**
     * Create Delivery Order from an approved Sales Order with strict FEFO, expiry, and stock validation.
     * Supports optional partial delivery quantities per SO item: [sales_order_item_id => qty_to_ship_base_uom].
     */
    public function execute(
        int $salesOrderId,
        ?string $driverName = null,
        ?string $vehiclePlateNumber = null,
        string $deliveryType = 'DIRECT_STORE',
        ?string $notes = null,
        ?int $userId = null,
        ?array $itemQuantities = null
    ): DeliveryOrder {
        return DB::transaction(function () use (
            $salesOrderId,
            $driverName,
            $vehiclePlateNumber,
            $deliveryType,
            $notes,
            $userId,
            $itemQuantities
        ) {
            $tenantId = TenantContext::getTenantId();

            /** @var SalesOrder $order */
            $order = SalesOrder::with(['items.product', 'customer', 'branch', 'warehouse'])
                ->where('id', $salesOrderId)
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($order->status, ['APPROVED', 'PROCESSING'])) {
                throw new InvalidArgumentException("Surat Jalan hanya dapat dibuat jika pesanan telah disetujui atau sedang diproses.");
            }

            // Normalize optional partial quantities map
            $hasCustomQuantities = is_array($itemQuantities) && count($itemQuantities) > 0;

            // Pre-validate that every requested item has sufficient non-expired physical stock
            $itemPlan = [];
            $today = Carbon::today()->toDateString();

            foreach ($order->items as $item) {
                $qtyRemaining = max(0, (int) $item->qty_in_base_uom - (int) $item->qty_delivered_base_uom);
                if ($qtyRemaining <= 0) {
                    continue;
                }

                $qtyToShip = $qtyRemaining;
                if ($hasCustomQuantities) {
                    if (!array_key_exists($item->id, $itemQuantities)) {
                        continue;
                    }
                    $requestedPartial = (int) $itemQuantities[$item->id];
                    if ($requestedPartial <= 0) {
                        continue;
                    }
                    if ($requestedPartial > $qtyRemaining) {
                        $label = $item->product?->name ?? "Barang #{$item->product_id}";
                        throw new InvalidArgumentException(
                            "Jumlah kirim parsial untuk {$label} ({$requestedPartial}) melebihi sisa pesanan yang belum terkirim ({$qtyRemaining})."
                        );
                    }
                    $qtyToShip = $requestedPartial;
                }

                $batches = Stock::where('warehouse_id', $order->warehouse_id)
                    ->where('product_id', $item->product_id)
                    ->where('qty_on_hand', '>', 0)
                    ->where('expiry_date', '>', $today)
                    ->orderBy('expiry_date', 'asc')
                    ->lockForUpdate()
                    ->get();

                $totalAvailable = (int) $batches->sum('qty_on_hand');
                if ($totalAvailable < $qtyToShip) {
                    throw new InsufficientStockException(
                        productSku: $item->product?->sku ?? "PRD-{$item->product_id}",
                        productName: $item->product?->name ?? "Barang #{$item->product_id}",
                        requestedQty: $qtyToShip,
                        availableQty: $totalAvailable
                    );
                }

                $itemPlan[] = [
                    'item' => $item,
                    'qty_needed' => $qtyToShip,
                    'batches' => $batches,
                ];
            }

            if (empty($itemPlan)) {
                throw new InvalidArgumentException("Seluruh barang pada pesanan ini sudah dikirimkan sebelumnya.");
            }

            $doNumber = $this->generateDoNumber($order->branch_id);

            $deliveryOrder = DeliveryOrder::create([
                'tenant_id' => $tenantId ?? $order->tenant_id,
                'branch_id' => $order->branch_id,
                'warehouse_id' => $order->warehouse_id,
                'sales_order_id' => $order->id,
                'do_number' => $doNumber,
                'delivery_date' => Carbon::now()->toDateString(),
                'delivery_type' => $deliveryType,
                'status' => 'DISPATCHED',
                'driver_name' => $driverName,
                'vehicle_plate_number' => $vehiclePlateNumber,
                'notes' => $notes ?? 'Pengiriman resmi untuk Pesanan ' . $order->so_number,
            ]);

            foreach ($itemPlan as $entry) {
                $item = $entry['item'];
                $qtyNeeded = $entry['qty_needed'];
                $batches = $entry['batches'];
                $remainingToShip = $qtyNeeded;

                // Use actual base-UOM COGS cost_price (not selling price per Karton/Dus)
                $baseUnitCost = (float) ($item->product?->cost_price ?? 0.0);

                foreach ($batches as $batch) {
                    if ($remainingToShip <= 0) {
                        break;
                    }

                    $shipFromBatch = min($remainingToShip, (int) $batch->qty_on_hand);
                    if ($shipFromBatch <= 0) {
                        continue;
                    }

                    // Release reserved qty corresponding to shipped qty
                    if ($batch->qty_reserved > 0) {
                        $batch->decrement('qty_reserved', min((int) $batch->qty_reserved, $shipFromBatch));
                    }

                    $expiryStr = $batch->expiry_date instanceof Carbon
                        ? $batch->expiry_date->toDateString()
                        : ($batch->expiry_date ? (string) $batch->expiry_date : null);

                    $this->stockLedgerService->recordEntry(
                        warehouseId: $order->warehouse_id,
                        productId: $item->product_id,
                        batchNumber: $batch->batch_number,
                        entryType: 'OUT',
                        referenceType: 'DELIVERY_ORDER',
                        referenceId: $deliveryOrder->id,
                        referenceNumber: $deliveryOrder->do_number,
                        qtyChange: -$shipFromBatch,
                        unitCost: $baseUnitCost,
                        notes: "Pengiriman Surat Jalan {$deliveryOrder->do_number} untuk Pesanan {$order->so_number}",
                        userId: $userId,
                        expiryDate: $expiryStr
                    );

                    DeliveryOrderItem::create([
                        'delivery_order_id' => $deliveryOrder->id,
                        'sales_order_item_id' => $item->id,
                        'product_id' => $item->product_id,
                        'batch_number' => $batch->batch_number,
                        'expiry_date' => $expiryStr,
                        'qty_shipped' => $shipFromBatch,
                        'qty_received' => 0,
                    ]);

                    $remainingToShip -= $shipFromBatch;
                }

                $item->increment('qty_delivered_base_uom', $qtyNeeded - $remainingToShip);
            }

            // Check if all SO items are fully delivered
            $order->load('items');
            $allDelivered = $order->items->every(
                fn ($soItem) => (int) $soItem->qty_delivered_base_uom >= (int) $soItem->qty_in_base_uom
            );

            $order->update([
                'status' => $allDelivered ? 'DELIVERED' : 'PROCESSING',
            ]);

            AuditLoggerService::log(
                action: 'DELIVERY_ORDER_CREATED',
                entityType: 'DeliveryOrder',
                entityId: (string) $deliveryOrder->id,
                newValues: [
                    'do_number' => $deliveryOrder->do_number,
                    'sales_order_id' => $order->id,
                    'status' => 'DISPATCHED',
                ]
            );

            return $deliveryOrder->fresh(['items.product', 'salesOrder.customer', 'branch', 'warehouse']);
        });
    }

    protected function generateDoNumber(int $branchId): string
    {
        $prefix = sprintf('DO-B%d-%s-', $branchId, date('Ym'));
        $latest = DeliveryOrder::withoutGlobalScopes()
            ->where('do_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('do_number');

        $nextSeq = 1;
        if ($latest) {
            $parts = explode('-', $latest);
            $nextSeq = ((int) end($parts)) + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            $exists = DeliveryOrder::withoutGlobalScopes()->where('do_number', $candidate)->exists();
            $nextSeq++;
        } while ($exists);

        return $candidate;
    }
}
