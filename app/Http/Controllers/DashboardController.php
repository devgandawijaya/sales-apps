<?php

namespace App\Http\Controllers;

use App\Domain\Dashboard\Services\DashboardMetricsService;
use App\Domain\Inventory\Models\Stock;
use App\Domain\Organization\Models\Branch;
use App\Domain\Pricing\Models\PriceList;
use App\Domain\Tenant\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardMetricsService $dashboardMetrics
    ) {}

    public function index(Request $request)
    {
        $branchId = $this->dashboardMetrics->resolveBranchId($request->query('branch_id'));
        $period = $request->query('period', 'all_time');
        $bypassCache = $request->boolean('refresh');

        $metrics = $this->dashboardMetrics->getMetrics($branchId, $period, $bypassCache);
        $recentOrders = $this->dashboardMetrics->getRecentOrders($branchId, $metrics['filters']['period'], 5);
        $branches = Branch::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);

        $kpi = $metrics['kpi'];
        $aging = $metrics['aging'];
        $alerts = $metrics['alerts'];
        $trend = $metrics['trend'];
        $entities = $metrics['entities'];
        $filters = $metrics['filters'];
        $periodOptions = DashboardMetricsService::PERIOD_OPTIONS;

        // Backward-compatible scalar aliases for views/partials
        $warehouses = $entities['warehouses'];
        $customersCount = $entities['customers'];
        $productsCount = $entities['products'];

        // Pre-structured chart payload to avoid inline PHP expressions inside Blade @json()
        $chartPayload = [
            'trend' => $trend,
            'aging' => [
                'labels' => [
                    'Lancar (0-30 Hr)',
                    'Jatuh Tempo (31-60 Hr)',
                    'Kritis (61-90 Hr)',
                    'Macet (>90 Hr)',
                ],
                'values' => [
                    $aging['current_0_to_30_days'],
                    $aging['overdue_31_to_60_days'],
                    $aging['overdue_61_to_90_days'],
                    $aging['overdue_over_90_days'],
                ],
            ],
        ];

        // Role-aware dashboard section permissions
        $user = $request->user();
        $canSalesView = $user && ($user->isSuperAdmin() || $user->hasPermission('sales', 'view'));
        $canSalesCreate = $user && ($user->isSuperAdmin() || $user->hasPermission('sales', 'create'));
        $canSalesApprove = $user && ($user->isSuperAdmin() || $user->hasPermission('sales', 'approve'));
        $canCrmView = $user && ($user->isSuperAdmin() || $user->hasPermission('crm', 'view'));
        $canInventoryView = $user && ($user->isSuperAdmin() || $user->hasPermission('inventory', 'view'));
        $canFinanceView = $user && ($user->isSuperAdmin() || $user->hasPermission('finance', 'view'));
        $canFinanceApprove = $user && ($user->isSuperAdmin() || $user->hasPermission('finance', 'approve'));

        $permissions = [
            'sales_view' => $canSalesView,
            'sales_create' => $canSalesCreate,
            'sales_approve' => $canSalesApprove,
            'crm_view' => $canCrmView,
            'inventory_view' => $canInventoryView,
            'finance_view' => $canFinanceView,
            'finance_approve' => $canFinanceApprove,
        ];

        // Live Onboarding Setup Checklist for new tenants (auto-hides once all 4 core steps are ready)
        $hasProducts = ($entities['products'] ?? 0) > 0;
        $hasPriceLists = PriceList::exists();
        $hasStocks = Stock::where('qty_on_hand', '>', 0)->exists();
        $hasCustomers = ($entities['customers'] ?? 0) > 0;
        $onboardingSteps = [
            [
                'key' => 'products',
                'label' => 'Tambah Master Produk',
                'done' => $hasProducts,
                'url' => route('products.create'),
            ],
            [
                'key' => 'price_lists',
                'label' => 'Atur Daftar Harga',
                'done' => $hasPriceLists,
                'url' => route('price-lists.create'),
            ],
            [
                'key' => 'stocks',
                'label' => 'Input Stok Awal / GRN',
                'done' => $hasStocks,
                'url' => route('inventory.grn.create'),
            ],
            [
                'key' => 'customers',
                'label' => 'Daftarkan Pelanggan',
                'done' => $hasCustomers,
                'url' => route('customers.create'),
            ],
        ];
        $completedSteps = collect($onboardingSteps)->where('done', true)->count();
        $onboarding = [
            'steps' => $onboardingSteps,
            'completed' => $completedSteps,
            'total' => count($onboardingSteps),
            'percent' => (int) round(($completedSteps / max(1, count($onboardingSteps))) * 100),
            'is_complete' => $completedSteps === count($onboardingSteps),
        ];

        return view('dashboard.index', compact(
            'kpi',
            'aging',
            'alerts',
            'trend',
            'entities',
            'filters',
            'recentOrders',
            'branches',
            'periodOptions',
            'warehouses',
            'customersCount',
            'productsCount',
            'chartPayload',
            'permissions',
            'onboarding'
        ));
    }

    public function apiMetrics(Request $request): JsonResponse
    {
        $branchId = $this->dashboardMetrics->resolveBranchId($request->query('branch_id'));
        $period = $request->query('period', 'all_time');
        $bypassCache = $request->boolean('refresh');

        $metrics = $this->dashboardMetrics->getMetrics($branchId, $period, $bypassCache);

        return response()->json([
            'filters' => $metrics['filters'],
            'kpi_summary' => $metrics['kpi'],
            'ar_aging_schedule' => $metrics['aging'],
            'operational_alerts' => $metrics['alerts'],
            'revenue_trend' => $metrics['trend'],
            'entities' => $metrics['entities'],
            'tenant' => TenantContext::getTenant()?->name ?? 'Default Global',
            'server_time' => now()->toDateTimeString(),
        ], 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}
