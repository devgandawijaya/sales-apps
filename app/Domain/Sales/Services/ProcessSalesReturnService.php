<?php

namespace App\Domain\Sales\Services;

use App\Domain\Customer\Models\Customer;
use App\Domain\Inventory\Services\StockLedgerService;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Product\Models\ProductUnit;
use App\Domain\Sales\Models\Invoice;
use App\Domain\Sales\Models\SalesReturn;
use App\Domain\Sales\Models\SalesReturnItem;
use App\Domain\Security\Services\AuditLoggerService;
use App\Domain\Tenant\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ProcessSalesReturnService
{
    public function __construct(
        protected StockLedgerService $stockLedgerService
    ) {}

    /**
     * Create a Sales Return request.
     *
     * @param array $items Array of [product_id, product_unit_id, batch_number, qty, unit_price, reason]
     */
    public function createReturn(
        int $branchId,
        int $customerId,
        int $warehouseId,
        string $returnType,
        array $items,
        ?int $invoiceId = null,
        ?string $notes = null,
        ?int $userId = null
    ): SalesReturn {
        if (!in_array($returnType, ['GOOD_STOCK', 'BAD_STOCK_EXPIRED', 'BAD_STOCK_DAMAGED'])) {
            throw new InvalidArgumentException("Kondisi barang retur tidak valid (Pilihan: Barang Baik, Kedaluwarsa, atau Rusak).");
        }

        if (empty($items)) {
            throw new InvalidArgumentException("Daftar barang yang diretur tidak boleh kosong.");
        }

        return DB::transaction(function () use (
            $branchId,
            $customerId,
            $warehouseId,
            $returnType,
            $items,
            $invoiceId,
            $notes
        ) {
            $tenantId = TenantContext::getTenantId();

            // Validate customer & optional invoice ownership
            $customer = Customer::where('id', $customerId)->firstOrFail();

            if ($invoiceId !== null) {
                $invoice = Invoice::where('id', $invoiceId)
                    ->where('customer_id', $customer->id)
                    ->first();
                if (!$invoice) {
                    throw new InvalidArgumentException("Faktur yang dipilih tidak sesuai dengan data pelanggan.");
                }
            }

            // Validate product & unit linkage for every return item
            foreach ($items as $item) {
                $unitExists = ProductUnit::where('id', $item['product_unit_id'])
                    ->where('product_id', $item['product_id'])
                    ->exists();
                if (!$unitExists) {
                    throw new InvalidArgumentException("Satuan barang yang dipilih tidak sesuai dengan produk terkait.");
                }
            }

            $returnNumber = $this->generateReturnNumber($branchId);

            $totalAmount = 0.0;
            foreach ($items as $item) {
                $subtotal = (float) $item['qty'] * (float) $item['unit_price'];
                $totalAmount += $subtotal;
            }

            $salesReturn = SalesReturn::create([
                'tenant_id' => $tenantId ?? $customer->tenant_id,
                'branch_id' => $branchId,
                'customer_id' => $customerId,
                'warehouse_id' => $warehouseId,
                'invoice_id' => $invoiceId,
                'return_number' => $returnNumber,
                'return_date' => Carbon::now()->toDateString(),
                'return_type' => $returnType,
                'total_amount' => $totalAmount,
                'status' => 'PENDING',
                'notes' => $notes,
            ]);

            foreach ($items as $item) {
                $subtotal = (float) $item['qty'] * (float) $item['unit_price'];
                SalesReturnItem::create([
                    'sales_return_id' => $salesReturn->id,
                    'product_id' => $item['product_id'],
                    'product_unit_id' => $item['product_unit_id'],
                    'batch_number' => $item['batch_number'],
                    'qty' => $item['qty'],
                    'unit_price' => $item['unit_price'],
                    'subtotal' => $subtotal,
                    'reason' => $item['reason'] ?? null,
                ]);
            }

            AuditLoggerService::log(
                action: 'SALES_RETURN_CREATED',
                entityType: 'SalesReturn',
                entityId: (string) $salesReturn->id,
                newValues: [
                    'return_number' => $salesReturn->return_number,
                    'return_type' => $returnType,
                    'total_amount' => $totalAmount,
                ]
            );

            return $salesReturn->fresh(['customer', 'branch', 'warehouse', 'items.product']);
        });
    }

    /**
     * Approve and post Sales Return into inventory (in Base UOM), linked invoice balance, and credit exposure.
     */
    public function approveReturn(int $returnId, int $approverId): SalesReturn
    {
        return DB::transaction(function () use ($returnId, $approverId) {
            /** @var SalesReturn $salesReturn */
            $salesReturn = SalesReturn::with(['items.product', 'items.productUnit', 'customer'])
                ->where('id', $returnId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($salesReturn->status !== 'PENDING') {
                throw new InvalidArgumentException("Hanya pengajuan retur yang sedang menunggu persetujuan yang dapat disetujui.");
            }

            // Route BAD_STOCK returns to BAD_STOCK quarantine warehouse if available
            $targetWarehouseId = $salesReturn->warehouse_id;
            $isBadStock = $salesReturn->return_type !== 'GOOD_STOCK';
            if ($isBadStock) {
                $currentWh = Warehouse::find($targetWarehouseId);
                if ($currentWh && $currentWh->type !== 'BAD_STOCK') {
                    $quarantineWh = Warehouse::where('branch_id', $salesReturn->branch_id)
                        ->where('type', 'BAD_STOCK')
                        ->where('is_active', true)
                        ->first();
                    if ($quarantineWh) {
                        $targetWarehouseId = $quarantineWh->id;
                    }
                }
            }

            $entryType = $isBadStock ? 'RETURN_BAD_STOCK' : 'RETURN_GOOD_STOCK';
            $expiryForBadStock = $salesReturn->return_type === 'BAD_STOCK_EXPIRED'
                ? Carbon::yesterday()->toDateString()
                : null;

            foreach ($salesReturn->items as $item) {
                // Convert returned UOM quantity accurately to Base UOM
                $conversionFactor = max(1, (int) ($item->productUnit?->conversion_factor ?? 1));
                $qtyInBaseUom = (int) $item->qty * $conversionFactor;
                $baseUnitCost = (float) ($item->product?->cost_price ?? 0.0);

                $this->stockLedgerService->recordEntry(
                    warehouseId: $targetWarehouseId,
                    productId: $item->product_id,
                    batchNumber: $item->batch_number,
                    entryType: $entryType,
                    referenceType: 'SALES_RETURN',
                    referenceId: $salesReturn->id,
                    referenceNumber: $salesReturn->return_number,
                    qtyChange: $qtyInBaseUom,
                    unitCost: $baseUnitCost,
                    notes: "Retur barang ({$salesReturn->return_type}) No. {$salesReturn->return_number}",
                    userId: $approverId,
                    expiryDate: $expiryForBadStock
                );
            }

            // Update linked Invoice balance_due if an invoice is referenced & issue formal Credit Note record
            $cnAppliedInvoiceId = null;
            if ($salesReturn->invoice_id) {
                $invoice = Invoice::where('id', $salesReturn->invoice_id)->lockForUpdate()->first();
                if ($invoice && (float) $invoice->balance_due > 0) {
                    $creditNoteAmount = min((float) $invoice->balance_due, (float) $salesReturn->total_amount);
                    $newBalance = max(0, round((float) $invoice->balance_due - $creditNoteAmount, 2));
                    $invoice->update([
                        'balance_due' => $newBalance,
                        'status' => $newBalance <= 0 ? 'PAID' : ($invoice->paid_amount > 0 ? 'PARTIAL' : $invoice->status),
                    ]);
                    $cnAppliedInvoiceId = $invoice->id;
                }
            }

            // Record formal Credit Note document linked to this Sales Return
            if (\Illuminate\Support\Facades\Schema::hasTable('credit_notes') && (float) $salesReturn->total_amount > 0) {
                $codeGen = app(\App\Domain\System\Services\CodeGeneratorService::class);
                \App\Domain\Sales\Models\CreditNote::create([
                    'tenant_id' => $salesReturn->tenant_id,
                    'branch_id' => $salesReturn->branch_id,
                    'customer_id' => $salesReturn->customer_id,
                    'cn_number' => $codeGen->generateCreditNoteNumber($salesReturn->branch_id, $salesReturn->tenant_id),
                    'source_type' => 'SALES_RETURN',
                    'source_id' => $salesReturn->id,
                    'applied_invoice_id' => $cnAppliedInvoiceId,
                    'amount' => (float) $salesReturn->total_amount,
                    'status' => $cnAppliedInvoiceId ? 'APPLIED' : 'ISSUED',
                    'notes' => "Otomatis dari Retur Penjualan {$salesReturn->return_number}",
                    'created_by' => $approverId,
                    'applied_at' => $cnAppliedInvoiceId ? Carbon::now() : null,
                ]);
            }

            // Restore customer's credit limit with row lock
            $customer = Customer::where('id', $salesReturn->customer_id)->lockForUpdate()->first();
            if ($customer && (float) $customer->current_credit_used > 0) {
                $deductAmount = min((float) $customer->current_credit_used, (float) $salesReturn->total_amount);
                $customer->decrement('current_credit_used', $deductAmount);
            }

            $salesReturn->update([
                'warehouse_id' => $targetWarehouseId,
                'status' => 'APPROVED',
                'approved_by' => $approverId,
            ]);

            AuditLoggerService::log(
                action: 'SALES_RETURN_APPROVED',
                entityType: 'SalesReturn',
                entityId: (string) $salesReturn->id,
                newValues: [
                    'status' => 'APPROVED',
                    'approved_by' => $approverId,
                    'warehouse_id' => $targetWarehouseId,
                ]
            );

            return $salesReturn->fresh(['customer', 'branch', 'warehouse', 'items.product', 'approver']);
        });
    }

    /**
     * Reject a PENDING Sales Return with mandatory reason and immutable audit log.
     */
    public function rejectReturn(int $returnId, int $approverId, string $reason): SalesReturn
    {
        $reason = trim($reason);
        if (strlen($reason) < 5) {
            throw new InvalidArgumentException('Alasan penolakan retur wajib diisi minimal 5 karakter.');
        }

        return DB::transaction(function () use ($returnId, $approverId, $reason) {
            /** @var SalesReturn $salesReturn */
            $salesReturn = SalesReturn::where('id', $returnId)->lockForUpdate()->firstOrFail();

            if ($salesReturn->status !== 'PENDING') {
                throw new InvalidArgumentException("Hanya pengajuan retur berstatus menunggu persetujuan yang dapat ditolak (Status: {$salesReturn->status}).");
            }

            $salesReturn->update([
                'status' => 'REJECTED',
                'approved_by' => $approverId,
                'rejection_reason' => $reason,
                'rejected_at' => Carbon::now(),
            ]);

            AuditLoggerService::log(
                action: 'SALES_RETURN_REJECTED',
                entityType: 'SalesReturn',
                entityId: (string) $salesReturn->id,
                newValues: [
                    'return_number' => $salesReturn->return_number,
                    'status' => 'REJECTED',
                    'rejection_reason' => $reason,
                ],
                userId: $approverId
            );

            return $salesReturn->fresh(['customer', 'branch', 'warehouse', 'approver']);
        });
    }

    protected function generateReturnNumber(int $branchId): string
    {
        $prefix = sprintf('SR-B%d-%s-', $branchId, date('Ym'));
        $latest = SalesReturn::withoutGlobalScopes()
            ->where('return_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('return_number');

        $nextSeq = 1;
        if ($latest) {
            $parts = explode('-', $latest);
            $nextSeq = ((int) end($parts)) + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            $exists = SalesReturn::withoutGlobalScopes()->where('return_number', $candidate)->exists();
            $nextSeq++;
        } while ($exists);

        return $candidate;
    }
}
