<?php

namespace App\Http\Controllers;

use App\Domain\Security\Services\AuditLoggerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();
        $tokens = DB::table('api_access_tokens')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->get();

        return view('profile.edit', compact('user', 'tokens'));
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'phone' => 'nullable|string|max:30',
        ]);

        $user->update([
            'name' => trim($validated['name']),
            'phone' => $validated['phone'] ? trim($validated['phone']) : null,
        ]);

        AuditLoggerService::log(
            action: 'PROFILE_UPDATED',
            entityType: 'User',
            entityId: (string) $user->id,
            newValues: ['name' => $user->name, 'phone' => $user->phone]
        );

        return redirect()->route('profile.edit')->with('success', 'Profil akun Anda berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if (!Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors([
                'current_password' => 'Kata sandi saat ini tidak sesuai.',
            ]);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        AuditLoggerService::log(
            action: 'PASSWORD_CHANGED',
            entityType: 'User',
            entityId: (string) $user->id,
            newValues: ['changed_by_self' => true]
        );

        return redirect()->route('profile.edit')->with('success', 'Kata sandi Anda berhasil diubah.');
    }

    public function createToken(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate([
            'token_name' => 'required|string|max:80',
            'expires_days' => 'nullable|integer|min:1|max:365',
        ]);

        $plainToken = 'sat_' . Str::random(48);
        $hash = hash('sha256', $plainToken);
        $expiresAt = !empty($validated['expires_days'])
            ? now()->addDays((int) $validated['expires_days'])
            : now()->addDays(90);

        DB::table('api_access_tokens')->insert([
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
            'name' => trim($validated['token_name']),
            'token_hash' => $hash,
            'abilities' => json_encode(['mobile']),
            'expires_at' => $expiresAt,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AuditLoggerService::log(
            action: 'API_TOKEN_CREATED',
            entityType: 'User',
            entityId: (string) $user->id,
            newValues: ['token_name' => trim($validated['token_name'])]
        );

        return redirect()->route('profile.edit')
            ->with('success', 'Token akses aplikasi mobile berhasil dibuat. Salin sekarang karena tidak akan ditampilkan kembali.')
            ->with('new_plain_token', $plainToken);
    }

    public function revokeToken(Request $request, int $tokenId)
    {
        $user = $request->user();
        $deleted = DB::table('api_access_tokens')
            ->where('id', $tokenId)
            ->where('user_id', $user->id)
            ->delete();

        if (!$deleted) {
            abort(404, 'Token akses tidak ditemukan.');
        }

        AuditLoggerService::log(
            action: 'API_TOKEN_REVOKED',
            entityType: 'User',
            entityId: (string) $user->id,
            newValues: ['token_id' => $tokenId]
        );

        return redirect()->route('profile.edit')->with('success', 'Token akses berhasil dicabut.');
    }
}
