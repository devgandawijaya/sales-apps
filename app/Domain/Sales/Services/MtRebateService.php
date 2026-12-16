<?php

namespace App\Domain\Sales\Services;

use App\Domain\Customer\Models\Customer;
use App\Domain\Customer\Models\ModernTradeAgreement;
use App\Domain\Sales\Models\Invoice;
use App\Domain\Sales\Models\MtRebateRealization;
use App\Domain\Security\Services\AuditLoggerService;
use App\Domain\Tenant\TenantContext;
use App\Support\MoneyMath;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MtRebateService
{
    /**
     * Accrue monthly off-invoice rebates for all active Modern Trade Agreements with rebate rate > 0.
     * Idempotent per (agreement_id, period_month).
     */
    public function accrueForPeriod(string $periodMonth, int $userId): Collection
    {
        if (!preg_match('/^\d{4}-\d{2}$/', $periodMonth)) {
            throw new InvalidArgumentException('Format periode bulan tidak valid (gunakan YYYY-MM).');
        }

        $startDate = Carbon::createFromFormat('Y-m', $periodMonth)->startOfMonth()->toDateString();
        $endDate = Carbon::createFromFormat('Y-m', $periodMonth)->endOfMonth()->toDateString();
        $tenantId = TenantContext::getTenantId();

        $agreements = ModernTradeAgreement::with('customer')
            ->where('status', 'ACTIVE')
            ->where('off_invoice_rebate_rate', '>', 0)
            ->whereHas('customer', function ($q) use ($tenantId) {
                $q->where('channel', 'MT')->where('is_active', true);
                if ($tenantId) {
                    $q->where('tenant_id', $tenantId);
                }
            })
            ->get();

        $createdOrUpdated = collect();

        foreach ($agreements as $agreement) {
            $customer = $agreement->customer;
            if (!$customer) {
                continue;
            }

            // Compute eligible net sales basis from non-VOID invoices in period
            $basis = (float) Invoice::where('customer_id', $customer->id)
                ->whereNotIn('status', ['VOID', 'CANCELLED'])
                ->whereBetween('invoice_date', [$startDate, $endDate])
                ->sum('subtotal');

            $basis = MoneyMath::roundIdr($basis);
            if ($basis <= 0.0) {
                continue;
            }

            $rate = (float) $agreement->off_invoice_rebate_rate;
            $rebateAmount = MoneyMath::roundIdr($basis * ($rate / 100.0));
            if ($rebateAmount <= 0.0) {
                continue;
            }

            $existing = MtRebateRealization::where('agreement_id', $agreement->id)
                ->where('period_month', $periodMonth)
                ->first();

            if ($existing) {
                if ($existing->status === 'ACCRUED') {
                    $existing->update([
                        'basis_amount' => $basis,
                        'rebate_rate' => $rate,
                        'rebate_amount' => $rebateAmount,
                    ]);
                }
                $createdOrUpdated->push($existing->fresh());
                continue;
            }

            $rebateNumber = app(\App\Domain\System\Services\CodeGeneratorService::class)
                ->generateRebateNumber($periodMonth, $customer->id, $tenantId ?? $customer->tenant_id);
            $rebate = MtRebateRealization::create([
                'tenant_id' => $tenantId ?? $customer->tenant_id,
                'branch_id' => $customer->branch_id,
                'customer_id' => $customer->id,
                'agreement_id' => $agreement->id,
                'rebate_number' => $rebateNumber,
                'period_month' => $periodMonth,
                'basis_amount' => $basis,
                'rebate_rate' => $rate,
                'rebate_amount' => $rebateAmount,
                'status' => 'ACCRUED',
                'notes' => "Akrual Off-Invoice Rebate {$rate}% kontrak {$agreement->contract_number} periode {$periodMonth}",
                'created_by' => $userId,
            ]);

            AuditLoggerService::log(
                action: 'MT_REBATE_ACCRUED',
                entityType: 'MtRebateRealization',
                entityId: (string) $rebate->id,
                newValues: [
                    'rebate_number' => $rebate->rebate_number,
                    'customer_id' => $customer->id,
                    'period_month' => $periodMonth,
                    'rebate_amount' => $rebateAmount,
                ],
                userId: $userId
            );

            $createdOrUpdated->push($rebate);
        }

        return $createdOrUpdated;
    }

    /**
     * Settle an accrued MT off-invoice rebate (optionally applying it as Credit Note to an open invoice).
     */
    public function settleRebate(int $rebateId, int $userId, ?int $applyToInvoiceId = null, ?string $notes = null): MtRebateRealization
    {
        return DB::transaction(function () use ($rebateId, $userId, $applyToInvoiceId, $notes) {
            /** @var MtRebateRealization $rebate */
            $rebate = MtRebateRealization::where('id', $rebateId)->lockForUpdate()->firstOrFail();

            if ($rebate->status !== 'ACCRUED') {
                throw new InvalidArgumentException("Rebate {$rebate->rebate_number} tidak dalam status ACCRUED sehingga tidak dapat direalisasikan.");
            }

            $appliedCredit = 0.0;
            $invoiceIdUsed = null;

            if ($applyToInvoiceId !== null) {
                $invoice = Invoice::where('id', $applyToInvoiceId)
                    ->where('customer_id', $rebate->customer_id)
                    ->lockForUpdate()
                    ->first();

                if (!$invoice || in_array($invoice->status, ['PAID', 'VOID'], true) || (float) $invoice->balance_due <= 0.0) {
                    throw new InvalidArgumentException('Faktur tujuan pemotongan rebate tidak valid atau sudah lunas/dibatalkan.');
                }

                $appliedCredit = min((float) $invoice->balance_due, (float) $rebate->rebate_amount);
                $invoice->balance_due = max(0.0, MoneyMath::roundIdr((float) $invoice->balance_due - $appliedCredit));
                $invoice->status = $invoice->resolveCanonicalStatus();
                $invoice->save();
                $invoiceIdUsed = $invoice->id;

                $customer = Customer::where('id', $rebate->customer_id)->lockForUpdate()->first();
                if ($customer && $appliedCredit > 0) {
                    $dec = min((float) $customer->current_credit_used, $appliedCredit);
                    if ($dec > 0) {
                        $customer->decrement('current_credit_used', $dec);
                    }
                }
            }

            $rebate->update([
                'status' => 'SETTLED',
                'applied_invoice_id' => $invoiceIdUsed,
                'settled_at' => Carbon::now(),
                'notes' => $notes ? trim($notes) : $rebate->notes,
            ]);

            AuditLoggerService::log(
                action: 'MT_REBATE_SETTLED',
                entityType: 'MtRebateRealization',
                entityId: (string) $rebate->id,
                newValues: [
                    'rebate_number' => $rebate->rebate_number,
                    'applied_invoice_id' => $invoiceIdUsed,
                    'applied_credit' => $appliedCredit,
                    'status' => 'SETTLED',
                ],
                userId: $userId
            );

            return $rebate->fresh(['customer', 'agreement', 'appliedInvoice']);
        });
    }
}
