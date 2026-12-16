<?php

namespace App\Http\Controllers;

use App\Domain\Customer\Models\Customer;
use App\Domain\Organization\Models\Branch;
use App\Domain\Security\Services\AuditLoggerService;
use App\Domain\System\Services\CodeGeneratorService;
use App\Domain\Tenant\TenantContext;
use App\Models\User;
use App\Support\MasterOptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RoutePlanController extends Controller
{
    public const DAYS_OF_WEEK = MasterOptions::DAYS_OF_WEEK;
    public const VISIT_FREQUENCIES = MasterOptions::VISIT_FREQUENCIES;
    public const UNPLANNED_GEOFENCE_LIMIT_METERS = 50.0;

    public function __construct(
        protected CodeGeneratorService $codeGenerator
    ) {}

    public function index(Request $request)
    {
        $tenantId = TenantContext::getTenantId() ?? auth()->user()?->tenant_id;

        $routesQuery = DB::table('sales_routes')
            ->join('users', 'sales_routes.salesman_id', '=', 'users.id')
            ->join('branches', 'sales_routes.branch_id', '=', 'branches.id')
            ->select(
                'sales_routes.*',
                'users.name as salesman_name',
                'users.phone as salesman_phone',
                'branches.name as branch_name'
            );

        if ($tenantId) {
            $routesQuery->where('branches.tenant_id', $tenantId);
        }

        if ($request->filled('salesman_id')) {
            $routesQuery->where('sales_routes.salesman_id', (int) $request->salesman_id);
        }

        if ($request->filled('day_of_week')) {
            $routesQuery->where('sales_routes.day_of_week', strtoupper((string) $request->day_of_week));
        }

        if ($request->filled('search')) {
            $search = '%' . strtolower($request->search) . '%';
            $routesQuery->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(sales_routes.route_name) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(sales_routes.route_code) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(users.name) LIKE ?', [$search]);
            });
        }

        $routes = $routesQuery->orderBy('sales_routes.day_of_week')->orderBy('sales_routes.route_name')->get();

        // Fetch mapped stores (route_customers -> customers) grouped by route_id in a single query
        $routeIds = $routes->pluck('id')->all();
        $mappedStoresByRoute = collect();
        if (!empty($routeIds)) {
            $mappedStoresByRoute = DB::table('route_customers')
                ->join('customers', 'route_customers.customer_id', '=', 'customers.id')
                ->whereIn('route_customers.route_id', $routeIds)
                ->select(
                    'route_customers.route_id',
                    'route_customers.customer_id',
                    'route_customers.sequence_order',
                    'customers.code as customer_code',
                    'customers.name as customer_name',
                    'customers.channel',
                    'customers.sub_channel',
                    'customers.address',
                    'customers.city',
                    'customers.phone',
                    'customers.latitude',
                    'customers.longitude',
                    'customers.is_active'
                )
                ->orderBy('route_customers.sequence_order')
                ->get()
                ->groupBy('route_id');
        }

        $visitsQuery = DB::table('customer_visits')
            ->join('customers', 'customer_visits.customer_id', '=', 'customers.id')
            ->join('users', 'customer_visits.salesman_id', '=', 'users.id')
            ->select(
                'customer_visits.*',
                'customers.name as customer_name',
                'customers.address as customer_address',
                'users.name as salesman_name'
            )
            ->orderBy('customer_visits.check_in_at', 'desc')
            ->limit(25);

        if ($tenantId) {
            $visitsQuery->where('customers.tenant_id', $tenantId);
        }

        $visits = $visitsQuery->get();

        // Compute Visit KPI Summary per Salesman: Target vs Actual, Strike Rate & Effective Call
        $kpiMonthStart = now()->startOfMonth()->toDateString();
        $allMonthlyVisits = DB::table('customer_visits')
            ->join('customers', 'customer_visits.customer_id', '=', 'customers.id')
            ->when($tenantId, fn ($q) => $q->where('customers.tenant_id', $tenantId))
            ->whereDate('customer_visits.visit_date', '>=', $kpiMonthStart)
            ->select('customer_visits.salesman_id', 'customer_visits.status', 'customer_visits.has_order', 'customer_visits.is_unplanned')
            ->get();

        $salesmen = User::when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'role_title', 'branch_id']);

        $kpiBySalesman = [];
        $totalTarget = 0;
        $totalVisited = 0;
        $totalEffective = 0;

        foreach ($routes->groupBy('salesman_id') as $sId => $sRoutes) {
            $targetCount = 0;
            foreach ($sRoutes as $r) {
                $targetCount += ($mappedStoresByRoute->get($r->id)?->count() ?? 0);
            }
            $sVisits = $allMonthlyVisits->where('salesman_id', $sId);
            $actualVisited = $sVisits->where('status', 'VISITED')->count();
            $effectiveCalls = $sVisits->where('status', 'VISITED')->where('has_order', true)->count();
            $unplannedCount = $sVisits->where('is_unplanned', true)->count();

            $strikeRate = $targetCount > 0 ? round(min(100, ($actualVisited / $targetCount) * 100), 1) : 0.0;
            $effectiveCallRate = $actualVisited > 0 ? round(($effectiveCalls / $actualVisited) * 100, 1) : 0.0;

            $kpiBySalesman[] = [
                'salesman_id' => $sId,
                'salesman_name' => $sRoutes->first()->salesman_name ?? '-',
                'route_count' => $sRoutes->count(),
                'target_visits' => $targetCount,
                'actual_visits' => $actualVisited,
                'effective_calls' => $effectiveCalls,
                'unplanned_visits' => $unplannedCount,
                'strike_rate_pct' => $strikeRate,
                'effective_call_pct' => $effectiveCallRate,
            ];

            $totalTarget += $targetCount;
            $totalVisited += $actualVisited;
            $totalEffective += $effectiveCalls;
        }

        $kpiSummary = [
            'target_visits' => $totalTarget,
            'actual_visits' => $totalVisited,
            'effective_calls' => $totalEffective,
            'strike_rate_pct' => $totalTarget > 0 ? round(min(100, ($totalVisited / $totalTarget) * 100), 1) : 0.0,
            'effective_call_pct' => $totalVisited > 0 ? round(($totalEffective / $totalVisited) * 100, 1) : 0.0,
        ];

        $branches = Branch::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
        $customers = Customer::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'channel', 'city', 'address', 'latitude', 'longitude']);

        $daysOfWeek = MasterOptions::options('days_of_week');
        $visitFrequencies = MasterOptions::options('visit_frequencies');
        $noOrderReasons = MasterOptions::options('visit_no_order_reasons');

        return view('routes.index', compact(
            'routes',
            'mappedStoresByRoute',
            'visits',
            'salesmen',
            'branches',
            'customers',
            'daysOfWeek',
            'visitFrequencies',
            'noOrderReasons',
            'kpiSummary',
            'kpiBySalesman'
        ));
    }

    public function store(Request $request)
    {
        $tenantId = TenantContext::getTenantId() ?? auth()->user()?->tenant_id;
        $rawCode = strtoupper(trim((string) $request->input('route_code', '')));
        if ($rawCode === '') {
            $rawCode = $this->codeGenerator->generateRouteCode(
                $request->filled('branch_id') ? (int) $request->input('branch_id') : null,
                (string) $request->input('day_of_week', 'MONDAY'),
                $tenantId
            );
        }
        $request->merge(['route_code' => $rawCode]);

        $daysOfWeek = MasterOptions::options('days_of_week');
        $visitFrequencies = MasterOptions::options('visit_frequencies');
        $routeCodeUnique = $tenantId
            ? Rule::unique('sales_routes', 'route_code')->where('tenant_id', $tenantId)
            : Rule::unique('sales_routes', 'route_code');

        $validated = $request->validate([
            'branch_id' => $tenantId ? ['required', Rule::exists('branches', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:branches,id'],
            'salesman_id' => $tenantId ? ['required', Rule::exists('users', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:users,id'],
            'route_code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9\-_]+$/', $routeCodeUnique],
            'route_name' => 'required|string|max:100',
            'day_of_week' => ['required', Rule::in(array_keys($daysOfWeek))],
            'visit_frequency' => ['required', Rule::in(array_keys($visitFrequencies))],
        ]);

        DB::table('sales_routes')->insert([
            'tenant_id' => $tenantId,
            'branch_id' => (int) $validated['branch_id'],
            'salesman_id' => (int) $validated['salesman_id'],
            'route_code' => $validated['route_code'],
            'route_name' => trim($validated['route_name']),
            'day_of_week' => $validated['day_of_week'],
            'visit_frequency' => $validated['visit_frequency'],
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('routes.index')->with('success', "Jadwal rute {$validated['route_name']} ({$validated['route_code']}) berhasil ditambahkan.");
    }

    public function attachCustomer(Request $request, int $routeId)
    {
        $tenantId = TenantContext::getTenantId();

        $route = DB::table('sales_routes')
            ->join('branches', 'sales_routes.branch_id', '=', 'branches.id')
            ->where('sales_routes.id', $routeId)
            ->when($tenantId, fn ($q) => $q->where('branches.tenant_id', $tenantId))
            ->select('sales_routes.*')
            ->first();

        if (!$route) {
            abort(404, 'Jadwal rute tidak ditemukan.');
        }

        $validated = $request->validate([
            'customer_id' => $tenantId ? ['required', Rule::exists('customers', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:customers,id'],
            'sequence_order' => 'required|integer|min:1|max:500',
        ]);

        DB::table('route_customers')->updateOrInsert(
            [
                'route_id' => $routeId,
                'customer_id' => (int) $validated['customer_id'],
            ],
            [
                'sequence_order' => (int) $validated['sequence_order'],
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return redirect()->route('routes.index')->with('success', "Toko berhasil dipetakan ke rute {$route->route_name} (Urutan #{$validated['sequence_order']}).");
    }

    public function detachCustomer(int $routeId, int $customerId)
    {
        $tenantId = TenantContext::getTenantId();
        $route = DB::table('sales_routes')
            ->join('branches', 'sales_routes.branch_id', '=', 'branches.id')
            ->where('sales_routes.id', $routeId)
            ->when($tenantId, fn ($q) => $q->where('branches.tenant_id', $tenantId))
            ->first();

        if (!$route) {
            abort(404, 'Jadwal rute tidak ditemukan.');
        }

        DB::table('route_customers')
            ->where('route_id', $routeId)
            ->where('customer_id', $customerId)
            ->delete();

        return redirect()->route('routes.index')->with('success', 'Toko berhasil dihapus dari jadwal kunjungan rute.');
    }

    /**
     * Optimize store sequence_order on a route using Nearest-Neighbor Haversine GPS distance sorting.
     */
    public function optimizeSequence(Request $request, int $routeId)
    {
        $tenantId = TenantContext::getTenantId();
        $route = DB::table('sales_routes')
            ->join('branches', 'sales_routes.branch_id', '=', 'branches.id')
            ->where('sales_routes.id', $routeId)
            ->when($tenantId, fn ($q) => $q->where('branches.tenant_id', $tenantId))
            ->select('sales_routes.*')
            ->first();

        if (!$route) {
            abort(404, 'Jadwal rute tidak ditemukan.');
        }

        $stops = DB::table('route_customers')
            ->join('customers', 'route_customers.customer_id', '=', 'customers.id')
            ->where('route_customers.route_id', $routeId)
            ->select('route_customers.customer_id', 'route_customers.sequence_order', 'customers.latitude', 'customers.longitude')
            ->orderBy('route_customers.sequence_order')
            ->get();

        if ($stops->count() < 2) {
            return redirect()->route('routes.index')->with('info', 'Minimal 2 toko diperlukan untuk optimasi urutan GPS.');
        }

        $withCoords = $stops->filter(fn ($s) => $s->latitude !== null && $s->longitude !== null)->values()->all();
        $withoutCoords = $stops->filter(fn ($s) => $s->latitude === null || $s->longitude === null)->values()->all();

        $ordered = [];
        if (!empty($withCoords)) {
            $startLat = $request->filled('start_lat') ? (float) $request->input('start_lat') : (float) $withCoords[0]->latitude;
            $startLon = $request->filled('start_lon') ? (float) $request->input('start_lon') : (float) $withCoords[0]->longitude;

            $remaining = $withCoords;
            $currLat = $startLat;
            $currLon = $startLon;

            while (!empty($remaining)) {
                $nearestIdx = 0;
                $nearestDist = PHP_FLOAT_MAX;
                foreach ($remaining as $idx => $stop) {
                    $d = self::haversineDistanceMeters($currLat, $currLon, (float) $stop->latitude, (float) $stop->longitude);
                    if ($d < $nearestDist) {
                        $nearestDist = $d;
                        $nearestIdx = $idx;
                    }
                }
                $picked = $remaining[$nearestIdx];
                $ordered[] = $picked;
                $currLat = (float) $picked->latitude;
                $currLon = (float) $picked->longitude;
                array_splice($remaining, $nearestIdx, 1);
            }
        }

        foreach ($withoutCoords as $stop) {
            $ordered[] = $stop;
        }

        DB::transaction(function () use ($routeId, $ordered) {
            foreach ($ordered as $idx => $stop) {
                DB::table('route_customers')
                    ->where('route_id', $routeId)
                    ->where('customer_id', $stop->customer_id)
                    ->update(['sequence_order' => $idx + 1, 'updated_at' => now()]);
            }
        });

        return redirect()->route('routes.index')
            ->with('success', "Urutan kunjungan rute {$route->route_name} berhasil dioptimalkan berdasarkan jarak GPS terdekat (" . count($withCoords) . ' toko berkoordinat).');
    }

    /**
     * Record a store visit (including no-order / toko tutup + reschedule & unplanned visit with < 50m GPS geofence).
     */
    public function recordVisit(Request $request)
    {
        $tenantId = TenantContext::getTenantId() ?? auth()->user()?->tenant_id;
        $noOrderReasons = MasterOptions::options('visit_no_order_reasons');

        $validated = $request->validate([
            'customer_id' => $tenantId ? ['required', Rule::exists('customers', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:customers,id'],
            'route_id' => $tenantId ? ['nullable', 'integer', Rule::exists('sales_routes', 'id')->where('tenant_id', $tenantId)] : ['nullable', 'integer', 'exists:sales_routes,id'],
            'status' => 'required|in:VISITED,NOT_VISITED,SKIP',
            'reason_code' => ['nullable', 'required_if:status,NOT_VISITED,SKIP', Rule::in(array_keys($noOrderReasons))],
            'is_unplanned' => 'nullable|boolean',
            'has_order' => 'nullable|boolean',
            'rescheduled_date' => 'nullable|date|after_or_equal:today',
            'latitude_in' => 'nullable|numeric|between:-90,90',
            'longitude_in' => 'nullable|numeric|between:-180,180',
            'notes' => 'nullable|string|max:500',
        ]);

        $customer = Customer::findOrFail($validated['customer_id']);
        $isUnplanned = (bool) ($validated['is_unplanned'] ?? false);
        $isInRadius = false;
        $distanceMeters = null;

        if (
            isset($validated['latitude_in'], $validated['longitude_in'])
            && $customer->latitude !== null
            && $customer->longitude !== null
        ) {
            $distanceMeters = self::haversineDistanceMeters(
                (float) $validated['latitude_in'],
                (float) $validated['longitude_in'],
                (float) $customer->latitude,
                (float) $customer->longitude
            );
            $allowedRadius = $isUnplanned
                ? self::UNPLANNED_GEOFENCE_LIMIT_METERS
                : max(10, (int) ($customer->geofence_radius_meters ?? 100));
            $isInRadius = $distanceMeters <= $allowedRadius;
        }

        // Strict < 50m geofence enforcement for unplanned visits when customer has GPS coordinates
        if ($isUnplanned && $customer->latitude !== null && $customer->longitude !== null) {
            if ($distanceMeters === null) {
                return back()->withInput()->with('error', 'Kunjungan di luar rute (Unplanned Visit) wajib menyertakan koordinat GPS check-in (radius maksimal 50 m).');
            }
            if ($distanceMeters > self::UNPLANNED_GEOFENCE_LIMIT_METERS) {
                return back()->withInput()->with('error', 'Kunjungan di luar rute ditolak: posisi GPS berada ' . round($distanceMeters, 1) . ' m dari lokasi toko (melebihi batas geofence 50 m).');
            }
        }

        $visitId = DB::table('customer_visits')->insertGetId([
            'salesman_id' => auth()->id() ?? 1,
            'customer_id' => $customer->id,
            'route_id' => $isUnplanned ? null : ($validated['route_id'] ?? null),
            'visit_date' => now()->toDateString(),
            'check_in_at' => now(),
            'check_out_at' => now(),
            'latitude_in' => $validated['latitude_in'] ?? null,
            'longitude_in' => $validated['longitude_in'] ?? null,
            'is_in_radius' => $isInRadius,
            'distance_meters' => $distanceMeters !== null ? round($distanceMeters, 2) : null,
            'is_unplanned' => $isUnplanned,
            'has_order' => $validated['status'] === 'VISITED' && (bool) ($validated['has_order'] ?? false),
            'status' => $validated['status'],
            'reason_code' => $validated['reason_code'] ?? null,
            'rescheduled_date' => $validated['rescheduled_date'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AuditLoggerService::log(
            action: 'CUSTOMER_VISIT_RECORDED',
            entityType: 'CustomerVisit',
            entityId: (string) $visitId,
            newValues: [
                'customer_id' => $customer->id,
                'status' => $validated['status'],
                'is_unplanned' => $isUnplanned,
                'has_order' => $validated['status'] === 'VISITED' && (bool) ($validated['has_order'] ?? false),
                'reason_code' => $validated['reason_code'] ?? null,
                'rescheduled_date' => $validated['rescheduled_date'] ?? null,
                'is_in_radius' => $isInRadius,
                'distance_meters' => $distanceMeters !== null ? round($distanceMeters, 1) : null,
            ]
        );

        $geoMsg = $distanceMeters !== null
            ? ($isInRadius ? ' (GPS terverifikasi dalam radius: ' . round($distanceMeters) . ' m)' : ' (Di luar radius geofence: ' . round($distanceMeters) . ' m)')
            : '';

        return redirect()->route('routes.index')
            ->with('success', "Kunjungan ke {$customer->name} berhasil dicatat dengan status {$validated['status']}{$geoMsg}.");
    }

    /**
     * Calculate great-circle distance in meters using the Haversine formula.
     */
    public static function haversineDistanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        return 2 * $earthRadius * asin(min(1.0, sqrt($a)));
    }
}
