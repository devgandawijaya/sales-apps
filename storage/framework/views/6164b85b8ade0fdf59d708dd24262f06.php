<?php $__env->startSection('code', '404'); ?>
<?php $__env->startSection('title', 'Data atau Halaman Tidak Ditemukan'); ?>
<?php $__env->startSection('message', $message ?? 'Halaman atau data yang Anda cari tidak tersedia atau sudah dihapus dari sistem.'); ?>

<?php echo $__env->make('errors.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/errors/404.blade.php ENDPATH**/ ?>