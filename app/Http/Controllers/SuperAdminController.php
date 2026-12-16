<?php

namespace App\Http\Controllers;

use App\Domain\Security\Models\AuditLog;
use App\Domain\Security\Models\Role;
use App\Domain\Security\Services\AuditLoggerService;
use App\Domain\Tenant\Models\SubscriptionPlan;
use App\Domain\Tenant\Models\Tenant;
use Illuminate\Http\Request;

class SuperAdminController extends Controller
{
    /**
     * SaaS Super Admin Dashboard: Overview & Platform Metrics.
     */
    public function dashboard()
    {
        $totalTenants = Tenant::count();
        $activeTenants = Tenant::where('status', 'active')->count();
        $trialTenants = Tenant::where('status', 'trial')->count();
        $suspendedTenants = Tenant::where('status', 'suspended')->count();

        // Calculate MRR strictly from active PAID tenants (exclude unpaid trial accounts)
        $mrr = (float) Tenant::join('subscriptions', 'tenants.id', '=', 'subscriptions.tenant_id')
            ->where('tenants.status', 'active')
            ->where('subscriptions.status', 'active')
            ->sum('subscriptions.amount');
        $arr = $mrr * 12;

        $plans = SubscriptionPlan::withCount('subscriptions')->get();
        $recentTenants = Tenant::with('currentSubscription.plan')->latest()->take(10)->get();
        $rolesCount = Role::count();
        $auditLogsCount = AuditLog::count();

        return view('superadmin.dashboard', compact(
            'totalTenants',
            'activeTenants',
            'trialTenants',
            'suspendedTenants',
            'mrr',
            'arr',
            'plans',
            'recentTenants',
            'rolesCount',
            'auditLogsCount'
        ));
    }

    /**
     * List all tenants with unscoped relation counts so SuperAdmin sees true metrics for every tenant.
     */
    public function tenants(Request $request)
    {
        $query = Tenant::with([
            'currentSubscription.plan',
            'users' => fn($q) => $q->withoutGlobalScopes(),
            'branches' => fn($q) => $q->withoutGlobalScopes(),
            'warehouses' => fn($q) => $q->withoutGlobalScopes(),
        ]);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = '%' . strtolower($request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(name) LIKE ?', [$search])
                    ->orWhereRaw('LOWER(subdomain) LIKE ?', [$search])
                    ->orWhereRaw('LOWER(code) LIKE ?', [$search]);
            });
        }

        $tenants = $query->latest()->paginate(15)->withQueryString();

        return view('superadmin.tenants.index', compact('tenants'));
    }

    /**
     * Show detail of a tenant (bypassing TenantScope on child relations).
     */
    public function showTenant(string $id)
    {
        $tenant = Tenant::with([
            'companies' => fn($q) => $q->withoutGlobalScopes(),
            'branches' => fn($q) => $q->withoutGlobalScopes(),
            'warehouses' => fn($q) => $q->withoutGlobalScopes(),
            'users' => fn($q) => $q->withoutGlobalScopes(),
            'subscriptions.plan',
        ])->findOrFail($id);

        $plans = SubscriptionPlan::where('is_active', true)->get();

        return view('superadmin.tenants.show', compact('tenant', 'plans'));
    }

    /**
     * Toggle Tenant Status (Suspend / Activate / Trial / Expired).
     */
    public function toggleStatus(Request $request, string $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:active,trial,suspended,expired',
        ]);

        $tenant = Tenant::findOrFail($id);
        $newStatus = $validated['status'];

        $oldStatus = $tenant->status;
        $tenant->update(['status' => $newStatus]);

        $statusLabels = [
            'active' => 'Aktif',
            'trial' => 'Uji Coba',
            'suspended' => 'Ditangguhkan',
            'expired' => 'Kedaluwarsa',
        ];
        $statusText = $statusLabels[$newStatus] ?? $newStatus;

        AuditLoggerService::log(
            action: 'TENANT_STATUS_CHANGED',
            entityType: 'Tenant',
            entityId: $tenant->id,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $newStatus],
            tenantId: $tenant->id
        );

        return redirect()->back()->with('success', "Status perusahaan {$tenant->name} berhasil diubah menjadi {$statusText}.");
    }

    /**
     * Update Tenant Quota & Plan.
     */
    public function updateQuota(Request $request, string $id)
    {
        $tenant = Tenant::findOrFail($id);

        $validated = $request->validate([
            'max_users' => 'required|integer|min:1',
            'max_companies' => 'required|integer|min:1',
            'max_branches' => 'required|integer|min:1',
            'max_warehouses' => 'required|integer|min:1',
            'storage_limit_mb' => 'required|integer|min:100',
        ]);

        $tenant->update($validated);

        AuditLoggerService::log(
            action: 'TENANT_QUOTA_UPDATED',
            entityType: 'Tenant',
            entityId: $tenant->id,
            newValues: $validated,
            tenantId: $tenant->id
        );

        return redirect()->back()->with('success', "Batas kuota perusahaan {$tenant->name} berhasil diperbarui.");
    }
}
