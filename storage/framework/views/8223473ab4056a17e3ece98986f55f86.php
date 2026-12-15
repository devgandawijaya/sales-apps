

<?php $__env->startSection('title', 'Keuangan & Piutang Usaha (AR Aging)'); ?>
<?php $__env->startSection('page_title', 'Faktur Penjualan & Pemantauan Piutang'); ?>

<?php $__env->startSection('content'); ?>
<div class="space-y-6">

    <!-- Top Action Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Manajemen Piutang & Penagihan (AR)</h1>
            <p class="text-xs text-slate-500">Penerbitan faktur pajak, rekonsiliasi kas/bank, dan pemantauan jatuh tempo tagihan pelanggan.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="<?php echo e(route('finance.ar-aging.export')); ?>"
               class="px-3.5 py-2 rounded-xl border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-bold transition flex items-center gap-1.5 shadow-sm">
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Unduh CSV Aging</span>
            </a>

            <a href="<?php echo e(route('finance.invoices.create')); ?>"
               class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition flex items-center gap-1.5 shadow-md shadow-blue-500/20">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>+ Terbitkan Faktur</span>
            </a>

            <a href="<?php echo e(route('finance.payments.create')); ?>"
               class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition flex items-center gap-1.5 shadow-md shadow-emerald-500/20">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                <span>+ Catat Pembayaran</span>
            </a>
        </div>
    </div>

    <!-- Alerts -->
    <?php if(session('success')): ?>
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
            <?php echo e(session('success')); ?>

        </div>
    <?php endif; ?>

    <!-- AR Aging Breakdown Card -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Jadwal Penuaan Piutang Usaha (AR Aging Schedule)</h3>
                <p class="text-xs text-slate-500">Klasifikasi risiko penagihan piutang pelanggan berdasarkan tanggal jatuh tempo</p>
            </div>
            <div class="text-right">
                <span class="text-xs text-slate-500 block">Total Piutang Belum Terbayar:</span>
                <span class="text-xl font-extrabold text-rose-600">Rp <?php echo e(number_format($aging['total_outstanding_ar'], 0, ',', '.')); ?></span>
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70">
                <span class="text-xs font-medium text-slate-500 block">Lancar (0 - 30 Hari)</span>
                <span class="text-lg font-bold text-slate-800 mt-1 block font-mono">Rp <?php echo e(number_format($aging['current_0_to_30_days'], 0, ',', '.')); ?></span>
                <span class="text-[11px] text-emerald-600 font-semibold">Dalam batas wajar TOP</span>
            </div>
            <div class="p-4 rounded-xl bg-amber-50/60 border border-amber-200/70">
                <span class="text-xs font-medium text-amber-800 block">Jatuh Tempo (31 - 60 Hari)</span>
                <span class="text-lg font-bold text-amber-900 mt-1 block font-mono">Rp <?php echo e(number_format($aging['overdue_31_to_60_days'], 0, ',', '.')); ?></span>
                <span class="text-[11px] text-amber-700 font-semibold">Follow up penagih</span>
            </div>
            <div class="p-4 rounded-xl bg-orange-50/60 border border-orange-200/70">
                <span class="text-xs font-medium text-orange-800 block">Kritis (61 - 90 Hari)</span>
                <span class="text-lg font-bold text-orange-900 mt-1 block font-mono">Rp <?php echo e(number_format($aging['overdue_61_to_90_days'], 0, ',', '.')); ?></span>
                <span class="text-[11px] text-orange-700 font-semibold">Peringatan kredit toko</span>
            </div>
            <div class="p-4 rounded-xl bg-rose-50/60 border border-rose-200/70">
                <span class="text-xs font-medium text-rose-800 block">Macet (> 90 Hari)</span>
                <span class="text-lg font-bold text-rose-900 mt-1 block font-mono">Rp <?php echo e(number_format($aging['overdue_over_90_days'], 0, ',', '.')); ?></span>
                <span class="text-[11px] text-rose-700 font-semibold">Kunci pesanan (Hold)</span>
            </div>
        </div>
    </div>

    <!-- Tabel Faktur Penjualan (Invoices) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Daftar Faktur Penjualan (Invoices)</h3>
                <p class="text-xs text-slate-500">Mencakup faktur komersial dan faktur pajak saluran GT & MT</p>
            </div>
            <form method="GET" action="<?php echo e(route('finance.index')); ?>" data-auto-filter class="flex flex-wrap items-center gap-2">
                <input type="text" name="search" value="<?php echo e(request('search')); ?>" placeholder="Ketik otomatis cari No. Faktur / NSFP / Pelanggan..."
                       class="px-3 py-1.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-blue-600 focus:outline-none w-56">
                <select name="status" class="px-3 py-1.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-blue-600 focus:outline-none bg-white">
                    <option value="">Semua Status</option>
                    <option value="UNPAID" <?php echo e(request('status') === 'UNPAID' ? 'selected' : ''); ?>>Belum Lunas (UNPAID)</option>
                    <option value="PARTIAL" <?php echo e(request('status') === 'PARTIAL' ? 'selected' : ''); ?>>Bayar Sebagian (PARTIAL)</option>
                    <option value="PARTIAL_OVERDUE" <?php echo e(request('status') === 'PARTIAL_OVERDUE' ? 'selected' : ''); ?>>Sebagian &bull; Jatuh Tempo</option>
                    <option value="OVERDUE" <?php echo e(request('status') === 'OVERDUE' ? 'selected' : ''); ?>>Jatuh Tempo (OVERDUE)</option>
                    <option value="PAID" <?php echo e(request('status') === 'PAID' ? 'selected' : ''); ?>>Lunas (PAID)</option>
                    <option value="VOID" <?php echo e(request('status') === 'VOID' ? 'selected' : ''); ?>>Dibatalkan (VOID)</option>
                </select>
                <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition">Filter</button>
                <?php if(request()->hasAny(['search', 'status'])): ?>
                    <a href="<?php echo e(route('finance.index')); ?>" class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold">Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px] font-bold tracking-wider">
                    <tr>
                        <th class="py-3 px-4">Nomor Faktur</th>
                        <th class="py-3 px-4">Pelanggan</th>
                        <th class="py-3 px-4 text-center">Saluran</th>
                        <th class="py-3 px-4">Jatuh Tempo</th>
                        <th class="py-3 px-4 text-right">Nilai Faktur</th>
                        <th class="py-3 px-4 text-right">Sisa Tagihan</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php $__empty_1 = true; $__currentLoopData = $invoices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $inv): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="py-3.5 px-4 font-bold text-blue-600 font-mono">
                            <a href="<?php echo e(route('finance.invoices.show', $inv->id)); ?>" class="hover:underline">
                                <?php echo e($inv->invoice_number); ?>

                            </a>
                            <span class="block text-[10px] text-slate-400 font-normal">NSFP: <?php echo e($inv->tax_invoice_number ?? '-'); ?></span>
                        </td>
                        <td class="py-3.5 px-4 font-semibold text-slate-800">
                            <?php echo e($inv->customer?->name ?? $inv->customer_name); ?>

                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <?php if(($inv->customer?->channel ?? $inv->customer_channel) === 'GT'): ?>
                            <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">GT</span>
                            <?php else: ?>
                            <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 border border-blue-300">MT</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">
                            <?php echo e(is_string($inv->due_date) ? $inv->due_date : $inv->due_date?->format('d M Y')); ?>

                        </td>
                        <td class="py-3.5 px-4 text-right text-slate-700 font-mono">Rp <?php echo e(number_format($inv->grand_total, 0, ',', '.')); ?></td>
                        <td class="py-3.5 px-4 text-right font-bold text-rose-600 font-mono">Rp <?php echo e(number_format($inv->balance_due, 0, ',', '.')); ?></td>
                        <td class="py-3.5 px-4 text-center">
                            <?php $eff = $inv->effective_status; ?>
                            <?php if($eff === 'PAID'): ?>
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">Lunas</span>
                            <?php elseif($eff === 'VOID'): ?>
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-300">Dibatalkan (Void)</span>
                            <?php elseif($eff === 'PARTIAL_OVERDUE'): ?>
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-300">Sebagian &bull; Jatuh Tempo</span>
                            <?php elseif($eff === 'PARTIAL'): ?>
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 border border-blue-300">Bayar Sebagian</span>
                            <?php elseif($eff === 'OVERDUE'): ?>
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-300">Jatuh Tempo</span>
                            <?php else: ?>
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300">Belum Lunas</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-3.5 px-4 text-right space-x-1">
                            <a href="<?php echo e(route('finance.invoices.show', $inv->id)); ?>" class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                                Detail
                            </a>
                            <a href="<?php echo e(route('finance.invoices.print', $inv->id)); ?>" target="_blank" class="px-2 py-1 rounded border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-semibold">
                                🖨️ Cetak
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="8" class="py-8 text-center text-slate-500">Tidak ada data faktur.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if($invoices->hasPages()): ?>
        <div class="p-4 border-t border-slate-100">
            <?php echo e($invoices->links()); ?>

        </div>
        <?php endif; ?>
    </div>

    <!-- Tabel Riwayat Pembayaran -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Riwayat Pembayaran & Rekonsiliasi Kas</h3>
                <p class="text-xs text-slate-500">Catatan penerimaan pembayaran tunai, transfer bank, dan warkat giro</p>
            </div>
            <a href="<?php echo e(route('finance.payments.create')); ?>" class="text-xs text-emerald-600 font-bold hover:underline">
                + Tambah Pembayaran
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px] font-bold tracking-wider">
                    <tr>
                        <th class="py-3 px-4">Nomor Kuitansi</th>
                        <th class="py-3 px-4">Pelanggan</th>
                        <th class="py-3 px-4 text-center">Metode</th>
                        <th class="py-3 px-4 text-right">Jumlah Bayar</th>
                        <th class="py-3 px-4">Referensi Bank / Cek</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php $__empty_1 = true; $__currentLoopData = $payments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="py-3.5 px-4 font-bold text-slate-900 font-mono"><?php echo e($p->payment_number); ?></td>
                        <td class="py-3.5 px-4 font-semibold text-slate-800"><?php echo e($p->customer?->name ?? $p->customer_name); ?></td>
                        <td class="py-3.5 px-4 text-center">
                            <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">
                                <?php echo e($p->payment_method); ?>

                            </span>
                        </td>
                        <?php
                            $gStatus = $p->giro_status ?? 'CLEARED';
                            $isBounced = $gStatus === 'BOUNCED';
                            $isCleared = $gStatus === 'CLEARED';
                        ?>
                        <td class="py-3.5 px-4 text-right font-bold font-mono <?php echo e($isBounced ? 'text-slate-400 line-through' : 'text-emerald-600'); ?>">
                            Rp <?php echo e(number_format($p->amount, 0, ',', '.')); ?>

                        </td>
                        <td class="py-3.5 px-4 text-slate-600">
                            <?php echo e($p->reference_no_giro ?? $p->bank_name ?? '-'); ?>

                            <?php if($p->giro_due_date): ?>
                                <span class="block text-[10px] text-slate-400">JT Giro: <?php echo e(\Carbon\Carbon::parse($p->giro_due_date)->format('d M Y')); ?></span>
                            <?php endif; ?>
                            <?php if($isBounced && $p->giro_rejected_reason): ?>
                                <span class="block text-[10px] text-rose-600 font-semibold">Tolak: <?php echo e($p->giro_rejected_reason); ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <?php if($isBounced): ?>
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-300">
                                    GIRO TOLAK / GAGAL CAIR
                                </span>
                            <?php elseif($isCleared): ?>
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                    CAIR / LUNAS
                                </span>
                            <?php else: ?>
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                    MENUNGGU KLIRING
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="py-3.5 px-4 text-right whitespace-nowrap">
                            <?php if($p->payment_method === 'GIRO' && $gStatus === 'PENDING' && (auth()->user()?->hasPermission('finance', 'approve') || auth()->user()?->isSuperAdmin())): ?>
                                <div class="inline-flex items-center gap-1.5">
                                    <form action="<?php echo e(route('finance.payments.clear-giro', $p->id)); ?>" method="POST" class="inline" onsubmit="return confirm('Konfirmasi bahwa bilyet giro ini telah cair di bank? Faktur terkait akan otomatis dilunasi.');">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition shadow-sm">
                                            ✓ Cairkan Giro
                                        </button>
                                    </form>
                                    <button type="button" onclick="openBounceGiroModal(<?php echo e($p->id); ?>, '<?php echo e($p->payment_number); ?>')"
                                            class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[11px] font-bold transition">
                                        ✕ Tolak Giro
                                    </button>
                                </div>
                            <?php else: ?>
                                <span class="text-slate-300">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="7" class="py-6 text-center text-slate-500">Belum ada transaksi pembayaran tercatat.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if($payments->hasPages()): ?>
            <div class="p-4 border-t border-slate-100">
                <?php echo e($payments->links()); ?>

            </div>
        <?php endif; ?>
    </div>

    <!-- Realisasi Off-Invoice Rebate Modern Trade (MT) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Realisasi Off-Invoice Rebate Modern Trade (Kontrak MTA)</h3>
                <p class="text-xs text-slate-500">Akrual bulanan & pencairan rebate off-invoice ritel modern sebagai nota kredit atau pelunasan terpisah</p>
            </div>
            <?php if(auth()->user()?->hasPermission('finance', 'approve') || auth()->user()?->isSuperAdmin()): ?>
                <form action="<?php echo e(route('finance.rebates.accrue')); ?>" method="POST" class="flex items-center gap-2">
                    <?php echo csrf_field(); ?>
                    <input type="month" name="period_month" value="<?php echo e(date('Y-m')); ?>" required class="px-2.5 py-1.5 rounded-xl border border-slate-300 text-xs bg-white">
                    <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm transition">
                        Hitung Akrual Rebate MT
                    </button>
                </form>
            <?php endif; ?>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px] font-bold tracking-wider">
                    <tr>
                        <th class="py-3 px-4">No. Rebate & Periode</th>
                        <th class="py-3 px-4">Pelanggan MT / Kontrak</th>
                        <th class="py-3 px-4 text-right">Basis Omzet</th>
                        <th class="py-3 px-4 text-center">Tarif</th>
                        <th class="py-3 px-4 text-right">Nilai Rebate</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php $__empty_1 = true; $__currentLoopData = $rebates ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $rb): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4">
                                <span class="font-mono font-bold text-slate-900 block"><?php echo e($rb->rebate_number); ?></span>
                                <span class="text-[10px] text-slate-400">Periode: <?php echo e($rb->period_month); ?></span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-semibold text-slate-800 block"><?php echo e($rb->customer?->name ?? '-'); ?></span>
                                <span class="text-[10px] font-mono text-slate-400"><?php echo e($rb->agreement?->contract_number ?? '-'); ?></span>
                            </td>
                            <td class="py-3 px-4 text-right font-mono text-slate-600">Rp <?php echo e(number_format($rb->basis_amount, 0, ',', '.')); ?></td>
                            <td class="py-3 px-4 text-center font-bold text-indigo-700"><?php echo e($rb->rebate_rate); ?>%</td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-emerald-700">Rp <?php echo e(number_format($rb->rebate_amount, 0, ',', '.')); ?></td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo e($rb->status === 'SETTLED' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'); ?>">
                                    <?php echo e($rb->status); ?>

                                </span>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <?php if($rb->status === 'ACCRUED' && (auth()->user()?->hasPermission('finance', 'approve') || auth()->user()?->isSuperAdmin())): ?>
                                    <form action="<?php echo e(route('finance.rebates.settle', $rb->id)); ?>" method="POST" class="inline" onsubmit="return confirm('Tandai rebate ini sudah direalisasikan/dicairkan (SETTLED)?')">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold">
                                            ✓ Realisasikan
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-[10px] text-slate-400"><?php echo e($rb->settled_at?->format('d M Y') ?? '-'); ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="7" class="py-5 text-center text-slate-400">Belum ada akrual off-invoice rebate MT.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Credit Note (Potongan Piutang Retur & Rebate) & Tanda Terima Tukar Faktur -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Credit Note (Potongan Piutang) & Tanda Terima Tukar Faktur</h3>
                <p class="text-xs text-slate-500">Potongan tagihan resmi dari Retur Penjualan & Off-Invoice Rebate MT, serta cetak Tanda Terima Tukar Faktur penagihan.</p>
            </div>
            <a href="<?php echo e(route('finance.invoices.exchange-receipt')); ?>" target="_blank" class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-sm transition">
                🖨️ Cetak Tanda Terima Tukar Faktur
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px] font-bold">
                    <tr>
                        <th class="py-3 px-4">No. Credit Note</th>
                        <th class="py-3 px-4">Pelanggan</th>
                        <th class="py-3 px-4">Sumber</th>
                        <th class="py-3 px-4 text-right">Nominal Potongan</th>
                        <th class="py-3 px-4">Faktur Dipotong</th>
                        <th class="py-3 px-4 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php $__empty_1 = true; $__currentLoopData = $creditNotes ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cn): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="hover:bg-slate-50">
                        <td class="py-3 px-4 font-mono font-bold text-indigo-700"><?php echo e($cn->cn_number); ?></td>
                        <td class="py-3 px-4 font-semibold text-slate-800"><?php echo e($cn->customer?->name ?? '-'); ?></td>
                        <td class="py-3 px-4 text-slate-600"><?php echo e($cn->source_type); ?></td>
                        <td class="py-3 px-4 text-right font-mono font-bold text-emerald-700">Rp <?php echo e(number_format($cn->amount, 0, ',', '.')); ?></td>
                        <td class="py-3 px-4 font-mono text-slate-700"><?php echo e($cn->appliedInvoice?->invoice_number ?? 'Belum Dipotong'); ?></td>
                        <td class="py-3 px-4 text-center">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo e($cn->status === 'APPLIED' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'); ?>">
                                <?php echo e($cn->status); ?>

                            </span>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="6" class="py-5 text-center text-slate-400">Belum ada Credit Note diterbitkan.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if(isset($pendingOverrides) && $pendingOverrides->isNotEmpty()): ?>
    <div class="bg-white rounded-2xl border border-amber-200 shadow-sm overflow-hidden">
        <div class="p-4 bg-amber-50/70 border-b border-amber-200">
            <h3 class="text-sm font-bold text-amber-900">Persetujuan Kenaikan Plafon Kredit Sementara (Temporary Credit Override)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px] font-bold">
                    <tr>
                        <th class="py-2.5 px-4">Pelanggan</th>
                        <th class="py-2.5 px-4 text-right">Plafon Dasar</th>
                        <th class="py-2.5 px-4 text-right">Tambahan Sementara</th>
                        <th class="py-2.5 px-4">Berlaku s/d</th>
                        <th class="py-2.5 px-4">Alasan</th>
                        <th class="py-2.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php $__currentLoopData = $pendingOverrides; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ov): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td class="py-2.5 px-4 font-bold text-slate-800"><?php echo e($ov->customer?->name); ?></td>
                        <td class="py-2.5 px-4 text-right font-mono">Rp <?php echo e(number_format($ov->previous_limit, 0, ',', '.')); ?></td>
                        <td class="py-2.5 px-4 text-right font-mono font-bold text-blue-700">+Rp <?php echo e(number_format($ov->override_amount, 0, ',', '.')); ?></td>
                        <td class="py-2.5 px-4"><?php echo e($ov->override_expires_at?->format('d M Y')); ?></td>
                        <td class="py-2.5 px-4 text-slate-600"><?php echo e($ov->reason); ?></td>
                        <td class="py-2.5 px-4 text-right">
                            <form action="<?php echo e(route('customers.credit-override.approve', $ov->id)); ?>" method="POST" class="inline">
                                <?php echo csrf_field(); ?>
                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-[11px] font-bold">✓ Setujui</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

</div>

<!-- Modal Tolak Giro / Gagal Cair -->
<div id="modalBounceGiro" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-base font-extrabold text-rose-700">Tolak Warkat Giro (Gagal Cair)</h3>
                <p id="bounceGiroSubtitle" class="text-[11px] text-slate-500">Nomor Pembayaran</p>
            </div>
            <button type="button" onclick="document.getElementById('modalBounceGiro').classList.add('hidden')" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-400">✕</button>
        </div>
        <form id="formBounceGiro" method="POST" class="space-y-3.5 text-xs">
            <?php echo csrf_field(); ?>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Alasan Standar Penolakan Bank</label>
                <select onchange="if(this.value) document.getElementById('bounceGiroReasonInput').value = this.value" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                    <option value="">-- Pilih Alasan Standar --</option>
                    <?php $__currentLoopData = $giroRejectionReasons ?? \App\Support\MasterOptions::GIRO_REJECTION_REASONS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $rVal => $rLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($rVal); ?>"><?php echo e($rLabel); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Keterangan Penolakan Bank *</label>
                <textarea name="reason" id="bounceGiroReasonInput" rows="2" required minlength="5" placeholder="Masukkan alasan resmi penolakan bank..." class="w-full px-3 py-2 rounded-xl border border-slate-300"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalBounceGiro').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 font-bold text-slate-700">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold shadow-md">Konfirmasi Giro Tolak</button>
            </div>
        </form>
    </div>
</div>
<script>
function openBounceGiroModal(paymentId, paymentNumber) {
    document.getElementById('formBounceGiro').action = '/finance/payments/' + paymentId + '/bounce-giro';
    document.getElementById('bounceGiroSubtitle').textContent = 'Kuitansi: ' + paymentNumber + ' — Faktur akan tetap terbuka (UNPAID/OVERDUE).';
    document.getElementById('bounceGiroReasonInput').value = '';
    document.getElementById('modalBounceGiro').classList.remove('hidden');
}
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/finance/index.blade.php ENDPATH**/ ?>