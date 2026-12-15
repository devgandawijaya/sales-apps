<?php

namespace App\Http\Controllers;

use App\Domain\Organization\Models\Branch;
use App\Domain\Sales\Models\SalesTarget;
use App\Domain\Sales\Services\SalesPerformanceService;
use App\Domain\Tenant\TenantContext;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SalesTargetController extends Controller
{
    public function __construct(
        protected SalesPerformanceService $performanceService
    ) {}

    /**
     * Display sales leaderboard and targets.
     */
    public function index(Request $request)
    {
        try {
            $rawDate = $request->input('period_date');
            $periodDate = $rawDate
                ? Carbon::parse($rawDate)->startOfMonth()->toDateString()
                : Carbon::now()->startOfMonth()->toDateString();
        } catch (\Throwable $e) {
            $periodDate = Carbon::now()->startOfMonth()->toDateString();
        }

        $performance = $this->performanceService->getMonthlyPerformance($periodDate);

        $salesmen = User::whereIn('role_title', ['SALESMAN_GT', 'KAM_MT', 'SALES_ADMIN'])
            ->where('is_active', true)
            ->get();

        $branches = Branch::where('is_active', true)->get();
        $targets = SalesTarget::with(['user', 'branch'])
            ->whereDate('period_date', $periodDate)
            ->get();

        return view('sales.targets.index', compact('performance', 'salesmen', 'branches', 'targets', 'periodDate'));
    }

    /**
     * Store or update a sales target.
     */
    public function store(Request $request)
    {
        $tenantId = TenantContext::getTenantId();
        $validated = $request->validate([
            'user_id' => $tenantId
                ? ['required', \Illuminate\Validation\Rule::exists('users', 'id')->where('tenant_id', $tenantId)]
                : ['required', 'exists:users,id'],
            'branch_id' => $tenantId
                ? ['nullable', \Illuminate\Validation\Rule::exists('branches', 'id')->where('tenant_id', $tenantId)]
                : ['nullable', 'exists:branches,id'],
            'period_date' => 'required|string',
            'target_omset' => 'required|numeric|min:0',
            'target_new_customers' => 'nullable|integer|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        // Accept both YYYY-MM (month picker) and YYYY-MM-DD
        $rawPeriod = trim($validated['period_date']);
        $periodDate = preg_match('/^\d{4}-\d{2}$/', $rawPeriod)
            ? Carbon::createFromFormat('Y-m', $rawPeriod)->startOfMonth()->toDateString()
            : Carbon::parse($rawPeriod)->startOfMonth()->toDateString();

        $salesman = User::find($validated['user_id']);
        $branchId = $validated['branch_id'] ?? $salesman?->branch_id;

        SalesTarget::updateOrCreate(
            [
                'tenant_id' => $tenantId,
                'user_id' => $validated['user_id'],
                'period_date' => $periodDate,
            ],
            [
                'branch_id' => $branchId,
                'period_type' => 'MONTHLY',
                'target_omset' => $validated['target_omset'],
                'target_new_customers' => $validated['target_new_customers'] ?? 0,
                'notes' => $validated['notes'] ?? null,
            ]
        );

        return redirect()->back()->with('success', "Target penjualan bulanan salesman berhasil disimpan.");
    }
}

