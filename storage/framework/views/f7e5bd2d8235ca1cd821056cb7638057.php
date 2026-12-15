<?php $__env->startSection('title', 'Detail Inbound GRN ' . $grn->grn_number); ?>
<?php $__env->startSection('page_title', 'Detail Penerimaan Barang: ' . $grn->grn_number); ?>

<?php $__env->startSection('content'); ?>
<div class="max-w-5xl mx-auto space-y-6">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-4">
            <div>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700"><?php echo e($grn->status); ?></span>
                <h3 class="text-lg font-extrabold text-slate-900 font-mono mt-1"><?php echo e($grn->grn_number); ?></h3>
                <p class="text-xs text-slate-500">Supplier: <strong><?php echo e($grn->supplier_name); ?></strong> • Gudang: <strong><?php echo e($grn->warehouse?->name); ?></strong></p>
            </div>
            <div class="text-right text-xs text-slate-600">
                <div>Tanggal Terima: <strong><?php echo e($grn->received_date?->format('d M Y')); ?></strong></div>
                <div>No. PO Supplier: <span class="font-mono font-bold"><?php echo e($grn->supplier_po_number ?: '-'); ?></span></div>
                <div>No. SJ Supplier: <span class="font-mono font-bold"><?php echo e($grn->supplier_do_number ?: '-'); ?></span></div>
            </div>
        </div>

        <div class="overflow-x-auto mt-4">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px] font-bold">
                    <tr>
                        <th class="py-2.5 px-4">SKU & Produk</th>
                        <th class="py-2.5 px-4">Batch / Lot</th>
                        <th class="py-2.5 px-4">Kadaluwarsa</th>
                        <th class="py-2.5 px-4 text-right">Qty Terima</th>
                        <th class="py-2.5 px-4 text-right">Qty Base UOM</th>
                        <th class="py-2.5 px-4 text-right">HPP / Base</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php $__currentLoopData = $grn->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td class="py-3 px-4 font-semibold text-slate-800"><?php echo e($item->product?->sku); ?> — <?php echo e($item->product?->name); ?></td>
                        <td class="py-3 px-4 font-mono font-bold text-blue-700"><?php echo e($item->batch_number); ?></td>
                        <td class="py-3 px-4"><?php echo e($item->expiry_date?->format('d M Y')); ?></td>
                        <td class="py-3 px-4 text-right font-bold"><?php echo e($item->qty_received); ?> <?php echo e($item->productUnit?->unit_name ?? $item->product?->base_uom); ?></td>
                        <td class="py-3 px-4 text-right font-mono"><?php echo e(number_format($item->qty_base)); ?> <?php echo e($item->product?->base_uom); ?></td>
                        <td class="py-3 px-4 text-right font-mono">Rp <?php echo e(number_format($item->unit_cost, 0, ',', '.')); ?></td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        </div>

        <div class="mt-4 pt-4 border-t border-slate-100 flex items-center justify-between">
            <a href="<?php echo e(route('inventory.grn.index')); ?>" class="text-xs font-bold text-slate-600 hover:underline">← Kembali ke Daftar GRN</a>
            <div class="text-sm font-extrabold text-slate-900">Total Nilai Masuk: Rp <?php echo e(number_format($grn->total_cost, 0, ',', '.')); ?></div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/inventory/grn/show.blade.php ENDPATH**/ ?>