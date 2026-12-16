<?php

namespace App\Http\Controllers;

use App\Domain\Security\Services\AuditLoggerService;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    public const TOKEN_EXPIRE_MINUTES = 60;

    public function showForgotForm()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::withoutGlobalScopes()->whereRaw('LOWER(email) = ?', [$email])->where('is_active', true)->first();

        if ($user) {
            $plainToken = Str::random(64);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                [
                    'token' => Hash::make($plainToken),
                    'created_at' => now(),
                ]
            );

            $resetUrl = route('password.reset', ['token' => $plainToken, 'email' => $user->email]);

            try {
                Mail::raw(
                    "Halo {$user->name},\n\nKami menerima permintaan pengaturan ulang kata sandi untuk akun Anda.\nSilakan buka tautan berikut (berlaku 60 menit):\n{$resetUrl}\n\nJika Anda tidak merasa meminta ini, abaikan pesan ini.",
                    function ($message) use ($user) {
                        $message->to($user->email)->subject('Pengaturan Ulang Kata Sandi Akun');
                    }
                );
            } catch (\Throwable $e) {
                Log::info('Password reset email dispatch fallback logged', ['email' => $user->email]);
            }

            AuditLoggerService::log(
                action: 'PASSWORD_RESET_REQUESTED',
                entityType: 'User',
                entityId: (string) $user->id,
                newValues: ['email' => $user->email],
                tenantId: $user->tenant_id
            );

            // In local/testing environment only, expose reset link in flash for easy developer/QA verification
            if (app()->environment(['local', 'testing'])) {
                return back()
                    ->with('success', 'Tautan pengaturan ulang kata sandi telah dibuat.')
                    ->with('dev_reset_url', $resetUrl);
            }
        }

        // Always return a uniform response to prevent user-email enumeration
        return back()->with('success', 'Jika email terdaftar dan aktif, tautan pengaturan ulang kata sandi telah dikirim.');
    }

    public function showResetForm(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(Request $request)
    {
        $validated = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::withoutGlobalScopes()->whereRaw('LOWER(email) = ?', [$email])->where('is_active', true)->first();

        if (!$user) {
            return back()->withInput(['email' => $validated['email']])->withErrors([
                'email' => 'Tautan pengaturan ulang kata sandi tidak valid atau telah kedaluwarsa.',
            ]);
        }

        $record = DB::table('password_reset_tokens')->where('email', $user->email)->first();
        if (!$record || !Hash::check($validated['token'], $record->token)) {
            return back()->withInput(['email' => $validated['email']])->withErrors([
                'email' => 'Token pengaturan ulang kata sandi tidak valid.',
            ]);
        }

        if ($record->created_at && Carbon::parse($record->created_at)->addMinutes(self::TOKEN_EXPIRE_MINUTES)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            return back()->withInput(['email' => $validated['email']])->withErrors([
                'email' => 'Token pengaturan ulang kata sandi telah kedaluwarsa. Silakan ajukan ulang.',
            ]);
        }

        DB::transaction(function () use ($user, $validated) {
            $user->update([
                'password' => Hash::make($validated['password']),
            ]);

            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            // Revoke existing mobile tokens on password reset for security
            DB::table('api_access_tokens')->where('user_id', $user->id)->delete();
        });

        AuditLoggerService::log(
            action: 'PASSWORD_RESET_COMPLETED',
            entityType: 'User',
            entityId: (string) $user->id,
            newValues: ['email' => $user->email],
            tenantId: $user->tenant_id
        );

        return redirect()->route('login')->with('success', 'Kata sandi Anda berhasil diperbarui. Silakan masuk menggunakan kata sandi baru.');
    }
}
