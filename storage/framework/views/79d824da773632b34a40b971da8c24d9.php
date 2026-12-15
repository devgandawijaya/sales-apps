

<?php $__env->startSection('title', 'Ubah Daftar Harga - ' . $priceList->name); ?>
<?php $__env->startSection('page_title', 'Ubah Skema Daftar Harga'); ?>

<?php $__env->startSection('content'); ?>
<div class="max-w-3xl mx-auto space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <div class="flex items-center space-x-2 text-xs text-slate-500 mb-1">
                <a href="<?php echo e(route('price-lists.index')); ?>" class="hover:underline">Daftar Harga</a>
                <span>&rsaquo;</span>
                <span class="text-slate-800 font-bold">Ubah Informasi</span>
            </div>
            <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">Perbarui Daftar Harga: <?php echo e($priceList->name); ?></h1>
            <p class="text-xs text-slate-500">Ubah parameter kanal distribusi, masa aktif, dan status berlakunya skema harga.</p>
        </div>
        <a href="<?php echo e(route('price-lists.show', $priceList->id)); ?>" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
            Lihat Matriks Harga &rarr;
        </a>
    </div>

    <form action="<?php echo e(route('price-lists.update', $priceList->id)); ?>" method="POST" class="space-y-6">
        <?php echo csrf_field(); ?>
        <?php echo method_field('PUT'); ?>

        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3">Informasi Skema Harga</h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Daftar Harga <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="<?php echo e(old('name', $priceList->name)); ?>" required
                           class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-[11px] text-rose-500"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Daftar Harga <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" value="<?php echo e(old('code', $priceList->code)); ?>" required
                           class="w-full px-3.5 py-2 text-xs font-mono uppercase rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <?php $__errorArgs = ['code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-[11px] text-rose-500"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Saluran Distribusi (Channel) <span class="text-rose-500">*</span></label>
                    <select name="channel_type" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                        <option value="GT" <?php echo e(old('channel_type', $priceList->channel_type) === 'GT' ? 'selected' : ''); ?>>General Trade (GT - Pasar Tradisional / Warung)</option>
                        <option value="MT" <?php echo e(old('channel_type', $priceList->channel_type) === 'MT' ? 'selected' : ''); ?>>Modern Trade (MT - Supermarket / Minimarket)</option>
                        <option value="WHOLESALE" <?php echo e(old('channel_type', $priceList->channel_type) === 'WHOLESALE' ? 'selected' : ''); ?>>Grosir / Agen Besar</option>
                        <option value="RETAIL" <?php echo e(old('channel_type', $priceList->channel_type) === 'RETAIL' ? 'selected' : ''); ?>>Retail Langsung</option>
                        <option value="ALL" <?php echo e(old('channel_type', $priceList->channel_type) === 'ALL' ? 'selected' : ''); ?>>Berlaku Semua Saluran (Umum)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Mata Uang <span class="text-rose-500">*</span></label>
                    <select name="currency" required class="w-full px-3 py-2 text-xs font-mono uppercase rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                        <?php $__currentLoopData = \App\Support\MasterOptions::withExisting(\App\Support\MasterOptions::CURRENCIES, $priceList->currency); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($code); ?>" <?php echo e(old('currency', $priceList->currency) === $code ? 'selected' : ''); ?>><?php echo e($label); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status Keaktifan <span class="text-rose-500">*</span></label>
                    <select name="is_active" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                        <option value="1" <?php echo e(old('is_active', $priceList->is_active) ? 'selected' : ''); ?>>Aktif (Dapat Digunakan)</option>
                        <option value="0" <?php echo e(!old('is_active', $priceList->is_active) ? 'selected' : ''); ?>>Nonaktif (Ditutup)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Berlaku Mulai Tanggal <span class="text-rose-500">*</span></label>
                    <input type="date" name="valid_from" value="<?php echo e(old('valid_from', $priceList->valid_from ? \Carbon\Carbon::parse($priceList->valid_from)->format('Y-m-d') : '')); ?>" required
                           class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Berlaku Sampai Tanggal (Opsional)</label>
                    <input type="date" name="valid_to" value="<?php echo e(old('valid_to', $priceList->valid_to ? \Carbon\Carbon::parse($priceList->valid_to)->format('Y-m-d') : '')); ?>"
                           class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="<?php echo e(route('price-lists.show', $priceList->id)); ?>" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-600 text-xs font-bold hover:bg-slate-100 transition">
                Batal
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-lg shadow-blue-500/20 transition">
                Simpan Perubahan
            </button>
        </div>
    </form>

</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/price_lists/edit.blade.php ENDPATH**/ ?>