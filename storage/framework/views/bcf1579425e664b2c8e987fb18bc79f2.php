<?php $__env->startSection('title', 'Master Referensi & Dropdown Sistem'); ?>
<?php $__env->startSection('page_title', 'Master Referensi & Pengaturan Dropdown Terpusat'); ?>

<?php $__env->startSection('content'); ?>
<div class="space-y-6">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h3 class="text-base font-bold text-slate-900">Sentralisasi Master Dropdown & Opsi Sistem</h3>
            <p class="text-xs text-slate-500 mt-1">
                Satu sumber kebenaran untuk seluruh dropdown di semua modul (Satuan/UOM, Channel, Gudang, Bank, Alasan Opname/Retur/Giro). Perubahan langsung menyegarkan cache secara otomatis.
            </p>
        </div>
        <form action="<?php echo e(route('master-options.flush-cache')); ?>" method="POST">
            <?php echo csrf_field(); ?>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-sm transition">
                Segarkan Cache Dropdown
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Daftar Grup Dropdown -->
        <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 shadow-sm p-4 space-y-1.5 max-h-[680px] overflow-y-auto">
            <div class="text-[11px] uppercase font-bold text-slate-400 px-2 pb-2 tracking-wider">Kategori Referensi (<?php echo e(count($groups)); ?>)</div>
            <?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $meta): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(route('master-options.index', ['group' => $key])); ?>"
                   class="block px-3 py-2.5 rounded-xl border transition <?php echo e($activeGroup === $key ? 'bg-blue-50 border-blue-300 text-blue-900' : 'border-transparent hover:bg-slate-50 text-slate-700'); ?>">
                    <div class="text-xs font-bold"><?php echo e($meta['title']); ?></div>
                    <div class="text-[10px] text-slate-400"><?php echo e($meta['module']); ?> • <span class="font-mono"><?php echo e($key); ?></span></div>
                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>

        <!-- Detail & Form Tambah / Override Opsi -->
        <div class="lg:col-span-8 space-y-5">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                <h4 class="text-sm font-bold text-slate-900 mb-1">Tambah atau Override Opsi: <?php echo e($groups[$activeGroup]['title']); ?></h4>
                <p class="text-xs text-slate-500 mb-4">Gunakan kode yang sama dengan opsi bawaan untuk mengubah label/statusnya, atau buat kode baru khusus perusahaan Anda.</p>

                <form action="<?php echo e(route('master-options.store')); ?>" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="group_key" value="<?php echo e($activeGroup); ?>">
                    <div class="sm:col-span-3">
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Kode Opsi *</label>
                        <input type="text" name="code" required placeholder="Misal: KARTON_BESAR"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div class="sm:col-span-5">
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Label Tampilan *</label>
                        <input type="text" name="label" required placeholder="Label yang muncul di dropdown"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Urutan</label>
                        <input type="number" name="sort_order" value="0" min="0"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div class="sm:col-span-2 flex items-end">
                        <button type="submit" class="w-full py-2 px-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition">
                            + Simpan
                        </button>
                    </div>
                    <?php if(auth()->user()?->isSuperAdmin()): ?>
                    <div class="sm:col-span-12 flex items-center gap-4 pt-1 text-xs text-slate-600">
                        <label class="inline-flex items-center gap-1.5">
                            <input type="radio" name="scope" value="tenant" checked> Berlaku untuk Perusahaan Ini (Tenant)
                        </label>
                        <label class="inline-flex items-center gap-1.5">
                            <input type="radio" name="scope" value="global"> Berlaku Global (Semua Tenant)
                        </label>
                    </div>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Tabel Opsi Efektif Aktif -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                    <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Opsi Aktif yang Digunakan Seluruh Modul (<?php echo e(count($effectiveOptions)); ?>)</h4>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px] font-bold">
                            <tr>
                                <th class="py-2.5 px-4">Kode</th>
                                <th class="py-2.5 px-4">Label Dropdown</th>
                                <th class="py-2.5 px-4 text-center">Sumber</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php $__currentLoopData = $effectiveOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php $override = $dbOverrides->firstWhere('code', (string) $code); ?>
                                <tr class="hover:bg-slate-50">
                                    <td class="py-2.5 px-4 font-mono font-bold text-slate-800"><?php echo e($code); ?></td>
                                    <td class="py-2.5 px-4 text-slate-700"><?php echo e($label); ?></td>
                                    <td class="py-2.5 px-4 text-center">
                                        <?php if($override): ?>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo e($override->tenant_id ? 'bg-blue-100 text-blue-700' : 'bg-purple-100 text-purple-700'); ?>">
                                                <?php echo e($override->tenant_id ? 'Kustom Tenant' : 'Global DB'); ?>

                                            </span>
                                        <?php else: ?>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">Standar Sistem</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if($dbOverrides->isNotEmpty()): ?>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100">
                    <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Daftar Kustomisasi / Override Tersimpan</h4>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px] font-bold">
                            <tr>
                                <th class="py-2.5 px-4">Kode</th>
                                <th class="py-2.5 px-4">Label</th>
                                <th class="py-2.5 px-4 text-center">Status</th>
                                <th class="py-2.5 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php $__currentLoopData = $dbOverrides; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ov): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td class="py-2.5 px-4 font-mono font-bold"><?php echo e($ov->code); ?></td>
                                <td class="py-2.5 px-4"><?php echo e($ov->label); ?></td>
                                <td class="py-2.5 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo e($ov->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'); ?>">
                                        <?php echo e($ov->is_active ? 'Aktif' : 'Nonaktif'); ?>

                                    </span>
                                </td>
                                <td class="py-2.5 px-4 text-right space-x-2">
                                    <form action="<?php echo e(route('master-options.toggle', $ov->id)); ?>" method="POST" class="inline">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="text-amber-600 hover:underline font-bold">
                                            <?php echo e($ov->is_active ? 'Nonaktifkan' : 'Aktifkan'); ?>

                                        </button>
                                    </form>
                                    <form action="<?php echo e(route('master-options.destroy', $ov->id)); ?>" method="POST" class="inline" onsubmit="return confirm('Hapus override ini?')">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('DELETE'); ?>
                                        <button type="submit" class="text-rose-600 hover:underline font-bold">Hapus</button>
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
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/system_options/index.blade.php ENDPATH**/ ?>