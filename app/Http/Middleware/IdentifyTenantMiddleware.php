<?php

namespace App\Http\Middleware;

use App\Domain\Tenant\Models\Tenant;
use App\Domain\Tenant\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class IdentifyTenantMiddleware
{
    /**
     * Handle an incoming request and identify the tenant context securely.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $isExemptRoute = $request->is('logout', 'login', 'login/*', 'register-tenant', 'superadmin', 'superadmin/*');
        $isAuthenticated = auth()->check();
        $isSuperAdmin = $isAuthenticated && auth()->user()->isSuperAdmin();

        // Defense-in-depth: strip any client-submitted tenant_id spoof attempt for non-SuperAdmin users
        if ($isAuthenticated && !$isSuperAdmin) {
            $request->request->remove('tenant_id');
            $request->query->remove('tenant_id');
        }

        $tenant = $this->resolveTenant($request);

        // Authenticated non-SuperAdmin users MUST have a valid bound tenant; never fall through to another tenant
        if ($isAuthenticated && !$isSuperAdmin && !$isExemptRoute && !$tenant) {
            $msg = 'Akun Anda tidak terhubung ke perusahaan (tenant) yang valid. Silakan hubungi administrator.';
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                ], 403);
            }
            abort(403, $msg);
        }

        if ($tenant) {
            // Check if tenant is suspended or expired (skip blocking on auth/superadmin routes so users can log out or admins can reactivate)
            if (!$isExemptRoute && !$isSuperAdmin) {
                if ($tenant->isSuspended()) {
                    $msg = 'Layanan perusahaan Anda sedang ditangguhkan sementara. Silakan hubungi tim layanan pelanggan kami.';
                    if ($request->is('api/*') || $request->expectsJson()) {
                        return response()->json([
                            'success' => false,
                            'message' => $msg,
                        ], 403);
                    }
                    abort(403, $msg);
                }

                if ($tenant->isExpired()) {
                    $msg = 'Masa berlaku langganan atau uji coba perusahaan Anda telah berakhir. Silakan perpanjang paket untuk melanjutkan.';
                    if ($request->is('api/*') || $request->expectsJson()) {
                        return response()->json([
                            'success' => false,
                            'message' => $msg,
                        ], 402);
                    }
                    abort(403, $msg);
                }
            }

            TenantContext::setTenant($tenant);
        }

        return $next($request);
    }

    /**
     * Resolve tenant safely without allowing cross-tenant header or parameter hijacking.
     */
    protected function resolveTenant(Request $request): ?Tenant
    {
        // 1. Authenticated regular users are STRICTLY pinned to their own tenant (prevents X-Tenant-ID / subdomain hijacking)
        if (auth()->check()) {
            $user = auth()->user();
            if (!$user->isSuperAdmin()) {
                return $user->tenant_id ? $user->tenant : null;
            }
        }

        // 2. Header lookup (allowed strictly for SuperAdmin inspection or pre-auth public API) — UUID-safe for PostgreSQL
        $headerIdentifier = $request->header('X-Tenant-Domain') ?? $request->header('X-Tenant-ID');
        if ($headerIdentifier) {
            $tenant = Tenant::where(function ($q) use ($headerIdentifier) {
                $q->where('subdomain', $headerIdentifier)
                    ->orWhere('code', $headerIdentifier);

                if (Str::isUuid($headerIdentifier)) {
                    $q->orWhere('id', $headerIdentifier);
                }
            })->first();

            if ($tenant) {
                return $tenant;
            }
        }

        // 3. Check from Subdomain (e.g. {tenant}.domain.com)
        $host = $request->getHost();
        $parts = explode('.', $host);
        if (count($parts) > 1 && !in_array($parts[0], ['www', 'app', 'api', 'localhost', '127'])) {
            $subdomain = $parts[0];
            $tenant = Tenant::where('subdomain', $subdomain)->first();
            if ($tenant) {
                return $tenant;
            }
        }

        // 4. Fallback to authenticated SuperAdmin's assigned tenant
        if (auth()->check() && auth()->user()->tenant_id) {
            return auth()->user()->tenant;
        }

        // 5. Public default fallback (only for unauthenticated landing/login pages)
        return Tenant::whereIn('status', ['active', 'trial'])->first();
    }
}
