<?php

namespace App\Http\Controllers;

use App\Domain\Customer\Models\Customer;
use App\Domain\Product\Models\Product;
use App\Domain\Security\Services\AuditLoggerService;
use App\Domain\Tenant\TenantContext;
use App\Models\User;
use App\Support\MasterOptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MobileApiController extends Controller
{
    public function issueToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'device_name' => 'nullable|string|max:100',
        ]);

        $user = User::withoutGlobalScopes()
            ->with('tenant')
            ->where('email', $validated['email'])
            ->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau kata sandi tidak sesuai.',
            ], 401);
        }

        if (!$user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda sedang tidak aktif.',
            ], 403);
        }

        if (!$user->isSuperAdmin() && $user->tenant) {
            if ($user->tenant->isSuspended()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Layanan perusahaan sedang ditangguhkan.',
                ], 403);
            }
            if ($user->tenant->isExpired()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Masa langganan perusahaan telah berakhir.',
                ], 402);
            }
        }

        $plainToken = 'sat_' . Str::random(48);
        $expiresAt = now()->addDays(90);

        DB::table('api_access_tokens')->insert([
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
            'name' => trim((string) ($validated['device_name'] ?? 'Mobile Salesman App')),
            'token_hash' => hash('sha256', $plainToken),
            'abilities' => json_encode(['mobile']),
            'expires_at' => $expiresAt,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AuditLoggerService::log(
            action: 'MOBILE_TOKEN_ISSUED',
            entityType: 'User',
            entityId: (string) $user->id,
            newValues: ['device_name' => $validated['device_name'] ?? 'Mobile Salesman App'],
            tenantId: $user->tenant_id
        );

        return response()->json([
            'success' => true,
            'token_type' => 'Bearer',
            'token' => $plainToken,
            'expires_at' => $expiresAt->toIso8601String(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role_title' => $user->role_title,
                'branch_id' => $user->branch_id,
            ],
            'tenant' => $user->tenant ? [
                'id' => $user->tenant->id,
                'code' => $user->tenant->code,
                'name' => $user->tenant->name,
            ] : null,
        ]);
    }

    public function revokeCurrentToken(Request $request): JsonResponse
    {
        $tokenId = $request->attributes->get('api_token_id');
        if ($tokenId) {
            DB::table('api_access_tokens')->where('id', $tokenId)->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Token berhasil dicabut.',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $tenant = TenantContext::getTenant();

        return response()->json([
            'success' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role_title' => $user->role_title,
                'branch_id' => $user->branch_id,
            ],
            'tenant' => $tenant ? [
                'id' => $tenant->id,
                'code' => $tenant->code,
                'name' => $tenant->name,
            ] : null,
        ]);
    }

    public function customers(Request $request): JsonResponse
    {
        $query = Customer::where('is_active', true)->orderBy('name');
        if ($request->filled('search')) {
            $like = '%' . strtolower(trim((string) $request->query('search'))) . '%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw('LOWER(name) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(code) LIKE ?', [$like]);
            });
        }

        return response()->json([
            'success' => true,
            'data' => $query->limit(100)->get([
                'id', 'code', 'name', 'channel', 'sub_channel', 'address', 'city',
                'latitude', 'longitude', 'credit_limit', 'current_credit_used', 'term_of_payment',
            ]),
        ]);
    }

    public function products(Request $request): JsonResponse
    {
        $query = Product::with('units:id,product_id,unit_name,conversion_factor,is_base_unit')
            ->where('is_active', true)
            ->orderBy('name');

        if ($request->filled('search')) {
            $like = '%' . strtolower(trim((string) $request->query('search'))) . '%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw('LOWER(name) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(sku) LIKE ?', [$like]);
            });
        }

        return response()->json([
            'success' => true,
            'data' => $query->limit(100)->get(['id', 'sku', 'barcode', 'name', 'base_uom', 'tax_category', 'tax_rate']),
        ]);
    }

    public function routes(Request $request): JsonResponse
    {
        $tenantId = TenantContext::getTenantId() ?? $request->user()?->tenant_id;
        $user = $request->user();

        $query = DB::table('sales_routes')
            ->join('branches', 'sales_routes.branch_id', '=', 'branches.id')
            ->where('sales_routes.is_active', true)
            ->when($tenantId, fn ($q) => $q->where('branches.tenant_id', $tenantId))
            ->select('sales_routes.id', 'sales_routes.route_code', 'sales_routes.route_name', 'sales_routes.day_of_week', 'sales_routes.visit_frequency', 'sales_routes.salesman_id');

        if ($request->boolean('mine_only') && $user) {
            $query->where('sales_routes.salesman_id', $user->id);
        }

        return response()->json([
            'success' => true,
            'data' => $query->orderBy('sales_routes.day_of_week')->get(),
        ]);
    }

    public function recordVisit(Request $request): JsonResponse
    {
        $tenantId = TenantContext::getTenantId() ?? $request->user()?->tenant_id;
        $noOrderReasons = MasterOptions::options('visit_no_order_reasons');

        $validated = $request->validate([
            'customer_id' => $tenantId ? ['required', Rule::exists('customers', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:customers,id'],
            'route_id' => $tenantId ? ['nullable', 'integer', Rule::exists('sales_routes', 'id')->where('tenant_id', $tenantId)] : ['nullable', 'integer', 'exists:sales_routes,id'],
            'status' => 'required|in:VISITED,NOT_VISITED,SKIP',
            'reason_code' => ['nullable', 'required_if:status,NOT_VISITED,SKIP', Rule::in(array_keys($noOrderReasons))],
            'is_unplanned' => 'nullable|boolean',
            'has_order' => 'nullable|boolean',
            'latitude_in' => 'nullable|numeric|between:-90,90',
            'longitude_in' => 'nullable|numeric|between:-180,180',
            'notes' => 'nullable|string|max:500',
        ]);

        $customer = Customer::findOrFail($validated['customer_id']);
        $isUnplanned = (bool) ($validated['is_unplanned'] ?? false);
        $isInRadius = false;
        $distanceMeters = null;

        if (isset($validated['latitude_in'], $validated['longitude_in']) && $customer->latitude !== null && $customer->longitude !== null) {
            $distanceMeters = RoutePlanController::haversineDistanceMeters(
                (float) $validated['latitude_in'],
                (float) $validated['longitude_in'],
                (float) $customer->latitude,
                (float) $customer->longitude
            );
            $limit = $isUnplanned ? RoutePlanController::UNPLANNED_GEOFENCE_LIMIT_METERS : max(10, (int) ($customer->geofence_radius_meters ?? 100));
            $isInRadius = $distanceMeters <= $limit;
        }

        if ($isUnplanned && $customer->latitude !== null && $customer->longitude !== null) {
            if ($distanceMeters === null || $distanceMeters > RoutePlanController::UNPLANNED_GEOFENCE_LIMIT_METERS) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kunjungan di luar rute wajib berada dalam radius geofence maksimal 50 m dari lokasi toko.',
                ], 422);
            }
        }

        $visitId = DB::table('customer_visits')->insertGetId([
            'salesman_id' => $request->user()->id,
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
            'notes' => $validated['notes'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'visit_id' => $visitId,
            'is_in_radius' => $isInRadius,
            'distance_meters' => $distanceMeters !== null ? round($distanceMeters, 2) : null,
        ], 201);
    }
}
