

<?php $__env->startSection('title', 'Matriks Harga - ' . $priceList->name); ?>
<?php $__env->startSection('page_title', 'Kelola Matriks Harga Jual Barang'); ?>

<?php $__env->startSection('content'); ?>
<div class="space-y-6">

    <!-- Header Action -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2 text-xs text-slate-500 mb-1">
                <a href="<?php echo e(route('price-lists.index')); ?>" class="hover:underline">Daftar Harga</a>
                <span>&rsaquo;</span>
                <span class="text-slate-800 font-bold"><?php echo e($priceList->code); ?></span>
            </div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight"><?php echo e($priceList->name); ?></h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold 
                    <?php echo e($priceList->channel_type === 'MT' ? 'bg-blue-100 text-blue-800' : 'bg-emerald-100 text-emerald-800'); ?>">
                    Kanal: <?php echo e($priceList->channel_type); ?>

                </span>
                <?php if($priceList->is_active): ?>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                        Aktif
                    </span>
                <?php else: ?>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-600">
                        Nonaktif
                    </span>
                <?php endif; ?>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                Mata Uang: <b class="text-slate-700"><?php echo e($priceList->currency); ?></b> • 
                Masa Berlaku: <?php echo e(\Carbon\Carbon::parse($priceList->valid_from)->format('d M Y')); ?>

                <?php if($priceList->valid_to): ?>
                    s/d <?php echo e(\Carbon\Carbon::parse($priceList->valid_to)->format('d M Y')); ?>

                <?php else: ?>
                    <span class="text-emerald-600 font-semibold">(Tanpa Batas Akhir)</span>
                <?php endif; ?>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <?php if(($priceList->approval_status ?? 'APPROVED') === 'DRAFT'): ?>
                <form action="<?php echo e(route('price-lists.submit-approval', $priceList->id)); ?>" method="POST" class="inline">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs transition">Ajukan Approval</button>
                </form>
            <?php elseif(($priceList->approval_status ?? 'APPROVED') === 'PENDING_APPROVAL'): ?>
                <form action="<?php echo e(route('price-lists.approve', $priceList->id)); ?>" method="POST" class="inline">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition">✓ Setujui Harga</button>
                </form>
            <?php endif; ?>
            <form action="<?php echo e(route('price-lists.clone', $priceList->id)); ?>" method="POST" class="inline" onsubmit="return confirm('Salin seluruh daftar harga & item ini ke periode baru?');">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="valid_from" value="<?php echo e(date('Y-m-d')); ?>">
                <input type="hidden" name="require_approval" value="1">
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-bold text-xs transition">
                    📋 Duplikat / Clone
                </button>
            </form>
            <button type="button" onclick="document.getElementById('modalImportPrices').classList.remove('hidden')"
                    class="px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-bold text-xs transition">
                📥 Import Excel Harga
            </button>
            <a href="<?php echo e(route('price-lists.index')); ?>" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                &larr; Kembali
            </a>
            <a href="<?php echo e(route('price-lists.edit', $priceList->id)); ?>" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-500/20 transition">
                Ubah Skema
            </a>
        </div>
    </div>

    <?php if(session('import_errors') && count(session('import_errors')) > 0): ?>
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-xs space-y-1.5">
            <div class="font-bold">Laporan Baris Gagal Import Harga (<?php echo e(count(session('import_errors'))); ?> baris):</div>
            <ul class="list-disc list-inside space-y-0.5 max-h-40 overflow-y-auto">
                <?php $__currentLoopData = session('import_errors'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $impErr): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li><?php echo e($impErr); ?></li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Form Tambah / Update Harga Item Produk -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
        <div class="border-b border-slate-100 pb-3 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-900">+ Tetapkan / Tambah Harga Jual Produk</h3>
                <p class="text-xs text-slate-500">Pilih produk dan satuan yang ingin ditetapkan tarif harganya pada daftar harga ini.</p>
            </div>
        </div>

        <form action="<?php echo e(route('price-lists.items.store', $priceList->id)); ?>" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <?php echo csrf_field(); ?>

            <div class="sm:col-span-3">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Produk <span class="text-rose-500">*</span></label>
                <select name="product_id" id="select-product" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                    <option value="">-- Pilih Produk Katalog --</option>
                    <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $prod): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($prod->id); ?>">
                            <?php echo e($prod->sku); ?> - <?php echo e($prod->name); ?>

                        </option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Satuan (UOM) <span class="text-rose-500">*</span></label>
                <select name="product_unit_id" id="select-unit" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                    <option value="">-- Pilih Satuan --</option>
                </select>
            </div>

            <div class="sm:col-span-1">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Min Qty *</label>
                <input type="number" name="min_quantity" value="1" min="1" required
                       class="w-full px-2.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Harga Dasar (Rp) *</label>
                <input type="number" step="any" min="0" name="unit_price" required placeholder="125000"
                       class="w-full px-3 py-2 text-xs font-semibold text-slate-900 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
            </div>

            <div class="sm:col-span-1">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Disk 1%</label>
                <input type="number" step="0.01" min="0" max="100" name="discount_percent" value="0"
                       class="w-full px-2 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
            </div>

            <div class="sm:col-span-1">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Disk 2%</label>
                <input type="number" step="0.01" min="0" max="100" name="discount_percent_2" value="0"
                       class="w-full px-2 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
            </div>

            <div class="sm:col-span-1">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Disk Rp</label>
                <input type="number" step="any" min="0" name="discount_nominal" value="0"
                       class="w-full px-2 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
            </div>

            <div class="sm:col-span-1">
                <button type="submit" class="w-full py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-500/20 transition">
                    Simpan
                </button>
            </div>
        </form>
    </div>

    <!-- Filter & Table Matriks Harga -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden space-y-4">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Daftar Item & Harga Terpetakan (Total: <?php echo e($priceList->items_count); ?> Item)</h3>
                <p class="text-xs text-slate-500">Harga per satuan barang yang berlaku saat pembuatan penawaran atau pesanan penjualan.</p>
            </div>

            <form method="GET" action="<?php echo e(route('price-lists.show', $priceList->id)); ?>" data-auto-filter class="flex items-center gap-2">
                <input type="text" name="search" value="<?php echo e(request('search')); ?>" placeholder="Ketik otomatis cari nama atau SKU..."
                       class="px-3 py-1.5 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-900 text-white font-bold text-xs hover:bg-slate-800 transition">
                    Cari
                </button>
                <?php if(request('search')): ?>
                    <a href="<?php echo e(route('price-lists.show', $priceList->id)); ?>" class="px-2.5 py-1.5 rounded-xl bg-slate-100 text-slate-600 font-bold text-xs hover:bg-slate-200 transition">
                        Reset
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[11px] font-semibold">
                    <tr>
                        <th class="py-3.5 px-6">SKU & Barcode</th>
                        <th class="py-3.5 px-6">Nama Produk Katalog</th>
                        <th class="py-3.5 px-6">Kategori</th>
                        <th class="py-3.5 px-6">Satuan Jual (UOM)</th>
                        <th class="py-3.5 px-6 text-center">Min. Qty</th>
                        <th class="py-3.5 px-6 text-right">Harga Dasar & Diskon</th>
                        <th class="py-3.5 px-6 text-right">Harga Net Efektif</th>
                        <th class="py-3.5 px-6 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $it): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="py-4 px-6 whitespace-nowrap">
                            <span class="font-mono font-bold text-slate-900 block"><?php echo e($it->product?->sku); ?></span>
                            <span class="text-[10px] font-mono text-slate-400"><?php echo e($it->productUnit?->barcode ?? $it->product?->barcode ?? '-'); ?></span>
                        </td>
                        <td class="py-4 px-6">
                            <span class="font-bold text-slate-900 block"><?php echo e($it->product?->name); ?></span>
                            <span class="text-[11px] text-slate-500">Merek: <?php echo e($it->product?->brand ?? '-'); ?></span>
                        </td>
                        <td class="py-4 px-6">
                            <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700">
                                <?php echo e($it->product?->category?->name ?? 'Umum'); ?>

                            </span>
                        </td>
                        <td class="py-4 px-6">
                            <span class="font-bold text-blue-700 block"><?php echo e($it->productUnit?->unit_name); ?></span>
                            <span class="text-[10px] text-slate-400">= <?php echo e($it->productUnit?->conversion_factor); ?> <?php echo e($it->product?->base_uom); ?></span>
                        </td>
                        <td class="py-4 px-6 text-center font-semibold text-slate-700">
                            &ge; <?php echo e($it->min_quantity); ?>

                        </td>
                        <?php
                            $baseP = (float) $it->unit_price;
                            $dPct = (float) ($it->discount_percent ?? 0);
                            $dNom = (float) ($it->discount_nominal ?? 0);
                            $netP = max(0, round(($baseP * (1 - $dPct / 100)) - $dNom, 2));
                        ?>
                        <td class="py-4 px-6 text-right whitespace-nowrap">
                            <span class="font-semibold text-slate-700 block">Rp <?php echo e(number_format($baseP, 0, ',', '.')); ?></span>
                            <?php if($dPct > 0 || $dNom > 0): ?>
                                <span class="text-[10px] font-bold text-emerald-700">
                                    Disk: <?php echo e($dPct > 0 ? $dPct . '%' : ''); ?><?php echo e(($dPct > 0 && $dNom > 0) ? ' + ' : ''); ?><?php echo e($dNom > 0 ? 'Rp ' . number_format($dNom, 0, ',', '.') : ''); ?>

                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="py-4 px-6 text-right font-extrabold text-blue-600 text-sm whitespace-nowrap">
                            Rp <?php echo e(number_format($netP, 0, ',', '.')); ?>

                        </td>
                        <td class="py-4 px-6 text-center">
                            <form action="<?php echo e(route('price-lists.items.destroy', [$priceList->id, $it->id])); ?>" method="POST" class="inline"
                                  onsubmit="return confirm('Apakah Anda yakin ingin menghapus item harga ini?')">
                                <?php echo csrf_field(); ?>
                                <?php echo method_field('DELETE'); ?>
                                <button type="submit" title="Hapus Harga" class="p-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="8" class="py-12 text-center text-slate-500">
                            Belum ada item harga terdaftar pada daftar harga ini. Silakan gunakan formulir di atas untuk menambahkan.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if($items->hasPages()): ?>
        <div class="p-4 border-t border-slate-100">
            <?php echo e($items->links()); ?>

        </div>
        <?php endif; ?>
    </div>

</div>

<!-- Modal Import Excel Harga -->
<div id="modalImportPrices" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-100 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Import Massal Harga & Diskon (<?php echo e($priceList->code); ?>)</h3>
                <p class="text-[11px] text-slate-500">Upsert harga per SKU, satuan UOM, min qty, dan diskon bertingkat.</p>
            </div>
            <button type="button" onclick="document.getElementById('modalImportPrices').classList.add('hidden')" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-400">✕</button>
        </div>

        <div class="p-3.5 rounded-xl bg-blue-50 border border-blue-200 text-xs text-blue-900 flex items-center justify-between gap-3">
            <div>
                <span class="font-bold block">1. Unduh Template Resmi (.xlsx)</span>
                <span class="text-[11px] text-blue-700">Kolom: sku, unit_name, min_quantity, unit_price, discount_percent, discount_nominal</span>
            </div>
            <a href="<?php echo e(route('price-lists.items.import.template', $priceList->id)); ?>" class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-[11px] whitespace-nowrap">
                Unduh .xlsx
            </a>
        </div>

        <form action="<?php echo e(route('price-lists.items.import', $priceList->id)); ?>" method="POST" enctype="multipart/form-data" class="space-y-4">
            <?php echo csrf_field(); ?>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">2. Unggah Berkas Excel (.xlsx) atau CSV (.csv) *</label>
                <input type="file" name="import_file" accept=".xlsx,.csv" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white">
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalImportPrices').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-700">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-md">Proses Import</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const productsData = <?php echo json_encode($products, 15, 512) ?>;
    const selectProduct = document.getElementById('select-product');
    const selectUnit = document.getElementById('select-unit');

    selectProduct.addEventListener('change', function () {
        const prodId = parseInt(this.value);
        selectUnit.innerHTML = '<option value="">-- Pilih Satuan --</option>';

        if (!prodId) return;

        const product = productsData.find(p => p.id === prodId);
        if (product && product.units) {
            product.units.forEach(u => {
                const opt = document.createElement('option');
                opt.value = u.id;
                opt.textContent = `${u.unit_name} (Konversi: ${u.conversion_factor} ${product.base_uom})`;
                selectUnit.appendChild(opt);
            });
        }
    });
});
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/price_lists/show.blade.php ENDPATH**/ ?>