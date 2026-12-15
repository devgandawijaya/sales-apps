<?php $__env->startSection('code', '500'); ?>
<?php $__env->startSection('title', 'Terjadi Kendala Sementara'); ?>
<?php $__env->startSection('message', $message ?? 'Maaf, terjadi kendala saat memproses permintaan Anda. Tim kami telah mencatat kejadian ini. Silakan coba beberapa saat lagi.'); ?>

<?php echo $__env->make('errors.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/errors/500.blade.php ENDPATH**/ ?>