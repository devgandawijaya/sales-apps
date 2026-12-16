

<?php $__env->startSection('title', 'Peringatan Kadaluwarsa (Expiry Alerts FEFO)'); ?>

<?php $__env->startSection('content'); ?>
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Peringatan Kadaluwarsa & Audit FEFO</h1>
            <p class="text-sm text-slate-500 mt-1">Sistem deteksi dini stok mendekati expired (Near-Expiry & Dead Stock Monitoring).</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?php echo e(route('inventory.expiry-alerts.export', request()->query())); ?>" class="px-3.5 py-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl shadow-sm transition">
                📥 Unduh CSV
            </a>
            <a href="<?php echo e(route('inventory.expiry-alerts.print', request()->query())); ?>" target="_blank" class="px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl shadow-sm transition">
                🖨️ Cetak Laporan
            </a>
            <a href="<?php echo e(route('inventory.ledger')); ?>" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition">
                &larr; Buku Besar Stok
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm">
            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Total Fisik Stok On-Hand</span>
            <span class="text-xl font-bold text-slate-800 mt-1 block"><?php echo e(number_format($valuation['total_qty_on_hand'])); ?> Unit</span>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm">
            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Total Valuasi Nilai Stok</span>
            <span class="text-xl font-bold text-blue-700 mt-1 block font-mono">Rp <?php echo e(number_format($valuation['total_valuation'], 0, ',', '.')); ?></span>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm">
            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Batch Kadaluwarsa / Kritis</span>
            <span class="text-xl font-bold text-rose-600 mt-1 block">
                <?php echo e($alerts->whereIn('severity', ['EXPIRED', 'CRITICAL'])->count()); ?> Batch
            </span>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm">
            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Batch Peringatan (&lt; <?php echo e($threshold); ?> Hari)</span>
            <span class="text-xl font-bold text-amber-600 mt-1 block">
                <?php echo e($alerts->count()); ?> Batch
            </span>
        </div>
    </div>

    <!-- Auto-Filter Bar -->
    <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm">
        <form action="<?php echo e(route('inventory.expiry-alerts')); ?>" method="GET" data-auto-filter class="flex flex-wrap gap-3 items-center">
            <input type="text" name="search" value="<?php echo e($search ?? request('search')); ?>" placeholder="Ketik otomatis cari produk, SKU, atau batch..."
                   class="text-xs px-3 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 w-56">

            <select name="warehouse_id" class="text-xs px-3 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 bg-white">
                <option value="">Semua Gudang</option>
                <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $wh): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($wh->id); ?>" <?php echo e($warehouseId == $wh->id ? 'selected' : ''); ?>><?php echo e($wh->name); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>

            <select name="severity" class="text-xs px-3 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 bg-white">
                <option value="">Semua Tingkat Urgensi</option>
                <option value="EXPIRED" <?php echo e(($severity ?? '') === 'EXPIRED' ? 'selected' : ''); ?>>EXPIRED (Sudah Kadaluwarsa)</option>
                <option value="CRITICAL" <?php echo e(($severity ?? '') === 'CRITICAL' ? 'selected' : ''); ?>>CRITICAL (H-30)</option>
                <option value="WARNING" <?php echo e(($severity ?? '') === 'WARNING' ? 'selected' : ''); ?>>WARNING (H-60)</option>
                <option value="NOTICE" <?php echo e(($severity ?? '') === 'NOTICE' ? 'selected' : ''); ?>>NOTICE (H-90+)</option>
            </select>

            <select name="threshold" class="text-xs px-3 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 bg-white">
                <option value="30" <?php echo e($threshold == 30 ? 'selected' : ''); ?>>Mendekati Expired (&lt; 30 Hari)</option>
                <option value="60" <?php echo e($threshold == 60 ? 'selected' : ''); ?>>Mendekati Expired (&lt; 60 Hari)</option>
                <option value="90" <?php echo e($threshold == 90 ? 'selected' : ''); ?>>Mendekati Expired (&lt; 90 Hari)</option>
                <option value="180" <?php echo e($threshold == 180 ? 'selected' : ''); ?>>Mendekati Expired (&lt; 180 Hari)</option>
            </select>

            <?php if(request()->anyFilled(['search', 'warehouse_id', 'severity']) || $threshold != 90): ?>
                <a href="<?php echo e(route('inventory.expiry-alerts')); ?>" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 rounded-lg text-xs font-semibold text-slate-600">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Alert Batches Table -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="bg-slate-100 text-slate-600 font-semibold border-b border-slate-200">
                        <th class="py-3 px-4">Tingkat Urgensi</th>
                        <th class="py-3 px-4">Gudang</th>
                        <th class="py-3 px-4">SKU & Nama Produk</th>
                        <th class="py-3 px-4">No. Batch</th>
                        <th class="py-3 px-4">Tanggal Kadaluwarsa</th>
                        <th class="py-3 px-4 text-center">Sisa Hari</th>
                        <th class="py-3 px-4 text-center">Stok On Hand</th>
                        <th class="py-3 px-4 text-center">Stok Bebas</th>
                        <th class="py-3 px-4 text-right">Nilai Batch</th>
                        <th class="py-3 px-4">Rekomendasi Tindakan</th>
                        <th class="py-3 px-4 text-right">Aksi Cepat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    <?php $__empty_1 = true; $__currentLoopData = $alerts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $alert): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold <?php echo e($alert['badge_class']); ?>">
                                    <?php echo e($alert['severity']); ?>

                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-medium block"><?php echo e($alert['warehouse_name']); ?></span>
                                <span class="text-[10px] font-mono text-slate-400"><?php echo e($alert['warehouse_type'] ?? ''); ?></span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-bold text-slate-800 block"><?php echo e($alert['product_name']); ?></span>
                                <span class="text-[11px] text-slate-400 font-mono"><?php echo e($alert['product_sku']); ?></span>
                            </td>
                            <td class="py-3 px-4 font-mono font-medium"><?php echo e($alert['batch_number']); ?></td>
                            <td class="py-3 px-4 font-semibold text-slate-800"><?php echo e($alert['expiry_date']); ?></td>
                            <td class="py-3 px-4 text-center font-bold <?php echo e($alert['days_left'] <= 30 ? 'text-rose-600' : 'text-amber-600'); ?>">
                                <?php echo e($alert['days_left'] <= 0 ? 'KADALUWARSA' : $alert['days_left'] . ' Hari'); ?>

                            </td>
                            <td class="py-3 px-4 text-center font-bold text-slate-800"><?php echo e($alert['qty_on_hand']); ?></td>
                            <td class="py-3 px-4 text-center font-bold text-emerald-700"><?php echo e($alert['qty_available']); ?></td>
                            <td class="py-3 px-4 text-right font-mono font-semibold text-slate-800 whitespace-nowrap">
                                Rp <?php echo e(number_format($alert['stock_value'], 0, ',', '.')); ?>

                            </td>
                            <td class="py-3 px-4 text-[11px] text-slate-600 max-w-xs">
                                <?php echo e($alert['recommended_action'] ?? '-'); ?>

                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <?php if(($alert['warehouse_type'] ?? '') === 'BAD_STOCK'): ?>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">Sudah di Bad Stock</span>
                                <?php elseif($alert['qty_available'] > 0 && in_array($alert['severity'], ['EXPIRED', 'CRITICAL']) && ($badStockWarehouses ?? collect())->isNotEmpty() && (auth()->user()?->hasPermission('inventory', 'adjust_stock') || auth()->user()?->isSuperAdmin())): ?>
                                    <button type="button"
                                            onclick="openQuarantineModal(<?php echo e($alert['stock_id']); ?>, '<?php echo e(addslashes($alert['product_name'])); ?>', '<?php echo e(addslashes($alert['batch_number'])); ?>', <?php echo e((int) $alert['qty_available']); ?>)"
                                            class="px-2.5 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-bold shadow-sm transition">
                                        ⚠ Karantina
                                    </button>
                                <?php else: ?>
                                    <span class="text-slate-300">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="11" class="py-8 text-center text-slate-400">Tidak ada batch produk mendekati masa kadaluwarsa pada kriteria ini.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Aksi Cepat Karantina ke Gudang BAD_STOCK -->
<div id="modalQuarantineBatch" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-base font-extrabold text-rose-700">Karantina Batch ke Gudang BAD_STOCK</h3>
                <p id="quarantineSubtitle" class="text-[11px] text-slate-500">Memindahkan stok keluar dari gudang siap jual</p>
            </div>
            <button type="button" onclick="document.getElementById('modalQuarantineBatch').classList.add('hidden')" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-400">✕</button>
        </div>
        <form action="<?php echo e(route('inventory.expiry-alerts.quarantine')); ?>" method="POST" class="space-y-3.5 text-xs">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="stock_id" id="quarantineStockId">
            <div>
                <label class="block font-bold text-slate-700 mb-1">Gudang Tujuan Karantina (BAD_STOCK) *</label>
                <select name="target_warehouse_id" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                    <?php $__currentLoopData = $badStockWarehouses ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $bwh): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($bwh->id); ?>"><?php echo e($bwh->code); ?> - <?php echo e($bwh->name); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Qty Dipindahkan (Satuan Dasar) *</label>
                <input type="number" name="qty" id="quarantineQtyInput" min="1" required class="w-full px-3 py-2 rounded-xl border border-slate-300 font-bold">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Alasan Karantina *</label>
                <input type="text" name="reason" id="quarantineReasonInput" value="Batch kedaluwarsa / mendekati expired — karantina dari gudang siap jual" required minlength="3" class="w-full px-3 py-2 rounded-xl border border-slate-300">
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalQuarantineBatch').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 font-bold text-slate-700">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold shadow-md">Pindahkan ke Bad Stock</button>
            </div>
        </form>
    </div>
</div>
<script>
function openQuarantineModal(stockId, productName, batchNumber, maxQty) {
    document.getElementById('quarantineStockId').value = stockId;
    document.getElementById('quarantineSubtitle').textContent = productName + ' (Batch: ' + batchNumber + ')';
    const qInp = document.getElementById('quarantineQtyInput');
    qInp.value = maxQty;
    qInp.max = maxQty;
    document.getElementById('modalQuarantineBatch').classList.remove('hidden');
}
</script>
<?php $__env->stopSection(); ?>


<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/inventory/alerts/index.blade.php ENDPATH**/ ?>