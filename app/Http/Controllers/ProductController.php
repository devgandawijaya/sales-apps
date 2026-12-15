<?php

namespace App\Http\Controllers;

use App\Domain\Organization\Models\Warehouse;
use App\Domain\Product\Models\Category;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductImage;
use App\Domain\Product\Models\ProductUnit;
use App\Domain\Tenant\TenantContext;
use App\Support\MasterOptions;
use App\Support\SpreadsheetHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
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
            'categories' => Category::where('is_active', true)->count(),
            'total_stock_units' => (int) \App\Domain\Inventory\Models\Stock::sum('qty_on_hand'),
        ];

        $categories = Category::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'type']);
        $baseUoms = MasterOptions::BASE_UOMS;

        return view('products.index', compact('products', 'stats', 'categories', 'warehouses', 'baseUoms'));
    }

    public function create()
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $existingBrands = Product::whereNotNull('brand')
            ->where('brand', '!=', '')
            ->distinct()
            ->orderBy('brand')
            ->pluck('brand');
        $baseUoms = MasterOptions::BASE_UOMS;
        $packageUoms = MasterOptions::PACKAGE_UOMS;

        return view('products.create', compact('categories', 'existingBrands', 'baseUoms', 'packageUoms'));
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

        // Normalize UOM inputs to uppercase before validation
        $request->merge([
            'sku' => strtoupper(trim((string) $request->input('sku', ''))),
            'base_uom' => strtoupper(trim((string) $request->input('base_uom', ''))),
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

        $validated = $request->validate([
            'name' => 'required|string|max:200',
            'sku' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9\-_]+$/', $skuUnique],
            'barcode' => ['nullable', 'string', 'max:50', $barcodeUnique],
            'category_id' => 'required|exists:categories,id',
            'brand' => 'nullable|string|max:100',
            'base_uom' => ['required', 'string', 'max:20', Rule::in(MasterOptions::allUomCodes())],
            'cost_price' => 'required|numeric|min:0',
            'weight_gram' => 'nullable|numeric|min:0',
            'volume_cbm' => 'nullable|numeric|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'gallery' => 'nullable|array|max:5',
            'gallery.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
            'units' => 'nullable|array',
            'units.*.unit_name' => ['nullable', 'string', 'max:30', Rule::in(MasterOptions::allUomCodes())],
            'units.*.conversion_factor' => 'nullable|required_with:units.*.unit_name|integer|min:2',
            'units.*.barcode' => 'nullable|string|max:50',
        ]);

        $baseUomUpper = strtoupper(trim($validated['base_uom']));

        DB::transaction(function () use ($validated, $baseUomUpper, $request) {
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
                'weight_gram' => $validated['weight_gram'] ?? 0,
                'volume_cbm' => $validated['volume_cbm'] ?? 0,
                'is_active' => true,
            ]);

            $this->storeProductImages($product, $request);

            // Selalu pastikan Base Unit (satuan dasar) terdaftar dengan faktor konversi 1
            ProductUnit::create([
                'product_id' => $product->id,
                'unit_name' => $baseUomUpper,
                'conversion_factor' => 1,
                'barcode' => $barcode,
                'is_base_unit' => true,
            ]);

            // Daftarkan satuan tambahan (misal: DUS, KARTON, PAK)
            if (!empty($validated['units'])) {
                foreach ($validated['units'] as $u) {
                    $uName = strtoupper(trim($u['unit_name'] ?? ''));
                    $conv = (int) ($u['conversion_factor'] ?? 1);
                    if ($uName !== '' && $uName !== $baseUomUpper && $conv > 1) {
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
        $categories = Category::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $existingBrands = Product::whereNotNull('brand')
            ->where('brand', '!=', '')
            ->distinct()
            ->orderBy('brand')
            ->pluck('brand');
        $baseUoms = MasterOptions::withExisting(MasterOptions::BASE_UOMS, $product->base_uom);
        $packageUoms = MasterOptions::PACKAGE_UOMS;
        $hasStockOrTransactions = $product->stocks()->exists() || $product->salesOrderItems()->exists();

        return view('products.edit', compact('product', 'categories', 'existingBrands', 'baseUoms', 'packageUoms', 'hasStockOrTransactions'));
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

        $validated = $request->validate([
            'name' => 'required|string|max:200',
            'sku' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9\-_]+$/', $skuUnique],
            'barcode' => ['nullable', 'string', 'max:50', $barcodeUnique],
            'category_id' => 'required|exists:categories,id',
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
        if ($img->image_path && !str_starts_with($img->image_path, 'http')) {
            Storage::disk('public')->delete(ltrim($img->image_path, '/'));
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
        $sampleCat = Category::where('is_active', true)->value('code') ?? 'CAT-BEV';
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

        $categoriesByCode = Category::where('is_active', true)->get(['id', 'code', 'name'])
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
