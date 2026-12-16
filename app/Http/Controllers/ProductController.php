<?php

namespace App\Http\Controllers;

use App\Domain\Organization\Models\Warehouse;
use App\Domain\Product\Models\Category;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductImage;
use App\Domain\Product\Models\ProductPromotion;
use App\Domain\Product\Models\ProductUnit;
use App\Domain\System\Services\CodeGeneratorService;
use App\Domain\Tenant\TenantContext;
use App\Support\MasterOptions;
use App\Support\SpreadsheetHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function __construct(
        protected CodeGeneratorService $codeGenerator
    ) {}
    public function index(Request $request)
    {
        $query = Product::with(['category', 'units', 'images', 'stocks.warehouse:id,code,name']);

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('base_uom')) {
            $query->where('base_uom', strtoupper(trim((string) $request->base_uom)));
        }

        if ($request->filled('warehouse_id')) {
            $whId = (int) $request->warehouse_id;
            $query->where(function ($q) use ($whId) {
                $q->whereHas('stocks', fn ($sq) => $sq->where('warehouse_id', $whId))
                  ->orWhereHas('warehouseMappings', fn ($mq) => $mq->where('warehouse_id', $whId));
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        if ($request->filled('search')) {
            $search = '%' . strtolower($request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(name) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(sku) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(brand) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(barcode) LIKE ?', [$search]);
            });
        }

        $products = $query->orderBy('id', 'desc')->paginate(12)->withQueryString();

        $stats = [
            'total' => Product::count(),
            'active' => Product::where('is_active', true)->count(),
            'categories' => Category::visibleToTenant()->where('is_active', true)->count(),
            'total_stock_units' => (int) \App\Domain\Inventory\Models\Stock::sum('qty_on_hand'),
        ];

        $categories = Category::visibleToTenant()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'type']);
        $baseUoms = MasterOptions::options('base_uoms');
        $promotions = ProductPromotion::with(['triggerProduct:id,sku,name', 'bonusProduct:id,sku,name'])
            ->where('is_active', true)
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return view('products.index', compact('products', 'stats', 'categories', 'warehouses', 'baseUoms', 'promotions'));
    }

    public function create()
    {
        $categories = Category::visibleToTenant()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $existingBrands = Product::whereNotNull('brand')
            ->where('brand', '!=', '')
            ->distinct()
            ->orderBy('brand')
            ->pluck('brand');
        $baseUoms = MasterOptions::options('base_uoms');
        $packageUoms = MasterOptions::options('package_uoms');
        $taxCategories = MasterOptions::options('tax_categories');

        return view('products.create', compact('categories', 'existingBrands', 'baseUoms', 'packageUoms', 'taxCategories'));
    }

    public function store(Request $request)
    {
        $tenantId = TenantContext::getTenantId();
        $skuUnique = $tenantId
            ? Rule::unique('products', 'sku')->where('tenant_id', $tenantId)
            : Rule::unique('products', 'sku');
        $barcodeUnique = $tenantId
            ? Rule::unique('products', 'barcode')->where('tenant_id', $tenantId)
            : Rule::unique('products', 'barcode');

        // Auto-generate SKU and valid EAN-13 barcode when omitted
        $rawSku = strtoupper(trim((string) $request->input('sku', '')));
        if ($rawSku === '') {
            $rawSku = $this->codeGenerator->generateProductSku(
                $request->filled('category_id') ? (int) $request->input('category_id') : null,
                $tenantId
            );
        }

        $rawBarcode = trim((string) $request->input('barcode', ''));
        if ($rawBarcode === '' && $request->boolean('auto_barcode', true)) {
            $rawBarcode = $this->codeGenerator->generateEan13Barcode($tenantId);
        }

        // Normalize UOM inputs to uppercase before validation
        $request->merge([
            'sku' => $rawSku,
            'barcode' => $rawBarcode !== '' ? $rawBarcode : null,
            'base_uom' => strtoupper(trim((string) $request->input('base_uom', ''))),
        ]);

        if (is_array($request->input('units'))) {
            $normalizedUnits = [];
            foreach ($request->input('units') as $k => $u) {
                if (is_array($u) && isset($u['unit_name'])) {
                    $u['unit_name'] = strtoupper(trim((string) $u['unit_name']));
                }
                if (is_array($u) && isset($u['parent_unit_name'])) {
                    $u['parent_unit_name'] = strtoupper(trim((string) $u['parent_unit_name']));
                }
                $normalizedUnits[$k] = $u;
            }
            $request->merge(['units' => $normalizedUnits]);
        }

        $taxCategories = MasterOptions::options('tax_categories');

        $categoryRule = $tenantId
            ? ['required', Rule::exists('categories', 'id')->where(fn ($q) => $q->whereNull('tenant_id')->orWhere('tenant_id', $tenantId))]
            : ['required', 'exists:categories,id'];

        $validated = $request->validate([
            'name' => 'required|string|max:200',
            'sku' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9\-_]+$/', $skuUnique],
            'barcode' => ['nullable', 'string', 'max:50', $barcodeUnique],
            'category_id' => $categoryRule,
            'brand' => 'nullable|string|max:100',
            'base_uom' => ['required', 'string', 'max:20', Rule::in(MasterOptions::allUomCodes())],
            'cost_price' => 'required|numeric|min:0',
            'tax_category' => ['nullable', 'string', Rule::in(array_keys($taxCategories))],
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'weight_gram' => 'nullable|numeric|min:0',
            'volume_cbm' => 'nullable|numeric|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'gallery' => 'nullable|array|max:5',
            'gallery.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
            'units' => 'nullable|array',
            'units.*.unit_name' => ['nullable', 'string', 'max:30', Rule::in(MasterOptions::allUomCodes())],
            'units.*.parent_unit_name' => ['nullable', 'string', 'max:30', Rule::in(MasterOptions::allUomCodes())],
            'units.*.conversion_to_parent' => 'nullable|integer|min:2',
            'units.*.conversion_factor' => 'nullable|integer|min:2',
            'units.*.barcode' => 'nullable|string|max:50',
        ]);

        $baseUomUpper = strtoupper(trim($validated['base_uom']));
        $taxCategory = strtoupper((string) ($validated['tax_category'] ?? 'PPN'));
        $isTaxable = $taxCategory === 'PPN';
        $taxRate = $isTaxable ? (float) ($validated['tax_rate'] ?? 11.00) : 0.00;

        DB::transaction(function () use ($validated, $baseUomUpper, $taxCategory, $isTaxable, $taxRate, $request) {
            $barcode = !empty($validated['barcode']) ? trim($validated['barcode']) : null;
            $brand = !empty($validated['brand']) ? trim($validated['brand']) : null;

            $product = Product::create([
                'tenant_id' => TenantContext::getTenantId(),
                'category_id' => $validated['category_id'],
                'sku' => strtoupper(trim($validated['sku'])),
                'barcode' => $barcode,
                'name' => trim($validated['name']),
                'brand' => $brand,
                'base_uom' => $baseUomUpper,
                'cost_price' => $validated['cost_price'],
                'is_taxable' => $isTaxable,
                'tax_category' => $taxCategory,
                'tax_rate' => $taxRate,
                'weight_gram' => $validated['weight_gram'] ?? 0,
                'volume_cbm' => $validated['volume_cbm'] ?? 0,
                'is_active' => true,
            ]);

            $this->storeProductImages($product, $request);

            // Selalu pastikan Base Unit (Level 1) terdaftar dengan faktor konversi 1
            $baseUnit = ProductUnit::create([
                'product_id' => $product->id,
                'parent_unit_id' => null,
                'unit_name' => $baseUomUpper,
                'conversion_factor' => 1,
                'conversion_to_parent' => 1,
                'barcode' => $barcode,
                'is_base_unit' => true,
                'hierarchy_level' => 1,
            ]);

            // Daftarkan hierarki satuan bertingkat (> 2 level: misal PCS -> PAK -> KARTON)
            $unitRegistry = [$baseUomUpper => $baseUnit];
            if (!empty($validated['units'])) {
                foreach ($validated['units'] as $u) {
                    $uName = strtoupper(trim($u['unit_name'] ?? ''));
                    if ($uName === '' || $uName === $baseUomUpper) {
                        continue;
                    }

                    $parentName = strtoupper(trim($u['parent_unit_name'] ?? ''));
                    $parentUnit = ($parentName !== '' && isset($unitRegistry[$parentName]))
                        ? $unitRegistry[$parentName]
                        : $baseUnit;

                    $convToParent = !empty($u['conversion_to_parent']) ? (int) $u['conversion_to_parent'] : null;
                    if ($convToParent && $convToParent >= 2) {
                        $cumulativeFactor = $convToParent * max(1, (int) $parentUnit->conversion_factor);
                    } else {
                        $cumulativeFactor = (int) ($u['conversion_factor'] ?? 1);
                        $convToParent = max(1, (int) round($cumulativeFactor / max(1, (int) $parentUnit->conversion_factor)));
                    }

                    if ($cumulativeFactor < 2) {
                        continue;
                    }

                    $createdUnit = ProductUnit::updateOrCreate(
                        ['product_id' => $product->id, 'unit_name' => $uName],
                        [
                            'parent_unit_id' => $parentUnit->id,
                            'conversion_factor' => $cumulativeFactor,
                            'conversion_to_parent' => $convToParent,
                            'barcode' => !empty($u['barcode']) ? trim($u['barcode']) : null,
                            'is_base_unit' => false,
                            'hierarchy_level' => ((int) $parentUnit->hierarchy_level) + 1,
                        ]
                    );
                    $unitRegistry[$uName] = $createdUnit;
                }
            }
        });

        return redirect()->route('products.index')->with('success', "Produk {$validated['name']} ({$validated['sku']}) berhasil ditambahkan ke katalog.");
    }

    public function show($id)
    {
        $product = Product::with([
            'category',
            'units',
            'images',
            'stocks.warehouse',
            'warehouseMappings.warehouse',
            'priceListItems.priceList',
            'priceListItems.productUnit',
        ])->findOrFail($id);

        return view('products.show', compact('product'));
    }

    public function edit($id)
    {
        $product = Product::with(['units', 'images'])->findOrFail($id);
        $categories = Category::visibleToTenant()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $existingBrands = Product::whereNotNull('brand')
            ->where('brand', '!=', '')
            ->distinct()
            ->orderBy('brand')
            ->pluck('brand');
        $baseUoms = MasterOptions::withExisting(MasterOptions::options('base_uoms'), $product->base_uom);
        $packageUoms = MasterOptions::options('package_uoms');
        $taxCategories = MasterOptions::options('tax_categories');
        $hasStockOrTransactions = $product->stocks()->exists() || $product->salesOrderItems()->exists();

        return view('products.edit', compact('product', 'categories', 'existingBrands', 'baseUoms', 'packageUoms', 'taxCategories', 'hasStockOrTransactions'));
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $tenantId = TenantContext::getTenantId();
        $skuUnique = $tenantId
            ? Rule::unique('products', 'sku')->where('tenant_id', $tenantId)->ignore($id)
            : Rule::unique('products', 'sku')->ignore($id);
        $barcodeUnique = $tenantId
            ? Rule::unique('products', 'barcode')->where('tenant_id', $tenantId)->ignore($id)
            : Rule::unique('products', 'barcode')->ignore($id);

        $request->merge([
            'sku' => strtoupper(trim((string) $request->input('sku', ''))),
            'base_uom' => strtoupper(trim((string) $request->input('base_uom', $product->base_uom))),
        ]);

        if (is_array($request->input('units'))) {
            $normalizedUnits = [];
            foreach ($request->input('units') as $k => $u) {
                if (is_array($u) && isset($u['unit_name'])) {
                    $u['unit_name'] = strtoupper(trim((string) $u['unit_name']));
                }
                $normalizedUnits[$k] = $u;
            }
            $request->merge(['units' => $normalizedUnits]);
        }

        $allowedUoms = array_values(array_unique(array_merge(
            MasterOptions::allUomCodes(),
            [strtoupper((string) $product->base_uom)],
            $product->units()->pluck('unit_name')->map(fn ($v) => strtoupper((string) $v))->all()
        )));

        $categoryRule = $tenantId
            ? ['required', Rule::exists('categories', 'id')->where(fn ($q) => $q->whereNull('tenant_id')->orWhere('tenant_id', $tenantId))]
            : ['required', 'exists:categories,id'];

        $validated = $request->validate([
            'name' => 'required|string|max:200',
            'sku' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9\-_]+$/', $skuUnique],
            'barcode' => ['nullable', 'string', 'max:50', $barcodeUnique],
            'category_id' => $categoryRule,
            'brand' => 'nullable|string|max:100',
            'base_uom' => ['required', 'string', 'max:20', Rule::in($allowedUoms)],
            'cost_price' => 'required|numeric|min:0',
            'weight_gram' => 'nullable|numeric|min:0',
            'volume_cbm' => 'nullable|numeric|min:0',
            'is_active' => 'required|boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'gallery' => 'nullable|array|max:5',
            'gallery.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
            'units' => 'nullable|array',
            'units.*.unit_name' => ['nullable', 'string', 'max:30', Rule::in($allowedUoms)],
            'units.*.conversion_factor' => 'nullable|required_with:units.*.unit_name|integer|min:2',
            'units.*.barcode' => 'nullable|string|max:50',
        ]);

        // Prevent retroactive base_uom change if product already has stock or order history
        $hasStockOrTransactions = $product->stocks()->exists() || $product->salesOrderItems()->exists();
        $baseUomUpper = $hasStockOrTransactions
            ? strtoupper((string) $product->base_uom)
            : strtoupper(trim($validated['base_uom']));

        DB::transaction(function () use ($product, $validated, $baseUomUpper, $request) {
            $barcode = !empty($validated['barcode']) ? trim($validated['barcode']) : null;
            $brand = !empty($validated['brand']) ? trim($validated['brand']) : null;

            $product->update([
                'category_id' => $validated['category_id'],
                'sku' => strtoupper(trim($validated['sku'])),
                'barcode' => $barcode,
                'name' => trim($validated['name']),
                'brand' => $brand,
                'base_uom' => $baseUomUpper,
                'cost_price' => $validated['cost_price'],
                'weight_gram' => $validated['weight_gram'] ?? 0,
                'volume_cbm' => $validated['volume_cbm'] ?? 0,
                'is_active' => (bool) $validated['is_active'],
            ]);

            $this->storeProductImages($product, $request);

            // Update atau buat base unit
            $baseUnit = ProductUnit::where('product_id', $product->id)->where('is_base_unit', true)->first();
            if ($baseUnit) {
                $baseUnit->update([
                    'unit_name' => $baseUomUpper,
                    'conversion_factor' => 1,
                    'barcode' => $barcode,
                ]);
            } else {
                ProductUnit::create([
                    'product_id' => $product->id,
                    'unit_name' => $baseUomUpper,
                    'conversion_factor' => 1,
                    'barcode' => $barcode,
                    'is_base_unit' => true,
                ]);
            }

            // Sync satuan tambahan (dan hapus satuan non-dasar yang dihapus user jika tidak terpakai di transaksi)
            $submittedUnitNames = [$baseUomUpper];
            if (!empty($validated['units'])) {
                foreach ($validated['units'] as $u) {
                    $uName = strtoupper(trim($u['unit_name'] ?? ''));
                    $conv = (int) ($u['conversion_factor'] ?? 1);
                    if ($uName !== '' && $uName !== $baseUomUpper && $conv > 1) {
                        $submittedUnitNames[] = $uName;
                        ProductUnit::updateOrCreate(
                            ['product_id' => $product->id, 'unit_name' => $uName],
                            [
                                'conversion_factor' => $conv,
                                'barcode' => !empty($u['barcode']) ? trim($u['barcode']) : null,
                                'is_base_unit' => false,
                            ]
                        );
                    }
                }
            }

            // Safely remove unreferenced secondary units that user removed via the UI
            $removedUnits = ProductUnit::where('product_id', $product->id)
                ->where('is_base_unit', false)
                ->whereNotIn('unit_name', $submittedUnitNames)
                ->get();

            foreach ($removedUnits as $ru) {
                $unitReferenced = DB::table('sales_order_items')->where('product_unit_id', $ru->id)->exists()
                    || DB::table('sales_quotation_items')->where('product_unit_id', $ru->id)->exists()
                    || DB::table('price_list_items')->where('product_unit_id', $ru->id)->exists()
                    || DB::table('stock_transfer_items')->where('product_unit_id', $ru->id)->exists()
                    || DB::table('sales_return_items')->where('product_unit_id', $ru->id)->exists();
                if (!$unitReferenced) {
                    $ru->delete();
                }
            }
        });

        return redirect()->route('products.index')->with('success', "Data produk {$product->name} ({$product->sku}) berhasil diperbarui.");
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);

        $hasStock = $product->stocks()->exists();
        $hasOrderItems = $product->salesOrderItems()->exists();
        $hasOtherHistory = DB::table('sales_quotation_items')->where('product_id', $product->id)->exists()
            || DB::table('stock_ledger_entries')->where('product_id', $product->id)->exists()
            || DB::table('stock_mutations')->where('product_id', $product->id)->exists()
            || DB::table('stock_transfer_items')->where('product_id', $product->id)->exists()
            || DB::table('stock_opname_items')->where('product_id', $product->id)->exists()
            || DB::table('delivery_order_items')->where('product_id', $product->id)->exists()
            || DB::table('sales_return_items')->where('product_id', $product->id)->exists()
            || DB::table('price_list_items')->where('product_id', $product->id)->exists();

        if ($hasStock || $hasOrderItems || $hasOtherHistory) {
            $product->update(['is_active' => false]);
            return redirect()->route('products.index')->with('info', "Produk {$product->name} memiliki riwayat transaksi atau saldo stok fisik, sehingga statusnya dinonaktifkan secara aman.");
        }

        $productName = $product->name;
        $product->units()->delete();
        $product->delete();

        return redirect()->route('products.index')->with('success', "Produk {$productName} berhasil dihapus dari sistem.");
    }

    public function destroyImage(int $productId, int $imageId)
    {
        $product = Product::findOrFail($productId);
        $img = ProductImage::where('product_id', $product->id)->findOrFail($imageId);

        $wasPrimary = $img->is_primary || $product->image_path === $img->image_path;
        $expectedPrefix = 'products/' . ($product->tenant_id ?? 'global') . '/';
        $cleanPath = ltrim((string) $img->image_path, '/');
        if ($cleanPath !== '' && !str_starts_with($cleanPath, 'http') && str_starts_with($cleanPath, $expectedPrefix) && !str_contains($cleanPath, '..')) {
            Storage::disk('public')->delete($cleanPath);
        }
        $img->delete();

        if ($wasPrimary) {
            $next = $product->images()->first();
            if ($next) {
                $next->update(['is_primary' => true]);
                $product->update(['image_path' => $next->image_path]);
            } else {
                $product->update(['image_path' => null]);
            }
        }

        return back()->with('success', 'Gambar produk berhasil dihapus.');
    }

    public function downloadImportTemplate()
    {
        $sampleCat = Category::visibleToTenant()->where('is_active', true)->value('code') ?? 'CAT-BEV';
        $headers = ['sku', 'name', 'category_code', 'brand', 'base_uom', 'cost_price', 'barcode', 'package_uom', 'conversion_factor'];
        $rows = [
            ['PRD-TEH-350', 'Teh Melati Botol 350ml', $sampleCat, 'Segar Nusantara', 'BOTOL', 3200, '8991002003001', 'DUS', 24],
            ['PRD-MIE-GRG', 'Mie Instan Goreng Original 85g', $sampleCat, 'Pangan Jaya', 'BUNGKUS', 2700, '8991002003002', 'KARTON', 40],
        ];

        $binary = SpreadsheetHelper::buildXlsxBinary($headers, $rows);

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Template_Import_Produk.xlsx"',
        ]);
    }

    public function importExcel(Request $request)
    {
        $request->validate([
            'import_file' => 'required|file|mimes:xlsx,csv,txt|max:5120',
        ]);

        $file = $request->file('import_file');
        $ext = $file->getClientOriginalExtension();
        $tenantId = TenantContext::getTenantId();

        try {
            $parsed = SpreadsheetHelper::readFile($file->getRealPath(), $ext);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        if (empty($parsed['rows'])) {
            return back()->with('error', 'Berkas import kosong atau hanya berisi header tanpa baris data.');
        }

        $categoriesByCode = Category::visibleToTenant()->where('is_active', true)->get(['id', 'code', 'name'])
            ->keyBy(fn ($c) => strtoupper(trim($c->code)));
        $defaultCategoryId = $categoriesByCode->first()?->id ?? Category::value('id');
        $validUoms = MasterOptions::allUomCodes();

        $inserted = 0;
        $updated = 0;
        $errors = [];
        $seenSkus = [];

        foreach ($parsed['rows'] as $row) {
            $rowNum = $row['_row_number'] ?? '?';
            $sku = strtoupper(trim($row['sku'] ?? ''));
            $name = trim($row['name'] ?? '');
            $catCode = strtoupper(trim($row['category_code'] ?? ''));
            $brand = trim($row['brand'] ?? '') ?: null;
            $baseUom = strtoupper(trim($row['base_uom'] ?? 'PCS'));
            $costRaw = str_replace([',', 'Rp', ' '], '', (string) ($row['cost_price'] ?? '0'));
            $barcode = trim($row['barcode'] ?? '') ?: null;
            $pkgUom = strtoupper(trim($row['package_uom'] ?? ''));
            $convFactor = (int) ($row['conversion_factor'] ?? 0);

            $rowErrors = [];
            if ($sku === '' || !preg_match('/^[A-Z0-9\-_]+$/', $sku)) {
                $rowErrors[] = 'Kolom sku wajib diisi (huruf/angka/strip/underscore)';
            } elseif (isset($seenSkus[$sku])) {
                $rowErrors[] = "Duplikasi SKU {$sku} dalam file (sudah muncul di baris {$seenSkus[$sku]})";
            }
            if ($name === '') {
                $rowErrors[] = 'Kolom name wajib diisi';
            }
            if (!in_array($baseUom, $validUoms, true)) {
                $rowErrors[] = "Kolom base_uom '{$baseUom}' tidak ada dalam daftar satuan baku";
            }
            if (!is_numeric($costRaw) || (float) $costRaw < 0) {
                $rowErrors[] = 'Kolom cost_price harus angka >= 0';
            }
            if ($pkgUom !== '') {
                if (!in_array($pkgUom, $validUoms, true)) {
                    $rowErrors[] = "Kolom package_uom '{$pkgUom}' tidak ada dalam daftar satuan baku";
                }
                if ($convFactor < 2) {
                    $rowErrors[] = 'Kolom conversion_factor wajib >= 2 bila package_uom diisi';
                }
            }

            $categoryId = $catCode !== '' && $categoriesByCode->has($catCode)
                ? $categoriesByCode->get($catCode)->id
                : $defaultCategoryId;
            if (!$categoryId) {
                $rowErrors[] = 'Kategori produk tidak ditemukan di sistem';
            }

            if (!empty($rowErrors)) {
                $errors[] = "Baris {$rowNum} (SKU: " . ($sku ?: '-') . '): ' . implode('; ', $rowErrors);
                continue;
            }

            $seenSkus[$sku] = $rowNum;

            try {
                DB::transaction(function () use (
                    $tenantId, $sku, $name, $categoryId, $brand, $baseUom,
                    $costRaw, $barcode, $pkgUom, $convFactor, &$inserted, &$updated
                ) {
                    $existing = Product::where('sku', $sku)->first();
                    if ($existing) {
                        $hasHistory = $existing->stocks()->exists() || $existing->salesOrderItems()->exists();
                        $effectiveBaseUom = $hasHistory ? strtoupper((string) $existing->base_uom) : $baseUom;
                        $existing->update([
                            'category_id' => $categoryId,
                            'name' => $name,
                            'brand' => $brand ?? $existing->brand,
                            'base_uom' => $effectiveBaseUom,
                            'cost_price' => (float) $costRaw,
                            'barcode' => $barcode ?? $existing->barcode,
                            'is_active' => true,
                        ]);
                        $product = $existing;
                        $updated++;
                    } else {
                        $product = Product::create([
                            'tenant_id' => $tenantId,
                            'category_id' => $categoryId,
                            'sku' => $sku,
                            'barcode' => $barcode,
                            'name' => $name,
                            'brand' => $brand,
                            'base_uom' => $baseUom,
                            'cost_price' => (float) $costRaw,
                            'is_active' => true,
                        ]);
                        ProductUnit::create([
                            'product_id' => $product->id,
                            'unit_name' => $baseUom,
                            'conversion_factor' => 1,
                            'barcode' => $barcode,
                            'is_base_unit' => true,
                        ]);
                        $inserted++;
                    }

                    if ($pkgUom !== '' && $pkgUom !== strtoupper((string) $product->base_uom) && $convFactor >= 2) {
                        ProductUnit::updateOrCreate(
                            ['product_id' => $product->id, 'unit_name' => $pkgUom],
                            ['conversion_factor' => $convFactor, 'is_base_unit' => false]
                        );
                    }
                });
            } catch (\Throwable $e) {
                $errors[] = "Baris {$rowNum} (SKU: {$sku}): Gagal menyimpan data (" . \App\Support\HumanError::translate($e) . ')';
            }
        }

        $summary = "Import Produk selesai: {$inserted} baru ditambahkan, {$updated} diperbarui, " . count($errors) . ' baris gagal.';

        return redirect()->route('products.index')
            ->with($inserted + $updated > 0 ? 'success' : 'warning', $summary)
            ->with('import_errors', $errors);
    }

    /**
     * Store a Bundle or Free Goods promotion scheme for products.
     */
    public function storePromotion(Request $request)
    {
        $tenantId = TenantContext::getTenantId();
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'promo_type' => 'required|in:FREE_GOODS,BUNDLE',
            'trigger_product_id' => $tenantId ? ['required', Rule::exists('products', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:products,id'],
            'min_qty' => 'required|integer|min:1',
            'bonus_product_id' => $tenantId ? ['required', Rule::exists('products', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:products,id'],
            'bonus_qty' => 'required|integer|min:1',
            'bundle_price' => 'nullable|numeric|min:0',
            'valid_from' => 'nullable|date',
            'valid_to' => 'nullable|date|after_or_equal:valid_from',
        ]);

        $code = $this->codeGenerator->generatePromotionCode($tenantId);

        ProductPromotion::create([
            'tenant_id' => $tenantId,
            'code' => $code,
            'name' => trim($validated['name']),
            'promo_type' => $validated['promo_type'],
            'trigger_product_id' => (int) $validated['trigger_product_id'],
            'min_qty' => (int) $validated['min_qty'],
            'bonus_product_id' => (int) $validated['bonus_product_id'],
            'bonus_qty' => (int) $validated['bonus_qty'],
            'bundle_price' => $validated['bundle_price'] ?? null,
            'valid_from' => $validated['valid_from'] ?? null,
            'valid_to' => $validated['valid_to'] ?? null,
            'is_active' => true,
        ]);

        return redirect()->route('products.index')->with('success', "Skema promo/bundling {$validated['name']} ({$code}) berhasil ditambahkan.");
    }

    public function destroyPromotion(int $promoId)
    {
        $promo = ProductPromotion::findOrFail($promoId);
        $promo->update(['is_active' => false]);
        return redirect()->route('products.index')->with('success', "Skema promo {$promo->name} dinonaktifkan.");
    }

    protected function storeProductImages(Product $product, Request $request): void
    {
        $folder = 'products/' . ($product->tenant_id ?? 'global');
        $sortBase = (int) $product->images()->max('sort_order');

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store($folder, 'public');
            $product->images()->update(['is_primary' => false]);
            ProductImage::create([
                'product_id' => $product->id,
                'image_path' => $path,
                'is_primary' => true,
                'sort_order' => 0,
            ]);
            $product->update(['image_path' => $path]);
        }

        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $idx => $file) {
                if (!$file || !$file->isValid()) {
                    continue;
                }
                $path = $file->store($folder, 'public');
                $isFirst = empty($product->image_path) && $idx === 0;
                ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $path,
                    'is_primary' => $isFirst,
                    'sort_order' => $sortBase + $idx + 1,
                ]);
                if ($isFirst) {
                    $product->update(['image_path' => $path]);
                }
            }
        }
    }
}
