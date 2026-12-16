<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Kata Sandi Baru - Enterprise Sales & Distribution</title>
    <?php echo $__env->make('partials.assets', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</head>
<body class="bg-slate-900 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-3xl p-8 shadow-2xl space-y-5">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">Buat Kata Sandi Baru</h1>
            <p class="text-xs text-slate-500 mt-1">Masukkan kata sandi baru minimal 8 karakter untuk akun Anda.</p>
        </div>

        <?php if($errors->any()): ?>
            <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs"><?php echo e($errors->first()); ?></div>
        <?php endif; ?>

        <form action="<?php echo e(route('password.update')); ?>" method="POST" class="space-y-4">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="token" value="<?php echo e($token); ?>">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Email</label>
                <input type="email" name="email" value="<?php echo e(old('email', $email)); ?>" required
                       class="w-full px-4 py-2.5 text-sm rounded-xl border border-slate-300">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kata Sandi Baru</label>
                <input type="password" name="password" required minlength="8"
                       class="w-full px-4 py-2.5 text-sm rounded-xl border border-slate-300">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Konfirmasi Kata Sandi Baru</label>
                <input type="password" name="password_confirmation" required minlength="8"
                       class="w-full px-4 py-2.5 text-sm rounded-xl border border-slate-300">
            </div>
            <button type="submit" class="w-full py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm transition">
                Simpan Kata Sandi Baru
            </button>
        </form>
    </div>
</body>
</html>
<?php /**PATH /var/www/html/resources/views/auth/reset-password.blade.php ENDPATH**/ ?>