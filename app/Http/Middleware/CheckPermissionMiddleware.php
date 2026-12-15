<?php

namespace App\Http\Middleware;

use App\Domain\Security\Services\RbacService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermissionMiddleware
{
    /**
     * Handle an incoming request and check granular permission.
     *
     * @param  string  $permission  Format: 'module.action' (e.g. 'sales.create', 'inventory.view')
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if (!auth()->check()) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sesi Anda telah berakhir. Silakan masuk kembali untuk melanjutkan.',
                ], 401);
            }
            return redirect()->route('login');
        }

        $user = auth()->user();

        if ($user->is_active === false) {
            auth()->logout();
            $message = 'Akun Anda sedang tidak aktif. Silakan hubungi administrator perusahaan.';
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $message], 403);
            }
            return redirect()->route('login')->with('error', $message);
        }

        // Superadmin bypass
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        [$module, $action] = explode('.', $permission, 2);

        if (!$user->hasPermission($module, $action)) {
            $moduleLabel = RbacService::getModuleLabel($module);
            $actionLabel = RbacService::getActionLabel($action);
            $message = "Akses ditolak. Anda tidak memiliki izin untuk {$actionLabel} pada menu {$moduleLabel}.";

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 403);
            }

            abort(403, $message);
        }

        return $next($request);
    }
}
