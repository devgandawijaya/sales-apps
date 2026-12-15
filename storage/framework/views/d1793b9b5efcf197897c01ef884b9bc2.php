<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tanda Terima Tukar Faktur — <?php echo e($receiptNo); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body class="bg-slate-100 p-6 text-slate-800">
<div class="max-w-3xl mx-auto bg-white rounded-2xl shadow-lg border border-slate-200 p-8 space-y-6">
    <div class="no-print flex justify-end gap-2">
        <button onclick="window.print()" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">🖨️ Cetak Tanda Terima</button>
    </div>

    <div class="flex items-start justify-between border-b-2 border-slate-900 pb-4">
        <div>
            <h1 class="text-xl font-extrabold uppercase tracking-tight">Tanda Terima Tukar Faktur</h1>
            <p class="text-xs text-slate-500 mt-0.5"><?php echo e(\App\Domain\Tenant\TenantContext::getTenant()?->name ?? 'Enterprise Sales & Distribution'); ?></p>
        </div>
        <div class="text-right text-xs">
            <div class="font-mono font-bold text-sm"><?php echo e($receiptNo); ?></div>
            <div>Tanggal: <strong><?php echo e(now()->format('d M Y')); ?></strong></div>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 text-xs bg-slate-50 p-4 rounded-xl border border-slate-200">
        <div>
            <span class="text-[10px] uppercase font-bold text-slate-400">Pelanggan / Penerima</span>
            <div class="font-bold text-slate-900 text-sm"><?php echo e($customer?->name ?? 'Gabungan Pelanggan'); ?></div>
            <div class="text-slate-600"><?php echo e($customer?->address ?? '-'); ?></div>
        </div>
        <div class="text-right">
            <span class="text-[10px] uppercase font-bold text-slate-400">Total Tagihan Diserahkan</span>
            <div class="font-mono font-extrabold text-lg text-slate-900">Rp <?php echo e(number_format($totalAmount, 0, ',', '.')); ?></div>
            <div class="text-slate-500"><?php echo e($invoices->count()); ?> lembar faktur asli + faktur pajak</div>
        </div>
    </div>

    <table class="w-full text-left text-xs border-collapse">
        <thead>
            <tr class="border-y-2 border-slate-800 uppercase text-[10px] font-bold">
                <th class="py-2 px-2">No</th>
                <th class="py-2 px-2">Nomor Faktur</th>
                <th class="py-2 px-2">Faktur Pajak (NSFP)</th>
                <th class="py-2 px-2">Tgl Faktur</th>
                <th class="py-2 px-2">Jatuh Tempo</th>
                <th class="py-2 px-2 text-right">Sisa Tagihan (Rp)</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            <?php $__empty_1 = true; $__currentLoopData = $invoices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $inv): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
                <td class="py-2 px-2"><?php echo e($i + 1); ?></td>
                <td class="py-2 px-2 font-mono font-bold"><?php echo e($inv->invoice_number); ?></td>
                <td class="py-2 px-2 font-mono"><?php echo e($inv->tax_invoice_number ?: '-'); ?></td>
                <td class="py-2 px-2"><?php echo e($inv->invoice_date?->format('d/m/Y')); ?></td>
                <td class="py-2 px-2 font-semibold"><?php echo e($inv->due_date?->format('d/m/Y')); ?></td>
                <td class="py-2 px-2 text-right font-mono font-bold"><?php echo e(number_format($inv->balance_due, 0, ',', '.')); ?></td>
            </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr>
                <td colspan="6" class="py-6 text-center text-slate-400">Tidak ada faktur terbuka untuk ditukarkan.</td>
            </tr>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr class="border-t-2 border-slate-800 font-extrabold">
                <td colspan="5" class="py-2.5 px-2 text-right uppercase">Total Sisa Tagihan</td>
                <td class="py-2.5 px-2 text-right font-mono">Rp <?php echo e(number_format($totalAmount, 0, ',', '.')); ?></td>
            </tr>
        </tfoot>
    </table>

    <div class="grid grid-cols-3 gap-6 pt-10 text-center text-xs">
        <div>
            <div class="font-bold">Diserahkan Oleh (Kolektor)</div>
            <div class="h-16 border-b border-slate-400 mt-4"></div>
            <div class="text-[11px] text-slate-500 mt-1"><?php echo e(auth()->user()?->name ?? 'Staff Penagihan'); ?></div>
        </div>
        <div>
            <div class="font-bold">Diperiksa Oleh (Admin AR)</div>
            <div class="h-16 border-b border-slate-400 mt-4"></div>
            <div class="text-[11px] text-slate-500 mt-1">Finance / Piutang</div>
        </div>
        <div>
            <div class="font-bold">Diterima Oleh (Pelanggan)</div>
            <div class="h-16 border-b border-slate-400 mt-4"></div>
            <div class="text-[11px] text-slate-500 mt-1">Nama, Stempel & Tanggal Janji Bayar</div>
        </div>
    </div>
</div>
</body>
</html>
<?php /**PATH /var/www/html/resources/views/finance/invoices/exchange_receipt.blade.php ENDPATH**/ ?>