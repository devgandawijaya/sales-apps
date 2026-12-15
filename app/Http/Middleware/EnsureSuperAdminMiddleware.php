<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdminMiddleware
{
    /**
     * Restrict access strictly to Platform Super Administrators.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Silakan masuk terlebih dahulu untuk mengakses layanan ini.',
                ], 401);
            }
            return redirect()->route('login');
        }

        if (!auth()->user()->isSuperAdmin()) {
            $message = 'Akses ditolak. Halaman ini hanya dapat diakses oleh Administrator Platform.';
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
