<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Jalan Transfer <?php echo e($transfer->transfer_number); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print { .no-print { display: none !important; } body { background: #fff !important; } }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 p-6 font-sans text-xs">
    <div class="max-w-4xl mx-auto bg-white p-8 rounded-xl shadow border border-slate-200 space-y-6">
        <div class="no-print flex justify-between items-center pb-4 border-b border-slate-200">
            <a href="<?php echo e(route('transfers.show', $transfer->id)); ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 font-bold text-slate-700">&larr; Kembali</a>
            <button onclick="window.print()" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold">🖨️ Cetak / Simpan PDF</button>
        </div>

        <!-- Kop Dokumen -->
        <div class="flex justify-between items-start border-b-2 border-slate-900 pb-4">
            <div>
                <div class="text-lg font-extrabold tracking-tight uppercase"><?php echo e(\App\Domain\Tenant\TenantContext::getTenant()?->name ?? 'Enterprise Sales Distribution'); ?></div>
                <div class="text-[11px] text-slate-500">Dokumen Resmi Pengiriman & Mutasi Antar-Gudang (Internal Transfer DO)</div>
            </div>
            <div class="text-right">
                <div class="text-base font-extrabold uppercase tracking-wider">SURAT JALAN TRANSFER</div>
                <div class="font-mono font-bold text-blue-700 text-sm"><?php echo e($transfer->transfer_number); ?></div>
                <div class="text-[11px] text-slate-500">Status: <b><?php echo e($transfer->status); ?></b></div>
            </div>
        </div>

        <!-- Informasi Pengiriman -->
        <div class="grid grid-cols-2 gap-6">
            <div class="p-3.5 rounded-lg border border-slate-200 space-y-1">
                <div class="text-[10px] font-bold uppercase text-slate-400">Gudang Asal (Pengirim)</div>
                <div class="font-bold text-sm"><?php echo e($transfer->fromWarehouse?->name ?? '-'); ?> (<?php echo e($transfer->fromWarehouse?->code ?? '-'); ?>)</div>
                <div class="text-slate-600">Cabang: <?php echo e($transfer->fromWarehouse?->branch?->name ?? '-'); ?></div>
                <div class="text-slate-500"><?php echo e($transfer->fromWarehouse?->address ?? '-'); ?></div>
            </div>
            <div class="p-3.5 rounded-lg border border-slate-200 space-y-1">
                <div class="text-[10px] font-bold uppercase text-slate-400">Gudang Tujuan (Penerima)</div>
                <div class="font-bold text-sm"><?php echo e($transfer->toWarehouse?->name ?? '-'); ?> (<?php echo e($transfer->toWarehouse?->code ?? '-'); ?>)</div>
                <div class="text-slate-600">Cabang: <?php echo e($transfer->toWarehouse?->branch?->name ?? '-'); ?></div>
                <div class="text-slate-500"><?php echo e($transfer->toWarehouse?->address ?? '-'); ?></div>
            </div>
        </div>

        <div class="grid grid-cols-4 gap-3 text-[11px] bg-slate-50 p-3 rounded-lg border border-slate-200">
            <div><span class="text-slate-400 block">Supir / Kurir</span><b><?php echo e($transfer->driver_name ?? '-'); ?></b></div>
            <div><span class="text-slate-400 block">No. Polisi Armada</span><b class="font-mono"><?php echo e($transfer->vehicle_number ?? '-'); ?></b></div>
            <div><span class="text-slate-400 block">Waktu Berangkat</span><b><?php echo e($transfer->dispatched_at?->format('d M Y H:i') ?? 'Belum Berangkat'); ?></b></div>
            <div><span class="text-slate-400 block">Disetujui Oleh</span><b><?php echo e($transfer->approver?->name ?? '-'); ?></b></div>
        </div>

        <!-- Rincian Barang -->
        <table class="w-full border-collapse border border-slate-300 text-xs">
            <thead class="bg-slate-100">
                <tr>
                    <th class="border border-slate-300 py-2 px-3 text-center w-10">No</th>
                    <th class="border border-slate-300 py-2 px-3 text-left">SKU & Nama Barang</th>
                    <th class="border border-slate-300 py-2 px-3 text-left">No. Batch / Lot</th>
                    <th class="border border-slate-300 py-2 px-3 text-center">Kedaluwarsa</th>
                    <th class="border border-slate-300 py-2 px-3 text-center">Satuan</th>
                    <th class="border border-slate-300 py-2 px-3 text-center">Qty Kirim</th>
                    <th class="border border-slate-300 py-2 px-3 text-center">Qty Terima</th>
                </tr>
            </thead>
            <tbody>
                <?php $__currentLoopData = $transfer->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $idx => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td class="border border-slate-300 py-2 px-3 text-center"><?php echo e($idx + 1); ?></td>
                    <td class="border border-slate-300 py-2 px-3">
                        <div class="font-bold"><?php echo e($item->product?->name ?? '-'); ?></div>
                        <div class="font-mono text-[10px] text-slate-500"><?php echo e($item->product?->sku ?? '-'); ?></div>
                    </td>
                    <td class="border border-slate-300 py-2 px-3 font-mono"><?php echo e($item->batch_number); ?></td>
                    <td class="border border-slate-300 py-2 px-3 text-center"><?php echo e($item->expiry_date?->format('d/m/Y') ?? '-'); ?></td>
                    <td class="border border-slate-300 py-2 px-3 text-center"><?php echo e($item->productUnit?->unit_name ?? '-'); ?></td>
                    <td class="border border-slate-300 py-2 px-3 text-center font-bold"><?php echo e($item->qty_sent); ?></td>
                    <td class="border border-slate-300 py-2 px-3 text-center"><?php echo e($transfer->received_date ? $item->qty_received : '.....'); ?></td>
                </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>

        <?php if($transfer->notes): ?>
            <div class="text-xs"><b>Catatan Pengirim:</b> <?php echo e($transfer->notes); ?></div>
        <?php endif; ?>
        <?php if($transfer->reconciliation_notes): ?>
            <div class="p-3 rounded-lg bg-slate-50 border border-slate-300 text-xs">
                <b>Berita Acara Rekonsiliasi Selisih (<?php echo e($transfer->reconciliation_action); ?>):</b> <?php echo e($transfer->reconciliation_notes); ?>

                (<?php echo e($transfer->reconciled_at?->format('d/m/Y H:i')); ?>)
            </div>
        <?php endif; ?>

        <!-- Log Otorisasi & Tanda Tangan -->
        <div class="grid grid-cols-3 gap-6 pt-8 text-center">
            <div class="space-y-14">
                <div class="font-bold">Diserahkan Oleh (Gudang Asal)</div>
                <div class="border-t border-slate-400 pt-1">
                    <div class="font-semibold"><?php echo e($transfer->creator?->name ?? '(........................)'); ?></div>
                    <div class="text-[10px] text-slate-400"><?php echo e($transfer->created_at?->format('d/m/Y H:i')); ?></div>
                </div>
            </div>
            <div class="space-y-14">
                <div class="font-bold">Disetujui / Pengemudi Armada</div>
                <div class="border-t border-slate-400 pt-1">
                    <div class="font-semibold"><?php echo e($transfer->driver_name ?: ($transfer->approver?->name ?? '(........................)')); ?></div>
                    <div class="text-[10px] text-slate-400"><?php echo e($transfer->approved_at ? 'Approved: ' . $transfer->approved_at->format('d/m/Y H:i') : 'Pengirim / Ekspedisi'); ?></div>
                </div>
            </div>
            <div class="space-y-14">
                <div class="font-bold">Diterima Oleh (Gudang Tujuan)</div>
                <div class="border-t border-slate-400 pt-1">
                    <div class="font-semibold"><?php echo e($transfer->receiver?->name ?? '(........................)'); ?></div>
                    <div class="text-[10px] text-slate-400"><?php echo e($transfer->received_date ? $transfer->received_date->format('d/m/Y H:i') : 'Tanggal & Stempel'); ?></div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
<?php /**PATH /var/www/html/resources/views/inventory/transfers/print.blade.php ENDPATH**/ ?>