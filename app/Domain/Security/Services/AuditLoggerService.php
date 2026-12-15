<?php

namespace App\Domain\Security\Services;

use App\Domain\Security\Models\AuditLog;
use App\Domain\Tenant\TenantContext;
use Illuminate\Support\Facades\Log;
use Throwable;

class AuditLoggerService
{
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'mfa_secret',
        'remember_token',
        'token',
        'access_token',
        'refresh_token',
        'secret',
        'api_key',
        'authorization',
    ];

    /**
     * Record an immutable, PII-scrubbed audit log entry without breaking core workflows on secondary I/O failures.
     */
    public static function log(
        string $action,
        string $entityType,
        ?string $entityId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $tenantId = null,
        ?int $userId = null
    ): ?AuditLog {
        try {
            return AuditLog::create([
                'tenant_id' => $tenantId ?? TenantContext::getTenantId(),
                'user_id' => $userId ?? auth()->id(),
                'action' => strtoupper(trim($action)),
                'entity_type' => trim($entityType),
                'entity_id' => $entityId,
                'old_values' => self::sanitizePayload($oldValues),
                'new_values' => self::sanitizePayload($newValues),
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent() ? substr((string) request()->userAgent(), 0, 255) : null,
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::warning('AuditLoggerService::log failed to persist entry', [
                'action' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Recursively redact sensitive credentials/tokens so secrets can never leak into audit_logs.
     */
    public static function sanitizePayload(?array $payload): ?array
    {
        if ($payload === null) {
            return null;
        }

        $clean = [];
        foreach ($payload as $key => $value) {
            $lowerKey = strtolower((string) $key);
            $isSensitive = false;
            foreach (self::SENSITIVE_KEYS as $blocked) {
                if ($lowerKey === $blocked || str_contains($lowerKey, 'password') || str_contains($lowerKey, 'secret') || str_contains($lowerKey, 'token')) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive) {
                $clean[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $clean[$key] = self::sanitizePayload($value);
            } else {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }
}
