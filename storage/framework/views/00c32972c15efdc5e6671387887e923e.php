<?php $__env->startSection('title', 'Profil & Keamanan Akun'); ?>
<?php $__env->startSection('page_title', 'Profil & Pengaturan Kata Sandi'); ?>

<?php $__env->startSection('content'); ?>
<div class="max-w-4xl space-y-6">

    <!-- Profil Pengguna -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
        <div class="border-b border-slate-100 pb-3">
            <h3 class="text-sm font-extrabold text-slate-900">Informasi Profil Pribadi</h3>
            <p class="text-xs text-slate-500">Perbarui nama tampilan dan nomor kontak Anda.</p>
        </div>

        <form action="<?php echo e(route('profile.update')); ?>" method="POST" class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
            <?php echo csrf_field(); ?>
            <?php echo method_field('PUT'); ?>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Nama Lengkap *</label>
                <input type="text" name="name" value="<?php echo e(old('name', $user->name)); ?>" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Nomor Telepon</label>
                <input type="text" name="phone" value="<?php echo e(old('phone', $user->phone)); ?>" placeholder="08..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300">
            </div>
            <div>
                <label class="block font-bold text-slate-500 mb-1">Alamat Email (Tetap)</label>
                <input type="email" value="<?php echo e($user->email); ?>" disabled class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-500">
            </div>
            <div>
                <label class="block font-bold text-slate-500 mb-1">Peran &amp; Cabang</label>
                <input type="text" value="<?php echo e($user->role_title); ?> — <?php echo e($user->branch?->name ?? 'Pusat'); ?>" disabled class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-500">
            </div>
            <div class="sm:col-span-2 flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold shadow-sm transition">
                    Simpan Perubahan Profil
                </button>
            </div>
        </form>
    </div>

    <!-- Ubah Kata Sandi -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
        <div class="border-b border-slate-100 pb-3">
            <h3 class="text-sm font-extrabold text-slate-900">Ubah Kata Sandi</h3>
            <p class="text-xs text-slate-500">Gunakan minimal 8 karakter kombinasi huruf dan angka untuk keamanan akun.</p>
        </div>

        <form action="<?php echo e(route('profile.password.update')); ?>" method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
            <?php echo csrf_field(); ?>
            <?php echo method_field('PUT'); ?>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Kata Sandi Saat Ini *</label>
                <input type="password" name="current_password" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Kata Sandi Baru *</label>
                <input type="password" name="password" required minlength="8" class="w-full px-3.5 py-2 rounded-xl border border-slate-300">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Konfirmasi Kata Sandi Baru *</label>
                <input type="password" name="password_confirmation" required minlength="8" class="w-full px-3.5 py-2 rounded-xl border border-slate-300">
            </div>
            <div class="sm:col-span-3 flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold shadow-sm transition">
                    Perbarui Kata Sandi
                </button>
            </div>
        </form>
    </div>

    <!-- Token Akses Aplikasi Mobile -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
        <div class="border-b border-slate-100 pb-3">
            <h3 class="text-sm font-extrabold text-slate-900">Token Akses Aplikasi Mobile Salesman</h3>
            <p class="text-xs text-slate-500">Kelola token otorisasi perangkat lapangan yang terikat ke perusahaan Anda.</p>
        </div>

        <?php if(session('new_plain_token')): ?>
            <div class="p-4 rounded-xl bg-amber-50 border border-amber-300 space-y-1 text-xs">
                <p class="font-bold text-amber-900">Salin token baru Anda sekarang (hanya ditampilkan satu kali):</p>
                <code class="block p-2 rounded-lg bg-white border border-amber-200 font-mono text-slate-900 select-all break-all"><?php echo e(session('new_plain_token')); ?></code>
            </div>
        <?php endif; ?>

        <form action="<?php echo e(route('profile.tokens.store')); ?>" method="POST" class="flex flex-wrap items-end gap-3 text-xs">
            <?php echo csrf_field(); ?>
            <div class="flex-1 min-w-[200px]">
                <label class="block font-bold text-slate-700 mb-1">Nama Perangkat / Token *</label>
                <input type="text" name="token_name" required placeholder="Contoh: HP Salesman Android" class="w-full px-3.5 py-2 rounded-xl border border-slate-300">
            </div>
            <div class="w-36">
                <label class="block font-bold text-slate-700 mb-1">Masa Berlaku (Hari)</label>
                <input type="number" name="expires_days" value="90" min="1" max="365" class="w-full px-3.5 py-2 rounded-xl border border-slate-300">
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold">
                + Buat Token
            </button>
        </form>

        <div class="divide-y divide-slate-100 text-xs">
            <?php $__empty_1 = true; $__currentLoopData = $tokens; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tok): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <div class="py-3 flex items-center justify-between gap-3">
                    <div>
                        <p class="font-bold text-slate-800"><?php echo e($tok->name); ?></p>
                        <p class="text-[11px] text-slate-500">
                            Dibuat: <?php echo e($tok->created_at); ?> &bull;
                            Berlaku s/d: <?php echo e($tok->expires_at ?? 'Tanpa batas'); ?> &bull;
                            Terakhir dipakai: <?php echo e($tok->last_used_at ?? 'Belum digunakan'); ?>

                        </p>
                    </div>
                    <form action="<?php echo e(route('profile.tokens.revoke', $tok->id)); ?>" method="POST" onsubmit="return confirm('Cabut token perangkat <?php echo e($tok->name); ?>?')">
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('DELETE'); ?>
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold">Cabut</button>
                    </form>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <p class="py-3 text-slate-400">Belum ada token perangkat aktif.</p>
            <?php endif; ?>
        </div>
    </div>

</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/profile/edit.blade.php ENDPATH**/ ?>