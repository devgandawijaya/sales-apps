<?php

namespace App\Support;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Centralized Internal Error Code Registry & HTTP Status Mapper.
 * Ensures consistent machine-readable error codes for APIs, structured logs, and UI guardrails.
 */
class ErrorCode
{
    // Module 1: Finance & Accounts Receivable
    public const FIN_OVERPAYMENT = 'FIN_001_OVERPAYMENT';
    public const FIN_INVOICE_NOT_FOUND = 'FIN_002_INVOICE_NOT_FOUND';
    public const FIN_INVOICE_VOID_BLOCKED = 'FIN_003_INVOICE_VOID_BLOCKED';
    public const FIN_GIRO_NOT_PENDING = 'FIN_004_GIRO_NOT_PENDING';
    public const FIN_DO_NOT_ELIGIBLE = 'FIN_005_DO_NOT_ELIGIBLE';
    public const FIN_NO_OUTSTANDING_INVOICE = 'FIN_006_NO_OUTSTANDING_INVOICE';
    public const FIN_GIRO_ALREADY_BOUNCED = 'FIN_007_GIRO_ALREADY_BOUNCED';

    // Module 2: Security, Company, RBAC & Audit
    public const SEC_UNAUTHENTICATED = 'SEC_401_UNAUTHENTICATED';
    public const SEC_FORBIDDEN = 'SEC_403_FORBIDDEN';
    public const SEC_ROLE_LOCKED = 'SEC_403_SYSTEM_ROLE_LOCKED';
    public const SEC_PRIVILEGE_ESCALATION = 'SEC_403_PRIVILEGE_ESCALATION';
    public const SEC_DUPLICATE_EMAIL = 'SEC_409_DUPLICATE_EMAIL';
    public const SEC_SELF_DEACTIVATE = 'SEC_422_SELF_DEACTIVATE_BLOCKED';
    public const SEC_AUDIT_IMMUTABLE = 'SEC_422_AUDIT_LOG_IMMUTABLE';
    public const SEC_QUOTA_EXCEEDED = 'SEC_422_TENANT_QUOTA_EXCEEDED';

    // Module 3: Public & Landing Page
    public const PUB_SLIDE_NOT_FOUND = 'PUB_404_SLIDE_NOT_FOUND';
    public const PUB_INVALID_IMAGE_URL = 'PUB_422_INVALID_IMAGE_URL';
    public const PUB_CACHE_FALLBACK = 'PUB_503_CACHE_DEGRADED';

    // Generic Platform Codes
    public const SYS_VALIDATION_FAILED = 'SYS_422_VALIDATION_ERROR';
    public const SYS_NOT_FOUND = 'SYS_404_NOT_FOUND';
    public const SYS_METHOD_NOT_ALLOWED = 'SYS_405_METHOD_NOT_ALLOWED';
    public const SYS_CSRF_EXPIRED = 'SYS_419_SESSION_EXPIRED';
    public const SYS_RATE_LIMITED = 'SYS_429_TOO_MANY_REQUESTS';
    public const SYS_DB_CONFLICT = 'SYS_409_DATA_CONFLICT';
    public const SYS_INTERNAL_ERROR = 'SYS_500_INTERNAL_ERROR';

    /**
     * Resolve internal error code & HTTP status from any Throwable.
     *
     * @return array{http_status: int, error_code: string}
     */
    public static function resolve(Throwable $e): array
    {
        if ($e instanceof ValidationException) {
            return ['http_status' => 422, 'error_code' => self::SYS_VALIDATION_FAILED];
        }

        if ($e instanceof AuthenticationException) {
            return ['http_status' => 401, 'error_code' => self::SEC_UNAUTHENTICATED];
        }

        if ($e instanceof NotFoundHttpException || $e instanceof ModelNotFoundException) {
            $prev = $e instanceof NotFoundHttpException ? $e->getPrevious() : $e;
            if ($prev instanceof ModelNotFoundException) {
                $model = class_basename($prev->getModel());
                if ($model === 'Invoice') {
                    return ['http_status' => 404, 'error_code' => self::FIN_INVOICE_NOT_FOUND];
                }
                if ($model === 'LandingSlide') {
                    return ['http_status' => 404, 'error_code' => self::PUB_SLIDE_NOT_FOUND];
                }
            }
            return ['http_status' => 404, 'error_code' => self::SYS_NOT_FOUND];
        }

        if ($e instanceof MethodNotAllowedHttpException) {
            return ['http_status' => 405, 'error_code' => self::SYS_METHOD_NOT_ALLOWED];
        }

        if ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();
            return match ($status) {
                403 => ['http_status' => 403, 'error_code' => self::SEC_FORBIDDEN],
                419 => ['http_status' => 419, 'error_code' => self::SYS_CSRF_EXPIRED],
                429 => ['http_status' => 429, 'error_code' => self::SYS_RATE_LIMITED],
                default => ['http_status' => $status, 'error_code' => "SYS_{$status}_HTTP_ERROR"],
            };
        }

        if ($e instanceof QueryException) {
            $msg = strtolower($e->getMessage());
            if (str_contains($msg, '23505') || str_contains($msg, 'unique') || str_contains($msg, 'duplicate')) {
                return ['http_status' => 409, 'error_code' => self::SYS_DB_CONFLICT];
            }
            return ['http_status' => 500, 'error_code' => self::SYS_INTERNAL_ERROR];
        }

        $msg = strtolower($e->getMessage());
        if (str_contains($msg, 'melebihi total sisa tagihan')) {
            return ['http_status' => 422, 'error_code' => self::FIN_OVERPAYMENT];
        }
        if (str_contains($msg, 'giro berstatus menunggu kliring')) {
            return ['http_status' => 422, 'error_code' => self::FIN_GIRO_NOT_PENDING];
        }
        if (str_contains($msg, 'sudah berstatus ditolak') || str_contains($msg, 'gagal cair')) {
            return ['http_status' => 422, 'error_code' => self::FIN_GIRO_ALREADY_BOUNCED];
        }
        if (str_contains($msg, 'tidak dapat dibatalkan') || str_contains($msg, 'void')) {
            return ['http_status' => 422, 'error_code' => self::FIN_INVOICE_VOID_BLOCKED];
        }
        if (str_contains($msg, 'audit log bersifat permanen')) {
            return ['http_status' => 422, 'error_code' => self::SEC_AUDIT_IMMUTABLE];
        }

        return ['http_status' => 500, 'error_code' => self::SYS_INTERNAL_ERROR];
    }
}
