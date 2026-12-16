<?php

namespace App\Http\Controllers;

use App\Domain\Organization\Models\Branch;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Product\Models\Product;
use App\Domain\Security\Services\AuditLoggerService;
use App\Domain\System\Models\SystemOption;
use App\Domain\System\Services\CodeGeneratorService;
use App\Domain\System\Services\SystemOptionService;
use App\Domain\Tenant\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SystemOptionController extends Controller
{
    public function __construct(
        protected CodeGeneratorService $codeGenerator
    ) {}

    public function index(Request $request)
    {
        $groups = SystemOptionService::groups();
        $activeGroup = (string) $request->query('group', 'base_uoms');
        if (!array_key_exists($activeGroup, $groups)) {
            $activeGroup = 'base_uoms';
        }

        $tenantId = TenantContext::getTenantId();
        $effectiveOptions = SystemOptionService::getOptions($activeGroup, $tenantId);
        $dbOverrides = SystemOption::where('group_key', $activeGroup)
            ->where(function ($q) use ($tenantId) {
                $q->whereNull('tenant_id');
                if ($tenantId) {
                    $q->orWhere('tenant_id', $tenantId);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('system_options.index', compact('groups', 'activeGroup', 'effectiveOptions', 'dbOverrides'));
    }

    public function store(Request $request)
    {
        $groups = SystemOptionService::groups();
        $tenantId = TenantContext::getTenantId();

        $validated = $request->validate([
            'group_key' => ['required', 'string', Rule::in(array_keys($groups))],
            'code' => 'required|string|max:100',
            'label' => 'required|string|max:200',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'is_active' => 'nullable|boolean',
            'scope' => 'nullable|in:tenant,global',
        ]);

        // Normalize uppercase codes for structured code groups
        $uppercaseGroups = [
            'base_uoms', 'package_uoms', 'tax_categories', 'warehouse_types',
            'channels', 'sub_channels_gt', 'sub_channels_mt', 'order_types_gt',
            'order_types_mt', 'payment_methods', 'currencies', 'days_of_week',
            'visit_frequencies', 'visit_no_order_reasons', 'opname_reasons',
            'ledger_entry_types', 'ledger_reference_types',
        ];
        $code = trim($validated['code']);
        if (in_array($validated['group_key'], $uppercaseGroups, true)) {
            $code = strtoupper(preg_replace('/\s+/', '_', $code));
        }

        $targetTenantId = ($validated['scope'] ?? 'tenant') === 'global' && auth()->user()?->isSuperAdmin()
            ? null
            : $tenantId;

        $option = SystemOptionService::upsertOption(
            groupKey: $validated['group_key'],
            code: $code,
            label: $validated['label'],
            tenantId: $targetTenantId,
            sortOrder: (int) ($validated['sort_order'] ?? 0),
            isActive: (bool) ($validated['is_active'] ?? true)
        );

        AuditLoggerService::log(
            action: 'SYSTEM_OPTION_UPSERTED',
            entityType: 'SystemOption',
            entityId: (string) $option->id,
            newValues: [
                'group_key' => $option->group_key,
                'code' => $option->code,
                'label' => $option->label,
                'is_active' => $option->is_active,
            ]
        );

        return redirect()->route('master-options.index', ['group' => $validated['group_key']])
            ->with('success', "Opsi dropdown '{$option->label}' ({$option->code}) berhasil disimpan dan cache disegarkan.");
    }

    public function toggle(int $id)
    {
        $tenantId = TenantContext::getTenantId();
        $option = SystemOption::where('id', $id)
            ->where(function ($q) use ($tenantId) {
                if ($tenantId) {
                    $q->where('tenant_id', $tenantId);
                }
                if (auth()->user()?->isSuperAdmin()) {
                    $q->orWhereNull('tenant_id');
                }
            })
            ->firstOrFail();

        $option->update(['is_active' => !$option->is_active]);
        SystemOptionService::invalidate($option->group_key, $option->tenant_id);

        return redirect()->route('master-options.index', ['group' => $option->group_key])
            ->with('success', "Status opsi '{$option->code}' diubah menjadi " . ($option->is_active ? 'Aktif' : 'Nonaktif') . '.');
    }

    public function destroy(int $id)
    {
        $tenantId = TenantContext::getTenantId();
        $option = SystemOption::where('id', $id)
            ->where(function ($q) use ($tenantId) {
                if ($tenantId) {
                    $q->where('tenant_id', $tenantId);
                }
                if (auth()->user()?->isSuperAdmin()) {
                    $q->orWhereNull('tenant_id');
                }
            })
            ->firstOrFail();

        $groupKey = $option->group_key;
        $optionTenant = $option->tenant_id;
        $option->delete();
        SystemOptionService::invalidate($groupKey, $optionTenant);

        return redirect()->route('master-options.index', ['group' => $groupKey])
            ->with('success', 'Override opsi berhasil dihapus dan dikembalikan ke standar sistem.');
    }

    public function flushCache()
    {
        SystemOptionService::invalidateAll(TenantContext::getTenantId());
        return back()->with('success', 'Cache seluruh Master Dropdown & Opsi Sistem berhasil disegarkan.');
    }

    /**
     * Unified JSON API for Auto-Generate Codes, EAN-13 Barcodes, and Batch/Lot Numbers.
     */
    public function generateCodeApi(Request $request)
    {
        $type = strtolower((string) $request->query('type', 'sku'));
        $tenantId = TenantContext::getTenantId() ?? auth()->user()?->tenant_id;

        // Strictly block cross-tenant entity probing on optional reference IDs
        if ($request->filled('warehouse_id') && !Warehouse::whereKey((int) $request->query('warehouse_id'))->exists()) {
            return response()->json(['error' => 'Gudang tidak ditemukan pada perusahaan Anda.'], 404);
        }
        if ($request->filled('product_id') && !Product::whereKey((int) $request->query('product_id'))->exists()) {
            return response()->json(['error' => 'Produk tidak ditemukan pada perusahaan Anda.'], 404);
        }
        if ($request->filled('branch_id') && !Branch::whereKey((int) $request->query('branch_id'))->exists()) {
            return response()->json(['error' => 'Cabang tidak ditemukan pada perusahaan Anda.'], 404);
        }

        return match ($type) {
            'sku', 'product' => response()->json([
                'code' => $this->codeGenerator->generateProductSku(
                    $request->filled('category_id') ? (int) $request->query('category_id') : null,
                    $tenantId
                ),
            ]),
            'barcode', 'ean13' => response()->json([
                'code' => $this->codeGenerator->generateEan13Barcode($tenantId),
                'format' => 'EAN-13',
            ]),
            'batch', 'lot' => response()->json([
                'code' => $this->codeGenerator->generateBatchNumber(
                    (int) $request->query('warehouse_id', 0),
                    (int) $request->query('product_id', 0),
                    $request->query('date'),
                    $tenantId
                ),
            ]),
            'price_list' => response()->json([
                'code' => $this->codeGenerator->generatePriceListCode(
                    (string) $request->query('channel_type', 'GT'),
                    $tenantId
                ),
            ]),
            'warehouse' => response()->json([
                'code' => $this->codeGenerator->generateWarehouseCode(
                    $request->filled('branch_id') ? (int) $request->query('branch_id') : null,
                    $tenantId
                ),
            ]),
            'route' => response()->json([
                'code' => $this->codeGenerator->generateRouteCode(
                    $request->filled('branch_id') ? (int) $request->query('branch_id') : null,
                    (string) $request->query('day_of_week', 'MONDAY'),
                    $tenantId
                ),
            ]),
            'branch' => response()->json([
                'code' => $this->codeGenerator->generateBranchCode($tenantId),
            ]),
            'category' => response()->json([
                'code' => $this->codeGenerator->generateCategoryCode($tenantId),
            ]),
            default => response()->json(['error' => 'Tipe generator kode tidak dikenali.'], 422),
        };
    }
}
