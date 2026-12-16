<?php if(file_exists(public_path('assets/app.css'))): ?>
    <link rel="stylesheet" href="<?php echo e(asset('assets/app.css')); ?>?v=<?php echo e(filemtime(public_path('assets/app.css'))); ?>">
<?php else: ?>
    <script src="https://cdn.tailwindcss.com"></script>
<?php endif; ?>
<?php /**PATH /var/www/html/resources/views/partials/assets.blade.php ENDPATH**/ ?>