<?php $__env->startSection('title', 'Jadwal Kunjungan Toko & Rute Sales'); ?>
<?php $__env->startSection('page_title', 'Mapping Rute Salesman & Kunjungan Toko'); ?>

<?php $__env->startSection('content'); ?>
<div class="space-y-6">

    <!-- Header & Quick Links -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h3 class="text-base font-bold text-slate-900">Mapping Kunjungan Toko & Jadwal Salesman</h3>
            <p class="text-xs text-slate-500">Pemetaan salesman, daftar toko terhubung ke Master Pelanggan/Toko, hari kunjungan, frekuensi, dan urutan rute.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?php echo e(route('customers.index')); ?>" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                🏪 Master Data Toko (Pelanggan) &rarr;
            </a>
            <button type="button" onclick="document.getElementById('modalRecordVisit').classList.remove('hidden')"
                    class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
                📍 Catat Kunjungan / Tanpa Order
            </button>
            <button type="button" onclick="document.getElementById('modalCreateRoute').classList.remove('hidden')"
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-500/20 transition">
                + Buat Jadwal Rute Baru
            </button>
        </div>
    </div>

    <!-- KPI Ringkasan Kunjungan (Target vs Aktual, Strike Rate & Effective Call) -->
    <?php if(isset($kpiSummary)): ?>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-[11px] font-bold uppercase text-slate-400">Target Kunjungan Rute</span>
            <div class="text-xl font-extrabold text-slate-900 mt-1"><?php echo e($kpiSummary['target_visits']); ?> Toko</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-[11px] font-bold uppercase text-slate-400">Aktual Kunjungan (Bulan Ini)</span>
            <div class="text-xl font-extrabold text-blue-600 mt-1"><?php echo e($kpiSummary['actual_visits']); ?> Kunjungan</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-[11px] font-bold uppercase text-slate-400">Strike Rate</span>
            <div class="text-xl font-extrabold text-emerald-600 mt-1"><?php echo e(number_format($kpiSummary['strike_rate_pct'], 1)); ?>%</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-[11px] font-bold uppercase text-slate-400">Effective Call (EC)</span>
            <div class="text-xl font-extrabold text-indigo-600 mt-1"><?php echo e(number_format($kpiSummary['effective_call_pct'], 1)); ?>% <span class="text-xs font-semibold text-slate-400">(<?php echo e($kpiSummary['effective_calls']); ?> order)</span></div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Auto-Filter Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
        <form method="GET" action="<?php echo e(route('routes.index')); ?>" data-auto-filter class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            <div class="sm:col-span-5">
                <input type="text" name="search" value="<?php echo e(request('search')); ?>" placeholder="Ketik otomatis cari nama rute, kode rute, atau salesman..."
                       class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
            </div>
            <div class="sm:col-span-3">
                <select name="salesman_id" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white focus:ring-2 focus:ring-blue-600">
                    <option value="">Semua Salesman</option>
                    <?php $__currentLoopData = $salesmen; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sm): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($sm->id); ?>" <?php echo e(request('salesman_id') == $sm->id ? 'selected' : ''); ?>><?php echo e($sm->name); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div class="sm:col-span-3">
                <select name="day_of_week" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white focus:ring-2 focus:ring-blue-600">
                    <option value="">Semua Hari Kunjungan</option>
                    <?php $__currentLoopData = $daysOfWeek; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dayCode => $dayLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($dayCode); ?>" <?php echo e(request('day_of_week') === $dayCode ? 'selected' : ''); ?>><?php echo e($dayLabel); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div class="sm:col-span-1">
                <?php if(request()->anyFilled(['search', 'salesman_id', 'day_of_week'])): ?>
                    <a href="<?php echo e(route('routes.index')); ?>" class="block w-full py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold text-center">Reset</a>
                <?php else: ?>
                    <button type="submit" class="w-full py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">Filter</button>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Rute / Beat Plan & Daftar Toko Terpetakan -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <?php $__empty_1 = true; $__currentLoopData = $routes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <?php
                $stores = $mappedStoresByRoute->get($r->id, collect());
                $dayIndo = $daysOfWeek[$r->day_of_week] ?? $r->day_of_week;
                $freqIndo = $visitFrequencies[$r->visit_frequency] ?? $r->visit_frequency;
            ?>
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden flex flex-col">
                <div class="p-5 bg-slate-50/70 border-b border-slate-100 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="font-mono text-[10px] font-bold text-blue-600"><?php echo e($r->route_code); ?></span>
                            <h4 class="font-extrabold text-slate-900 text-sm"><?php echo e($r->route_name); ?></h4>
                        </div>
                        <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                            <?php echo e($dayIndo); ?>

                        </span>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600">
                        <span>Salesman: <b class="text-slate-900"><?php echo e($r->salesman_name); ?></b></span>
                        <span>Cabang: <b class="text-slate-800"><?php echo e($r->branch_name); ?></b></span>
                        <span>Frekuensi: <b class="text-indigo-700"><?php echo e($freqIndo); ?></b></span>
                    </div>
                </div>

                <!-- Daftar Toko pada Rute -->
                <div class="p-4 flex-1 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Daftar Toko Kunjungan (<?php echo e($stores->count()); ?> Toko)</span>
                        <?php if($stores->count() >= 2): ?>
                            <form action="<?php echo e(route('routes.optimize-sequence', $r->id)); ?>" method="POST">
                                <?php echo csrf_field(); ?>
                                <button type="submit" class="text-[11px] font-bold text-indigo-600 hover:underline">🧭 Urutkan GPS Terdekat</button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <?php if($stores->isNotEmpty()): ?>
                        <div class="divide-y divide-slate-100 border border-slate-100 rounded-xl overflow-hidden">
                            <?php $__currentLoopData = $stores; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $st): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="p-2.5 flex items-center justify-between gap-3 hover:bg-slate-50 text-xs">
                                    <div class="flex items-start gap-2.5 min-w-0">
                                        <span class="w-6 h-6 rounded-lg bg-blue-100 text-blue-800 font-extrabold text-[11px] flex items-center justify-center shrink-0">
                                            <?php echo e($st->sequence_order); ?>

                                        </span>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <a href="<?php echo e(route('customers.show', $st->customer_id)); ?>" class="font-bold text-slate-900 hover:text-blue-600 truncate"><?php echo e($st->customer_name); ?></a>
                                                <span class="px-1.5 py-0.2 rounded text-[9px] font-bold <?php echo e($st->channel === 'MT' ? 'bg-blue-100 text-blue-700' : 'bg-emerald-100 text-emerald-700'); ?>"><?php echo e($st->channel); ?></span>
                                            </div>
                                            <div class="text-[10px] text-slate-400 truncate"><?php echo e($st->customer_code); ?> • <?php echo e($st->city); ?> — <?php echo e($st->address); ?></div>
                                        </div>
                                    </div>
                                    <form action="<?php echo e(route('routes.customers.detach', [$r->id, $st->customer_id])); ?>" method="POST" onsubmit="return confirm('Keluarkan toko ini dari rute?')">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('DELETE'); ?>
                                        <button type="submit" title="Keluarkan dari rute" class="p-1 rounded-lg hover:bg-rose-50 text-slate-400 hover:text-rose-600 text-xs">✕</button>
                                    </form>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    <?php else: ?>
                        <div class="p-4 rounded-xl bg-slate-50 border border-dashed border-slate-200 text-center text-xs text-slate-400">
                            Belum ada toko dipetakan ke rute ini. Tambahkan toko di bawah.
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Form Mapping Toko ke Rute -->
                <div class="p-3.5 bg-slate-50 border-t border-slate-100">
                    <form action="<?php echo e(route('routes.customers.attach', $r->id)); ?>" method="POST" class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                        <?php echo csrf_field(); ?>
                        <select name="customer_id" required class="flex-1 text-xs px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white">
                            <option value="">+ Pilih Toko dari Master Pelanggan...</option>
                            <?php $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($c->id); ?>"><?php echo e($c->code); ?> - <?php echo e($c->name); ?> (<?php echo e($c->channel); ?> • <?php echo e($c->city); ?>)</option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <input type="number" name="sequence_order" value="<?php echo e($stores->count() + 1); ?>" min="1" title="Urutan Kunjungan" class="w-16 text-xs px-2 py-1.5 rounded-lg border border-slate-300 bg-white text-center font-bold">
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold whitespace-nowrap">
                            Petakan
                        </button>
                    </form>
                </div>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <div class="lg:col-span-2 bg-white p-10 rounded-2xl border border-slate-200 text-center text-xs text-slate-500">
                Belum ada jadwal kunjungan rute terdaftar. Klik <b>+ Buat Jadwal Rute Baru</b> untuk memulai.
            </div>
        <?php endif; ?>
    </div>

    <!-- Riwayat Kunjungan & Geo-Tagging -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Aktivitas Kunjungan Toko Real-Time</h3>
                <p class="text-xs text-slate-500">Log check-in GPS, waktu tatap muka, dan hasil kunjungan salesman</p>
            </div>
            <span class="text-xs px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 font-bold border border-blue-200">
                GPS Geofence Verified
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[11px] font-semibold">
                    <tr>
                        <th class="py-3.5 px-6">Waktu Check-In</th>
                        <th class="py-3.5 px-6">Pelanggan / Toko</th>
                        <th class="py-3.5 px-6">Salesman</th>
                        <th class="py-3.5 px-6 text-center">Hasil Kunjungan</th>
                        <th class="py-3.5 px-6">Catatan</th>
                        <th class="py-3.5 px-6 text-center">Verifikasi GPS</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php $__empty_1 = true; $__currentLoopData = $visits; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="py-4 px-6 text-slate-600 whitespace-nowrap"><?php echo e($v->check_in_at ?? $v->visit_date); ?></td>
                        <td class="py-4 px-6">
                            <span class="font-bold text-slate-900 block"><?php echo e($v->customer_name); ?></span>
                            <span class="text-[11px] text-slate-400 block truncate max-w-xs"><?php echo e($v->customer_address); ?></span>
                        </td>
                        <td class="py-4 px-6 text-slate-700 font-medium"><?php echo e($v->salesman_name); ?></td>
                        <td class="py-4 px-6 text-center">
                            <?php if($v->status === 'VISITED'): ?>
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                ✓ Kunjungan Selesai
                            </span>
                            <?php else: ?>
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">
                                <?php echo e($v->reason_code ?? $v->status); ?>

                            </span>
                            <?php endif; ?>
                        </td>
                        <td class="py-4 px-6 text-slate-600 text-xs"><?php echo e($v->notes ?? '-'); ?></td>
                        <td class="py-4 px-6 text-center">
                            <?php if($v->is_in_radius): ?>
                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                Match (&lt; 50m)
                            </span>
                            <?php else: ?>
                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-full border border-slate-200">
                                Di Luar Radius
                            </span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-500">Belum ada catatan kunjungan.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Modal Buat Jadwal Rute Baru -->
<div id="modalCreateRoute" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-100 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-base font-extrabold text-slate-900">Buat Jadwal Kunjungan Rute Baru</h3>
            <button type="button" onclick="document.getElementById('modalCreateRoute').classList.add('hidden')" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-400">✕</button>
        </div>

        <form action="<?php echo e(route('routes.store')); ?>" method="POST" class="space-y-3.5 text-xs">
            <?php echo csrf_field(); ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block font-bold text-slate-700">Kode Rute <span class="text-slate-400 font-normal">(Otomatis)</span></label>
                        <button type="button" onclick="fetch('/api/generate-code?type=route&branch_id=' + encodeURIComponent(document.querySelector('#modalAddRoute [name=branch_id]')?.value || '')).then(r=>r.json()).then(d=>{ if(d.code) document.getElementById('newRouteCodeInput').value = d.code; })" class="text-[10px] font-bold text-blue-600 hover:underline">Auto</button>
                    </div>
                    <input type="text" id="newRouteCodeInput" name="route_code" placeholder="Kosongkan = auto-generate" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono uppercase">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kantor Cabang *</label>
                    <select name="branch_id" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($b->id); ?>"><?php echo e($b->name); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Nama Rute / Rayon *</label>
                    <input type="text" name="route_name" required placeholder="Contoh: Rute Pasar Minggu & Kemang" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Salesman Penanggung Jawab *</label>
                    <select name="salesman_id" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        <?php $__currentLoopData = $salesmen; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sm): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($sm->id); ?>"><?php echo e($sm->name); ?> (<?php echo e($sm->role_title); ?>)</option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Hari Kunjungan *</label>
                    <select name="day_of_week" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        <?php $__currentLoopData = $daysOfWeek; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dayCode => $dayLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($dayCode); ?>"><?php echo e($dayLabel); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Frekuensi Kunjungan *</label>
                    <select name="visit_frequency" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        <?php $__currentLoopData = $visitFrequencies; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $fCode => $fLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($fCode); ?>"><?php echo e($fLabel); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalCreateRoute').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 font-bold text-slate-700">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold shadow-md">Simpan Rute</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Catat Kunjungan / Tanpa Order + Geofence -->
<div id="modalRecordVisit" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-100 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-base font-extrabold text-slate-900">Catat Kunjungan Toko & Validasi Geofence</h3>
            <button type="button" onclick="document.getElementById('modalRecordVisit').classList.add('hidden')" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-400">✕</button>
        </div>
        <form action="<?php echo e(route('routes.visits.store')); ?>" method="POST" class="space-y-3.5 text-xs">
            <?php echo csrf_field(); ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Toko / Pelanggan *</label>
                    <select name="customer_id" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        <option value="">-- Pilih Toko --</option>
                        <?php $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($c->id); ?>"><?php echo e($c->code); ?> - <?php echo e($c->name); ?> (<?php echo e($c->city); ?>)</option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Hasil Kunjungan *</label>
                    <select name="status" id="visitStatusSelect" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white font-semibold">
                        <option value="VISITED">Dikunjungi (Visited / Order)</option>
                        <option value="NOT_VISITED">Tanpa Order (Not Visited / Gagal)</option>
                        <option value="SKIP">Dilewati (Skip)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Alasan Tanpa Order</label>
                    <select name="reason_code" id="visitReasonSelect" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        <option value="">-- Pilih Bila Tanpa Order --</option>
                        <?php $__currentLoopData = $noOrderReasons ?? \App\Support\MasterOptions::VISIT_NO_ORDER_REASONS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $rCode => $rLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($rCode); ?>"><?php echo e($rLabel); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Latitude GPS (Opsional)</label>
                    <input type="number" step="0.0000001" name="latitude_in" placeholder="-6.2088000" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Longitude GPS (Opsional)</label>
                    <input type="number" step="0.0000001" name="longitude_in" placeholder="106.8456000" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Catatan Kunjungan</label>
                    <textarea name="notes" rows="2" placeholder="Ringkasan hasil kunjungan atau kondisi stok toko..." class="w-full px-3 py-2 rounded-xl border border-slate-300"></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalRecordVisit').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 font-bold text-slate-700">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-md">Simpan Kunjungan</button>
            </div>
        </form>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/routes/index.blade.php ENDPATH**/ ?>