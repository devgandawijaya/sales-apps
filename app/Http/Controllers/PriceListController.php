<?php

namespace App\Http\Controllers;

use App\Domain\Pricing\Models\PriceList;
use App\Domain\Pricing\Models\PriceListItem;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductUnit;
use App\Domain\Security\Services\AuditLoggerService;
use App\Domain\System\Services\CodeGeneratorService;
use App\Domain\Tenant\TenantContext;
use App\Support\MasterOptions;
use App\Support\SpreadsheetHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PriceListController extends Controller
{
    public function __construct(
        protected CodeGeneratorService $codeGenerator
    ) {}
    public function index(Request $request)
    {
        $query = PriceList::withCount('items');

        if ($request->filled('channel_type')) {
            $query->where('channel_type', $request->channel_type);
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        if ($request->filled('valid_date')) {
            $date = $request->valid_date;
            $query->where('valid_from', '<=', $date)
                ->where(function ($w) use ($date) {
                    $w->whereNull('valid_to')->orWhere('valid_to', '>=', $date);
                });
        }

        if ($request->filled('search')) {
            $search = '%' . strtolower($request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(name) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(code) LIKE ?', [$search])
                  ->orWhereHas('items.product', function ($pq) use ($search) {
                      $pq->whereRaw('LOWER(name) LIKE ?', [$search])
                         ->orWhereRaw('LOWER(sku) LIKE ?', [$search]);
                  });
            });
        }

        $priceLists = $query->orderBy('id', 'asc')->paginate(10)->withQueryString();

        $stats = [
            'total' => PriceList::count(),
            'active' => PriceList::where('is_active', true)->count(),
            'total_items' => PriceListItem::whereHas('priceList')->count(),
            'gt_count' => PriceList::where('channel_type', 'GT')->count(),
            'mt_count' => PriceList::where('channel_type', 'MT')->count(),
        ];

        return view('price_lists.index', compact('priceLists', 'stats'));
    }

    public function create()
    {
        return view('price_lists.create');
    }

    public function store(Request $request)
    {
        $tenantId = TenantContext::getTenantId();
        $codeUnique = $tenantId
            ? Rule::unique('price_lists', 'code')->where('tenant_id', $tenantId)
            : Rule::unique('price_lists', 'code');

        $rawCode = strtoupper(trim((string) $request->input('code', '')));
        if ($rawCode === '') {
            $rawCode = $this->codeGenerator->generatePriceListCode(
                (string) $request->input('channel_type', 'GT'),
                $tenantId
            );
        }

        $request->merge([
            'code' => $rawCode,
            'currency' => strtoupper(trim((string) $request->input('currency', 'IDR'))),
        ]);

        $currencies = MasterOptions::options('currencies');
        $channels = MasterOptions::options('channels');

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9\-_]+$/', $codeUnique],
            'name' => 'required|string|max:100',
            'channel_type' => ['required', Rule::in(array_keys($channels))],
            'currency' => ['required', 'string', Rule::in(array_keys($currencies))],
            'valid_from' => 'required|date',
            'valid_to' => 'nullable|date|after_or_equal:valid_from',
            'require_approval' => 'nullable|boolean',
        ]);

        $requiresApproval = (bool) ($validated['require_approval'] ?? false);

        $priceList = PriceList::create([
            'tenant_id' => \App\Domain\Tenant\TenantContext::getTenantId(),
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'channel_type' => $validated['channel_type'],
            'currency' => strtoupper(trim($validated['currency'])),
            'valid_from' => $validated['valid_from'],
            'valid_to' => $validated['valid_to'] ?? null,
            'is_active' => !$requiresApproval,
            'approval_status' => $requiresApproval ? 'DRAFT' : 'APPROVED',
            'approved_by' => $requiresApproval ? null : auth()->id(),
            'approved_at' => $requiresApproval ? null : now(),
        ]);

        return redirect()->route('price-lists.show', $priceList->id)
            ->with('success', "Daftar harga {$priceList->name} ({$priceList->code}) berhasil dibuat. Silakan tambahkan harga per produk.");
    }

    public function show(Request $request, $id)
    {
        $priceList = PriceList::withCount('items')->findOrFail($id);

        $query = $priceList->items()->with(['product.category', 'productUnit']);

        if ($request->filled('search')) {
            $search = '%' . strtolower($request->search) . '%';
            $query->whereHas('product', function ($q) use ($search) {
                $q->whereRaw('LOWER(name) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(sku) LIKE ?', [$search]);
            });
        }

        $items = $query->orderBy('id', 'asc')->paginate(15)->withQueryString();

        // Ambil semua produk aktif beserta satuannya untuk dropdown tambah item
        $products = Product::where('is_active', true)->with('units')->orderBy('name')->get();

        return view('price_lists.show', compact('priceList', 'items', 'products'));
    }

    public function edit($id)
    {
        $priceList = PriceList::findOrFail($id);
        return view('price_lists.edit', compact('priceList'));
    }

    public function update(Request $request, $id)
    {
        $priceList = PriceList::findOrFail($id);
        $tenantId = TenantContext::getTenantId();
        $codeUnique = $tenantId
            ? Rule::unique('price_lists', 'code')->where('tenant_id', $tenantId)->ignore($id)
            : Rule::unique('price_lists', 'code')->ignore($id);

        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code', ''))),
            'currency' => strtoupper(trim((string) $request->input('currency', 'IDR'))),
        ]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9\-_]+$/', $codeUnique],
            'name' => 'required|string|max:100',
            'channel_type' => 'required|in:GT,MT,WHOLESALE,RETAIL,ALL',
            'currency' => ['required', 'string', Rule::in(array_keys(MasterOptions::CURRENCIES))],
            'valid_from' => 'required|date',
            'valid_to' => 'nullable|date|after_or_equal:valid_from',
            'is_active' => 'required|boolean',
        ]);

        $priceList->update([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'channel_type' => $validated['channel_type'],
            'currency' => strtoupper(trim($validated['currency'])),
            'valid_from' => $validated['valid_from'],
            'valid_to' => $validated['valid_to'] ?? null,
            'is_active' => (bool) $validated['is_active'],
        ]);

        return redirect()->route('price-lists.show', $priceList->id)
            ->with('success', "Informasi daftar harga {$priceList->name} berhasil diperbarui.");
    }

    public function storeItem(Request $request, $id)
    {
        $priceList = PriceList::findOrFail($id);

        $tenantId = TenantContext::getTenantId();
        $validated = $request->validate([
            'product_id' => $tenantId
                ? ['required', Rule::exists('products', 'id')->where('tenant_id', $tenantId)]
                : ['required', 'exists:products,id'],
            'product_unit_id' => 'required|exists:product_units,id',
            'min_quantity' => 'required|integer|min:1',
            'unit_price' => 'required|numeric|min:0',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'discount_percent_2' => 'nullable|numeric|min:0|max:100',
            'discount_nominal' => 'nullable|numeric|min:0',
        ]);

        // Verifikasi bahwa unit milik produk yang dipilih
        $unit = ProductUnit::where('id', $validated['product_unit_id'])
            ->where('product_id', $validated['product_id'])
            ->firstOrFail();

        PriceListItem::updateOrCreate(
            [
                'price_list_id' => $priceList->id,
                'product_id' => $validated['product_id'],
                'product_unit_id' => $unit->id,
                'min_quantity' => $validated['min_quantity'],
            ],
            [
                'unit_price' => $validated['unit_price'],
                'discount_percent' => (float) ($validated['discount_percent'] ?? 0),
                'discount_percent_2' => (float) ($validated['discount_percent_2'] ?? 0),
                'discount_nominal' => (float) ($validated['discount_nominal'] ?? 0),
            ]
        );

        return redirect()->route('price-lists.show', $priceList->id)
            ->with('success', "Harga produk berhasil disimpan ke dalam daftar harga {$priceList->name}.");
    }

    public function downloadItemsImportTemplate(int $id)
    {
        $priceList = PriceList::findOrFail($id);
        $sampleProduct = Product::with('units')->where('is_active', true)->first();
        $sku = $sampleProduct?->sku ?? 'PRD-CONTOH-01';
        $baseUom = $sampleProduct?->base_uom ?? 'PCS';
        $pkgUom = $sampleProduct?->units->firstWhere('is_base_unit', false)?->unit_name ?? 'DUS';

        $headers = ['sku', 'unit_name', 'min_quantity', 'unit_price', 'discount_percent', 'discount_nominal'];
        $rows = [
            [$sku, $baseUom, 1, 15000, 0, 0],
            [$sku, $pkgUom, 5, 340000, 2.5, 0],
        ];

        $binary = SpreadsheetHelper::buildXlsxBinary($headers, $rows);

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Template_Harga_' . $priceList->code . '.xlsx"',
        ]);
    }

    public function importItemsExcel(Request $request, int $id)
    {
        $priceList = PriceList::findOrFail($id);

        $request->validate([
            'import_file' => 'required|file|mimes:xlsx,csv,txt|max:5120',
        ]);

        $file = $request->file('import_file');
        try {
            $parsed = SpreadsheetHelper::readFile($file->getRealPath(), $file->getClientOriginalExtension());
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        if (empty($parsed['rows'])) {
            return back()->with('error', 'Berkas import kosong atau tidak memiliki baris data.');
        }

        $productsBySku = Product::with('units')->get()->keyBy(fn ($p) => strtoupper(trim($p->sku)));

        $inserted = 0;
        $updated = 0;
        $errors = [];

        foreach ($parsed['rows'] as $row) {
            $rowNum = $row['_row_number'] ?? '?';
            $sku = strtoupper(trim($row['sku'] ?? ''));
            $unitName = strtoupper(trim($row['unit_name'] ?? ''));
            $minQty = (int) ($row['min_quantity'] ?? 1);
            $priceRaw = str_replace([',', 'Rp', ' '], '', (string) ($row['unit_price'] ?? ''));
            $discPct = (float) ($row['discount_percent'] ?? 0);
            $discNom = (float) str_replace([',', 'Rp', ' '], '', (string) ($row['discount_nominal'] ?? '0'));

            $rowErrors = [];
            $product = $productsBySku->get($sku);
            if (!$product) {
                $rowErrors[] = "SKU '{$sku}' tidak ditemukan di katalog produk";
            }

            $unit = $product
                ? $product->units->first(fn ($u) => strtoupper(trim($u->unit_name)) === $unitName)
                : null;
            if ($product && !$unit) {
                $rowErrors[] = "Satuan '{$unitName}' belum terdaftar pada produk {$sku}";
            }
            if ($minQty < 1) {
                $rowErrors[] = 'min_quantity minimal 1';
            }
            if ($priceRaw === '' || !is_numeric($priceRaw) || (float) $priceRaw < 0) {
                $rowErrors[] = 'unit_price harus berupa angka >= 0';
            }
            if ($discPct < 0 || $discPct > 100) {
                $rowErrors[] = 'discount_percent harus antara 0 sampai 100';
            }
            if ($discNom < 0) {
                $rowErrors[] = 'discount_nominal tidak boleh negatif';
            }

            if (!empty($rowErrors)) {
                $errors[] = "Baris {$rowNum} ({$sku}/{$unitName}): " . implode('; ', $rowErrors);
                continue;
            }

            $existing = PriceListItem::where('price_list_id', $priceList->id)
                ->where('product_id', $product->id)
                ->where('product_unit_id', $unit->id)
                ->where('min_quantity', $minQty)
                ->first();

            if ($existing) {
                $existing->update([
                    'unit_price' => (float) $priceRaw,
                    'discount_percent' => $discPct,
                    'discount_nominal' => $discNom,
                ]);
                $updated++;
            } else {
                PriceListItem::create([
                    'price_list_id' => $priceList->id,
                    'product_id' => $product->id,
                    'product_unit_id' => $unit->id,
                    'min_quantity' => $minQty,
                    'unit_price' => (float) $priceRaw,
                    'discount_percent' => $discPct,
                    'discount_nominal' => $discNom,
                ]);
                $inserted++;
            }
        }

        $summary = "Import Daftar Harga selesai: {$inserted} item baru, {$updated} diperbarui, " . count($errors) . ' baris gagal.';

        return redirect()->route('price-lists.show', $priceList->id)
            ->with($inserted + $updated > 0 ? 'success' : 'warning', $summary)
            ->with('import_errors', $errors);
    }

    public function destroyItem($id, $itemId)
    {
        $priceList = PriceList::findOrFail($id);
        $item = PriceListItem::where('price_list_id', $priceList->id)->where('id', $itemId)->firstOrFail();
        $item->delete();

        return redirect()->route('price-lists.show', $priceList->id)
            ->with('success', "Item harga berhasil dihapus dari daftar harga.");
    }

    /**
     * Duplicate / Clone a Price List header and all items into a new validity period atomically.
     */
    public function clonePriceList(Request $request, int $id)
    {
        $source = PriceList::with('items')->findOrFail($id);
        $tenantId = TenantContext::getTenantId();

        $validated = $request->validate([
            'name' => 'nullable|string|max:100',
            'valid_from' => 'required|date',
            'valid_to' => 'nullable|date|after_or_equal:valid_from',
            'require_approval' => 'nullable|boolean',
        ]);

        $requiresApproval = (bool) ($validated['require_approval'] ?? true);

        $cloned = DB::transaction(function () use ($source, $tenantId, $validated, $requiresApproval) {
            $newCode = $this->codeGenerator->generatePriceListCode($source->channel_type, $tenantId);
            $newList = PriceList::create([
                'tenant_id' => $tenantId ?? $source->tenant_id,
                'code' => $newCode,
                'name' => !empty($validated['name']) ? trim($validated['name']) : ($source->name . ' (Salinan)'),
                'channel_type' => $source->channel_type,
                'currency' => $source->currency,
                'valid_from' => $validated['valid_from'],
                'valid_to' => $validated['valid_to'] ?? null,
                'is_active' => !$requiresApproval,
                'approval_status' => $requiresApproval ? 'DRAFT' : 'APPROVED',
                'approved_by' => $requiresApproval ? null : auth()->id(),
                'approved_at' => $requiresApproval ? null : now(),
            ]);

            foreach ($source->items as $item) {
                PriceListItem::create([
                    'price_list_id' => $newList->id,
                    'product_id' => $item->product_id,
                    'product_unit_id' => $item->product_unit_id,
                    'min_quantity' => $item->min_quantity,
                    'unit_price' => $item->unit_price,
                    'discount_percent' => $item->discount_percent,
                    'discount_percent_2' => $item->discount_percent_2 ?? 0,
                    'discount_nominal' => $item->discount_nominal,
                ]);
            }

            AuditLoggerService::log(
                action: 'PRICE_LIST_CLONED',
                entityType: 'PriceList',
                entityId: (string) $newList->id,
                newValues: ['source_id' => $source->id, 'new_code' => $newList->code, 'items_copied' => $source->items->count()]
            );

            return $newList;
        });

        return redirect()->route('price-lists.show', $cloned->id)
            ->with('success', "Daftar harga berhasil disalin ke {$cloned->name} ({$cloned->code}) beserta {$source->items->count()} item.");
    }

    public function submitApproval(int $id)
    {
        $priceList = PriceList::findOrFail($id);
        $priceList->update(['approval_status' => 'PENDING_APPROVAL', 'rejection_reason' => null]);

        return redirect()->route('price-lists.show', $priceList->id)
            ->with('success', "Daftar harga {$priceList->code} berhasil diajukan untuk persetujuan.");
    }

    public function approve(int $id)
    {
        $priceList = PriceList::findOrFail($id);
        $priceList->update([
            'approval_status' => 'APPROVED',
            'is_active' => true,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'rejection_reason' => null,
        ]);

        AuditLoggerService::log(
            action: 'PRICE_LIST_APPROVED',
            entityType: 'PriceList',
            entityId: (string) $priceList->id,
            newValues: ['code' => $priceList->code, 'approval_status' => 'APPROVED']
        );

        return redirect()->route('price-lists.show', $priceList->id)
            ->with('success', "Daftar harga {$priceList->code} telah disetujui dan berlaku aktif.");
    }

    public function reject(Request $request, int $id)
    {
        $validated = $request->validate(['reason' => 'required|string|min:5|max:300']);
        $priceList = PriceList::findOrFail($id);
        $priceList->update([
            'approval_status' => 'REJECTED',
            'is_active' => false,
            'rejection_reason' => $validated['reason'],
        ]);

        return redirect()->route('price-lists.show', $priceList->id)
            ->with('warning', "Daftar harga {$priceList->code} ditolak.");
    }

    public function destroy($id)
    {
        $priceList = PriceList::findOrFail($id);

        if ($priceList->customers()->exists()) {
            $priceList->update(['is_active' => false]);
            return redirect()->route('price-lists.index')
                ->with('info', "Daftar harga {$priceList->name} sedang digunakan oleh pelanggan, sehingga statusnya dinonaktifkan.");
        }

        $name = $priceList->name;
        $priceList->items()->delete();
        $priceList->delete();

        return redirect()->route('price-lists.index')
            ->with('success', "Daftar harga {$name} berhasil dihapus.");
    }
}
