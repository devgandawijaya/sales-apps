<?php

namespace App\Domain\Customer\Services;

use App\Domain\Customer\Models\Customer;
use App\Domain\Customer\Models\CustomerCreditLog;
use App\Domain\Security\Services\AuditLoggerService;
use App\Domain\Tenant\TenantContext;
use App\Support\MoneyMath;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CreditLimitService
{
    /**
     * Log a permanent customer credit_limit change for full financial auditability.
     */
    public function recordLimitChange(
        Customer $customer,
        float $previousLimit,
        float $newLimit,
        string $reason = 'Pembaruan data plafon kredit pelanggan',
        ?int $actorId = null
    ): CustomerCreditLog {
        $actorId = $actorId ?? auth()->id() ?? 1;

        $log = CustomerCreditLog::create([
            'tenant_id' => TenantContext::getTenantId() ?? $customer->tenant_id,
            'customer_id' => $customer->id,
            'change_type' => 'LIMIT_CHANGE',
            'previous_limit' => MoneyMath::roundIdr($previousLimit),
            'new_limit' => MoneyMath::roundIdr($newLimit),
            'override_amount' => 0.00,
            'status' => 'APPROVED',
            'reason' => trim($reason),
            'requested_by' => $actorId,
            'approved_by' => $actorId,
            'approved_at' => Carbon::now(),
        ]);

        AuditLoggerService::log(
            action: 'CUSTOMER_CREDIT_LIMIT_CHANGED',
            entityType: 'Customer',
            entityId: (string) $customer->id,
            oldValues: ['credit_limit' => $previousLimit],
            newValues: ['credit_limit' => $newLimit, 'reason' => $reason],
            userId: $actorId
        );

        return $log;
    }

    /**
     * Request a Temporary Credit Override (kenaikan plafon kredit sementara) requiring manager approval.
     */
    public function requestTemporaryOverride(
        int $customerId,
        float $overrideAmount,
        string $expiresAt,
        string $reason,
        ?int $userId = null
    ): CustomerCreditLog {
        $overrideAmount = MoneyMath::roundIdr($overrideAmount);
        if ($overrideAmount <= 0) {
            throw new InvalidArgumentException('Nominal kenaikan plafon sementara harus lebih besar dari nol.');
        }

        $reason = trim($reason);
        if (strlen($reason) < 5) {
            throw new InvalidArgumentException('Alasan pengajuan kenaikan plafon sementara wajib diisi minimal 5 karakter.');
        }

        $customer = Customer::findOrFail($customerId);
        $actorId = $userId ?? auth()->id() ?? 1;

        $log = CustomerCreditLog::create([
            'tenant_id' => TenantContext::getTenantId() ?? $customer->tenant_id,
            'customer_id' => $customer->id,
            'change_type' => 'TEMPORARY_OVERRIDE',
            'previous_limit' => (float) $customer->credit_limit,
            'new_limit' => MoneyMath::roundIdr((float) $customer->credit_limit + $overrideAmount),
            'override_amount' => $overrideAmount,
            'override_expires_at' => $expiresAt,
            'status' => 'PENDING',
            'reason' => $reason,
            'requested_by' => $actorId,
        ]);

        AuditLoggerService::log(
            action: 'CREDIT_OVERRIDE_REQUESTED',
            entityType: 'CustomerCreditLog',
            entityId: (string) $log->id,
            newValues: [
                'customer_id' => $customer->id,
                'override_amount' => $overrideAmount,
                'expires_at' => $expiresAt,
                'reason' => $reason,
            ],
            userId: $actorId
        );

        return $log;
    }

    /**
     * Approve a pending Temporary Credit Override.
     */
    public function approveTemporaryOverride(int $logId, int $approverId): CustomerCreditLog
    {
        return DB::transaction(function () use ($logId, $approverId) {
            $log = CustomerCreditLog::where('id', $logId)->lockForUpdate()->firstOrFail();

            if ($log->change_type !== 'TEMPORARY_OVERRIDE' || $log->status !== 'PENDING') {
                throw new InvalidArgumentException('Hanya pengajuan kenaikan plafon sementara berstatus PENDING yang dapat disetujui.');
            }

            $log->update([
                'status' => 'APPROVED',
                'approved_by' => $approverId,
                'approved_at' => Carbon::now(),
            ]);

            AuditLoggerService::log(
                action: 'CREDIT_OVERRIDE_APPROVED',
                entityType: 'CustomerCreditLog',
                entityId: (string) $log->id,
                newValues: [
                    'customer_id' => $log->customer_id,
                    'override_amount' => $log->override_amount,
                    'override_expires_at' => $log->override_expires_at?->toDateString(),
                    'approved_by' => $approverId,
                ],
                userId: $approverId
            );

            return $log->fresh(['customer', 'approver']);
        });
    }

    /**
     * Reject a pending Temporary Credit Override.
     */
    public function rejectTemporaryOverride(int $logId, int $approverId, string $reason): CustomerCreditLog
    {
        $log = CustomerCreditLog::findOrFail($logId);
        if ($log->status !== 'PENDING') {
            throw new InvalidArgumentException('Pengajuan override ini sudah diproses.');
        }

        $log->update([
            'status' => 'REJECTED',
            'reason' => trim($log->reason . ' | Ditolak: ' . $reason),
            'approved_by' => $approverId,
            'approved_at' => Carbon::now(),
        ]);

        return $log;
    }
}
