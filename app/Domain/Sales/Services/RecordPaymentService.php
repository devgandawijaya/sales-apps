<?php

namespace App\Domain\Sales\Services;

use App\Domain\Customer\Models\Customer;
use App\Domain\Sales\Models\Invoice;
use App\Domain\Sales\Models\Payment;
use App\Domain\Sales\Models\PaymentAllocation;
use App\Domain\Security\Services\AuditLoggerService;
use App\Domain\Tenant\TenantContext;
use App\Support\MoneyMath;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RecordPaymentService
{
    /**
     * Record a customer payment and allocate across outstanding invoices (FIFO or Manual per invoice).
     *
     * @param array<int, float>|null $manualAllocations Optional map of [invoice_id => amount] for manual allocation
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
        ?array $specificInvoiceIds = null,
        ?array $manualAllocations = null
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
            $specificInvoiceIds,
            $manualAllocations
        ) {
            $tenantId = TenantContext::getTenantId();

            /** @var Customer $customer */
            $customer = Customer::where('id', $customerId)->lockForUpdate()->firstOrFail();

            // Normalize manual allocations map [invoice_id => float amount] if provided
            $normalizedManual = [];
            if (!empty($manualAllocations)) {
                foreach ($manualAllocations as $key => $val) {
                    if (is_array($val) && isset($val['invoice_id'], $val['amount'])) {
                        $amt = MoneyMath::roundIdr((float) $val['amount']);
                        if ($amt > 0) {
                            $normalizedManual[(int) $val['invoice_id']] = $amt;
                        }
                    } elseif (is_numeric($key) && is_numeric($val) && (float) $val > 0) {
                        $normalizedManual[(int) $key] = MoneyMath::roundIdr((float) $val);
                    }
                }
            }

            // Query outstanding invoices
            $invQuery = Invoice::where('customer_id', $customerId)
                ->whereIn('status', ['UNPAID', 'PARTIAL', 'OVERDUE'])
                ->where('balance_due', '>', 0)
                ->orderBy('due_date', 'asc');

            if (!empty($normalizedManual)) {
                $invQuery->whereIn('id', array_keys($normalizedManual));
            } elseif (!empty($specificInvoiceIds)) {
                $invQuery->whereIn('id', $specificInvoiceIds);
            }

            $invoices = $invQuery->lockForUpdate()->get();
            $totalOutstanding = (float) $invoices->sum('balance_due');

            if ($invoices->isEmpty() || $totalOutstanding <= 0) {
                throw new InvalidArgumentException("Pelanggan ini tidak memiliki faktur tagihan yang belum lunas.");
            }

            if (!empty($normalizedManual)) {
                $manualSum = MoneyMath::roundIdr((float) array_sum($normalizedManual));
                if ($manualSum <= 0) {
                    throw new InvalidArgumentException("Total alokasi manual harus lebih besar dari nol.");
                }
                if ($manualSum > $amount + 0.01) {
                    throw new InvalidArgumentException("Total alokasi manual ke faktur (Rp " . number_format($manualSum, 0, ',', '.') . ") melebihi nominal pembayaran (Rp " . number_format($amount, 0, ',', '.') . ").");
                }
                foreach ($normalizedManual as $invId => $allocAmt) {
                    $targetInv = $invoices->firstWhere('id', $invId);
                    if (!$targetInv) {
                        throw new InvalidArgumentException("Faktur #{$invId} tidak ditemukan atau tidak valid untuk pelanggan ini.");
                    }
                    if ($allocAmt > (float) $targetInv->balance_due + 0.01) {
                        throw new InvalidArgumentException("Alokasi untuk faktur {$targetInv->invoice_number} melebihi sisa tagihan (Rp " . number_format($targetInv->balance_due, 0, ',', '.') . ").");
                    }
                }
            } elseif ($amount > $totalOutstanding + 0.01) {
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

            // Allocate across invoices (Manual exact mapping or automatic FIFO)
            foreach ($invoices as $inv) {
                if (!empty($normalizedManual)) {
                    $allocation = (float) ($normalizedManual[$inv->id] ?? 0.0);
                    if ($allocation <= 0) {
                        continue;
                    }
                    $balance = (float) $inv->balance_due;
                } else {
                    if ($remainingAmount <= 0) {
                        break;
                    }
                    $balance = (float) $inv->balance_due;
                    $allocation = min($remainingAmount, $balance);
                }

                PaymentAllocation::create([
                    'payment_id' => $payment->id,
                    'invoice_id' => $inv->id,
                    'allocated_amount' => $allocation,
                ]);

                // Only settle invoice balances immediately when funds are cleared (non-PENDING GIRO)
                if (!$isPendingGiro) {
                    $newPaid = MoneyMath::roundIdr((float) $inv->paid_amount + $allocation);
                    $newBalance = max(0.0, MoneyMath::roundIdr($balance - $allocation));
                    $inv->paid_amount = $newPaid;
                    $inv->balance_due = $newBalance;
                    $inv->status = $inv->resolveCanonicalStatus();
                    $inv->save();
                }

                $remainingAmount = MoneyMath::roundIdr($remainingAmount - $allocation);
                $totalAllocated = MoneyMath::roundIdr($totalAllocated + $allocation);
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
                $newPaid = MoneyMath::roundIdr((float) $inv->paid_amount + $applied);
                $newBalance = max(0.0, MoneyMath::roundIdr((float) $inv->balance_due - $applied));

                $inv->paid_amount = $newPaid;
                $inv->balance_due = $newBalance;
                $inv->status = $inv->resolveCanonicalStatus();
                $inv->save();

                $totalSettled = MoneyMath::roundIdr($totalSettled + $applied);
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

    /**
     * Mark a Giro payment as BOUNCED (ditolak bank / gagal cair).
     * - For PENDING Giro: releases pending allocation claim, recomputes invoice status (UNPAID/PARTIAL/OVERDUE),
     *   and keeps customer credit exposure accurate without double-counting.
     * - For CLEARED Giro (late bank reversal): reverses paid_amount, restores balance_due & customer credit exposure.
     */
    public function bounceGiro(int $paymentId, string $reason, ?int $userId = null): Payment
    {
        $reason = trim($reason);
        if (strlen($reason) < 5) {
            throw new InvalidArgumentException("Alasan penolakan giro wajib diisi minimal 5 karakter.");
        }

        return DB::transaction(function () use ($paymentId, $reason, $userId) {
            /** @var Payment $payment */
            $payment = Payment::with(['allocations', 'customer'])
                ->where('id', $paymentId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($payment->payment_method !== 'GIRO') {
                throw new InvalidArgumentException("Penolakan warkat hanya berlaku untuk metode pembayaran Bilyet Giro.");
            }

            if ($payment->giro_status === 'BOUNCED') {
                throw new InvalidArgumentException("Pembayaran giro {$payment->payment_number} sudah berstatus ditolak (gagal cair).");
            }

            $wasCleared = ($payment->giro_status === 'CLEARED');
            $totalReversed = 0.0;
            $affectedInvoices = [];

            foreach ($payment->allocations as $alloc) {
                $inv = Invoice::where('id', $alloc->invoice_id)->lockForUpdate()->first();
                if (!$inv || $inv->status === 'VOID') {
                    continue;
                }

                if ($wasCleared) {
                    $reverseAmount = min((float) $alloc->allocated_amount, (float) $inv->paid_amount);
                    $inv->paid_amount = max(0.0, MoneyMath::roundIdr((float) $inv->paid_amount - $reverseAmount));
                    $inv->balance_due = min((float) $inv->grand_total, MoneyMath::roundIdr((float) $inv->balance_due + $reverseAmount));
                    $totalReversed = MoneyMath::roundIdr($totalReversed + $reverseAmount);
                }

                // Re-evaluate canonical status (UNPAID / PARTIAL / OVERDUE based on due_date)
                $inv->status = $inv->resolveCanonicalStatus();
                $inv->save();
                $affectedInvoices[] = [
                    'invoice_id' => $inv->id,
                    'invoice_number' => $inv->invoice_number,
                    'status' => $inv->status,
                    'balance_due' => (float) $inv->balance_due,
                ];
            }

            // Reconcile customer credit exposure atomically (restore exposure if cleared funds were reversed,
            // or ensure credit_used is never below open unpaid balance)
            $customer = Customer::where('id', $payment->customer_id)->lockForUpdate()->first();
            if ($customer) {
                if ($wasCleared && $totalReversed > 0) {
                    $customer->increment('current_credit_used', $totalReversed);
                } else {
                    $openExposure = (float) Invoice::where('customer_id', $customer->id)
                        ->whereNotIn('status', ['PAID', 'VOID'])
                        ->sum('balance_due');
                    if ((float) $customer->current_credit_used < $openExposure) {
                        $customer->update(['current_credit_used' => MoneyMath::roundIdr($openExposure)]);
                    }
                }
            }

            $actorId = $userId ?? auth()->id();
            $payment->update([
                'giro_status' => 'BOUNCED',
                'giro_rejected_reason' => $reason,
                'giro_rejected_at' => Carbon::now(),
                'giro_rejected_by' => $actorId,
            ]);

            AuditLoggerService::log(
                action: 'PAYMENT_GIRO_BOUNCED',
                entityType: 'Payment',
                entityId: (string) $payment->id,
                newValues: [
                    'payment_number' => $payment->payment_number,
                    'giro_status' => 'BOUNCED',
                    'reason' => $reason,
                    'was_cleared' => $wasCleared,
                    'reversed_amount' => $totalReversed,
                    'affected_invoices' => $affectedInvoices,
                ],
                userId: $actorId
            );

            return $payment->fresh(['customer', 'branch', 'allocations.invoice', 'rejectedBy']);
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
