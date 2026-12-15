<?php

namespace App\Http\Controllers;

use App\Domain\Organization\Models\Branch;
use App\Domain\Security\Models\Role;
use App\Domain\Security\Services\AuditLoggerService;
use App\Domain\Tenant\Services\QuotaEnforcerService;
use App\Domain\Tenant\TenantContext;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct(
        protected QuotaEnforcerService $quotaEnforcer
    ) {}

    /**
     * List users in current tenant.
     */
    public function index(Request $request)
    {
        $tenant = TenantContext::getTenant() ?? auth()->user()?->tenant;

        $query = User::with(['branch', 'roles']);
        if ($tenant) {
            $query->where('tenant_id', $tenant->id);
        }

        if ($request->filled('search')) {
            $search = '%' . strtolower($request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(name) LIKE ?', [$search])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$search])
                    ->orWhereRaw('LOWER(role_title) LIKE ?', [$search]);
            });
        }

        $users = $query->paginate(15)->withQueryString();
        $branches = Branch::where('is_active', true)->get();
        $roles = Role::where(function ($q) use ($tenant) {
            $q->whereNull('tenant_id');
            if ($tenant) {
                $q->orWhere('tenant_id', $tenant->id);
            }
        })
            ->when(!auth()->user()?->isSuperAdmin(), fn($q) => $q->where('slug', '!=', 'super-admin'))
            ->get();

        return view('users.index', compact('users', 'branches', 'roles', 'tenant'));
    }

    /**
     * Store a new user with quota validation and privilege-escalation protection.
     */
    public function store(Request $request)
    {
        $tenant = TenantContext::getTenant() ?? auth()->user()?->tenant;
        $isSuperAdmin = auth()->user()?->isSuperAdmin() ?? false;

        if ($tenant) {
            $this->quotaEnforcer->validateCanAddUser($tenant);
        }

        $branchRule = $tenant
            ? ['nullable', Rule::exists('branches', 'id')->where('tenant_id', $tenant->id)]
            : ['nullable', 'exists:branches,id'];

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'phone' => 'nullable|string|max:30',
            'branch_id' => $branchRule,
            'role_title' => 'required_without:role_id|nullable|string|max:50',
            'channel_assignment' => 'required|in:ALL,GT,MT',
            'role_id' => 'nullable|exists:roles,id',
        ]);

        $selectedRole = null;
        if (!empty($validated['role_id'])) {
            $selectedRole = Role::find($validated['role_id']);
            if (!$selectedRole) {
                return back()->withInput()->with('error', 'Peran yang dipilih tidak ditemukan.');
            }
            if (!$isSuperAdmin && $selectedRole->slug === 'super-admin') {
                return back()->withInput()->with('error', 'Anda tidak memiliki izin untuk menetapkan peran Administrator Platform.');
            }
            if ($selectedRole->tenant_id !== null && $tenant && $selectedRole->tenant_id !== $tenant->id) {
                return back()->withInput()->with('error', 'Peran yang dipilih tidak termasuk dalam perusahaan Anda.');
            }
        }

        // Auto-derive standardized role_title from selected RBAC Role if not explicitly provided
        $resolvedRoleTitle = !empty($validated['role_title'])
            ? strtoupper(trim($validated['role_title']))
            : strtoupper(str_replace('-', '_', (string) ($selectedRole?->slug ?? 'STAFF')));

        // Prevent privilege escalation to SUPERADMIN by non-SuperAdmin users
        if (!$isSuperAdmin && in_array($resolvedRoleTitle, ['SUPERADMIN', 'SUPER_ADMIN'], true)) {
            return back()->withInput()->with('error', 'Anda tidak memiliki izin untuk membuat akun Administrator Platform.');
        }

        $user = User::create([
            'tenant_id' => $tenant?->id,
            'branch_id' => $validated['branch_id'] ?? null,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'phone' => $validated['phone'] ?? null,
            'role_title' => $resolvedRoleTitle,
            'channel_assignment' => $validated['channel_assignment'],
            'status' => 'active',
            'is_active' => true,
        ]);

        if ($selectedRole) {
            $user->roles()->sync([$selectedRole->id]);
        }

        AuditLoggerService::log(
            action: 'USER_CREATED',
            entityType: 'User',
            entityId: (string) $user->id,
            newValues: ['name' => $user->name, 'email' => $user->email, 'role_title' => $user->role_title]
        );

        return redirect()->back()->with('success', "Pengguna {$user->name} berhasil ditambahkan.");
    }

    /**
     * Update an existing user's profile, branch, channel, or role assignment safely.
     */
    public function update(Request $request, int $id)
    {
        $user = User::findOrFail($id);
        $tenant = TenantContext::getTenant() ?? auth()->user()?->tenant;
        $isSuperAdmin = auth()->user()?->isSuperAdmin() ?? false;

        if ($user->isSuperAdmin() && !$isSuperAdmin) {
            return back()->with('error', 'Anda tidak memiliki izin untuk mengubah akun Administrator Platform.');
        }

        $branchRule = $tenant
            ? ['nullable', Rule::exists('branches', 'id')->where('tenant_id', $tenant->id)]
            : ['nullable', 'exists:branches,id'];

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:8',
            'phone' => 'nullable|string|max:30',
            'branch_id' => $branchRule,
            'channel_assignment' => 'required|in:ALL,GT,MT',
            'role_id' => 'required|exists:roles,id',
        ]);

        $selectedRole = Role::findOrFail($validated['role_id']);
        if (!$isSuperAdmin && $selectedRole->slug === 'super-admin') {
            return back()->withInput()->with('error', 'Anda tidak memiliki izin untuk menetapkan peran Administrator Platform.');
        }
        if ($selectedRole->tenant_id !== null && $tenant && $selectedRole->tenant_id !== $tenant->id) {
            return back()->withInput()->with('error', 'Peran yang dipilih tidak termasuk dalam perusahaan Anda.');
        }

        $oldValues = [
            'name' => $user->name,
            'email' => $user->email,
            'branch_id' => $user->branch_id,
            'role_title' => $user->role_title,
            'channel_assignment' => $user->channel_assignment,
        ];

        $updateData = [
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
            'phone' => $validated['phone'] ?? null,
            'branch_id' => $validated['branch_id'] ?? null,
            'channel_assignment' => $validated['channel_assignment'],
            'role_title' => strtoupper(str_replace('-', '_', $selectedRole->slug)),
        ];

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
            $updateData['remember_token'] = Str::random(60);
        }

        $user->update($updateData);
        $user->roles()->sync([$selectedRole->id]);

        AuditLoggerService::log(
            action: 'USER_UPDATED',
            entityType: 'User',
            entityId: (string) $user->id,
            oldValues: $oldValues,
            newValues: [
                'name' => $user->name,
                'email' => $user->email,
                'branch_id' => $user->branch_id,
                'role_title' => $user->role_title,
                'role_id' => $selectedRole->id,
                'password_changed' => !empty($validated['password']),
            ]
        );

        return redirect()->back()->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    /**
     * Toggle active status safely within current tenant and revoke active sessions upon deactivation.
     */
    public function toggleStatus(int $id)
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return redirect()->back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        if ($user->isSuperAdmin() && !auth()->user()?->isSuperAdmin()) {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin untuk mengubah status Administrator Platform.');
        }

        $user->is_active = !$user->is_active;
        $user->status = $user->is_active ? 'active' : 'inactive';
        if (!$user->is_active) {
            $user->remember_token = Str::random(60);
        }
        $user->save();

        // Immediately revoke active DB sessions if user is deactivated
        if (!$user->is_active && Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        AuditLoggerService::log(
            action: 'USER_STATUS_TOGGLED',
            entityType: 'User',
            entityId: (string) $user->id,
            newValues: ['is_active' => $user->is_active, 'status' => $user->status]
        );

        return redirect()->back()->with('success', "Status pengguna {$user->name} berhasil diperbarui.");
    }
}
