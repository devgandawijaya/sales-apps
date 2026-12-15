<?php

namespace App\Domain\Sales\Services;

use App\Domain\Customer\Models\Customer;
use App\Domain\Sales\Models\CreditNote;
use App\Domain\Sales\Models\Invoice;
use App\Domain\Security\Services\AuditLoggerService;
use App\Domain\System\Services\CodeGeneratorService;
use App\Domain\Tenant\TenantContext;
use App\Support\MoneyMath;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CreditNoteService
{
    public function __construct(
        protected CodeGeneratorService $codeGenerator
    ) {}

    /**
     * Issue a Credit Note (Potongan Piutang) from Sales Return, MT Rebate, or Manual Adjustment.
     */
    public function issue(
        int $branchId,
        int $customerId,
        string $sourceType,
        ?int $sourceId,
        float $amount,
        ?string $notes = null,
        ?int $userId = null,
        ?int $applyImmediatelyToInvoiceId = null
    ): CreditNote {
        $amount = MoneyMath::roundIdr($amount);
        if ($amount <= 0) {
            throw new InvalidArgumentException('Nominal Credit Note harus lebih besar dari nol.');
        }

        if (!in_array($sourceType, ['SALES_RETURN', 'MT_REBATE', 'MANUAL_ADJUSTMENT'], true)) {
            throw new InvalidArgumentException('Sumber Credit Note tidak valid.');
        }

        return DB::transaction(function () use (
            $branchId,
            $customerId,
            $sourceType,
            $sourceId,
            $amount,
            $notes,
            $userId,
            $applyImmediatelyToInvoiceId
        ) {
            $tenantId = TenantContext::getTenantId();
            $customer = Customer::where('id', $customerId)->firstOrFail();
            $cnNumber = $this->codeGenerator->generateCreditNoteNumber($branchId, $tenantId ?? $customer->tenant_id);
            $actorId = $userId ?? auth()->id() ?? 1;

            $cn = CreditNote::create([
                'tenant_id' => $tenantId ?? $customer->tenant_id,
                'branch_id' => $branchId,
                'customer_id' => $customer->id,
                'cn_number' => $cnNumber,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'amount' => $amount,
                'status' => 'ISSUED',
                'notes' => $notes,
                'created_by' => $actorId,
            ]);

            AuditLoggerService::log(
                action: 'CREDIT_NOTE_ISSUED',
                entityType: 'CreditNote',
                entityId: (string) $cn->id,
                newValues: [
                    'cn_number' => $cnNumber,
                    'customer_id' => $customer->id,
                    'source_type' => $sourceType,
                    'amount' => $amount,
                ],
                userId: $actorId
            );

            if ($applyImmediatelyToInvoiceId) {
                return $this->applyToInvoice($cn->id, $applyImmediatelyToInvoiceId, $actorId);
            }

            return $cn->fresh(['customer', 'branch', 'appliedInvoice']);
        });
    }

    /**
     * Atomically apply an ISSUED Credit Note against an open Customer Invoice,
     * reducing balance_due, recomputing canonical invoice status, and restoring customer credit exposure.
     */
    public function applyToInvoice(int $creditNoteId, int $invoiceId, ?int $userId = null): CreditNote
    {
        return DB::transaction(function () use ($creditNoteId, $invoiceId, $userId) {
            $cn = CreditNote::where('id', $creditNoteId)->lockForUpdate()->firstOrFail();
            if ($cn->status !== 'ISSUED') {
                throw new InvalidArgumentException("Credit Note {$cn->cn_number} sudah digunakan atau dibatalkan (Status: {$cn->status}).");
            }

            $invoice = Invoice::where('id', $invoiceId)
                ->where('customer_id', $cn->customer_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($invoice->status === 'VOID' || (float) $invoice->balance_due <= 0) {
                throw new InvalidArgumentException("Faktur {$invoice->invoice_number} sudah lunas atau dibatalkan dan tidak dapat dipotong Credit Note.");
            }

            $deduction = min((float) $invoice->balance_due, (float) $cn->amount);
            $invoice->paid_amount = MoneyMath::roundIdr((float) $invoice->paid_amount + $deduction);
            $invoice->balance_due = max(0.0, MoneyMath::roundIdr((float) $invoice->balance_due - $deduction));
            $invoice->status = $invoice->resolveCanonicalStatus();
            $invoice->save();

            $customer = Customer::where('id', $cn->customer_id)->lockForUpdate()->first();
            if ($customer && $deduction > 0) {
                $restore = min((float) $customer->current_credit_used, $deduction);
                if ($restore > 0) {
                    $customer->decrement('current_credit_used', $restore);
                }
            }

            $cn->update([
                'applied_invoice_id' => $invoice->id,
                'status' => 'APPLIED',
                'applied_at' => Carbon::now(),
            ]);

            AuditLoggerService::log(
                action: 'CREDIT_NOTE_APPLIED',
                entityType: 'CreditNote',
                entityId: (string) $cn->id,
                newValues: [
                    'cn_number' => $cn->cn_number,
                    'invoice_number' => $invoice->invoice_number,
                    'deducted_amount' => $deduction,
                    'invoice_status' => $invoice->status,
                ],
                userId: $userId ?? auth()->id()
            );

            return $cn->fresh(['customer', 'branch', 'appliedInvoice']);
        });
    }
}
