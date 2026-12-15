<?php

namespace App\Domain\Sales\Services;

use App\Domain\Customer\Models\Customer;
use App\Domain\Sales\Models\Invoice;
use App\Domain\Sales\Models\Payment;
use App\Domain\Sales\Models\PaymentAllocation;
use App\Domain\Security\Services\AuditLoggerService;
use App\Domain\Tenant\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RecordPaymentService
{
    /**
     * Record a customer payment and allocate across outstanding invoices.
     */
    public function execute(
        int $branchId,
        int $customerId,
        float $amount,
        string $paymentMethod = 'BANK_TRANSFER',
        ?string $bankName = null,
        ?string $referenceNoGiro = null,
        ?string $giroDueDate = null,
        ?string $notes = null,
        ?int $userId = null,
        ?array $specificInvoiceIds = null
    ): Payment {
        if ($amount <= 0) {
            throw new InvalidArgumentException("Nominal pembayaran harus lebih besar dari nol.");
        }

        return DB::transaction(function () use (
            $branchId,
            $customerId,
            $amount,
            $paymentMethod,
            $bankName,
            $referenceNoGiro,
            $giroDueDate,
            $notes,
            $userId,
            $specificInvoiceIds
        ) {
            $tenantId = TenantContext::getTenantId();

            /** @var Customer $customer */
            $customer = Customer::where('id', $customerId)->lockForUpdate()->firstOrFail();

            // Query outstanding invoices
            $invQuery = Invoice::where('customer_id', $customerId)
                ->whereIn('status', ['UNPAID', 'PARTIAL', 'OVERDUE'])
                ->where('balance_due', '>', 0)
                ->orderBy('due_date', 'asc');

            if (!empty($specificInvoiceIds)) {
                $invQuery->whereIn('id', $specificInvoiceIds);
            }

            $invoices = $invQuery->lockForUpdate()->get();
            $totalOutstanding = (float) $invoices->sum('balance_due');

            if ($invoices->isEmpty() || $totalOutstanding <= 0) {
                throw new InvalidArgumentException("Pelanggan ini tidak memiliki faktur tagihan yang belum lunas.");
            }

            if ($amount > $totalOutstanding + 0.01) {
                $formattedOutstanding = number_format($totalOutstanding, 0, ',', '.');
                throw new InvalidArgumentException("Nominal pembayaran melebihi total sisa tagihan pelanggan (Maksimal Rp {$formattedOutstanding}).");
            }

            $paymentNumber = $this->generatePaymentNumber($branchId);
            $isPendingGiro = ($paymentMethod === 'GIRO');

            $payment = Payment::create([
                'tenant_id' => $tenantId ?? $customer->tenant_id,
                'branch_id' => $branchId,
                'customer_id' => $customerId,
                'payment_number' => $paymentNumber,
                'payment_date' => Carbon::now()->toDateString(),
                'payment_method' => $paymentMethod,
                'amount' => $amount,
                'bank_name' => $bankName,
                'reference_no_giro' => $referenceNoGiro,
                'giro_due_date' => $giroDueDate,
                'giro_status' => $isPendingGiro ? 'PENDING' : 'CLEARED',
                'notes' => $notes,
                'created_by' => $userId ?? auth()->id() ?? 1,
            ]);

            $remainingAmount = $amount;
            $totalAllocated = 0.0;

            // Allocate across invoices FIFO
            foreach ($invoices as $inv) {
                if ($remainingAmount <= 0) {
                    break;
                }

                $balance = (float) $inv->balance_due;
                $allocation = min($remainingAmount, $balance);

                PaymentAllocation::create([
                    'payment_id' => $payment->id,
                    'invoice_id' => $inv->id,
                    'allocated_amount' => $allocation,
                ]);

                // Only settle invoice balances immediately when funds are cleared (non-PENDING GIRO)
                if (!$isPendingGiro) {
                    $newPaid = (float) $inv->paid_amount + $allocation;
                    $newBalance = max(0, round($balance - $allocation, 2));
                    $newStatus = ($newBalance <= 0) ? 'PAID' : 'PARTIAL';

                    $inv->update([
                        'paid_amount' => $newPaid,
                        'balance_due' => $newBalance,
                        'status' => $newStatus,
                    ]);
                }

                $remainingAmount = round($remainingAmount - $allocation, 2);
                $totalAllocated += $allocation;
            }

            // Restore customer's credit limit only once payment is cleared and customer uses credit
            $usesCredit = strtoupper((string) $customer->payment_type) !== 'CASH' || (int) $customer->term_of_payment > 0;
            if (!$isPendingGiro && $usesCredit && $totalAllocated > 0) {
                $currentCredit = (float) $customer->current_credit_used;
                $decrementAmount = min($currentCredit, $totalAllocated);
                if ($decrementAmount > 0) {
                    $customer->decrement('current_credit_used', $decrementAmount);
                }
            }

            AuditLoggerService::log(
                action: 'PAYMENT_RECORDED',
                entityType: 'Payment',
                entityId: (string) $payment->id,
                newValues: [
                    'payment_number' => $payment->payment_number,
                    'amount' => $payment->amount,
                    'customer_id' => $payment->customer_id,
                    'allocated_amount' => $totalAllocated,
                    'giro_status' => $payment->giro_status,
                ]
            );

            return $payment->fresh(['customer', 'branch', 'allocations.invoice']);
        });
    }

    /**
     * Clear a PENDING Giro payment, settling allocated invoices and restoring customer credit.
     */
    public function clearGiro(int $paymentId): Payment
    {
        return DB::transaction(function () use ($paymentId) {
            /** @var Payment $payment */
            $payment = Payment::with(['allocations.invoice', 'customer'])
                ->where('id', $paymentId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($payment->payment_method !== 'GIRO' || $payment->giro_status !== 'PENDING') {
                throw new InvalidArgumentException("Hanya pembayaran giro berstatus menunggu kliring yang dapat dicairkan.");
            }

            $totalSettled = 0.0;
            foreach ($payment->allocations as $alloc) {
                $inv = Invoice::where('id', $alloc->invoice_id)->lockForUpdate()->first();
                if (!$inv) {
                    continue;
                }

                $applied = min((float) $alloc->allocated_amount, (float) $inv->balance_due);
                $newPaid = (float) $inv->paid_amount + $applied;
                $newBalance = max(0, round((float) $inv->balance_due - $applied, 2));

                $inv->update([
                    'paid_amount' => $newPaid,
                    'balance_due' => $newBalance,
                    'status' => $newBalance <= 0 ? 'PAID' : 'PARTIAL',
                ]);

                $totalSettled += $applied;
            }

            $customer = Customer::where('id', $payment->customer_id)->lockForUpdate()->first();
            if ($customer && $totalSettled > 0) {
                $decrementAmount = min((float) $customer->current_credit_used, $totalSettled);
                if ($decrementAmount > 0) {
                    $customer->decrement('current_credit_used', $decrementAmount);
                }
            }

            $payment->update(['giro_status' => 'CLEARED']);

            AuditLoggerService::log(
                action: 'PAYMENT_GIRO_CLEARED',
                entityType: 'Payment',
                entityId: (string) $payment->id,
                newValues: ['giro_status' => 'CLEARED', 'settled_amount' => $totalSettled]
            );

            return $payment->fresh(['customer', 'branch', 'allocations.invoice']);
        });
    }

    protected function generatePaymentNumber(int $branchId): string
    {
        $prefix = sprintf('PAY-B%d-%s-', $branchId, date('Ym'));
        $latest = Payment::withoutGlobalScopes()
            ->where('payment_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('payment_number');

        $nextSeq = 1;
        if ($latest) {
            $parts = explode('-', $latest);
            $nextSeq = ((int) end($parts)) + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            $exists = Payment::withoutGlobalScopes()->where('payment_number', $candidate)->exists();
            $nextSeq++;
        } while ($exists);

        return $candidate;
    }
}
