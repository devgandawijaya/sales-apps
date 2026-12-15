<?php $__env->startSection('code', '403'); ?>
<?php $__env->startSection('title', 'Akses Ditolak'); ?>
<?php $__env->startSection('message', $message ?? ($exception?->getMessage() ?: 'Anda tidak memiliki izin untuk membuka halaman atau menjalankan tindakan ini.')); ?>

<?php echo $__env->make('errors.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/errors/403.blade.php ENDPATH**/ ?>