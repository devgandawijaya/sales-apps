<?php

namespace App\Http\Middleware;

use App\Domain\Tenant\TenantContext;
use App\Models\User;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ApiTokenAuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $plainToken = $request->bearerToken();
        if (!$plainToken) {
            return response()->json([
                'success' => false,
                'message' => 'Token autentikasi Bearer tidak ditemukan.',
            ], 401);
        }

        $hash = hash('sha256', $plainToken);
        $tokenRow = DB::table('api_access_tokens')->where('token_hash', $hash)->first();

        if (!$tokenRow) {
            return response()->json([
                'success' => false,
                'message' => 'Token autentikasi tidak valid atau telah dicabut.',
            ], 401);
        }

        if ($tokenRow->expires_at && Carbon::parse($tokenRow->expires_at)->isPast()) {
            DB::table('api_access_tokens')->where('id', $tokenRow->id)->delete();
            return response()->json([
                'success' => false,
                'message' => 'Token autentikasi telah kedaluwarsa. Silakan masuk kembali.',
            ], 401);
        }

        $user = User::withoutGlobalScopes()->with('tenant')->where('is_active', true)->find($tokenRow->user_id);
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Akun pengguna tidak aktif atau tidak ditemukan.',
            ], 401);
        }

        if (!$user->isSuperAdmin()) {
            if (!$user->tenant_id || !$user->tenant) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun tidak terikat ke perusahaan (tenant) yang valid.',
                ], 403);
            }
            if ($user->tenant->isSuspended()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Layanan perusahaan sedang ditangguhkan sementara.',
                ], 403);
            }
            if ($user->tenant->isExpired()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Masa langganan perusahaan telah berakhir.',
                ], 402);
            }

            // Strip any client-injected tenant_id spoof attempt
            $request->request->remove('tenant_id');
            $request->query->remove('tenant_id');
        }

        Auth::setUser($user);
        if ($user->tenant) {
            TenantContext::setTenant($user->tenant);
        }

        DB::table('api_access_tokens')
            ->where('id', $tokenRow->id)
            ->update(['last_used_at' => now()]);

        $request->attributes->set('api_token_id', $tokenRow->id);

        return $next($request);
    }
}
