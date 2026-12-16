

<?php $__env->startSection('title', 'Buat Transfer Antar-Gudang'); ?>

<?php $__env->startSection('content'); ?>
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Buat Pengajuan Transfer Stok</h1>
            <p class="text-sm text-slate-500 mt-1">Stok hanya akan dipindahkan setelah melalui alur Approval dan Dispatch.</p>
        </div>
        <a href="<?php echo e(route('transfers.index')); ?>" class="text-sm font-semibold text-slate-600 hover:text-slate-800">
            &larr; Kembali
        </a>
    </div>

    <?php if($errors->any()): ?>
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-sm">
            <ul class="list-disc pl-5 space-y-1">
                <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $err): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li><?php echo e($err); ?></li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="<?php echo e(route('transfers.store')); ?>" method="POST" class="space-y-6">
        <?php echo csrf_field(); ?>
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
            <h2 class="text-base font-bold text-slate-800 border-b border-slate-100 pb-3">Informasi Lokasi Gudang</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Gudang Asal (Source) <span class="text-red-500">*</span></label>
                    <select name="from_warehouse_id" id="fromWarehouseSelect" required class="w-full text-sm border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Pilih Gudang Asal --</option>
                        <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $wh): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($wh->id); ?>" <?php echo e(old('from_warehouse_id') == $wh->id ? 'selected' : ''); ?>><?php echo e($wh->code); ?> - <?php echo e($wh->name); ?> (<?php echo e($wh->type); ?>)</option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Gudang Tujuan (Destination) <span class="text-red-500">*</span></label>
                    <select name="to_warehouse_id" id="toWarehouseSelect" required class="w-full text-sm border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Pilih Gudang Tujuan --</option>
                        <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $wh): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($wh->id); ?>" <?php echo e(old('to_warehouse_id') == $wh->id ? 'selected' : ''); ?>><?php echo e($wh->code); ?> - <?php echo e($wh->name); ?> (<?php echo e($wh->type); ?>)</option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan / Alasan Transfer</label>
                <textarea name="notes" rows="2" placeholder="Contoh: Pemenuhan lonjakan permintaan kanvas cabang Bandung." class="w-full text-sm border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500"><?php echo e(old('notes')); ?></textarea>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
            <h2 class="text-base font-bold text-slate-800 border-b border-slate-100 pb-3">Item Barang yang Ditransfer</h2>

            <div class="space-y-4">
                <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl grid grid-cols-1 sm:grid-cols-6 gap-3 items-end">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-600 mb-1">Produk <span class="text-red-500">*</span></label>
                        <select name="items[0][product_id]" id="transferProductSelect" required class="w-full text-xs border-slate-200 rounded-lg bg-white">
                            <option value="">-- Pilih Produk --</option>
                            <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $prod): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($prod->id); ?>" <?php echo e(old('items.0.product_id') == $prod->id ? 'selected' : ''); ?>><?php echo e($prod->sku); ?> - <?php echo e($prod->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Satuan <span class="text-red-500">*</span></label>
                        <select name="items[0][product_unit_id]" id="transferUnitSelect" required class="w-full text-xs border-slate-200 rounded-lg bg-white">
                            <option value="">-- Pilih Produk Dulu --</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">No. Batch (FEFO) <span class="text-red-500">*</span></label>
                        <select name="items[0][batch_number]" id="transferBatchSelect" required class="w-full text-xs border-slate-200 rounded-lg bg-white font-mono">
                            <option value="">-- Pilih Gudang & Produk --</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Kedaluwarsa (Auto)</label>
                        <input type="date" name="items[0][expiry_date]" id="transferExpiryInput" value="<?php echo e(old('items.0.expiry_date')); ?>" readonly required class="w-full text-xs border-slate-200 rounded-lg bg-slate-100 text-slate-600 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Qty Kirim <span class="text-red-500">*</span></label>
                        <input type="number" name="items[0][qty_sent]" id="transferQtyInput" value="<?php echo e(old('items.0.qty_sent', 1)); ?>" min="1" required class="w-full text-xs border-slate-200 rounded-lg bg-white font-bold">
                    </div>
                </div>
                <p id="transferStockHint" class="text-[11px] text-slate-500 px-1">Pilih gudang asal dan produk untuk melihat batch stok tersedia beserta tanggal kedaluwarsa aslinya.</p>
            </div>
        </div>

        <script>
        (function () {
            const unitMap = <?php echo json_encode($unitMapPayload ?? [], 15, 512) ?>;
            const stocks = <?php echo json_encode($stocksPayload ?? [], 15, 512) ?>;

            const fromWh = document.getElementById('fromWarehouseSelect');
            const toWh = document.getElementById('toWarehouseSelect');
            const pSel = document.getElementById('transferProductSelect');
            const uSel = document.getElementById('transferUnitSelect');
            const bSel = document.getElementById('transferBatchSelect');
            const expInput = document.getElementById('transferExpiryInput');
            const hint = document.getElementById('transferStockHint');

            function syncDestinationOptions() {
                const src = fromWh.value;
                Array.from(toWh.options).forEach(function (opt) {
                    opt.disabled = (src !== '' && opt.value === src);
                });
                if (toWh.value && toWh.value === src) {
                    toWh.value = '';
                }
            }

            function syncUnits() {
                const units = unitMap[pSel.value] || [];
                const oldUnit = <?php echo json_encode(old('items.0.product_unit_id'), 15, 512) ?>;
                uSel.innerHTML = '';
                if (!units.length) {
                    uSel.innerHTML = '<option value="">-- Pilih Produk Dulu --</option>';
                    return;
                }
                units.forEach(function (u) {
                    const opt = document.createElement('option');
                    opt.value = u.id;
                    opt.textContent = u.label;
                    if (oldUnit && String(oldUnit) === String(u.id)) opt.selected = true;
                    uSel.appendChild(opt);
                });
            }

            function syncBatches() {
                const whId = fromWh.value;
                const prodId = pSel.value;
                const matches = stocks.filter(s => s.warehouse_id === whId && s.product_id === prodId && s.available > 0);
                bSel.innerHTML = '';

                if (!whId || !prodId) {
                    bSel.innerHTML = '<option value="">-- Pilih Gudang & Produk --</option>';
                    expInput.value = '';
                    hint.textContent = 'Pilih gudang asal dan produk untuk melihat batch stok tersedia beserta tanggal kedaluwarsa aslinya.';
                    return;
                }

                if (!matches.length) {
                    bSel.innerHTML = '<option value="">-- Tidak ada stok tersedia di gudang ini --</option>';
                    expInput.value = '';
                    hint.textContent = 'Stok bebas tidak ditemukan di gudang asal untuk produk ini.';
                    return;
                }

                matches.forEach(function (s, idx) {
                    const opt = document.createElement('option');
                    opt.value = s.batch_number;
                    opt.dataset.expiry = s.expiry_date;
                    opt.dataset.available = s.available;
                    opt.textContent = `${s.batch_number} (Tersedia: ${s.available} | Exp: ${s.expiry_date || '-'})`;
                    if (idx === 0) opt.selected = true;
                    bSel.appendChild(opt);
                });
                syncExpiryFromBatch();
            }

            function syncExpiryFromBatch() {
                const selOpt = bSel.options[bSel.selectedIndex];
                if (selOpt && selOpt.dataset.expiry) {
                    expInput.value = selOpt.dataset.expiry;
                    hint.textContent = `Batch ${selOpt.value} tersedia ${selOpt.dataset.available} satuan dasar (FEFO Exp: ${selOpt.dataset.expiry}).`;
                } else {
                    expInput.value = '';
                }
            }

            fromWh.addEventListener('change', function () {
                syncDestinationOptions();
                syncBatches();
            });
            pSel.addEventListener('change', function () {
                syncUnits();
                syncBatches();
            });
            bSel.addEventListener('change', syncExpiryFromBatch);

            syncDestinationOptions();
            syncUnits();
            syncBatches();
        })();
        </script>

        <div class="flex justify-end gap-3">
            <a href="<?php echo e(route('transfers.index')); ?>" class="px-5 py-2.5 border border-slate-300 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-sm font-semibold shadow-md shadow-blue-500/20">Simpan Draft Transfer</button>
        </div>
    </form>
</div>
<?php $__env->stopSection(); ?>


<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/inventory/transfers/create.blade.php ENDPATH**/ ?>