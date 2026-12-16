<?php $__env->startSection('title', 'Cabang Distribusi'); ?>
<?php $__env->startSection('page_title', 'Manajemen Cabang Distribusi'); ?>

<?php $__env->startSection('content'); ?>
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h3 class="text-base font-bold text-slate-900">Daftar Cabang Perusahaan</h3>
            <p class="text-xs text-slate-500">
                Kelola kantor pusat, cabang regional, dan depo distribusi.
                <?php if($tenant): ?>
                    Kuota aktif: <strong><?php echo e($branches->total()); ?> / <?php echo e($tenant->max_branches); ?></strong> cabang.
                <?php endif; ?>
            </p>
        </div>
        <button type="button" onclick="document.getElementById('modalAddBranch').classList.remove('hidden')"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-500/20 transition">
            + Tambah Cabang Baru
        </button>
    </div>

    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
        <form method="GET" action="<?php echo e(route('branches.index')); ?>" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            <div class="sm:col-span-6">
                <input type="text" name="search" value="<?php echo e(request('search')); ?>" placeholder="Cari nama cabang, kode, atau kota..."
                       class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
            </div>
            <div class="sm:col-span-3">
                <select name="status" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white">
                    <option value="">Semua Status</option>
                    <option value="active" <?php if(request('status') === 'active'): echo 'selected'; endif; ?>>Aktif</option>
                    <option value="inactive" <?php if(request('status') === 'inactive'): echo 'selected'; endif; ?>>Nonaktif</option>
                </select>
            </div>
            <div class="sm:col-span-3 flex gap-2">
                <button type="submit" class="flex-1 py-2 px-3 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition">Filter</button>
                <?php if(request()->hasAny(['search', 'status'])): ?>
                    <a href="<?php echo e(route('branches.index')); ?>" class="py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[11px] font-semibold">
                    <tr>
                        <th class="py-3 px-5">Kode &amp; Nama Cabang</th>
                        <th class="py-3 px-5">Tipe</th>
                        <th class="py-3 px-5">Lokasi</th>
                        <th class="py-3 px-5 text-center">Gudang / Pelanggan / Staf</th>
                        <th class="py-3 px-5 text-center">Status</th>
                        <th class="py-3 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php $__empty_1 = true; $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="py-3.5 px-5">
                            <div class="font-bold text-slate-900"><?php echo e($b->name); ?></div>
                            <div class="font-mono text-[11px] text-slate-500"><?php echo e($b->code); ?></div>
                        </td>
                        <td class="py-3.5 px-5">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200"><?php echo e($b->type); ?></span>
                        </td>
                        <td class="py-3.5 px-5 text-xs text-slate-600">
                            <div class="font-medium text-slate-800"><?php echo e($b->city); ?>, <?php echo e($b->province); ?></div>
                            <div class="text-[11px] text-slate-400 truncate max-w-xs"><?php echo e($b->address); ?></div>
                        </td>
                        <td class="py-3.5 px-5 text-center text-xs text-slate-700 font-semibold">
                            <?php echo e($b->warehouses_count); ?> / <?php echo e($b->customers_count); ?> / <?php echo e($b->users_count); ?>

                        </td>
                        <td class="py-3.5 px-5 text-center">
                            <?php if($b->is_active): ?>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">Aktif</span>
                            <?php else: ?>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-3.5 px-5 text-right space-x-2">
                            <button type="button"
                                    onclick='openEditBranchModal(<?php echo json_encode($b, 15, 512) ?>)'
                                    class="text-xs font-bold text-blue-600 hover:underline">Ubah</button>
                            <form action="<?php echo e(route('branches.destroy', $b->id)); ?>" method="POST" class="inline" onsubmit="return confirm('Hapus atau nonaktifkan cabang <?php echo e($b->name); ?>?')">
                                <?php echo csrf_field(); ?>
                                <?php echo method_field('DELETE'); ?>
                                <button type="submit" class="text-xs font-bold text-rose-600 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="6" class="py-8 text-center text-xs text-slate-500">Belum ada data cabang.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if($branches->hasPages()): ?>
            <div class="p-4 border-t border-slate-100"><?php echo e($branches->links()); ?></div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Tambah Cabang -->
<div id="modalAddBranch" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h4 class="text-sm font-extrabold text-slate-900">Tambah Cabang Distribusi Baru</h4>
            <button type="button" onclick="document.getElementById('modalAddBranch').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">&times;</button>
        </div>
        <form action="<?php echo e(route('branches.store')); ?>" method="POST" class="space-y-3 text-xs">
            <?php echo csrf_field(); ?>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kode Cabang (Kosongkan = Otomatis)</label>
                    <input type="text" name="code" placeholder="Otomatis: BR-001" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono uppercase">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tipe Cabang *</label>
                    <select name="type" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        <option value="BRANCH">Cabang (BRANCH)</option>
                        <option value="HEAD_OFFICE">Kantor Pusat (HEAD_OFFICE)</option>
                        <option value="DEPO">Depo / Perwakilan (DEPO)</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Nama Cabang *</label>
                <input type="text" name="name" required placeholder="Contoh: Cabang Bandung Timur" class="w-full px-3 py-2 rounded-xl border border-slate-300">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Provinsi *</label>
                    <input type="text" name="province" required placeholder="Contoh: Jawa Barat" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kota / Kabupaten *</label>
                    <input type="text" name="city" required placeholder="Contoh: Bandung" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Alamat Lengkap *</label>
                <textarea name="address" rows="2" required class="w-full px-3 py-2 rounded-xl border border-slate-300"></textarea>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Nomor Telepon</label>
                <input type="text" name="phone" placeholder="022-..." class="w-full px-3 py-2 rounded-xl border border-slate-300">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modalAddBranch').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold">Simpan Cabang</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Cabang -->
<div id="modalEditBranch" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h4 class="text-sm font-extrabold text-slate-900">Ubah Data Cabang</h4>
            <button type="button" onclick="document.getElementById('modalEditBranch').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">&times;</button>
        </div>
        <form id="editBranchForm" method="POST" class="space-y-3 text-xs">
            <?php echo csrf_field(); ?>
            <?php echo method_field('PUT'); ?>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kode Cabang *</label>
                    <input type="text" name="code" id="editBranchCode" required class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono uppercase">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tipe Cabang *</label>
                    <select name="type" id="editBranchType" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        <option value="BRANCH">BRANCH</option>
                        <option value="HEAD_OFFICE">HEAD_OFFICE</option>
                        <option value="DEPO">DEPO</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Nama Cabang *</label>
                <input type="text" name="name" id="editBranchName" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Provinsi *</label>
                    <input type="text" name="province" id="editBranchProvince" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kota *</label>
                    <input type="text" name="city" id="editBranchCity" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Alamat *</label>
                <textarea name="address" id="editBranchAddress" rows="2" required class="w-full px-3 py-2 rounded-xl border border-slate-300"></textarea>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Telepon</label>
                    <input type="text" name="phone" id="editBranchPhone" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Status *</label>
                    <select name="is_active" id="editBranchActive" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modalEditBranch').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold">Perbarui</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditBranchModal(b) {
    document.getElementById('editBranchForm').action = '/branches/' + b.id;
    document.getElementById('editBranchCode').value = b.code || '';
    document.getElementById('editBranchType').value = b.type || 'BRANCH';
    document.getElementById('editBranchName').value = b.name || '';
    document.getElementById('editBranchProvince').value = b.province || '';
    document.getElementById('editBranchCity').value = b.city || '';
    document.getElementById('editBranchAddress').value = b.address || '';
    document.getElementById('editBranchPhone').value = b.phone || '';
    document.getElementById('editBranchActive').value = b.is_active ? '1' : '0';
    document.getElementById('modalEditBranch').classList.remove('hidden');
}
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/branches/index.blade.php ENDPATH**/ ?>