<?php

namespace App\Http\Controllers;

use App\Domain\Security\Models\AuditLog;
use App\Domain\Tenant\TenantContext;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    /**
     * Display audit trail scoped to current tenant with accurate action filtering.
     */
    public function index(Request $request)
    {
        $tenant = TenantContext::getTenant() ?? auth()->user()?->tenant;

        $query = AuditLog::with('user');
        if ($tenant) {
            $query->where('tenant_id', $tenant->id);
        }

        if ($request->filled('action')) {
            $actionFilter = strtoupper($request->action);
            // Match both exact action names and domain-prefixed action names (e.g. CREATE -> *_CREATED, APPROVE -> *_APPROVED)
            $patterns = match ($actionFilter) {
                'CREATE' => ['CREATE', '%CREATED%', '%GENERATED%', '%STARTED%', '%RECORDED%', '%ONBOARDED%'],
                'UPDATE' => ['UPDATE', '%UPDATED%', '%CHANGED%', '%TOGGLED%'],
                'DELETE' => ['DELETE', '%DELETED%', '%REJECTED%'],
                'LOGIN' => ['LOGIN', '%LOGIN%'],
                'APPROVE' => ['APPROVE', '%APPROVED%', '%POSTED%'],
                'ADJUST_STOCK' => ['ADJUST_STOCK', '%OPNAME%', '%TRANSFER%', '%RETURN%'],
                default => [$actionFilter],
            };

            $query->where(function ($q) use ($patterns) {
                foreach ($patterns as $pattern) {
                    if (str_contains($pattern, '%')) {
                        $q->orWhereRaw('UPPER(action) LIKE ?', [$pattern]);
                    } else {
                        $q->orWhereRaw('UPPER(action) = ?', [$pattern]);
                    }
                }
            });
        }

        if ($request->filled('entity_type')) {
            $query->where('entity_type', $request->entity_type);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->user_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = '%' . strtolower($request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(entity_id) LIKE ?', [$search])
                    ->orWhereRaw('LOWER(action) LIKE ?', [$search])
                    ->orWhereRaw('LOWER(COALESCE(ip_address, \'\')) LIKE ?', [$search]);
            });
        }

        $logs = $query->latest('created_at')->paginate(25)->withQueryString();
        $actors = User::when($tenant, fn ($q) => $q->where('tenant_id', $tenant->id))
            ->orderBy('name')
            ->get(['id', 'name', 'role_title']);

        return view('audit.index', compact('logs', 'tenant', 'actors'));
    }
}
