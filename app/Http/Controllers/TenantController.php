<?php

namespace App\Http\Controllers;

use App\Domain\Security\Services\AuditLoggerService;
use App\Domain\Tenant\Models\SubscriptionPlan;
use App\Domain\Tenant\Services\QuotaEnforcerService;
use App\Domain\Tenant\Services\TenantManagerService;
use App\Domain\Tenant\TenantContext;
use App\Support\MasterOptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TenantController extends Controller
{
    public function __construct(
        protected TenantManagerService $tenantManager,
        protected QuotaEnforcerService $quotaEnforcer
    ) {}

    /**
     * Show registration / onboarding form for a new tenant.
     */
    public function showRegistrationForm()
    {
        $plans = SubscriptionPlan::where('is_active', true)->get();
        $provincesAndCities = MasterOptions::PROVINCES_AND_CITIES;
        return view('auth.register-tenant', compact('plans', 'provincesAndCities'));
    }

    /**
     * Handle tenant onboarding submission.
     */
    public function register(Request $request)
    {
        if ($request->filled('subdomain')) {
            $request->merge(['subdomain' => Str::slug((string) $request->input('subdomain'))]);
        }

        $validated = $request->validate([
            'company_name' => 'required|string|max:150',
            'subdomain' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'alpha_dash',
                Rule::notIn(['www', 'admin', 'api', 'app', 'mail', 'superadmin', 'root', 'system', 'support']),
                'unique:tenants,subdomain',
            ],
            'tax_id_npwp' => 'nullable|string|max:50',
            'address' => 'required|string|max:500',
            'city' => 'required|string|max:100',
            'province' => 'required|string|max:100',
            'admin_name' => 'required|string|max:100',
            'admin_email' => 'required|email|unique:users,email',
            'admin_password' => 'required|string|min:8|confirmed',
            'admin_phone' => 'nullable|string|max:30',
        ]);

        // Public self-onboarding always starts on the Free Trial plan (prevents free Enterprise minting)
        $validated['plan_code'] = 'TRIAL-14D';

        try {
            $result = $this->tenantManager->registerTenant($validated);

            // Auto-login newly created tenant owner and bind tenant context
            Auth::login($result['user']);
            TenantContext::setTenant($result['tenant']);

            return redirect()->route('dashboard')->with('success', "Selamat datang! Perusahaan {$result['tenant']->name} berhasil didaftarkan dan siap digunakan.");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', \App\Support\HumanError::translate($e, 'Pendaftaran perusahaan belum berhasil'));
        }
    }

    /**
     * View tenant settings and quota usage.
     */
    public function settings()
    {
        $tenant = TenantContext::getTenant() ?? auth()->user()?->tenant;

        if (!$tenant) {
            abort(404, 'Data perusahaan tidak ditemukan.');
        }

        $usage = $this->quotaEnforcer->getUsageSummary($tenant);
        $subscription = $tenant->currentSubscription;
        $primaryCompany = DB::table('companies')->where('tenant_id', $tenant->id)->first();

        return view('tenant.settings', compact('tenant', 'usage', 'subscription', 'primaryCompany'));
    }

    /**
     * Update tenant & company profile information with cache invalidation and audit logging.
     */
    public function updateProfile(Request $request)
    {
        $tenant = TenantContext::getTenant() ?? auth()->user()?->tenant;
        if (!$tenant) {
            abort(404, 'Data perusahaan tidak ditemukan.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'custom_domain' => [
                'nullable',
                'string',
                'max:150',
                'regex:/^[a-zA-Z0-9\.\-]+$/',
                Rule::unique('tenants', 'custom_domain')->ignore($tenant->id),
            ],
            'tax_id_npwp' => 'nullable|string|max:50',
            'company_address' => 'nullable|string|max:500',
            'company_phone' => 'nullable|string|max:30',
        ]);

        $oldValues = [
            'name' => $tenant->name,
            'custom_domain' => $tenant->custom_domain,
        ];

        DB::transaction(function () use ($tenant, $validated) {
            $tenant->update([
                'name' => trim($validated['name']),
                'custom_domain' => !empty($validated['custom_domain']) ? strtolower(trim($validated['custom_domain'])) : null,
            ]);

            if (DB::table('companies')->where('tenant_id', $tenant->id)->exists()) {
                DB::table('companies')
                    ->where('tenant_id', $tenant->id)
                    ->update([
                        'name' => trim($validated['name']),
                        'tax_id_npwp' => $validated['tax_id_npwp'] ?? null,
                        'address' => $validated['company_address'] ?? null,
                        'phone' => $validated['company_phone'] ?? null,
                        'updated_at' => now(),
                    ]);
            }
        });

        // Invalidate tenant profile cache & refresh active TenantContext
        Cache::forget("tenant:profile:{$tenant->id}");
        TenantContext::setTenant($tenant->fresh());

        AuditLoggerService::log(
            action: 'TENANT_PROFILE_UPDATED',
            entityType: 'Tenant',
            entityId: (string) $tenant->id,
            oldValues: $oldValues,
            newValues: [
                'name' => $tenant->name,
                'custom_domain' => $tenant->custom_domain,
                'tax_id_npwp' => $validated['tax_id_npwp'] ?? null,
            ]
        );

        return redirect()->route('tenant.settings')->with('success', 'Profil & identitas perusahaan berhasil diperbarui.');
    }
}

