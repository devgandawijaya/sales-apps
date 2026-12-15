<?php $__env->startSection('title', 'Penerimaan Barang Pembelian (Inbound GRN)'); ?>
<?php $__env->startSection('page_title', 'Penerimaan Barang Pembelian (Inbound GRN)'); ?>

<?php $__env->startSection('content'); ?>
<div class="space-y-6">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h3 class="text-base font-bold text-slate-900">Penerimaan Barang dari Supplier / Principal (GRN)</h3>
            <p class="text-xs text-slate-500 mt-1">Setiap penerimaan otomatis membentuk Nomor GRN, Nomor Batch/Lot terkelola, serta posting mutasi masuk (IN) ke Buku Besar Stok.</p>
        </div>
        <a href="<?php echo e(route('inventory.grn.create')); ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition">
            + Catat Penerimaan Barang (GRN)
        </a>
    </div>

    <form method="GET" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-5">
            <input type="text" name="search" value="<?php echo e(request('search')); ?>" placeholder="Cari No. GRN, Supplier, No. PO/SJ..."
                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
        </div>
        <div class="sm:col-span-4">
            <select name="warehouse_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                <option value="">Semua Gudang Penerima</option>
                <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $w): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($w->id); ?>" <?php echo e(request('warehouse_id') == $w->id ? 'selected' : ''); ?>><?php echo e($w->code); ?> — <?php echo e($w->name); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <div class="sm:col-span-3 flex gap-2">
            <button type="submit" class="flex-1 py-2 px-3 rounded-xl bg-slate-900 text-white text-xs font-bold">Filter</button>
            <a href="<?php echo e(route('inventory.grn.index')); ?>" class="py-2 px-3 rounded-xl border border-slate-300 text-xs font-bold text-slate-600">Reset</a>
        </div>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px] font-bold">
                    <tr>
                        <th class="py-3 px-4">No. GRN</th>
                        <th class="py-3 px-4">Tanggal</th>
                        <th class="py-3 px-4">Supplier / Principal</th>
                        <th class="py-3 px-4">Ref. PO / SJ</th>
                        <th class="py-3 px-4">Gudang Tujuan</th>
                        <th class="py-3 px-4 text-center">Item</th>
                        <th class="py-3 px-4 text-right">Total Nilai (HPP)</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php $__empty_1 = true; $__currentLoopData = $grns; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $g): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="hover:bg-slate-50">
                        <td class="py-3 px-4 font-mono font-bold text-blue-700"><?php echo e($g->grn_number); ?></td>
                        <td class="py-3 px-4"><?php echo e($g->received_date?->format('d M Y')); ?></td>
                        <td class="py-3 px-4 font-semibold text-slate-800"><?php echo e($g->supplier_name); ?></td>
                        <td class="py-3 px-4 text-slate-600">
                            PO: <?php echo e($g->supplier_po_number ?: '-'); ?>

                            <span class="block text-[10px] text-slate-400">SJ: <?php echo e($g->supplier_do_number ?: '-'); ?></span>
                        </td>
                        <td class="py-3 px-4"><?php echo e($g->warehouse?->name ?? '-'); ?></td>
                        <td class="py-3 px-4 text-center font-bold"><?php echo e($g->items_count); ?></td>
                        <td class="py-3 px-4 text-right font-mono font-bold text-slate-900">Rp <?php echo e(number_format($g->total_cost, 0, ',', '.')); ?></td>
                        <td class="py-3 px-4 text-right">
                            <a href="<?php echo e(route('inventory.grn.show', $g->id)); ?>" class="text-blue-600 hover:underline font-bold">Detail</a>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="8" class="py-8 text-center text-slate-400">Belum ada dokumen Penerimaan Barang (GRN).</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if($grns->hasPages()): ?>
            <div class="p-4 border-t border-slate-100"><?php echo e($grns->links()); ?></div>
        <?php endif; ?>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/inventory/grn/index.blade.php ENDPATH**/ ?>