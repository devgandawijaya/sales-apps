<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $__env->yieldContent('code'); ?> - <?php echo $__env->yieldContent('title'); ?> | Enterprise Sales</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex items-center justify-center p-6">
    <div class="max-w-md w-full bg-white rounded-3xl shadow-xl border border-slate-200 p-8 text-center space-y-5">
        <div class="mx-auto w-16 h-16 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-2xl font-extrabold border border-rose-100">
            <?php echo $__env->yieldContent('code'); ?>
        </div>
        <div class="space-y-2">
            <h1 class="text-xl font-extrabold text-slate-900"><?php echo $__env->yieldContent('title'); ?></h1>
            <p class="text-sm text-slate-600 leading-relaxed"><?php echo $__env->yieldContent('message'); ?></p>
        </div>
        <div class="pt-3 flex flex-col sm:flex-row items-center justify-center gap-3">
            <button type="button" onclick="window.history.back()" class="w-full sm:w-auto px-5 py-2.5 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-bold transition">
                &larr; Kembali
            </button>
            <a href="<?php echo e(auth()->check() ? route('dashboard') : route('landing')); ?>" class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-500/20 transition">
                <?php echo e(auth()->check() ? 'Ke Dashboard' : 'Ke Beranda'); ?>

            </a>
        </div>
    </div>
</body>
</html>
<?php /**PATH /var/www/html/resources/views/errors/layout.blade.php ENDPATH**/ ?>