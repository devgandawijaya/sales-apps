

<?php $__env->startSection('title', 'Katalog Master Produk'); ?>
<?php $__env->startSection('page_title', 'Master Produk & Satuan Multi-UOM'); ?>

<?php $__env->startSection('content'); ?>
<div class="space-y-6">

    <!-- Header Action -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h3 class="text-base font-bold text-slate-900">Katalog Produk & Satuan Bertingkat</h3>
            <p class="text-xs text-slate-500">Kelola master barang distribusi FMCG, kategori produk, harga modal standar, dan hierarki multi-satuan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="document.getElementById('modalImportProducts').classList.remove('hidden')"
               class="inline-flex items-center justify-center px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold transition">
                📥 Import Excel/CSV
            </button>
            <a href="<?php echo e(route('price-lists.index')); ?>" 
               class="inline-flex items-center justify-center px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                Daftar Harga Jual &rarr;
            </a>
            <a href="<?php echo e(route('products.create')); ?>" 
               class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-lg shadow-blue-500/20 transition">
                + Tambah Produk Baru
            </a>
        </div>
    </div>

    <?php if(session('import_errors') && count(session('import_errors')) > 0): ?>
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-xs space-y-1.5">
            <div class="font-bold">Laporan Baris Gagal Import (<?php echo e(count(session('import_errors'))); ?> baris):</div>
            <ul class="list-disc list-inside space-y-0.5 max-h-40 overflow-y-auto">
                <?php $__currentLoopData = session('import_errors'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $impErr): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li><?php echo e($impErr); ?></li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Top KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Produk</span>
            <h3 class="text-2xl font-extrabold text-slate-900 mt-1"><?php echo e($stats['total']); ?></h3>
            <span class="text-[11px] text-slate-400 mt-1 block">SKU Terdaftar</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-bold text-emerald-700 uppercase tracking-wider">Produk Aktif</span>
            <h3 class="text-2xl font-extrabold text-emerald-600 mt-1"><?php echo e($stats['active']); ?></h3>
            <span class="text-[11px] text-slate-400 mt-1 block">Siap Diperjualbelikan</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-bold text-indigo-700 uppercase tracking-wider">Kategori Barang</span>
            <h3 class="text-2xl font-extrabold text-indigo-600 mt-1"><?php echo e($stats['categories']); ?></h3>
            <span class="text-[11px] text-slate-400 mt-1 block">Klasifikasi Pasar</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-bold text-blue-700 uppercase tracking-wider">Total Stok Fisik</span>
            <h3 class="text-2xl font-extrabold text-blue-600 mt-1"><?php echo e(number_format($stats['total_stock_units'], 0, ',', '.')); ?></h3>
            <span class="text-[11px] text-slate-400 mt-1 block">Unit di Seluruh Gudang</span>
        </div>
    </div>

    <!-- Auto-Filter & Search -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
        <form method="GET" action="<?php echo e(route('products.index')); ?>" data-auto-filter class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            <div class="sm:col-span-4">
                <input type="text" name="search" value="<?php echo e(request('search')); ?>" placeholder="Ketik otomatis cari nama, SKU, barcode, merek..."
                       class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
            </div>

            <div class="sm:col-span-2">
                <select name="category_id" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                    <option value="">Semua Kategori</option>
                    <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($cat->id); ?>" <?php echo e(request('category_id') == $cat->id ? 'selected' : ''); ?>>
                            <?php echo e($cat->name); ?>

                        </option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>

            <div class="sm:col-span-2">
                <select name="base_uom" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                    <option value="">Semua Satuan</option>
                    <?php $__currentLoopData = $baseUoms ?? \App\Support\MasterOptions::BASE_UOMS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $uCode => $uLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($uCode); ?>" <?php echo e(request('base_uom') === $uCode ? 'selected' : ''); ?>><?php echo e($uCode); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>

            <div class="sm:col-span-2">
                <select name="warehouse_id" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                    <option value="">Semua Gudang</option>
                    <?php $__currentLoopData = $warehouses ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $wh): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($wh->id); ?>" <?php echo e(request('warehouse_id') == $wh->id ? 'selected' : ''); ?>>
                            <?php echo e($wh->code); ?> - <?php echo e($wh->name); ?>

                        </option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>

            <div class="sm:col-span-2 flex gap-2">
                <select name="status" class="flex-1 px-2.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                    <option value="">Status</option>
                    <option value="active" <?php echo e(request('status') === 'active' ? 'selected' : ''); ?>>Aktif</option>
                    <option value="inactive" <?php echo e(request('status') === 'inactive' ? 'selected' : ''); ?>>Nonaktif</option>
                </select>
                <?php if(request()->anyFilled(['search', 'category_id', 'base_uom', 'warehouse_id', 'status'])): ?>
                    <a href="<?php echo e(route('products.index')); ?>" class="px-2.5 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold text-xs hover:bg-slate-200 transition text-center">
                        Reset
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Table Katalog Produk -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[11px] font-semibold">
                    <tr>
                        <th class="py-3.5 px-6">SKU & Barcode</th>
                        <th class="py-3.5 px-6">Nama Produk & Merek</th>
                        <th class="py-3.5 px-6">Kategori</th>
                        <th class="py-3.5 px-6">Satuan & Konversi</th>
                        <th class="py-3.5 px-6 text-right">Harga Modal</th>
                        <th class="py-3.5 px-6 text-center">Stok Fisik</th>
                        <th class="py-3.5 px-6 text-center">Status</th>
                        <th class="py-3.5 px-6 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php $__empty_1 = true; $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php
                        $filteredStocks = request('warehouse_id')
                            ? $p->stocks->where('warehouse_id', (int) request('warehouse_id'))
                            : $p->stocks;
                        $totalStock = $filteredStocks->sum('qty_on_hand');
                        $stockByWh = $filteredStocks->groupBy('warehouse_id')->map(fn ($grp) => [
                            'code' => $grp->first()?->warehouse?->code ?? 'WH',
                            'qty' => $grp->sum('qty_on_hand'),
                        ]);
                    ?>
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="py-4 px-6 whitespace-nowrap">
                            <div class="flex items-center gap-3">
                                <?php if($p->thumbnail_url): ?>
                                    <img src="<?php echo e($p->thumbnail_url); ?>" alt="<?php echo e($p->name); ?>" class="w-10 h-10 rounded-lg object-cover border border-slate-200 shrink-0">
                                <?php else: ?>
                                    <div class="w-10 h-10 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-400 shrink-0">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <span class="font-mono font-bold text-slate-900 block"><?php echo e($p->sku); ?></span>
                                    <span class="text-[10px] text-slate-400 font-mono"><?php echo e($p->barcode ?? 'Tanpa Barcode'); ?></span>
                                </div>
                            </div>
                        </td>
                        <td class="py-4 px-6">
                            <span class="font-bold text-slate-900 block"><?php echo e($p->name); ?></span>
                            <span class="text-[11px] text-slate-500">Merek: <?php echo e($p->brand ?? '-'); ?></span>
                        </td>
                        <td class="py-4 px-6">
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                <?php echo e($p->category?->name ?? 'Umum'); ?>

                            </span>
                        </td>
                        <td class="py-4 px-6">
                            <div class="flex flex-wrap gap-1 items-center">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-blue-100 text-blue-800 border border-blue-200">
                                    <?php echo e($p->base_uom); ?> (Dasar)
                                </span>
                                <?php $__currentLoopData = $p->units->where('is_base_unit', false); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] bg-slate-100 text-slate-700 border border-slate-200">
                                        <?php echo e($u->unit_name); ?> (x<?php echo e($u->conversion_factor); ?>)
                                    </span>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        </td>
                        <td class="py-4 px-6 text-right font-semibold text-slate-800 whitespace-nowrap">
                            Rp <?php echo e(number_format($p->cost_price, 0, ',', '.')); ?>

                        </td>
                        <td class="py-4 px-6 text-center whitespace-nowrap">
                            <?php if($totalStock > 0): ?>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <?php echo e(number_format($totalStock, 0, ',', '.')); ?> <?php echo e($p->base_uom); ?>

                                </span>
                                <div class="flex flex-wrap justify-center gap-1 mt-1">
                                    <?php $__currentLoopData = $stockByWh->take(3); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $whInfo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <span class="text-[9px] px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 font-mono"><?php echo e($whInfo['code']); ?>: <?php echo e(number_format($whInfo['qty'])); ?></span>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </div>
                            <?php else: ?>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                    Kosong
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="py-4 px-6 text-center">
                            <?php if($p->is_active): ?>
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                    Aktif
                                </span>
                            <?php else: ?>
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">
                                    Nonaktif
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="py-4 px-6 text-center whitespace-nowrap">
                            <div class="flex items-center justify-center gap-1.5">
                                <a href="<?php echo e(route('products.show', $p->id)); ?>" 
                                   title="Lihat Detail Produk"
                                   class="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </a>
                                <a href="<?php echo e(route('products.edit', $p->id)); ?>" 
                                   title="Ubah Produk"
                                   class="p-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-600 transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </a>
                                <form action="<?php echo e(route('products.destroy', $p->id)); ?>" method="POST" class="inline" 
                                      onsubmit="return confirm('Apakah Anda yakin ingin menghapus atau menonaktifkan produk ini?')">
                                    <?php echo csrf_field(); ?>
                                    <?php echo method_field('DELETE'); ?>
                                    <button type="submit" title="Hapus / Nonaktifkan" class="p-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="8" class="py-12 text-center text-slate-500">
                            Tidak ada produk ditemukan sesuai kriteria pencarian.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if($products->hasPages()): ?>
        <div class="p-4 border-t border-slate-100">
            <?php echo e($products->links()); ?>

        </div>
        <?php endif; ?>
    </div>

</div>

<!-- Modal Import Excel Produk -->
<div id="modalImportProducts" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-100 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Import Massal Produk & Satuan (Excel / CSV)</h3>
                <p class="text-[11px] text-slate-500">Insert atau update otomatis berdasarkan SKU tanpa duplikasi.</p>
            </div>
            <button type="button" onclick="document.getElementById('modalImportProducts').classList.add('hidden')" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-400">✕</button>
        </div>

        <div class="p-3.5 rounded-xl bg-blue-50 border border-blue-200 text-xs text-blue-900 flex items-center justify-between gap-3">
            <div>
                <span class="font-bold block">1. Unduh Template Resmi (.xlsx)</span>
                <span class="text-[11px] text-blue-700">Kolom: sku, name, category_code, brand, base_uom, cost_price, barcode, package_uom, conversion_factor</span>
            </div>
            <a href="<?php echo e(route('products.import.template')); ?>" class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-[11px] whitespace-nowrap">
                Unduh .xlsx
            </a>
        </div>

        <form action="<?php echo e(route('products.import')); ?>" method="POST" enctype="multipart/form-data" class="space-y-4">
            <?php echo csrf_field(); ?>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">2. Unggah Berkas Excel (.xlsx) atau CSV (.csv) *</label>
                <input type="file" name="import_file" accept=".xlsx,.csv" required
                       class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white">
                <p class="text-[10px] text-slate-400 mt-1">Maksimal ukuran 5 MB. Baris yang error akan dilaporkan tanpa menghentikan baris valid.</p>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalImportProducts').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-700">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-md">Proses Import</button>
            </div>
        </form>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/products/index.blade.php ENDPATH**/ ?>