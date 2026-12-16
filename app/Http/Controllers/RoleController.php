<?php

namespace App\Http\Controllers;

use App\Domain\Security\Models\Permission;
use App\Domain\Security\Models\Role;
use App\Domain\Security\Services\AuditLoggerService;
use App\Domain\Tenant\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RoleController extends Controller
{
    /**
     * Display roles and permissions matrix.
     */
    public function index()
    {
        $tenant = TenantContext::getTenant() ?? auth()->user()?->tenant;
        $isSuperAdmin = auth()->user()?->isSuperAdmin() ?? false;

        $roles = Role::with(['permissions', 'users'])
            ->where(function ($q) use ($tenant) {
                $q->whereNull('tenant_id');
                if ($tenant) {
                    $q->orWhere('tenant_id', $tenant->id);
                }
            })
            ->when(!$isSuperAdmin, fn($q) => $q->where('slug', '!=', 'super-admin'))
            ->get();

        $permissionsByModule = Permission::all()->groupBy('module');

        return view('roles.index', compact('roles', 'permissionsByModule', 'tenant'));
    }

    /**
     * Show detail of a role and assign permissions.
     */
    public function show(int $id)
    {
        $role = Role::with('permissions')->findOrFail($id);
        $this->authorizeRoleAccess($role, write: false);

        $permissionsByModule = Permission::all()->groupBy('module');

        return view('roles.show', compact('role', 'permissionsByModule'));
    }

    /**
     * Update permissions assigned to a role (protected against cross-tenant & system role tampering).
     */
    public function updatePermissions(Request $request, int $id)
    {
        $role = Role::findOrFail($id);
        $this->authorizeRoleAccess($role, write: true);

        $validated = $request->validate([
            'permissions' => 'nullable|array',
            'permissions.*' => 'integer|exists:permissions,id',
        ]);

        $permissionIds = $validated['permissions'] ?? [];
        $role->permissions()->sync($permissionIds);

        AuditLoggerService::log(
            action: 'ROLE_PERMISSIONS_UPDATED',
            entityType: 'Role',
            entityId: (string) $role->id,
            newValues: ['role_slug' => $role->slug, 'permission_count' => count($permissionIds)]
        );

        return redirect()->back()->with('success', "Hak akses untuk peran {$role->name} berhasil disimpan.");
    }

    /**
     * Create a new tenant-scoped Custom Role.
     */
    public function store(Request $request)
    {
        $tenantId = TenantContext::getTenantId() ?? auth()->user()?->tenant_id;

        $validated = $request->validate([
            'name' => 'required|string|max:80',
            'description' => 'nullable|string|max:255',
            'permissions' => 'nullable|array',
            'permissions.*' => 'integer|exists:permissions,id',
        ]);

        $baseSlug = Str::slug($validated['name']);
        if (in_array($baseSlug, ['super-admin', 'superadmin', ''], true)) {
            return back()->withInput()->with('error', 'Nama peran tersebut dicadangkan oleh sistem.');
        }

        $slug = $baseSlug;
        $counter = 1;
        while (Role::where('slug', $slug)->where(fn ($q) => $q->whereNull('tenant_id')->orWhere('tenant_id', $tenantId))->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        $role = Role::create([
            'tenant_id' => $tenantId,
            'name' => trim($validated['name']),
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'is_system' => false,
        ]);

        if (!empty($validated['permissions'])) {
            $role->permissions()->sync($validated['permissions']);
        }

        AuditLoggerService::log(
            action: 'ROLE_CREATED',
            entityType: 'Role',
            entityId: (string) $role->id,
            newValues: ['name' => $role->name, 'slug' => $role->slug, 'permission_count' => count($validated['permissions'] ?? [])]
        );

        return redirect()->route('roles.show', $role->id)->with('success', "Peran kustom {$role->name} berhasil dibuat. Silakan sesuaikan matriks hak aksesnya.");
    }

    /**
     * Delete a tenant-scoped Custom Role (system roles and roles assigned to users are protected).
     */
    public function destroy(int $id)
    {
        $role = Role::withCount('users')->findOrFail($id);
        $this->authorizeRoleAccess($role, write: true);

        if ($role->is_system || $role->tenant_id === null) {
            return back()->with('error', 'Peran bawaan sistem tidak dapat dihapus.');
        }

        if ($role->users_count > 0) {
            return back()->with('error', "Peran {$role->name} masih digunakan oleh {$role->users_count} pengguna. Pindahkan peran pengguna terlebih dahulu.");
        }

        $name = $role->name;
        $role->permissions()->detach();
        $role->delete();

        AuditLoggerService::log(
            action: 'ROLE_DELETED',
            entityType: 'Role',
            entityId: (string) $id,
            newValues: ['name' => $name]
        );

        return redirect()->route('roles.index')->with('success', "Peran kustom {$name} berhasil dihapus.");
    }

    protected function authorizeRoleAccess(Role $role, bool $write): void
    {
        $user = auth()->user();
        if ($user && $user->isSuperAdmin()) {
            return;
        }

        $tenantId = TenantContext::getTenantId() ?? $user?->tenant_id;

        // Block accessing another tenant's role
        if ($role->tenant_id !== null && $role->tenant_id !== $tenantId) {
            abort(403, 'Akses ditolak. Peran tersebut bukan milik perusahaan Anda.');
        }

        // Block non-SuperAdmin from viewing/editing super-admin role or mutating global system roles
        if ($role->slug === 'super-admin' || ($write && ($role->tenant_id === null || $role->is_system))) {
            abort(403, 'Akses ditolak. Peran bawaan sistem hanya dapat diubah oleh Administrator Platform.');
        }
    }
}
