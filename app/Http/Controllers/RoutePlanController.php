<?php

namespace App\Http\Controllers;

use App\Domain\Customer\Models\Customer;
use App\Domain\Organization\Models\Branch;
use App\Domain\Tenant\TenantContext;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RoutePlanController extends Controller
{
    public const DAYS_OF_WEEK = [
        'MONDAY' => 'Senin',
        'TUESDAY' => 'Selasa',
        'WEDNESDAY' => 'Rabu',
        'THURSDAY' => 'Kamis',
        'FRIDAY' => 'Jumat',
        'SATURDAY' => 'Sabtu',
    ];

    public const VISIT_FREQUENCIES = [
        'WEEKLY' => 'Mingguan (Setiap Minggu)',
        'BIWEEKLY' => 'Dua Mingguan (2 Minggu Sekali)',
        'MONTHLY' => 'Bulanan (1 Bulan Sekali)',
    ];

    public function index(Request $request)
    {
        $tenantId = TenantContext::getTenantId();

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

        // Fetch mapped stores (route_customers -> customers) grouped by route_id in a single query (zero N+1)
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
            ->limit(15);

        if ($tenantId) {
            $visitsQuery->where('customers.tenant_id', $tenantId);
        }

        $visits = $visitsQuery->get();

        $salesmen = User::when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'role_title', 'branch_id']);

        $branches = Branch::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
        $customers = Customer::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'channel', 'city', 'address']);

        $daysOfWeek = self::DAYS_OF_WEEK;
        $visitFrequencies = self::VISIT_FREQUENCIES;

        return view('routes.index', compact(
            'routes',
            'mappedStoresByRoute',
            'visits',
            'salesmen',
            'branches',
            'customers',
            'daysOfWeek',
            'visitFrequencies'
        ));
    }

    public function store(Request $request)
    {
        $tenantId = TenantContext::getTenantId();
        $request->merge([
            'route_code' => strtoupper(trim((string) $request->input('route_code', ''))),
        ]);

        $validated = $request->validate([
            'branch_id' => $tenantId ? ['required', Rule::exists('branches', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:branches,id'],
            'salesman_id' => $tenantId ? ['required', Rule::exists('users', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:users,id'],
            'route_code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9\-_]+$/'],
            'route_name' => 'required|string|max:100',
            'day_of_week' => ['required', Rule::in(array_keys(self::DAYS_OF_WEEK))],
            'visit_frequency' => ['required', Rule::in(array_keys(self::VISIT_FREQUENCIES))],
        ]);

        DB::table('sales_routes')->insert([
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

        return redirect()->route('routes.index')->with('success', "Jadwal rute {$validated['route_name']} berhasil ditambahkan.");
    }

    public function attachCustomer(Request $request, int $routeId)
    {
        $tenantId = TenantContext::getTenantId();

        // Verify route belongs to current tenant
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
}
