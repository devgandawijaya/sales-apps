<?php

namespace App\Domain\Dashboard\Services;

use App\Domain\Customer\Models\Customer;
use App\Domain\Organization\Models\Branch;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Product\Models\Product;
use App\Domain\Sales\Models\SalesOrder;
use App\Domain\Tenant\TenantContext;
use App\Support\MoneyMath;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Centralized Executive Dashboard Metrics & Operational Alerts Service.
 * Powers both GET /dashboard and GET /api/dashboard with pure SQL aggregations
 * (PostgreSQL & SQLite compatible) and tenant/branch/period-scoped Redis caching.
 */
class DashboardMetricsService
{
    public const CACHE_TTL_SECONDS = 90;

    public const VERIFIED_SO_STATUSES = [
        'APPROVED',
        'PROCESSING',
        'PARTIAL_DELIVERED',
        'DELIVERED',
        'COMPLETED',
    ];

    public const PERIOD_OPTIONS = [
        'all_time' => 'Seluruh Periode',
        'this_month' => 'Bulan Ini',
        'last_30_days' => '30 Hari Terakhir',
        'this_quarter' => 'Kuartal Ini',
        'this_year' => 'Tahun Ini',
    ];

    /**
     * Validate and resolve a branch_id within the active tenant scope.
     * Prevents cross-tenant branch probing by returning null for foreign/invalid IDs.
     */
    public function resolveBranchId(mixed $rawBranchId): ?int
    {
        if ($rawBranchId === null || $rawBranchId === '' || !is_numeric($rawBranchId)) {
            return null;
        }

        $id = (int) $rawBranchId;
        if ($id <= 0) {
            return null;
        }

        $found = Branch::where('is_active', true)->whereKey($id)->value('id');

        return $found ? (int) $found : null;
    }

    /**
     * Resolve start & end date bounds (YYYY-MM-DD) for a supported period key.
     *
     * @return array{period: string, label: string, start: ?string, end: ?string}
     */
    public function resolvePeriod(?string $period): array
    {
        $key = array_key_exists((string) $period, self::PERIOD_OPTIONS) ? (string) $period : 'all_time';
        $today = Carbon::today();

        return match ($key) {
            'this_month' => [
                'period' => 'this_month',
                'label' => self::PERIOD_OPTIONS['this_month'],
                'start' => $today->copy()->startOfMonth()->toDateString(),
                'end' => $today->toDateString(),
            ],
            'last_30_days' => [
                'period' => 'last_30_days',
                'label' => self::PERIOD_OPTIONS['last_30_days'],
                'start' => $today->copy()->subDays(29)->toDateString(),
                'end' => $today->toDateString(),
            ],
            'this_quarter' => [
                'period' => 'this_quarter',
                'label' => self::PERIOD_OPTIONS['this_quarter'],
                'start' => $today->copy()->firstOfQuarter()->toDateString(),
                'end' => $today->toDateString(),
            ],
            'this_year' => [
                'period' => 'this_year',
                'label' => self::PERIOD_OPTIONS['this_year'],
                'start' => $today->copy()->startOfYear()->toDateString(),
                'end' => $today->toDateString(),
            ],
            default => [
                'period' => 'all_time',
                'label' => self::PERIOD_OPTIONS['all_time'],
                'start' => null,
                'end' => null,
            ],
        };
    }

    /**
     * Fetch all dashboard metrics (KPI, AR Aging, Action Alerts, 6-Month Trend, Entity Counts)
     * with scoped caching.
     */
    public function getMetrics(
        ?int $branchId = null,
        ?string $period = 'all_time',
        bool $bypassCache = false
    ): array {
        $tenantId = TenantContext::getTenantId() ?? auth()->user()?->tenant_id;
        $periodMeta = $this->resolvePeriod($period);
        $cacheKey = $this->getCacheKey($tenantId, $branchId, $periodMeta['period']);

        $loader = fn () => $this->computeMetrics($tenantId, $branchId, $periodMeta);

        if ($bypassCache || app()->environment('testing')) {
            return $loader();
        }

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, $loader);
    }

    /**
     * Invalidate all cached dashboard metrics for a tenant via lightweight version bump.
     */
    public static function invalidate(?string $tenantId = null): void
    {
        $tid = $tenantId ?? TenantContext::getTenantId() ?? 'global';
        $verKey = "dashboard_metrics_ver:{$tid}";
        $nextVer = ((int) Cache::get($verKey, 1)) + 1;
        Cache::put($verKey, $nextVer, 86400);
    }

    public function getCacheKey(?string $tenantId, ?int $branchId, string $period): string
    {
        $tid = $tenantId ?: 'global';
        $ver = (int) Cache::get("dashboard_metrics_ver:{$tid}", 1);
        $bid = $branchId ? (string) $branchId : 'all';

        return "dashboard_metrics:{$tid}:v{$ver}:b{$bid}:{$period}";
    }

    protected function computeMetrics(?string $tenantId, ?int $branchId, array $periodMeta): array
    {
        $kpi = $this->aggregateSalesKpi($tenantId, $branchId, $periodMeta);
        $aging = $this->aggregateArAging($tenantId, $branchId, $periodMeta);
        $alerts = $this->aggregateOperationalAlerts($tenantId, $branchId);
        $trend = $this->aggregateSixMonthRevenueTrend($tenantId, $branchId);
        $entities = $this->aggregateEntities($tenantId, $branchId);

        return [
            'filters' => [
                'branch_id' => $branchId,
                'period' => $periodMeta['period'],
                'period_label' => $periodMeta['label'],
                'date_from' => $periodMeta['start'],
                'date_to' => $periodMeta['end'],
            ],
            'kpi' => $kpi,
            'aging' => $aging,
            'alerts' => $alerts,
            'trend' => $trend,
            'entities' => $entities,
        ];
    }

    /**
     * Single-query SQL aggregation separating Verified Revenue (APPROVED..COMPLETED)
     * from Pipeline Pending Approval (PENDING_APPROVAL) and excluding REJECTED/CANCELLED.
     */
    protected function aggregateSalesKpi(?string $tenantId, ?int $branchId, array $periodMeta): array
    {
        $verifiedSqlList = "'" . implode("','", self::VERIFIED_SO_STATUSES) . "'";

        $query = DB::table('sales_orders');
        if ($tenantId) {
            $query->where('tenant_id', $tenantId);
        }
        if ($branchId) {
            $query->where('branch_id', $branchId);
        }
        if ($periodMeta['start'] && $periodMeta['end']) {
            $query->whereDate('order_date', '>=', $periodMeta['start'])
                  ->whereDate('order_date', '<=', $periodMeta['end']);
        }

        $row = $query->selectRaw("
            COUNT(CASE WHEN status NOT IN ('REJECTED', 'CANCELLED') THEN 1 END) AS active_so_count,
            COUNT(CASE WHEN status IN ({$verifiedSqlList}) THEN 1 END) AS verified_so_count,
            COALESCE(SUM(CASE WHEN status IN ({$verifiedSqlList}) THEN grand_total ELSE 0 END), 0) AS verified_omset,
            COALESCE(SUM(CASE WHEN status IN ({$verifiedSqlList}) AND channel = 'GT' THEN grand_total ELSE 0 END), 0) AS verified_omset_gt,
            COALESCE(SUM(CASE WHEN status IN ({$verifiedSqlList}) AND channel = 'MT' THEN grand_total ELSE 0 END), 0) AS verified_omset_mt,
            COUNT(CASE WHEN status = 'PENDING_APPROVAL' THEN 1 END) AS pipeline_pending_count,
            COALESCE(SUM(CASE WHEN status = 'PENDING_APPROVAL' THEN grand_total ELSE 0 END), 0) AS pipeline_pending_omset
        ")->first();

        $activeSo = (int) ($row->active_so_count ?? 0);
        $verifiedSo = (int) ($row->verified_so_count ?? 0);
        $verifiedOmset = MoneyMath::roundIdr((float) ($row->verified_omset ?? 0));
        $omsetGt = MoneyMath::roundIdr((float) ($row->verified_omset_gt ?? 0));
        $omsetMt = MoneyMath::roundIdr((float) ($row->verified_omset_mt ?? 0));
        $pipelineCount = (int) ($row->pipeline_pending_count ?? 0);
        $pipelineOmset = MoneyMath::roundIdr((float) ($row->pipeline_pending_omset ?? 0));

        return [
            'total_sales_orders' => $activeSo,
            'verified_sales_orders' => $verifiedSo,
            'total_omset' => $verifiedOmset,
            'verified_omset' => $verifiedOmset,
            'pipeline_pending_count' => $pipelineCount,
            'pipeline_pending_omset' => $pipelineOmset,
            'channel_breakdown' => [
                'general_trade' => [
                    'omset' => $omsetGt,
                    'share_percent' => $verifiedOmset > 0 ? round(($omsetGt / $verifiedOmset) * 100, 2) : 0.0,
                ],
                'modern_trade' => [
                    'omset' => $omsetMt,
                    'share_percent' => $verifiedOmset > 0 ? round(($omsetMt / $verifiedOmset) * 100, 2) : 0.0,
                ],
            ],
        ];
    }

    /**
     * Single-query SQL AR Aging aggregation (100% PostgreSQL & SQLite compatible via date thresholds).
     */
    protected function aggregateArAging(?string $tenantId, ?int $branchId, array $periodMeta): array
    {
        $today = Carbon::today();
        $d30 = $today->copy()->subDays(30)->toDateString();
        $d60 = $today->copy()->subDays(60)->toDateString();
        $d90 = $today->copy()->subDays(90)->toDateString();

        $query = DB::table('invoices')
            ->whereIn('status', ['UNPAID', 'OVERDUE', 'PARTIAL'])
            ->where('balance_due', '>', 0);

        if ($tenantId) {
            $query->where('tenant_id', $tenantId);
        }
        if ($branchId) {
            $query->where('branch_id', $branchId);
        }
        if ($periodMeta['start'] && $periodMeta['end']) {
            $query->whereDate('invoice_date', '>=', $periodMeta['start'])
                  ->whereDate('invoice_date', '<=', $periodMeta['end']);
        }

        $row = $query->selectRaw(
            'COALESCE(SUM(CASE WHEN due_date >= ? THEN balance_due ELSE 0 END), 0) AS aging_0_30,
             COALESCE(SUM(CASE WHEN due_date < ? AND due_date >= ? THEN balance_due ELSE 0 END), 0) AS aging_31_60,
             COALESCE(SUM(CASE WHEN due_date < ? AND due_date >= ? THEN balance_due ELSE 0 END), 0) AS aging_61_90,
             COALESCE(SUM(CASE WHEN due_date < ? THEN balance_due ELSE 0 END), 0) AS aging_over_90,
             COALESCE(SUM(balance_due), 0) AS total_ar',
            [$d30, $d30, $d60, $d60, $d90, $d90]
        )->first();

        $a0 = MoneyMath::roundIdr((float) ($row->aging_0_30 ?? 0));
        $a31 = MoneyMath::roundIdr((float) ($row->aging_31_60 ?? 0));
        $a61 = MoneyMath::roundIdr((float) ($row->aging_61_90 ?? 0));
        $a90 = MoneyMath::roundIdr((float) ($row->aging_over_90 ?? 0));

        return [
            'current_0_to_30_days' => $a0,
            'overdue_31_to_60_days' => $a31,
            'overdue_61_to_90_days' => $a61,
            'overdue_over_90_days' => $a90,
            'total_outstanding_ar' => MoneyMath::roundIdr($a0 + $a31 + $a61 + $a90),
        ];
    }

    /**
     * Operational Action-Required counters with minimal indexed SQL queries (zero N+1).
     */
    protected function aggregateOperationalAlerts(?string $tenantId, ?int $branchId): array
    {
        $today = Carbon::today()->toDateString();
        $plus7 = Carbon::today()->addDays(7)->toDateString();
        $plus30 = Carbon::today()->addDays(30)->toDateString();

        // 1. Sales Orders awaiting approval
        $pendingSoApprovals = (int) DB::table('sales_orders')
            ->where('status', 'PENDING_APPROVAL')
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->count();

        // 2. Pending Giro & Giro due within 7 days
        $giroRow = DB::table('payments')
            ->where('payment_method', 'GIRO')
            ->where('giro_status', 'PENDING')
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->selectRaw(
                'COUNT(*) AS total_pending,
                 COUNT(CASE WHEN giro_due_date IS NOT NULL AND giro_due_date <= ? THEN 1 END) AS due_soon',
                [$plus7]
            )
            ->first();

        // 3. Expired & Critical (<= 30 days) stock batches (excluding BAD_STOCK quarantine warehouses)
        $expiryRow = DB::table('stocks')
            ->join('warehouses', 'stocks.warehouse_id', '=', 'warehouses.id')
            ->where('stocks.qty_on_hand', '>', 0)
            ->where('warehouses.type', '!=', 'BAD_STOCK')
            ->when($tenantId, fn ($q) => $q->where('stocks.tenant_id', $tenantId))
            ->when($branchId, fn ($q) => $q->where('warehouses.branch_id', $branchId))
            ->selectRaw(
                'COUNT(CASE WHEN stocks.expiry_date <= ? THEN 1 END) AS expired_count,
                 COUNT(CASE WHEN stocks.expiry_date > ? AND stocks.expiry_date <= ? THEN 1 END) AS critical_count',
                [$today, $today, $plus30]
            )
            ->first();

        // 4. Low stock products below warehouse_products.min_stock
        $lowStockCount = 0;
        if (Schema::hasTable('warehouse_products')) {
            $stockSub = DB::table('stocks')
                ->selectRaw('warehouse_id, product_id, COALESCE(SUM(qty_on_hand), 0) AS total_qty')
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->groupBy('warehouse_id', 'product_id');

            $lowStockCount = (int) DB::table('warehouse_products')
                ->join('warehouses', 'warehouse_products.warehouse_id', '=', 'warehouses.id')
                ->leftJoinSub($stockSub, 'st', function ($join) {
                    $join->on('st.warehouse_id', '=', 'warehouse_products.warehouse_id')
                         ->on('st.product_id', '=', 'warehouse_products.product_id');
                })
                ->where('warehouse_products.is_active', true)
                ->where('warehouse_products.min_stock', '>', 0)
                ->whereRaw('COALESCE(st.total_qty, 0) < warehouse_products.min_stock')
                ->when($tenantId, fn ($q) => $q->where('warehouse_products.tenant_id', $tenantId))
                ->when($branchId, fn ($q) => $q->where('warehouses.branch_id', $branchId))
                ->count();
        }

        // 5. Stock Transfers awaiting approval or RECEIVED_PARTIAL
        $transferRow = DB::table('stock_transfers')
            ->join('warehouses as fw', 'stock_transfers.from_warehouse_id', '=', 'fw.id')
            ->when($tenantId, fn ($q) => $q->where('stock_transfers.tenant_id', $tenantId))
            ->when($branchId, fn ($q) => $q->where('fw.branch_id', $branchId))
            ->selectRaw("
                COUNT(CASE WHEN stock_transfers.status IN ('SUBMITTED', 'PENDING_APPROVAL') THEN 1 END) AS pending_approval,
                COUNT(CASE WHEN stock_transfers.status = 'RECEIVED_PARTIAL' THEN 1 END) AS received_partial
            ")
            ->first();

        // 6. Pending Temporary Credit Overrides
        $pendingOverrides = 0;
        if (Schema::hasTable('customer_credit_logs')) {
            $pendingOverrides = (int) DB::table('customer_credit_logs')
                ->join('customers', 'customer_credit_logs.customer_id', '=', 'customers.id')
                ->where('customer_credit_logs.change_type', 'TEMPORARY_OVERRIDE')
                ->where('customer_credit_logs.status', 'PENDING')
                ->when($tenantId, fn ($q) => $q->where('customer_credit_logs.tenant_id', $tenantId))
                ->when($branchId, fn ($q) => $q->where('customers.branch_id', $branchId))
                ->count();
        }

        return [
            'pending_so_approvals' => $pendingSoApprovals,
            'pending_giro' => (int) ($giroRow->total_pending ?? 0),
            'giro_due_soon' => (int) ($giroRow->due_soon ?? 0),
            'expired_batches' => (int) ($expiryRow->expired_count ?? 0),
            'critical_batches' => (int) ($expiryRow->critical_count ?? 0),
            'low_stock_items' => $lowStockCount,
            'pending_transfers' => (int) ($transferRow->pending_approval ?? 0),
            'partial_transfers' => (int) ($transferRow->received_partial ?? 0),
            'pending_credit_overrides' => $pendingOverrides,
        ];
    }

    /**
     * Single-query 6-Month Verified Revenue Trend (GT vs MT) compatible with PostgreSQL & SQLite.
     */
    protected function aggregateSixMonthRevenueTrend(?string $tenantId, ?int $branchId): array
    {
        $verifiedSqlList = "'" . implode("','", self::VERIFIED_SO_STATUSES) . "'";
        $months = [];
        $selectParts = [];
        $bindings = [];

        for ($i = 5; $i >= 0; $i--) {
            $mStart = Carbon::today()->startOfMonth()->subMonths($i);
            $mEnd = $mStart->copy()->endOfMonth();
            $idx = 5 - $i;
            $months[] = [
                'idx' => $idx,
                'label' => $mStart->format('M Y'),
                'start' => $mStart->toDateString(),
                'end' => $mEnd->toDateString(),
            ];

            $selectParts[] = "COALESCE(SUM(CASE WHEN order_date >= ? AND order_date <= ? AND channel = 'GT' THEN grand_total ELSE 0 END), 0) AS gt_{$idx}";
            $bindings[] = $mStart->toDateString();
            $bindings[] = $mEnd->toDateString();

            $selectParts[] = "COALESCE(SUM(CASE WHEN order_date >= ? AND order_date <= ? AND channel = 'MT' THEN grand_total ELSE 0 END), 0) AS mt_{$idx}";
            $bindings[] = $mStart->toDateString();
            $bindings[] = $mEnd->toDateString();
        }

        $query = DB::table('sales_orders')
            ->whereRaw("status IN ({$verifiedSqlList})")
            ->whereDate('order_date', '>=', $months[0]['start'])
            ->whereDate('order_date', '<=', $months[5]['end']);

        if ($tenantId) {
            $query->where('tenant_id', $tenantId);
        }
        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        $row = $query->selectRaw(implode(', ', $selectParts), $bindings)->first();

        $labels = [];
        $gtSeries = [];
        $mtSeries = [];
        foreach ($months as $m) {
            $k = $m['idx'];
            $labels[] = $m['label'];
            $gtSeries[] = MoneyMath::roundIdr((float) ($row->{"gt_{$k}"} ?? 0));
            $mtSeries[] = MoneyMath::roundIdr((float) ($row->{"mt_{$k}"} ?? 0));
        }

        return [
            'labels' => $labels,
            'gt' => $gtSeries,
            'mt' => $mtSeries,
        ];
    }

    protected function aggregateEntities(?string $tenantId, ?int $branchId): array
    {
        $warehouses = Warehouse::when($branchId, fn ($q) => $q->where('branch_id', $branchId))->count();
        $customers = Customer::when($branchId, fn ($q) => $q->where('branch_id', $branchId))->count();
        $products = Product::count();

        return [
            'warehouses' => $warehouses,
            'customers' => $customers,
            'products' => $products,
        ];
    }

    /**
     * Fetch 5 latest active Sales Orders (eager-loaded, zero N+1) aligned with active dashboard filters.
     */
    public function getRecentOrders(?int $branchId = null, ?string $period = 'all_time', int $limit = 5)
    {
        $periodMeta = $this->resolvePeriod($period);

        return SalesOrder::with(['customer:id,name', 'branch:id,name'])
            ->whereNotIn('status', ['REJECTED', 'CANCELLED'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($periodMeta['start'] && $periodMeta['end'], function ($q) use ($periodMeta) {
                $q->whereDate('order_date', '>=', $periodMeta['start'])
                  ->whereDate('order_date', '<=', $periodMeta['end']);
            })
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(function (SalesOrder $order) {
                $order->customer_name = $order->customer?->name ?? '-';
                $order->branch_name = $order->branch?->name ?? '-';
                return $order;
            });
    }
}
