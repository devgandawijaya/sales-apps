<?php

namespace App\Domain\Inventory\Services;

use App\Domain\Inventory\Models\InboundGrn;
use App\Domain\Inventory\Models\InboundGrnItem;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductUnit;
use App\Domain\Security\Services\AuditLoggerService;
use App\Domain\System\Services\CodeGeneratorService;
use App\Domain\Tenant\TenantContext;
use App\Support\MoneyMath;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InboundGrnService
{
    public function __construct(
        protected StockLedgerService $stockLedgerService,
        protected CodeGeneratorService $codeGenerator
    ) {}

    /**
     * Create and atomically post an Inbound Goods Receipt Note (GRN) from supplier/principal.
     * Auto-generates GRN number and standardized Batch/Lot numbers and posts IN entries to StockLedgerService.
     *
     * @param array<int, array{product_id:int, product_unit_id?:int|null, qty_received:int, batch_number?:string|null, expiry_date:string, unit_cost?:float|null, zone_code?:string|null}> $items
     */
    public function receiveGoods(
        int $warehouseId,
        string $supplierName,
        ?string $supplierPoNumber,
        ?string $supplierDoNumber,
        string $receivedDate,
        array $items,
        ?string $notes = null,
        ?int $userId = null
    ): InboundGrn {
        if (empty($items)) {
            throw new InvalidArgumentException('Daftar barang penerimaan (GRN) tidak boleh kosong.');
        }

        return DB::transaction(function () use (
            $warehouseId,
            $supplierName,
            $supplierPoNumber,
            $supplierDoNumber,
            $receivedDate,
            $items,
            $notes,
            $userId
        ) {
            $tenantId = TenantContext::getTenantId();
            $warehouse = Warehouse::where('id', $warehouseId)->lockForUpdate()->firstOrFail();

            $grnNumber = $this->codeGenerator->generateGrnNumber($warehouse->branch_id, $tenantId ?? $warehouse->tenant_id);
            $actorId = $userId ?? auth()->id() ?? 1;

            $grn = InboundGrn::create([
                'tenant_id' => $tenantId ?? $warehouse->tenant_id,
                'branch_id' => $warehouse->branch_id,
                'warehouse_id' => $warehouse->id,
                'grn_number' => $grnNumber,
                'supplier_name' => trim($supplierName),
                'supplier_po_number' => $supplierPoNumber ? strtoupper(trim($supplierPoNumber)) : null,
                'supplier_do_number' => $supplierDoNumber ? strtoupper(trim($supplierDoNumber)) : null,
                'received_date' => $receivedDate,
                'status' => 'POSTED',
                'total_cost' => 0.00,
                'notes' => $notes,
                'received_by' => $actorId,
            ]);

            $totalCost = 0.0;

            foreach ($items as $itemData) {
                $product = Product::findOrFail((int) $itemData['product_id']);
                $unit = !empty($itemData['product_unit_id'])
                    ? ProductUnit::where('id', (int) $itemData['product_unit_id'])->where('product_id', $product->id)->firstOrFail()
                    : ProductUnit::where('product_id', $product->id)->where('is_base_unit', true)->first();

                $conversion = max(1, (int) ($unit?->conversion_factor ?? 1));
                $qtyReceived = (int) ($itemData['qty_received'] ?? 0);
                if ($qtyReceived <= 0) {
                    throw new InvalidArgumentException("Jumlah diterima untuk {$product->name} harus lebih dari 0.");
                }

                $qtyBase = MoneyMath::toBaseUom($qtyReceived, $conversion);
                $unitCost = isset($itemData['unit_cost']) && $itemData['unit_cost'] !== ''
                    ? MoneyMath::roundIdr((float) $itemData['unit_cost'])
                    : (float) $product->cost_price;

                $batchNumber = !empty($itemData['batch_number'])
                    ? strtoupper(trim((string) $itemData['batch_number']))
                    : $this->codeGenerator->generateBatchNumber($warehouse->id, $product->id, $receivedDate, $tenantId ?? $warehouse->tenant_id);

                $expiryDate = (string) $itemData['expiry_date'];
                $zoneCode = !empty($itemData['zone_code']) ? strtoupper(trim((string) $itemData['zone_code'])) : null;

                InboundGrnItem::create([
                    'inbound_grn_id' => $grn->id,
                    'product_id' => $product->id,
                    'product_unit_id' => $unit?->id,
                    'qty_received' => $qtyReceived,
                    'qty_base' => $qtyBase,
                    'batch_number' => $batchNumber,
                    'expiry_date' => $expiryDate,
                    'unit_cost' => $unitCost,
                    'zone_code' => $zoneCode,
                ]);

                $this->stockLedgerService->recordEntry(
                    warehouseId: $warehouse->id,
                    productId: $product->id,
                    batchNumber: $batchNumber,
                    entryType: 'IN',
                    referenceType: 'INBOUND_GRN',
                    referenceId: $grn->id,
                    referenceNumber: $grnNumber,
                    qtyChange: $qtyBase,
                    unitCost: $unitCost,
                    notes: "Penerimaan Supplier {$grn->supplier_name}" . ($grn->supplier_po_number ? " (PO: {$grn->supplier_po_number})" : ''),
                    userId: $actorId,
                    expiryDate: $expiryDate
                );

                $totalCost = MoneyMath::roundIdr($totalCost + ($qtyBase * $unitCost));
            }

            $grn->update(['total_cost' => $totalCost]);

            AuditLoggerService::log(
                action: 'INBOUND_GRN_POSTED',
                entityType: 'InboundGrn',
                entityId: (string) $grn->id,
                newValues: [
                    'grn_number' => $grnNumber,
                    'warehouse_id' => $warehouse->id,
                    'supplier_name' => $grn->supplier_name,
                    'total_cost' => $totalCost,
                ],
                userId: $actorId
            );

            return $grn->fresh(['warehouse', 'branch', 'receiver', 'items.product', 'items.productUnit']);
        });
    }
}
