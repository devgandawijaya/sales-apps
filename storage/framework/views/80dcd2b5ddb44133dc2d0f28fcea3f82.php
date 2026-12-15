

<?php $__env->startSection('title', 'Buku Jejak Audit (Audit Trail)'); ?>

<?php $__env->startSection('content'); ?>
<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2 text-xs text-slate-500 mb-1">
                <span>Kepatuhan & Keamanan</span>
                <span>&rsaquo;</span>
                <span class="text-slate-800 font-bold">Jejak Audit</span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Audit Trail & Log Aktivitas Sistem</h1>
            <p class="text-xs text-slate-500">Pencatatan riwayat setiap aksi mutasi, login, approval, dan perubahan data secara permanen (*immutable*).</p>
        </div>
    </div>

    <!-- Auto-Filter Bar -->
    <div class="p-4 bg-white border border-slate-200 rounded-2xl shadow-sm">
        <form method="GET" action="<?php echo e(route('audit.index')); ?>" data-auto-filter class="flex flex-wrap items-center gap-2">
            <input type="text" name="search" value="<?php echo e(request('search')); ?>" placeholder="Ketik otomatis cari ID entitas, aksi, atau IP..." 
                   class="flex-1 min-w-[200px] px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-blue-600 focus:outline-none">

            <select name="user_id" class="px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-blue-600 focus:outline-none bg-white">
                <option value="">Semua Aktor / Pengguna</option>
                <?php $__currentLoopData = $actors ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $actor): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($actor->id); ?>" <?php echo e(request('user_id') == $actor->id ? 'selected' : ''); ?>><?php echo e($actor->name); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>

            <select name="entity_type" class="px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-blue-600 focus:outline-none bg-white">
                <option value="">Semua Entitas</option>
                <?php $__currentLoopData = \App\Support\MasterOptions::AUDIT_ENTITY_TYPES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $eCode => $eLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($eCode); ?>" <?php echo e(request('entity_type') === $eCode ? 'selected' : ''); ?>><?php echo e($eLabel); ?> (<?php echo e($eCode); ?>)</option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>

            <select name="action" class="px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-blue-600 focus:outline-none bg-white">
                <option value="">Semua Tindakan</option>
                <option value="CREATE" <?php echo e(request('action') === 'CREATE' ? 'selected' : ''); ?>>CREATE</option>
                <option value="UPDATE" <?php echo e(request('action') === 'UPDATE' ? 'selected' : ''); ?>>UPDATE</option>
                <option value="DELETE" <?php echo e(request('action') === 'DELETE' ? 'selected' : ''); ?>>DELETE</option>
                <option value="LOGIN" <?php echo e(request('action') === 'LOGIN' ? 'selected' : ''); ?>>LOGIN</option>
                <option value="APPROVE" <?php echo e(request('action') === 'APPROVE' ? 'selected' : ''); ?>>APPROVE</option>
                <option value="ADJUST_STOCK" <?php echo e(request('action') === 'ADJUST_STOCK' ? 'selected' : ''); ?>>ADJUST_STOCK</option>
            </select>

            <input type="date" name="date_from" value="<?php echo e(request('date_from')); ?>" title="Dari Tanggal" class="px-2.5 py-2 rounded-xl border border-slate-300 text-xs bg-white">
            <input type="date" name="date_to" value="<?php echo e(request('date_to')); ?>" title="Sampai Tanggal" class="px-2.5 py-2 rounded-xl border border-slate-300 text-xs bg-white">

            <?php if(request()->anyFilled(['search', 'user_id', 'entity_type', 'action', 'date_from', 'date_to'])): ?>
                <a href="<?php echo e(route('audit.index')); ?>" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs transition">Reset</a>
            <?php else: ?>
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white font-bold text-xs hover:bg-slate-800 transition">Filter</button>
            <?php endif; ?>
        </form>
    </div>

    <!-- Audit Logs Table -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px] tracking-wider">
                    <tr>
                        <th class="py-3 px-4">Waktu (UTC)</th>
                        <th class="py-3 px-4">Pengguna</th>
                        <th class="py-3 px-4">Aksi / Tindakan</th>
                        <th class="py-3 px-4">Entitas & ID</th>
                        <th class="py-3 px-4">Payload Perubahan</th>
                        <th class="py-3 px-4 text-right">Alamat IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-mono text-[11px]">
                    <?php $__empty_1 = true; $__currentLoopData = $logs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3.5 px-4 text-slate-500 whitespace-nowrap">
                                <?php echo e($log->created_at->format('Y-m-d H:i:s')); ?>

                            </td>
                            <td class="py-3.5 px-4 font-sans">
                                <span class="font-bold text-slate-900 block"><?php echo e($log->user?->name ?? 'System'); ?></span>
                                <span class="text-[10px] text-slate-400 block"><?php echo e($log->user?->email); ?></span>
                            </td>
                            <td class="py-3.5 px-4 font-sans">
                                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase
                                    <?php echo e(in_array($log->action, ['CREATE', 'USER_CREATED', 'TENANT_ONBOARDED']) ? 'bg-emerald-100 text-emerald-800' : ''); ?>

                                    <?php echo e(in_array($log->action, ['UPDATE', 'TENANT_QUOTA_UPDATED', 'USER_STATUS_TOGGLED']) ? 'bg-blue-100 text-blue-800' : ''); ?>

                                    <?php echo e(in_array($log->action, ['DELETE', 'TENANT_STATUS_CHANGED']) ? 'bg-rose-100 text-rose-800' : ''); ?>

                                    <?php echo e(in_array($log->action, ['APPROVE']) ? 'bg-purple-100 text-purple-800' : 'bg-slate-100 text-slate-700'); ?>">
                                    <?php echo e($log->action); ?>

                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-bold text-slate-800"><?php echo e($log->entity_type); ?></span>
                                <span class="text-slate-400">#<?php echo e($log->entity_id ?? '-'); ?></span>
                            </td>
                            <td class="py-3.5 px-4 max-w-xs truncate text-[10px] text-slate-600">
                                <?php if($log->new_values): ?>
                                    <code><?php echo e(json_encode($log->new_values)); ?></code>
                                <?php else: ?>
                                    <span class="text-slate-300">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3.5 px-4 text-right text-slate-500">
                                <?php echo e($log->ip_address ?? '127.0.0.1'); ?>

                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400 font-sans">
                                Belum ada aktivitas audit log yang tercatat.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if($logs->hasPages()): ?>
            <div class="p-4 border-t border-slate-100">
                <?php echo e($logs->links()); ?>

            </div>
        <?php endif; ?>
    </div>

</div>
<?php $__env->stopSection(); ?>


<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/audit/index.blade.php ENDPATH**/ ?>