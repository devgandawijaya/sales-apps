<?php

namespace App\Http\Controllers;

use App\Domain\Organization\Models\Branch;
use App\Domain\Security\Services\AuditLoggerService;
use App\Domain\System\Services\CodeGeneratorService;
use App\Domain\Tenant\Services\QuotaEnforcerService;
use App\Domain\Tenant\TenantContext;
use App\Support\MasterOptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BranchController extends Controller
{
    public function __construct(
        protected QuotaEnforcerService $quotaEnforcer,
        protected CodeGeneratorService $codeGenerator
    ) {}

    public function index(Request $request)
    {
        $query = Branch::withCount(['warehouses', 'customers', 'users']);

        if ($request->filled('search')) {
            $like = '%' . strtolower(trim((string) $request->search)) . '%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw('LOWER(name) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(code) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(COALESCE(city, \'\')) LIKE ?', [$like]);
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $branches = $query->orderBy('code')->paginate(15)->withQueryString();
        $provincesAndCities = MasterOptions::PROVINCES_AND_CITIES;
        $tenant = TenantContext::getTenant();

        return view('branches.index', compact('branches', 'provincesAndCities', 'tenant'));
    }

    public function store(Request $request)
    {
        $tenant = TenantContext::getTenant() ?? auth()->user()?->tenant;
        $tenantId = $tenant?->id;

        if ($tenant) {
            try {
                $this->quotaEnforcer->validateCanAddBranch($tenant);
            } catch (\Throwable $e) {
                return back()->withInput()->with('error', \App\Support\HumanError::translate($e));
            }
        }

        $rawCode = strtoupper(trim((string) $request->input('code', '')));
        if ($rawCode === '') {
            $rawCode = $this->codeGenerator->generateBranchCode($tenantId);
        }
        $request->merge(['code' => $rawCode]);

        $codeUnique = $tenantId
            ? Rule::unique('branches', 'code')->where('tenant_id', $tenantId)
            : Rule::unique('branches', 'code');

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9\-_]+$/', $codeUnique],
            'name' => 'required|string|max:120',
            'type' => 'required|in:HEAD_OFFICE,BRANCH,DEPO',
            'address' => 'required|string|max:500',
            'city' => 'required|string|max:100',
            'province' => 'required|string|max:100',
            'phone' => 'nullable|string|max:30',
        ]);

        $branch = Branch::create([
            'tenant_id' => $tenantId,
            'code' => $validated['code'],
            'name' => trim($validated['name']),
            'type' => $validated['type'],
            'address' => trim($validated['address']),
            'city' => trim($validated['city']),
            'province' => trim($validated['province']),
            'phone' => $validated['phone'] ?? null,
            'is_active' => true,
        ]);

        AuditLoggerService::log(
            action: 'BRANCH_CREATED',
            entityType: 'Branch',
            entityId: (string) $branch->id,
            newValues: ['code' => $branch->code, 'name' => $branch->name, 'city' => $branch->city]
        );

        return redirect()->route('branches.index')->with('success', "Cabang {$branch->name} ({$branch->code}) berhasil ditambahkan.");
    }

    public function update(Request $request, int $id)
    {
        $branch = Branch::findOrFail($id);
        $tenantId = TenantContext::getTenantId() ?? auth()->user()?->tenant_id;

        $request->merge(['code' => strtoupper(trim((string) $request->input('code', '')))]);

        $codeUnique = $tenantId
            ? Rule::unique('branches', 'code')->where('tenant_id', $tenantId)->ignore($branch->id)
            : Rule::unique('branches', 'code')->ignore($branch->id);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9\-_]+$/', $codeUnique],
            'name' => 'required|string|max:120',
            'type' => 'required|in:HEAD_OFFICE,BRANCH,DEPO',
            'address' => 'required|string|max:500',
            'city' => 'required|string|max:100',
            'province' => 'required|string|max:100',
            'phone' => 'nullable|string|max:30',
            'is_active' => 'required|boolean',
        ]);

        $branch->update([
            'code' => $validated['code'],
            'name' => trim($validated['name']),
            'type' => $validated['type'],
            'address' => trim($validated['address']),
            'city' => trim($validated['city']),
            'province' => trim($validated['province']),
            'phone' => $validated['phone'] ?? null,
            'is_active' => (bool) $validated['is_active'],
        ]);

        AuditLoggerService::log(
            action: 'BRANCH_UPDATED',
            entityType: 'Branch',
            entityId: (string) $branch->id,
            newValues: ['code' => $branch->code, 'name' => $branch->name, 'is_active' => $branch->is_active]
        );

        return redirect()->route('branches.index')->with('success', "Data cabang {$branch->name} berhasil diperbarui.");
    }

    public function destroy(int $id)
    {
        $branch = Branch::findOrFail($id);
        $tenantId = TenantContext::getTenantId() ?? auth()->user()?->tenant_id;

        $hasHistory = $branch->warehouses()->exists()
            || $branch->customers()->exists()
            || $branch->users()->exists()
            || DB::table('sales_orders')->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->where('branch_id', $branch->id)->exists()
            || DB::table('invoices')->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->where('branch_id', $branch->id)->exists();

        if ($hasHistory) {
            $branch->update(['is_active' => false]);
            AuditLoggerService::log(
                action: 'BRANCH_DEACTIVATED',
                entityType: 'Branch',
                entityId: (string) $branch->id,
                newValues: ['is_active' => false]
            );
            return redirect()->route('branches.index')->with('info', "Cabang {$branch->name} memiliki riwayat data, sehingga dinonaktifkan secara aman.");
        }

        $name = $branch->name;
        $branch->delete();
        AuditLoggerService::log(
            action: 'BRANCH_DELETED',
            entityType: 'Branch',
            entityId: (string) $id,
            newValues: ['name' => $name]
        );

        return redirect()->route('branches.index')->with('success', "Cabang {$name} berhasil dihapus.");
    }
}
