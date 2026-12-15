

<?php $__env->startSection('title', 'Detail Produk - ' . $product->name); ?>
<?php $__env->startSection('page_title', 'Informasi Spesifikasi & Persediaan Produk'); ?>

<?php $__env->startSection('content'); ?>
<div class="space-y-6">

    <!-- Header Action -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2 text-xs text-slate-500 mb-1">
                <a href="<?php echo e(route('products.index')); ?>" class="hover:underline">Katalog Produk</a>
                <span>&rsaquo;</span>
                <span class="text-slate-800 font-bold"><?php echo e($product->sku); ?></span>
            </div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight"><?php echo e($product->name); ?></h1>
                <?php if($product->is_active): ?>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                        Aktif
                    </span>
                <?php else: ?>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-600">
                        Nonaktif
                    </span>
                <?php endif; ?>
            </div>
            <p class="text-xs text-slate-500 mt-1">Merek: <b class="text-slate-700"><?php echo e($product->brand ?? '-'); ?></b> • Kategori: <b class="text-indigo-600"><?php echo e($product->category?->name ?? 'Umum'); ?></b></p>
        </div>

        <div class="flex items-center gap-2">
            <a href="<?php echo e(route('products.index')); ?>" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                &larr; Kembali
            </a>
            <a href="<?php echo e(route('products.edit', $product->id)); ?>" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-500/20 transition">
                Ubah Produk
            </a>
        </div>
    </div>

    <?php
        $totalStockOnHand = $product->stocks->sum('qty_on_hand');
        $totalStockReserved = $product->stocks->sum('qty_reserved');
        $totalValuation = $totalStockOnHand * (float) $product->cost_price;
    ?>

    <!-- Top KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Harga Modal Pokok (COGS)</span>
            <h3 class="text-2xl font-extrabold text-slate-900 mt-1">Rp <?php echo e(number_format($product->cost_price, 0, ',', '.')); ?></h3>
            <span class="text-[11px] text-slate-400 mt-1 block">Per 1 <?php echo e($product->base_uom); ?></span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-bold text-emerald-700 uppercase tracking-wider">Total Stok Tersedia</span>
            <h3 class="text-2xl font-extrabold text-emerald-600 mt-1"><?php echo e(number_format($totalStockOnHand - $totalStockReserved, 0, ',', '.')); ?></h3>
            <span class="text-[11px] text-slate-400 mt-1 block"><?php echo e($product->base_uom); ?> (Siap Jual)</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-bold text-amber-700 uppercase tracking-wider">Stok Terikat Pesanan</span>
            <h3 class="text-2xl font-extrabold text-amber-600 mt-1"><?php echo e(number_format($totalStockReserved, 0, ',', '.')); ?></h3>
            <span class="text-[11px] text-slate-400 mt-1 block"><?php echo e($product->base_uom); ?> (Reserved SO)</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-bold text-blue-700 uppercase tracking-wider">Total Nilai Valuasi Aset</span>
            <h3 class="text-xl font-extrabold text-blue-600 mt-1">Rp <?php echo e(number_format($totalValuation, 0, ',', '.')); ?></h3>
            <span class="text-[11px] text-slate-400 mt-1 block">Fisik di Seluruh Gudang</span>
        </div>
    </div>

    <!-- Grid Detail & Multi-Satuan UOM -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- Informasi Spesifikasi & Foto -->
        <div class="lg:col-span-5 bg-white border border-slate-200/80 rounded-2xl p-6 shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3">Visual & Spesifikasi Fisik Barang</h3>

            <div class="flex items-start gap-4">
                <?php if($product->thumbnail_url): ?>
                    <img src="<?php echo e($product->thumbnail_url); ?>" alt="<?php echo e($product->name); ?>" class="w-24 h-24 rounded-2xl object-cover border border-slate-200 shadow-sm shrink-0">
                <?php else: ?>
                    <div class="w-24 h-24 rounded-2xl bg-slate-100 border border-slate-200 flex flex-col items-center justify-center text-slate-400 shrink-0">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span class="text-[9px] font-semibold mt-1">Belum Ada Foto</span>
                    </div>
                <?php endif; ?>
                <div class="flex-1 flex flex-wrap gap-2">
                    <?php $__currentLoopData = $product->images; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $img): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="relative group w-14 h-14 rounded-lg overflow-hidden border border-slate-200">
                            <img src="<?php echo e(str_starts_with($img->image_path, 'http') || str_starts_with($img->image_path, '/') ? $img->image_path : '/storage/' . ltrim($img->image_path, '/')); ?>" alt="Galeri" class="w-full h-full object-cover">
                            <form action="<?php echo e(route('products.images.destroy', [$product->id, $img->id])); ?>" method="POST" class="absolute top-0.5 right-0.5 opacity-0 group-hover:opacity-100 transition">
                                <?php echo csrf_field(); ?>
                                <?php echo method_field('DELETE'); ?>
                                <button type="submit" title="Hapus Foto" class="w-4 h-4 rounded-full bg-rose-600 text-white text-[9px] flex items-center justify-center">✕</button>
                            </form>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </div>

            <div class="space-y-3 text-xs">
                <div class="flex justify-between py-1.5 border-b border-slate-50">
                    <span class="text-slate-500">Kode SKU:</span>
                    <span class="font-mono font-bold text-slate-800"><?php echo e($product->sku); ?></span>
                </div>
                <div class="flex justify-between py-1.5 border-b border-slate-50">
                    <span class="text-slate-500">Barcode Utama:</span>
                    <span class="font-mono text-slate-700"><?php echo e($product->barcode ?? '-'); ?></span>
                </div>
                <div class="flex justify-between py-1.5 border-b border-slate-50">
                    <span class="text-slate-500">Kategori:</span>
                    <span class="font-bold text-indigo-700"><?php echo e($product->category?->name ?? 'Umum'); ?></span>
                </div>
                <div class="flex justify-between py-1.5 border-b border-slate-50">
                    <span class="text-slate-500">Satuan Terkecil (Base UOM):</span>
                    <span class="font-bold text-blue-700 uppercase"><?php echo e($product->base_uom); ?></span>
                </div>
                <div class="flex justify-between py-1.5 border-b border-slate-50">
                    <span class="text-slate-500">Berat Barang:</span>
                    <span class="text-slate-800 font-semibold"><?php echo e($product->weight_gram > 0 ? number_format($product->weight_gram, 2, ',', '.') . ' gram' : '-'); ?></span>
                </div>
                <div class="flex justify-between py-1.5 border-b border-slate-50">
                    <span class="text-slate-500">Volume Kemasan:</span>
                    <span class="text-slate-800 font-semibold"><?php echo e($product->volume_cbm > 0 ? $product->volume_cbm . ' CBM' : '-'); ?></span>
                </div>
                <div class="flex justify-between py-1.5">
                    <span class="text-slate-500">Tanggal Terdaftar:</span>
                    <span class="text-slate-700"><?php echo e($product->created_at->format('d M Y, H:i')); ?></span>
                </div>
            </div>
        </div>

        <!-- Hierarki Multi-Satuan UOM -->
        <div class="lg:col-span-7 bg-white border border-slate-200/80 rounded-2xl p-6 shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3">Hierarki Satuan Bertingkat (Multi-UOM)</h3>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-semibold">
                        <tr>
                            <th class="py-2.5 px-3">Nama Satuan</th>
                            <th class="py-2.5 px-3">Faktor Konversi</th>
                            <th class="py-2.5 px-3">Barcode Satuan</th>
                            <th class="py-2.5 px-3 text-center">Peran Satuan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php $__currentLoopData = $product->units; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr class="hover:bg-slate-50">
                            <td class="py-3 px-3 font-bold text-slate-900"><?php echo e($u->unit_name); ?></td>
                            <td class="py-3 px-3 text-slate-700 font-semibold">
                                = <?php echo e($u->conversion_factor); ?> <?php echo e($product->base_uom); ?>

                            </td>
                            <td class="py-3 px-3 font-mono text-slate-500">
                                <?php echo e($u->barcode ?? '-'); ?>

                            </td>
                            <td class="py-3 px-3 text-center">
                                <?php if($u->is_base_unit): ?>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-800">
                                        Satuan Dasar
                                    </span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700">
                                        Grosir / Dus
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- Sebaran Stok di Gudang & Batch FEFO -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Sebaran Stok Fisik Per Gudang & Batch FEFO</h3>
                <p class="text-xs text-slate-500">Monitoring saldo stok fisik berdasarkan nomor batch dan tanggal kedaluwarsa.</p>
            </div>
            <a href="<?php echo e(route('inventory.index')); ?>" class="text-xs font-bold text-blue-600 hover:underline">
                Buka Menu Gudang &rarr;
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[11px] font-semibold">
                    <tr>
                        <th class="py-3.5 px-6">Lokasi Gudang</th>
                        <th class="py-3.5 px-6">Nomor Lot / Batch</th>
                        <th class="py-3.5 px-6">Tanggal Kedaluwarsa</th>
                        <th class="py-3.5 px-6 text-right">Fisik (On Hand)</th>
                        <th class="py-3.5 px-6 text-right">Terikat (Reserved)</th>
                        <th class="py-3.5 px-6 text-right">Tersedia</th>
                        <th class="py-3.5 px-6 text-center">Status Gudang</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php $__empty_1 = true; $__currentLoopData = $product->stocks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $stock): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="hover:bg-slate-50">
                        <td class="py-3.5 px-6 font-bold text-slate-900">
                            <?php echo e($stock->warehouse?->name ?? 'Gudang Pusat'); ?>

                        </td>
                        <td class="py-3.5 px-6 font-mono text-slate-700">
                            <?php echo e($stock->batch_number); ?>

                        </td>
                        <td class="py-3.5 px-6 whitespace-nowrap text-slate-600">
                            <?php echo e(\Carbon\Carbon::parse($stock->expiry_date)->format('d M Y')); ?>

                        </td>
                        <td class="py-3.5 px-6 text-right font-bold text-slate-800">
                            <?php echo e(number_format($stock->qty_on_hand, 0, ',', '.')); ?> <?php echo e($product->base_uom); ?>

                        </td>
                        <td class="py-3.5 px-6 text-right text-amber-600 font-semibold">
                            <?php echo e(number_format($stock->qty_reserved, 0, ',', '.')); ?>

                        </td>
                        <td class="py-3.5 px-6 text-right text-emerald-600 font-bold">
                            <?php echo e(number_format($stock->qty_on_hand - $stock->qty_reserved, 0, ',', '.')); ?>

                        </td>
                        <td class="py-3.5 px-6 text-center">
                            <?php if($stock->is_quarantine): ?>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800">
                                    Karantina
                                </span>
                            <?php else: ?>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                    Siap Kirim
                                </span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="7" class="py-8 text-center text-slate-500">
                            Belum ada catatan persediaan fisik untuk produk ini di gudang manapun.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pemetaan Harga di Price List Aktif -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Daftar Harga Jual Aktif (Price Lists)</h3>
                <p class="text-xs text-slate-500">Harga jual produk ini yang berlaku di saluran pasar tradisional, ritel modern, dan grosir.</p>
            </div>
            <a href="<?php echo e(route('price-lists.index')); ?>" class="text-xs font-bold text-blue-600 hover:underline">
                Kelola Daftar Harga &rarr;
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[11px] font-semibold">
                    <tr>
                        <th class="py-3.5 px-6">Daftar Harga</th>
                        <th class="py-3.5 px-6">Saluran Pasar</th>
                        <th class="py-3.5 px-6">Satuan Jual</th>
                        <th class="py-3.5 px-6 text-center">Min. Pembelian</th>
                        <th class="py-3.5 px-6 text-right">Harga Jual Satuan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php $__empty_1 = true; $__currentLoopData = $product->priceListItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pli): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="hover:bg-slate-50">
                        <td class="py-3.5 px-6">
                            <span class="font-bold text-slate-900 block"><?php echo e($pli->priceList?->name); ?></span>
                            <span class="text-[10px] font-mono text-slate-400"><?php echo e($pli->priceList?->code); ?></span>
                        </td>
                        <td class="py-3.5 px-6">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold 
                                <?php echo e($pli->priceList?->channel_type === 'MT' ? 'bg-blue-100 text-blue-800' : 'bg-emerald-100 text-emerald-800'); ?>">
                                <?php echo e($pli->priceList?->channel_type); ?>

                            </span>
                        </td>
                        <td class="py-3.5 px-6 font-bold text-slate-800">
                            <?php echo e($pli->productUnit?->unit_name); ?>

                        </td>
                        <td class="py-3.5 px-6 text-center text-slate-600">
                            &ge; <?php echo e($pli->min_quantity); ?>

                        </td>
                        <td class="py-3.5 px-6 text-right font-extrabold text-blue-600">
                            Rp <?php echo e(number_format($pli->unit_price, 0, ',', '.')); ?>

                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="5" class="py-8 text-center text-slate-500">
                            Produk ini belum dipetakan ke daftar harga manapun.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/products/show.blade.php ENDPATH**/ ?>