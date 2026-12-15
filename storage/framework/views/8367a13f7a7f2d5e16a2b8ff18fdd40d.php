<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Peringatan Kadaluwarsa FEFO</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>@media print { .no-print { display: none !important; } body { background: #fff !important; } }</style>
</head>
<body class="bg-slate-100 text-slate-900 p-6 font-sans text-xs">
    <div class="max-w-5xl mx-auto bg-white p-8 rounded-xl shadow border border-slate-200 space-y-5">
        <div class="no-print flex justify-between items-center pb-4 border-b border-slate-200">
            <a href="<?php echo e(route('inventory.expiry-alerts')); ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 font-bold text-slate-700">&larr; Kembali</a>
            <button onclick="window.print()" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold">🖨️ Cetak Laporan</button>
        </div>

        <div class="flex justify-between items-start border-b-2 border-slate-900 pb-4">
            <div>
                <div class="text-lg font-extrabold uppercase"><?php echo e(\App\Domain\Tenant\TenantContext::getTenant()?->name ?? 'Enterprise Sales Distribution'); ?></div>
                <div class="text-[11px] text-slate-500">Laporan Audit Peringatan Kadaluwarsa & Rekomendasi Tindakan FEFO</div>
            </div>
            <div class="text-right text-[11px]">
                <div class="font-extrabold text-sm uppercase">EXPIRY ALERT REPORT</div>
                <div>Ambang Batas: <b>&lt; <?php echo e($threshold); ?> Hari</b> <?php echo e($severity ? '• Urgensi: ' . $severity : ''); ?></div>
                <div class="text-slate-400">Dicetak: <?php echo e(now()->format('d M Y H:i')); ?></div>
            </div>
        </div>

        <table class="w-full border-collapse border border-slate-300 text-xs">
            <thead class="bg-slate-100">
                <tr>
                    <th class="border border-slate-300 py-2 px-2">Urgensi</th>
                    <th class="border border-slate-300 py-2 px-2 text-left">Gudang</th>
                    <th class="border border-slate-300 py-2 px-2 text-left">SKU & Produk</th>
                    <th class="border border-slate-300 py-2 px-2 text-left">Batch</th>
                    <th class="border border-slate-300 py-2 px-2 text-center">Exp & Sisa</th>
                    <th class="border border-slate-300 py-2 px-2 text-center">Qty</th>
                    <th class="border border-slate-300 py-2 px-2 text-right">Nilai (Rp)</th>
                    <th class="border border-slate-300 py-2 px-2 text-left">Rekomendasi Tindakan</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $alerts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td class="border border-slate-300 py-2 px-2 text-center font-bold"><?php echo e($a['severity']); ?></td>
                    <td class="border border-slate-300 py-2 px-2"><?php echo e($a['warehouse_name']); ?></td>
                    <td class="border border-slate-300 py-2 px-2"><b><?php echo e($a['product_name']); ?></b><br><span class="font-mono text-[10px]"><?php echo e($a['product_sku']); ?></span></td>
                    <td class="border border-slate-300 py-2 px-2 font-mono"><?php echo e($a['batch_number']); ?></td>
                    <td class="border border-slate-300 py-2 px-2 text-center"><?php echo e($a['expiry_date']); ?><br><b><?php echo e($a['days_left'] <= 0 ? 'KADALUWARSA' : $a['days_left'] . ' Hari'); ?></b></td>
                    <td class="border border-slate-300 py-2 px-2 text-center font-bold"><?php echo e($a['qty_on_hand']); ?></td>
                    <td class="border border-slate-300 py-2 px-2 text-right font-mono"><?php echo e(number_format($a['stock_value'], 0, ',', '.')); ?></td>
                    <td class="border border-slate-300 py-2 px-2"><?php echo e($a['recommended_action']); ?></td>
                </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="8" class="border border-slate-300 py-6 text-center text-slate-400">Tidak ada batch mendekati kadaluwarsa.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
<?php /**PATH /var/www/html/resources/views/inventory/alerts/print.blade.php ENDPATH**/ ?>