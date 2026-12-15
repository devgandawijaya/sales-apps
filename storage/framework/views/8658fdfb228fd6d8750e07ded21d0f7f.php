<?php $__env->startSection('code', '429'); ?>
<?php $__env->startSection('title', 'Terlalu Banyak Permintaan'); ?>
<?php $__env->startSection('message', $message ?? 'Anda melakukan terlalu banyak permintaan dalam waktu singkat. Mohon tunggu beberapa saat sebelum mencoba lagi.'); ?>

<?php echo $__env->make('errors.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/errors/429.blade.php ENDPATH**/ ?>