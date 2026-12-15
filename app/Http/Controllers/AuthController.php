<?php

namespace App\Http\Controllers;

use App\Domain\Security\Services\AuditLoggerService;
use App\Domain\Tenant\TenantContext;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        // Only expose demo quick-login accounts in local/testing environments
        $demoUsers = app()->environment(['local', 'testing'])
            ? User::withoutGlobalScopes()->with('branch')->where('is_active', true)->limit(8)->get()
            : collect();

        return view('auth.login', compact('demoUsers'));
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $remember = $request->boolean('remember');

        // Look up user across all tenants so Tenant #2+ users can log in from root domain
        $user = User::withoutGlobalScopes()
            ->with('tenant')
            ->where('email', $credentials['email'])
            ->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return back()->withErrors([
                'email' => 'Email atau kata sandi yang Anda masukkan tidak sesuai.',
            ])->onlyInput('email');
        }

        if (!$user->is_active) {
            return back()->withErrors([
                'email' => 'Akun Anda sedang tidak aktif. Silakan hubungi administrator perusahaan.',
            ])->onlyInput('email');
        }

        // Check if the user's tenant is suspended or expired (non-SuperAdmin)
        if (!$user->isSuperAdmin() && $user->tenant) {
            if ($user->tenant->isSuspended()) {
                return back()->withErrors([
                    'email' => 'Layanan perusahaan Anda sedang ditangguhkan sementara. Silakan hubungi tim layanan pelanggan kami.',
                ])->onlyInput('email');
            }

            if ($user->tenant->isExpired()) {
                return back()->withErrors([
                    'email' => 'Masa berlaku langganan atau uji coba perusahaan Anda telah berakhir. Silakan perpanjang paket untuk melanjutkan.',
                ])->onlyInput('email');
            }
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();

        if ($user->tenant) {
            TenantContext::setTenant($user->tenant);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        AuditLoggerService::log(
            action: 'LOGIN',
            entityType: 'User',
            entityId: (string) $user->id,
            newValues: ['email' => $user->email],
            tenantId: $user->tenant_id
        );

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Selamat datang kembali, ' . $user->name . '!');
    }

    public function quickLogin(Request $request, $id)
    {
        if (!app()->environment(['local', 'testing'])) {
            abort(404);
        }

        $user = User::withoutGlobalScopes()
            ->with('tenant')
            ->where('is_active', true)
            ->findOrFail($id);

        Auth::login($user);
        $request->session()->regenerate();

        if ($user->tenant) {
            TenantContext::setTenant($user->tenant);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        AuditLoggerService::log(
            action: 'LOGIN',
            entityType: 'User',
            entityId: (string) $user->id,
            newValues: ['email' => $user->email, 'mode' => 'quick_login'],
            tenantId: $user->tenant_id
        );

        return redirect()->route('dashboard')
            ->with('success', 'Berhasil masuk sebagai ' . $user->name . '.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        TenantContext::clear();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('info', 'Anda telah berhasil keluar dari sistem.');
    }
}
