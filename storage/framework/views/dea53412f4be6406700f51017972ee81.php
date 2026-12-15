<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Berita Acara Stock Opname <?php echo e($opname->opname_number); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print { .no-print { display: none !important; } body { background: #fff !important; } }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 p-6 font-sans text-xs">
    <div class="max-w-4xl mx-auto bg-white p-8 rounded-xl shadow border border-slate-200 space-y-6">
        <div class="no-print flex justify-between items-center pb-4 border-b border-slate-200">
            <a href="<?php echo e(route('opname.show', $opname->id)); ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 font-bold text-slate-700">&larr; Kembali</a>
            <button onclick="window.print()" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold">🖨️ Cetak Berita Acara</button>
        </div>

        <div class="flex justify-between items-start border-b-2 border-slate-900 pb-4">
            <div>
                <div class="text-lg font-extrabold uppercase"><?php echo e(\App\Domain\Tenant\TenantContext::getTenant()?->name ?? 'Enterprise Sales Distribution'); ?></div>
                <div class="text-[11px] text-slate-500">Berita Acara Resmi Pemeriksaan Fisik Persediaan (Stock Opname)</div>
            </div>
            <div class="text-right">
                <div class="text-base font-extrabold uppercase">BERITA ACARA OPNAME</div>
                <div class="font-mono font-bold text-blue-700 text-sm"><?php echo e($opname->opname_number); ?></div>
                <div class="text-[11px] text-slate-500">Status: <b><?php echo e($opname->status); ?></b></div>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-slate-50 p-3.5 rounded-lg border border-slate-200 text-[11px]">
            <div><span class="text-slate-400 block">Judul Sesi</span><b><?php echo e($opname->title); ?></b></div>
            <div><span class="text-slate-400 block">Cabang / Gudang</span><b><?php echo e($opname->branch?->name ?? '-'); ?> — <?php echo e($opname->warehouse?->name ?? '-'); ?></b></div>
            <div><span class="text-slate-400 block">Metode Hitung</span><b><?php echo e($opname->count_type); ?> <?php echo e($opname->blind_count ? '(Blind)' : ''); ?></b></div>
            <div><span class="text-slate-400 block">Variansi Nilai COGS</span><b class="font-mono <?php echo e($opname->total_cogs_variance < 0 ? 'text-rose-700' : 'text-emerald-700'); ?>">Rp <?php echo e(number_format($opname->total_cogs_variance, 0, ',', '.')); ?></b></div>
        </div>

        <table class="w-full border-collapse border border-slate-300 text-xs">
            <thead class="bg-slate-100">
                <tr>
                    <th class="border border-slate-300 py-2 px-2.5 text-center">No</th>
                    <th class="border border-slate-300 py-2 px-2.5 text-left">SKU & Produk</th>
                    <th class="border border-slate-300 py-2 px-2.5 text-left">Batch & Exp</th>
                    <th class="border border-slate-300 py-2 px-2.5 text-center">Stok Sistem</th>
                    <th class="border border-slate-300 py-2 px-2.5 text-center">Hitung Fisik</th>
                    <th class="border border-slate-300 py-2 px-2.5 text-center">Selisih</th>
                    <th class="border border-slate-300 py-2 px-2.5 text-right">Dampak COGS</th>
                    <th class="border border-slate-300 py-2 px-2.5 text-left">Alasan</th>
                </tr>
            </thead>
            <tbody>
                <?php $__currentLoopData = $opname->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $idx => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td class="border border-slate-300 py-2 px-2.5 text-center"><?php echo e($idx + 1); ?></td>
                    <td class="border border-slate-300 py-2 px-2.5">
                        <div class="font-bold"><?php echo e($item->product?->name ?? '-'); ?></div>
                        <div class="font-mono text-[10px] text-slate-500"><?php echo e($item->product?->sku ?? '-'); ?></div>
                    </td>
                    <td class="border border-slate-300 py-2 px-2.5 font-mono text-[11px]">
                        <?php echo e($item->batch_number); ?><br>
                        <span class="text-slate-400"><?php echo e($item->expiry_date?->format('d/m/Y') ?? '-'); ?></span>
                    </td>
                    <td class="border border-slate-300 py-2 px-2.5 text-center"><?php echo e($item->system_qty); ?></td>
                    <td class="border border-slate-300 py-2 px-2.5 text-center font-bold"><?php echo e($item->physical_qty); ?></td>
                    <td class="border border-slate-300 py-2 px-2.5 text-center font-bold <?php echo e($item->discrepancy_qty != 0 ? 'text-rose-700' : ''); ?>">
                        <?php echo e($item->discrepancy_qty > 0 ? '+' : ''); ?><?php echo e($item->discrepancy_qty); ?>

                    </td>
                    <td class="border border-slate-300 py-2 px-2.5 text-right font-mono">Rp <?php echo e(number_format($item->discrepancy_cogs_value, 0, ',', '.')); ?></td>
                    <td class="border border-slate-300 py-2 px-2.5"><?php echo e(\App\Support\MasterOptions::OPNAME_REASONS[$item->reason_code] ?? ($item->reason_code ?? '-')); ?></td>
                </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>

        <div class="grid grid-cols-3 gap-6 pt-8 text-center">
            <div class="space-y-14">
                <div class="font-bold">Petugas Pemeriksa (Auditor)</div>
                <div class="border-t border-slate-400 pt-1">
                    <div class="font-semibold"><?php echo e($opname->creator?->name ?? '(........................)'); ?></div>
                    <div class="text-[10px] text-slate-400"><?php echo e($opname->created_at?->format('d/m/Y H:i')); ?></div>
                </div>
            </div>
            <div class="space-y-14">
                <div class="font-bold">Kepala Gudang</div>
                <div class="border-t border-slate-400 pt-1">
                    <div class="font-semibold">(........................)</div>
                    <div class="text-[10px] text-slate-400">Verifikasi Fisik</div>
                </div>
            </div>
            <div class="space-y-14">
                <div class="font-bold">Disetujui Oleh (Manager / Finance)</div>
                <div class="border-t border-slate-400 pt-1">
                    <div class="font-semibold"><?php echo e($opname->approver?->name ?? '(........................)'); ?></div>
                    <div class="text-[10px] text-slate-400"><?php echo e($opname->approved_at ? 'Posted: ' . $opname->approved_at->format('d/m/Y H:i') : 'Menunggu Otorisasi'); ?></div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
<?php /**PATH /var/www/html/resources/views/inventory/opname/print.blade.php ENDPATH**/ ?>