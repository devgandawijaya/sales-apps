<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Enterprise Sales & Distribution System (GT & MT)</title>
    <?php echo $__env->make('partials.assets', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
</head>
<body class="bg-slate-900 text-slate-100 min-h-screen flex flex-col justify-center items-center p-4">

    <!-- Navigasi Kembali ke Landing Page -->
    <div class="max-w-4xl w-full mb-4 flex items-center justify-between">
        <a href="<?php echo e(route('landing')); ?>" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400 hover:text-white transition">
            <span>&larr;</span>
            <span>Kembali ke Beranda Utama</span>
        </a>
        <a href="https://phobehub.com" target="_blank" class="text-[11px] text-slate-500 hover:text-slate-400">
            phobehub.com
        </a>
    </div>

    <div class="max-w-4xl w-full grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
        <!-- Kolom Kiri: Branding & Informasi Sistem -->
        <div class="lg:col-span-5 space-y-6">
            <div class="flex items-center space-x-3">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-500 flex items-center justify-center shadow-xl shadow-blue-500/30 text-white font-extrabold text-2xl">
                    SD
                </div>
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-white">Enterprise Distribution</h1>
                    <p class="text-xs text-blue-400 font-semibold tracking-wider uppercase">GT & MT Multi-Branch</p>
                </div>
            </div>

            <div class="space-y-3">
                <h2 class="text-2xl font-extrabold text-white leading-tight">
                    Sistem Manajemen Penjualan, Distribusi, & Piutang Komprehensif
                </h2>
                <p class="text-sm text-slate-400 leading-relaxed">
                    Mendukung operasional terpadu General Trade (Kanvas & TO, Beat Plan, Geo-tagging) serta Modern Trade (PO Ritel, MTA Rebate, Tukar Faktur, FEFO Stock).
                </p>
            </div>

            <div class="p-4 rounded-xl bg-slate-800/80 border border-slate-700/80 space-y-2">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-400">Keamanan Akses</span>
                    <span class="text-emerald-400 font-semibold">Enkripsi Data Terlindungi</span>
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-400">Cakupan Operasional</span>
                    <span class="text-blue-400 font-semibold">Multi-Cabang & Multi-Gudang</span>
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-400">Ketersediaan Layanan</span>
                    <span class="text-purple-400 font-semibold">Sistem Siap Operasional 24/7</span>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Form Login & Quick Login Demo -->
        <div class="lg:col-span-7 bg-white text-slate-800 p-8 rounded-3xl shadow-2xl border border-slate-100 space-y-6">
            <div>
                <h3 class="text-xl font-bold text-slate-900">Masuk ke Akun Anda</h3>
                <p class="text-xs text-slate-500 mt-1">
                    <?php if(app()->environment(['local', 'testing']) && $demoUsers->isNotEmpty()): ?>
                        Silakan masukkan email dan kata sandi, atau pilih akun aktif dari database di bawah.
                    <?php else: ?>
                        Silakan masukkan email dan kata sandi akun Anda.
                    <?php endif; ?>
                </p>
            </div>

            <?php if(session('success')): ?>
                <div class="p-3 text-xs rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <?php echo e(session('success')); ?>

                </div>
            <?php endif; ?>

            <?php if(session('info')): ?>
                <div class="p-3 text-xs rounded-xl bg-blue-50 text-blue-700 border border-blue-200">
                    <?php echo e(session('info')); ?>

                </div>
            <?php endif; ?>

            <?php if(session('error')): ?>
                <div class="p-3 text-xs rounded-xl bg-rose-50 text-rose-700 border border-rose-200">
                    <?php echo e(session('error')); ?>

                </div>
            <?php endif; ?>

            <?php if($errors->any()): ?>
                <div class="p-3 text-xs rounded-xl bg-rose-50 text-rose-700 border border-rose-200">
                    <?php echo e($errors->first()); ?>

                </div>
            <?php endif; ?>

            <form action="<?php echo e(route('login.post')); ?>" method="POST" class="space-y-4">
                <?php echo csrf_field(); ?>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Email</label>
                    <input type="email" name="email" id="emailInput" value="<?php echo e(old('email')); ?>" placeholder="nama@perusahaan.co.id" required
                        class="w-full px-4 py-2.5 text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent transition">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-semibold text-slate-700">Kata Sandi</label>
                        <?php if(\Illuminate\Support\Facades\Route::has('password.request')): ?>
                            <a href="<?php echo e(route('password.request')); ?>" class="text-[11px] font-semibold text-blue-600 hover:underline">Lupa kata sandi?</a>
                        <?php endif; ?>
                    </div>
                    <input type="password" name="password" id="passwordInput" placeholder="Masukkan kata sandi Anda" required
                        class="w-full px-4 py-2.5 text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent transition">
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center space-x-2 text-xs text-slate-600 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span>Ingat saya di perangkat ini</span>
                    </label>
                    <a href="<?php echo e(route('tenant.register')); ?>" class="text-xs font-semibold text-blue-600 hover:underline">
                        Daftar Perusahaan Baru
                    </a>
                </div>

                <button type="submit"
                    class="w-full py-3 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white font-bold text-sm shadow-lg shadow-blue-500/25 transition">
                    Masuk ke Sistem &rarr;
                </button>
            </form>

            <?php if(app()->environment(['local', 'testing']) && $demoUsers->isNotEmpty()): ?>
            <!-- Quick Demo Accounts (Hanya aktif pada mode pengembangan) -->
            <div class="pt-5 border-t border-slate-100">
                <span class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">⚡ Login Cepat Demo (Mode Lokal):</span>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <?php $__currentLoopData = $demoUsers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <form action="<?php echo e(route('login.quick', $user->id)); ?>" method="POST">
                            <?php echo csrf_field(); ?>
                            <button type="submit"
                               class="w-full text-left p-2.5 rounded-xl border border-slate-200 hover:border-blue-500 hover:bg-blue-50/50 transition group block">
                                <span class="font-bold text-slate-800 block truncate group-hover:text-blue-600"><?php echo e($user->name); ?></span>
                                <span class="text-[11px] text-slate-500 block truncate"><?php echo e($user->role_title); ?> • <?php echo e($user->channel_assignment); ?></span>
                            </button>
                        </form>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

</body>
</html>
<?php /**PATH /var/www/html/resources/views/auth/login.blade.php ENDPATH**/ ?>