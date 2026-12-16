<?php $__env->startSection('title', 'Dashboard Eksekutif'); ?>
<?php $__env->startSection('page_title', 'Ringkasan & Analisis Distribusi'); ?>

<?php $__env->startSection('content'); ?>
<?php
    $activeBranchId = $filters['branch_id'] ?? null;
    $activePeriod = $filters['period'] ?? 'all_time';
    $activePeriodLabel = $filters['period_label'] ?? 'Seluruh Periode';
    $showAlertsSection = ($permissions['sales_approve'] ?? false)
        || ($permissions['finance_view'] ?? false)
        || ($permissions['finance_approve'] ?? false)
        || ($permissions['inventory_view'] ?? false);
    $totalActionItems = 0;
    if ($permissions['sales_approve'] ?? false) {
        $totalActionItems += (int) ($alerts['pending_so_approvals'] ?? 0);
    }
    if (($permissions['finance_view'] ?? false) || ($permissions['finance_approve'] ?? false)) {
        $totalActionItems += (int) ($alerts['pending_giro'] ?? 0);
    }
    if ($permissions['finance_approve'] ?? false) {
        $totalActionItems += (int) ($alerts['pending_credit_overrides'] ?? 0);
    }
    if ($permissions['inventory_view'] ?? false) {
        $totalActionItems += (int) ($alerts['expired_batches'] ?? 0)
            + (int) ($alerts['critical_batches'] ?? 0)
            + (int) ($alerts['low_stock_items'] ?? 0)
            + (int) ($alerts['pending_transfers'] ?? 0)
            + (int) ($alerts['partial_transfers'] ?? 0);
    }
?>

<div class="space-y-6">

    <?php if(isset($onboarding) && !$onboarding['is_complete'] && (($permissions['sales_create'] ?? false) || ($permissions['inventory_view'] ?? false))): ?>
    <!-- Panduan Setup Awal Perusahaan (Otomatis hilang setelah seluruh langkah selesai) -->
    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 p-5 rounded-2xl border border-blue-200/80 shadow-sm space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-extrabold text-slate-900">Panduan Setup Awal Perusahaan</h3>
                <p class="text-xs text-slate-600">Lengkapi <?php echo e($onboarding['total'] - $onboarding['completed']); ?> langkah tersisa agar transaksi penjualan berjalan penuh.</p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-blue-600 text-white">
                <?php echo e($onboarding['completed']); ?>/<?php echo e($onboarding['total']); ?> Selesai (<?php echo e($onboarding['percent']); ?>%)
            </span>
        </div>
        <div class="w-full h-2 rounded-full bg-blue-100 overflow-hidden">
            <div class="h-full bg-blue-600 transition-all" style="width: <?php echo e($onboarding['percent']); ?>%"></div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
            <?php $__currentLoopData = $onboarding['steps']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $step): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e($step['url']); ?>" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl border text-xs font-bold transition <?php echo e($step['done'] ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-white border-slate-200 hover:border-blue-400 text-slate-800'); ?>">
                    <span><?php echo e($step['label']); ?></span>
                    <span><?php echo e($step['done'] ? '✓' : '→'); ?></span>
                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Filter Global Cabang & Periode -->
    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-sm">
        <form method="GET" action="<?php echo e(route('dashboard')); ?>" class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 flex-1 max-w-2xl">
                <div>
                    <label for="dashboard_branch_id" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Cabang Distribusi</label>
                    <select id="dashboard_branch_id" name="branch_id" onchange="this.form.submit()" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-xs sm:text-sm font-medium text-slate-800 focus:border-blue-500 focus:bg-white focus:outline-none">
                        <option value="">Semua Cabang</option>
                        <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($branch->id); ?>" <?php if((int) $activeBranchId === (int) $branch->id): echo 'selected'; endif; ?>>
                                <?php echo e($branch->code); ?> — <?php echo e($branch->name); ?>

                            </option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>

                <div>
                    <label for="dashboard_period" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Periode Analisis</label>
                    <select id="dashboard_period" name="period" onchange="this.form.submit()" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-xs sm:text-sm font-medium text-slate-800 focus:border-blue-500 focus:bg-white focus:outline-none">
                        <?php $__currentLoopData = $periodOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $periodKey => $periodLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($periodKey); ?>" <?php if($activePeriod === $periodKey): echo 'selected'; endif; ?>>
                                <?php echo e($periodLabel); ?>

                            </option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition">
                    Terapkan Filter
                </button>
                <?php if($activeBranchId || $activePeriod !== 'all_time'): ?>
                    <a href="<?php echo e(route('dashboard')); ?>" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                        Reset
                    </a>
                <?php endif; ?>
                <a href="<?php echo e(route('dashboard', array_filter(['branch_id' => $activeBranchId, 'period' => $activePeriod, 'refresh' => 1]))); ?>" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                    Segarkan Data
                </a>
            </div>
        </form>
        <div class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
            <span>Cakupan aktif: <strong class="text-slate-700"><?php echo e($activePeriodLabel); ?></strong>
                <?php if(!empty($filters['date_from']) && !empty($filters['date_to'])): ?>
                    (<?php echo e($filters['date_from']); ?> s/d <?php echo e($filters['date_to']); ?>)
                <?php endif; ?>
            </span>
            <span>Omset terverifikasi hanya menghitung pesanan berstatus disetujui hingga selesai.</span>
        </div>
    </div>

    <!-- Saluran GT vs MT Banner -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-gradient-to-br from-emerald-900 to-teal-950 p-5 rounded-2xl border border-emerald-800/40 text-white shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-2">
                    <span class="px-2.5 py-0.5 rounded-md text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 uppercase tracking-wider">Saluran General Trade (GT)</span>
                    <span class="text-xs text-emerald-300 font-semibold"><?php echo e($kpi['channel_breakdown']['general_trade']['share_percent']); ?>% Share</span>
                </div>
                <p class="text-xs text-emerald-100/80 leading-relaxed">
                    Operasional kunjungan toko sesuai rute harian, pengambilan pesanan Taking Order, penjualan kanvas armada distribusi, serta kredit toko tradisional (TOP 0–14 hari / COD).
                </p>
            </div>
            <div class="mt-4 pt-3 border-t border-emerald-800/60 flex items-center justify-between text-xs">
                <span class="text-emerald-300">Omset Terverifikasi GT:</span>
                <span class="font-extrabold text-white text-base">Rp <?php echo e(number_format($kpi['channel_breakdown']['general_trade']['omset'], 0, ',', '.')); ?></span>
            </div>
        </div>

        <div class="bg-gradient-to-br from-blue-900 to-indigo-950 p-5 rounded-2xl border border-blue-800/40 text-white shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-2">
                    <span class="px-2.5 py-0.5 rounded-md text-xs font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30 uppercase tracking-wider">Saluran Modern Trade (MT)</span>
                    <span class="text-xs text-blue-300 font-semibold"><?php echo e($kpi['channel_breakdown']['modern_trade']['share_percent']); ?>% Share</span>
                </div>
                <p class="text-xs text-blue-100/80 leading-relaxed">
                    Integrasi Purchase Order Ritel Modern / Minimarket &amp; Supermarket, pengelolaan rebate dan biaya listing kontrak dagang, tukar faktur pajak, dan termin pembayaran (TOP 30–60 hari).
                </p>
            </div>
            <div class="mt-4 pt-3 border-t border-blue-800/60 flex items-center justify-between text-xs">
                <span class="text-blue-300">Omset Terverifikasi MT:</span>
                <span class="font-extrabold text-white text-base">Rp <?php echo e(number_format($kpi['channel_breakdown']['modern_trade']['omset'], 0, ',', '.')); ?></span>
            </div>
        </div>
    </div>

    <!-- KPI Metric Cards (Verified Revenue vs Pending Pipeline) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col justify-between">
            <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Sales Order Aktif</span>
            <h3 class="text-3xl font-extrabold text-slate-900 mt-2"><?php echo e($kpi['total_sales_orders']); ?> <span class="text-xs font-semibold text-slate-500">SO</span></h3>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Terverifikasi: <?php echo e($kpi['verified_sales_orders']); ?></span>
                <span class="text-emerald-600 font-semibold">Aktif</span>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col justify-between">
            <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Omset Terverifikasi</span>
            <h3 class="text-xl sm:text-2xl font-extrabold text-indigo-600 mt-2">Rp <?php echo e(number_format($kpi['verified_omset'], 0, ',', '.')); ?></h3>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Bruto + Pajak (PPN/Non-PPN)</span>
                <span class="text-indigo-600 font-semibold">IDR</span>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-amber-200/80 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold text-amber-700 uppercase tracking-wider">Pipeline Approval</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800"><?php echo e($kpi['pipeline_pending_count']); ?> SO</span>
            </div>
            <h3 class="text-xl sm:text-2xl font-extrabold text-amber-700 mt-2">Rp <?php echo e(number_format($kpi['pipeline_pending_omset'], 0, ',', '.')); ?></h3>
            <div class="mt-4 pt-3 border-t border-amber-100 flex items-center justify-between text-xs text-slate-500">
                <span>Menunggu Persetujuan</span>
                <?php if($permissions['sales_approve'] ?? false): ?>
                    <a href="<?php echo e(route('sales.approvals.index', array_filter(['branch_id' => $activeBranchId]))); ?>" class="text-amber-700 font-bold hover:underline">Tinjau &rarr;</a>
                <?php else: ?>
                    <span class="text-amber-700 font-semibold">Antrean</span>
                <?php endif; ?>
            </div>
        </div>

        <?php if($permissions['finance_view'] ?? false): ?>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col justify-between">
            <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Piutang (AR) Aktif</span>
            <h3 class="text-xl sm:text-2xl font-extrabold text-rose-600 mt-2">Rp <?php echo e(number_format($aging['total_outstanding_ar'], 0, ',', '.')); ?></h3>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Belum Terbayar</span>
                <a href="<?php echo e(route('finance.index')); ?>" class="text-rose-600 font-semibold hover:underline">Detail &rarr;</a>
            </div>
        </div>
        <?php endif; ?>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col justify-between">
            <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Entitas Distribusi</span>
            <div class="mt-2 flex items-center gap-3">
                <div>
                    <span class="text-xl font-extrabold text-slate-900"><?php echo e($warehouses); ?></span>
                    <span class="text-[10px] text-slate-500 block">Gudang</span>
                </div>
                <div class="h-8 w-px bg-slate-200"></div>
                <div>
                    <span class="text-xl font-extrabold text-slate-900"><?php echo e($customersCount); ?></span>
                    <span class="text-[10px] text-slate-500 block">Pelanggan</span>
                </div>
                <div class="h-8 w-px bg-slate-200"></div>
                <div>
                    <span class="text-xl font-extrabold text-slate-900"><?php echo e($productsCount); ?></span>
                    <span class="text-[10px] text-slate-500 block">SKU</span>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Master Data Aktif</span>
                <span class="text-blue-600 font-semibold">Tersinkronisasi</span>
            </div>
        </div>
    </div>

    <!-- Panel Action Required / Operational Alerts (Role-Aware) -->
    <?php if($showAlertsSection): ?>
    <div class="bg-white p-5 sm:p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3.5">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Tindakan Diperlukan &amp; Peringatan Operasional</h3>
                <p class="text-xs text-slate-500">Antrean persetujuan, kliring giro, pemantauan kedaluwarsa, dan kendala logistik lintas modul</p>
            </div>
            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold <?php echo e($totalActionItems > 0 ? 'bg-rose-100 text-rose-700 border border-rose-200' : 'bg-emerald-100 text-emerald-700 border border-emerald-200'); ?>">
                <?php echo e($totalActionItems > 0 ? $totalActionItems . ' Item Perlu Tindakan' : 'Operasional Terkendali'); ?>

            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
            <?php if($permissions['sales_approve'] ?? false): ?>
            <a href="<?php echo e(route('sales.approvals.index', array_filter(['branch_id' => $activeBranchId]))); ?>" class="group p-4 rounded-xl border <?php echo e(($alerts['pending_so_approvals'] ?? 0) > 0 ? 'border-amber-300 bg-amber-50/60 hover:bg-amber-50' : 'border-slate-200 bg-slate-50/70 hover:bg-slate-100/70'); ?> transition flex items-start justify-between gap-3">
                <div>
                    <span class="text-xs font-bold text-slate-800 block">Approval Sales Order</span>
                    <span class="text-[11px] text-slate-600 block mt-0.5">Pesanan menunggu persetujuan komersial</span>
                    <span class="text-[11px] font-bold text-blue-600 group-hover:underline mt-2 inline-block">Buka Antrean Approval &rarr;</span>
                </div>
                <span class="px-2.5 py-1 rounded-lg text-sm font-extrabold <?php echo e(($alerts['pending_so_approvals'] ?? 0) > 0 ? 'bg-amber-500 text-white' : 'bg-slate-200 text-slate-700'); ?>">
                    <?php echo e($alerts['pending_so_approvals'] ?? 0); ?>

                </span>
            </a>
            <?php endif; ?>

            <?php if(($permissions['finance_view'] ?? false) || ($permissions['finance_approve'] ?? false)): ?>
            <a href="<?php echo e(route('finance.index')); ?>" class="group p-4 rounded-xl border <?php echo e(($alerts['pending_giro'] ?? 0) > 0 ? 'border-indigo-300 bg-indigo-50/60 hover:bg-indigo-50' : 'border-slate-200 bg-slate-50/70 hover:bg-slate-100/70'); ?> transition flex items-start justify-between gap-3">
                <div>
                    <span class="text-xs font-bold text-slate-800 block">Bilyet Giro Pending Kliring</span>
                    <span class="text-[11px] text-slate-600 block mt-0.5">
                        <?php echo e($alerts['giro_due_soon'] ?? 0); ?> giro jatuh tempo &le; 7 hari
                    </span>
                    <span class="text-[11px] font-bold text-blue-600 group-hover:underline mt-2 inline-block">Kelola Kliring Giro &rarr;</span>
                </div>
                <span class="px-2.5 py-1 rounded-lg text-sm font-extrabold <?php echo e(($alerts['pending_giro'] ?? 0) > 0 ? 'bg-indigo-600 text-white' : 'bg-slate-200 text-slate-700'); ?>">
                    <?php echo e($alerts['pending_giro'] ?? 0); ?>

                </span>
            </a>
            <?php endif; ?>

            <?php if($permissions['finance_approve'] ?? false): ?>
            <a href="<?php echo e(route('customers.index')); ?>" class="group p-4 rounded-xl border <?php echo e(($alerts['pending_credit_overrides'] ?? 0) > 0 ? 'border-purple-300 bg-purple-50/60 hover:bg-purple-50' : 'border-slate-200 bg-slate-50/70 hover:bg-slate-100/70'); ?> transition flex items-start justify-between gap-3">
                <div>
                    <span class="text-xs font-bold text-slate-800 block">Override Plafon Kredit</span>
                    <span class="text-[11px] text-slate-600 block mt-0.5">Pengajuan kenaikan limit sementara</span>
                    <span class="text-[11px] font-bold text-blue-600 group-hover:underline mt-2 inline-block">Tinjau Pelanggan &rarr;</span>
                </div>
                <span class="px-2.5 py-1 rounded-lg text-sm font-extrabold <?php echo e(($alerts['pending_credit_overrides'] ?? 0) > 0 ? 'bg-purple-600 text-white' : 'bg-slate-200 text-slate-700'); ?>">
                    <?php echo e($alerts['pending_credit_overrides'] ?? 0); ?>

                </span>
            </a>
            <?php endif; ?>

            <?php if($permissions['inventory_view'] ?? false): ?>
            <a href="<?php echo e(route('inventory.expiry-alerts')); ?>" class="group p-4 rounded-xl border <?php echo e((($alerts['expired_batches'] ?? 0) + ($alerts['critical_batches'] ?? 0)) > 0 ? 'border-rose-300 bg-rose-50/60 hover:bg-rose-50' : 'border-slate-200 bg-slate-50/70 hover:bg-slate-100/70'); ?> transition flex items-start justify-between gap-3">
                <div>
                    <span class="text-xs font-bold text-slate-800 block">Peringatan Kedaluwarsa FEFO</span>
                    <span class="text-[11px] text-slate-600 block mt-0.5">
                        <?php echo e($alerts['expired_batches'] ?? 0); ?> kedaluwarsa &bull; <?php echo e($alerts['critical_batches'] ?? 0); ?> kritis (&le; 30 hr)
                    </span>
                    <span class="text-[11px] font-bold text-rose-600 group-hover:underline mt-2 inline-block">Tindak Lanjuti Batch &rarr;</span>
                </div>
                <span class="px-2.5 py-1 rounded-lg text-sm font-extrabold <?php echo e((($alerts['expired_batches'] ?? 0) + ($alerts['critical_batches'] ?? 0)) > 0 ? 'bg-rose-600 text-white' : 'bg-slate-200 text-slate-700'); ?>">
                    <?php echo e(($alerts['expired_batches'] ?? 0) + ($alerts['critical_batches'] ?? 0)); ?>

                </span>
            </a>

            <a href="<?php echo e(route('inventory.index')); ?>" class="group p-4 rounded-xl border <?php echo e(($alerts['low_stock_items'] ?? 0) > 0 ? 'border-orange-300 bg-orange-50/60 hover:bg-orange-50' : 'border-slate-200 bg-slate-50/70 hover:bg-slate-100/70'); ?> transition flex items-start justify-between gap-3">
                <div>
                    <span class="text-xs font-bold text-slate-800 block">Stok Di Bawah Minimum</span>
                    <span class="text-[11px] text-slate-600 block mt-0.5">SKU gudang memerlukan replenishment</span>
                    <span class="text-[11px] font-bold text-blue-600 group-hover:underline mt-2 inline-block">Cek Stok Gudang &rarr;</span>
                </div>
                <span class="px-2.5 py-1 rounded-lg text-sm font-extrabold <?php echo e(($alerts['low_stock_items'] ?? 0) > 0 ? 'bg-orange-500 text-white' : 'bg-slate-200 text-slate-700'); ?>">
                    <?php echo e($alerts['low_stock_items'] ?? 0); ?>

                </span>
            </a>

            <a href="<?php echo e(route('transfers.index')); ?>" class="group p-4 rounded-xl border <?php echo e((($alerts['pending_transfers'] ?? 0) + ($alerts['partial_transfers'] ?? 0)) > 0 ? 'border-sky-300 bg-sky-50/60 hover:bg-sky-50' : 'border-slate-200 bg-slate-50/70 hover:bg-slate-100/70'); ?> transition flex items-start justify-between gap-3">
                <div>
                    <span class="text-xs font-bold text-slate-800 block">Transfer Antar-Gudang</span>
                    <span class="text-[11px] text-slate-600 block mt-0.5">
                        <?php echo e($alerts['pending_transfers'] ?? 0); ?> tunggu approval &bull; <?php echo e($alerts['partial_transfers'] ?? 0); ?> terima parsial
                    </span>
                    <span class="text-[11px] font-bold text-blue-600 group-hover:underline mt-2 inline-block">Kelola Transfer &rarr;</span>
                </div>
                <span class="px-2.5 py-1 rounded-lg text-sm font-extrabold <?php echo e((($alerts['pending_transfers'] ?? 0) + ($alerts['partial_transfers'] ?? 0)) > 0 ? 'bg-sky-600 text-white' : 'bg-slate-200 text-slate-700'); ?>">
                    <?php echo e(($alerts['pending_transfers'] ?? 0) + ($alerts['partial_transfers'] ?? 0)); ?>

                </span>
            </a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Grafik Interaktif Tren Omset & Komposisi AR Aging -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 bg-white p-5 sm:p-6 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3.5 mb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Tren Omset Terverifikasi 6 Bulan Terakhir</h3>
                    <p class="text-xs text-slate-500">Perbandingan performa bulanan General Trade (GT) dan Modern Trade (MT)</p>
                </div>
                <span class="text-[11px] font-semibold text-slate-500">Dalam Rupiah (IDR)</span>
            </div>
            <div class="relative h-64">
                <canvas id="revenueTrendChart"></canvas>
            </div>
        </div>

        <?php if($permissions['finance_view'] ?? false): ?>
        <div class="bg-white p-5 sm:p-6 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col justify-between">
            <div class="border-b border-slate-100 pb-3.5 mb-4">
                <h3 class="text-sm font-bold text-slate-900">Komposisi Umur Piutang</h3>
                <p class="text-xs text-slate-500">Distribusi piutang aktif per rentang jatuh tempo</p>
            </div>
            <div class="relative h-56 flex items-center justify-center">
                <?php if(($aging['total_outstanding_ar'] ?? 0) > 0): ?>
                    <canvas id="arAgingChart"></canvas>
                <?php else: ?>
                    <div class="text-center px-4 py-6 rounded-xl bg-slate-50 border border-slate-200/70 w-full">
                        <p class="text-xs font-bold text-slate-700">Tidak Ada Piutang Aktif</p>
                        <p class="text-[11px] text-slate-500 mt-1">Belum terdapat saldo faktur belum terbayar pada filter ini.</p>
                    </div>
                <?php endif; ?>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">Total Piutang Aktif</span>
                <span class="font-extrabold text-slate-900">Rp <?php echo e(number_format($aging['total_outstanding_ar'], 0, ',', '.')); ?></span>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Quick Actions Panel (Role-Aware) -->
    <?php if(($permissions['sales_create'] ?? false) || ($permissions['crm_view'] ?? false) || ($permissions['inventory_view'] ?? false) || ($permissions['finance_view'] ?? false)): ?>
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
            <h4 class="text-sm font-bold text-slate-800">Aksi Cepat Operasional</h4>
            <p class="text-xs text-slate-500">Pintasan sesuai hak akses modul penjualan, gudang, dan keuangan</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <?php if($permissions['sales_create'] ?? false): ?>
            <a href="<?php echo e(route('sales.create')); ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-500/20 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Buat Sales Order Baru
            </a>
            <?php endif; ?>
            <?php if($permissions['crm_view'] ?? false): ?>
            <a href="<?php echo e(route('customers.index')); ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                Data Pelanggan
            </a>
            <?php endif; ?>
            <?php if($permissions['inventory_view'] ?? false): ?>
            <a href="<?php echo e(route('inventory.index')); ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                Cek Stok FEFO
            </a>
            <?php endif; ?>
            <?php if($permissions['finance_view'] ?? false): ?>
            <a href="<?php echo e(route('finance.index')); ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Piutang &amp; AR Aging
            </a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- AR Aging Schedule Card -->
    <?php if($permissions['finance_view'] ?? false): ?>
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Jadwal Penuaan Piutang Usaha (AR Aging Breakdown)</h3>
                <p class="text-xs text-slate-500">Status penagihan faktur penjualan per kategori hari</p>
            </div>
            <a href="<?php echo e(route('finance.index')); ?>" class="text-xs font-bold text-blue-600 hover:text-blue-800">
                Lihat Detail Piutang &rarr;
            </a>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70">
                <span class="text-xs font-medium text-slate-500 block">Lancar (0 - 30 Hari)</span>
                <span class="text-lg font-bold text-slate-800 mt-1 block">Rp <?php echo e(number_format($aging['current_0_to_30_days'], 0, ',', '.')); ?></span>
                <span class="text-[11px] text-emerald-600 font-semibold">Dalam batas jatuh tempo</span>
            </div>
            <div class="p-4 rounded-xl bg-amber-50/60 border border-amber-200/70">
                <span class="text-xs font-medium text-amber-800 block">Jatuh Tempo (31 - 60 Hari)</span>
                <span class="text-lg font-bold text-amber-900 mt-1 block">Rp <?php echo e(number_format($aging['overdue_31_to_60_days'], 0, ',', '.')); ?></span>
                <span class="text-[11px] text-amber-700 font-semibold">Perlu penagihan aktif</span>
            </div>
            <div class="p-4 rounded-xl bg-orange-50/60 border border-orange-200/70">
                <span class="text-xs font-medium text-orange-800 block">Kritis (61 - 90 Hari)</span>
                <span class="text-lg font-bold text-orange-900 mt-1 block">Rp <?php echo e(number_format($aging['overdue_61_to_90_days'], 0, ',', '.')); ?></span>
                <span class="text-[11px] text-orange-700 font-semibold">Peringatan kredit</span>
            </div>
            <div class="p-4 rounded-xl bg-rose-50/60 border border-rose-200/70">
                <span class="text-xs font-medium text-rose-800 block">Macet (&gt; 90 Hari)</span>
                <span class="text-lg font-bold text-rose-900 mt-1 block">Rp <?php echo e(number_format($aging['overdue_over_90_days'], 0, ',', '.')); ?></span>
                <span class="text-[11px] text-rose-700 font-semibold">Kunci pesanan (Hold)</span>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Recent Sales Orders -->
    <?php if($permissions['sales_view'] ?? false): ?>
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Pesanan Penjualan Terbaru</h3>
                <p class="text-xs text-slate-500">Transaksi aktif terbaru sesuai filter cabang dan periode</p>
            </div>
            <a href="<?php echo e(route('sales.index')); ?>" class="text-xs font-bold text-blue-600 hover:text-blue-800 bg-blue-50 px-3 py-1.5 rounded-lg border border-blue-200 transition">
                Lihat Semua Transaksi &rarr;
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 border-b border-slate-200/80 text-slate-500 uppercase text-[11px] tracking-wider font-semibold">
                    <tr>
                        <th class="py-3 px-6">Nomor SO</th>
                        <th class="py-3 px-6">Tanggal</th>
                        <th class="py-3 px-6">Pelanggan</th>
                        <th class="py-3 px-6 text-center">Saluran</th>
                        <th class="py-3 px-6 text-right">Grand Total</th>
                        <th class="py-3 px-6 text-center">Status</th>
                        <th class="py-3 px-6 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php $__empty_1 = true; $__currentLoopData = $recentOrders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="py-3.5 px-6 font-semibold text-slate-900"><?php echo e($order->so_number); ?></td>
                        <td class="py-3.5 px-6 text-slate-600"><?php echo e($order->order_date?->toDateString() ?? $order->order_date); ?></td>
                        <td class="py-3.5 px-6 font-medium text-slate-800"><?php echo e($order->customer_name); ?></td>
                        <td class="py-3.5 px-6 text-center">
                            <?php if($order->channel === 'GT'): ?>
                            <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">GT</span>
                            <?php else: ?>
                            <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 border border-blue-300">MT</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-3.5 px-6 text-right font-bold text-slate-900">Rp <?php echo e(number_format($order->grand_total, 0, ',', '.')); ?></td>
                        <td class="py-3.5 px-6 text-center">
                            <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                <?php echo e($order->status); ?>

                            </span>
                        </td>
                        <td class="py-3.5 px-6 text-center">
                            <a href="<?php echo e(route('sales.show', $order->id)); ?>" class="text-xs font-bold text-blue-600 hover:text-blue-800 hover:underline">
                                Detail &rarr;
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="7" class="py-8 px-6 text-center text-xs text-slate-500">
                            Belum ada pesanan penjualan aktif pada filter cabang dan periode yang dipilih.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

</div>

<?php if(file_exists(public_path('assets/chart.umd.min.js'))): ?>
<script src="<?php echo e(asset('assets/chart.umd.min.js')); ?>?v=<?php echo e(filemtime(public_path('assets/chart.umd.min.js'))); ?>"></script>
<?php else: ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<?php endif; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') {
        return;
    }

    const payload = <?php echo json_encode($chartPayload, 15, 512) ?>;
    const idrFormat = (val) => 'Rp ' + Number(val || 0).toLocaleString('id-ID');

    const trendEl = document.getElementById('revenueTrendChart');
    if (trendEl && payload.trend) {
        new Chart(trendEl, {
            type: 'bar',
            data: {
                labels: payload.trend.labels || [],
                datasets: [
                    {
                        label: 'General Trade (GT)',
                        data: payload.trend.gt || [],
                        backgroundColor: 'rgba(16, 185, 129, 0.85)',
                        borderRadius: 6,
                    },
                    {
                        label: 'Modern Trade (MT)',
                        data: payload.trend.mt || [],
                        backgroundColor: 'rgba(59, 130, 246, 0.85)',
                        borderRadius: 6,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => ctx.dataset.label + ': ' + idrFormat(ctx.parsed.y)
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: (val) => 'Rp ' + Number(val).toLocaleString('id-ID')
                        }
                    }
                }
            }
        });
    }

    const agingEl = document.getElementById('arAgingChart');
    if (agingEl && payload.aging) {
        const vals = payload.aging.values || [0, 0, 0, 0];
        new Chart(agingEl, {
            type: 'doughnut',
            data: {
                labels: payload.aging.labels,
                datasets: [{
                    data: vals,
                    backgroundColor: ['#10b981', '#f59e0b', '#f97316', '#e11d48'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => ctx.label + ': ' + idrFormat(ctx.parsed)
                        }
                    }
                }
            }
        });
    }
});
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/dashboard/index.blade.php ENDPATH**/ ?>