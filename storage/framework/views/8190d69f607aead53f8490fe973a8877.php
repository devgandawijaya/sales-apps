

<?php $__env->startSection('title', 'Buat Pengajuan Retur Penjualan'); ?>

<?php $__env->startSection('content'); ?>
<div class="max-w-4xl mx-auto space-y-6">

    <div class="flex items-center justify-between">
        <a href="<?php echo e(route('returns.index')); ?>" class="text-xs font-semibold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 px-3 py-1.5 rounded-xl transition">
            &larr; Kembali ke Daftar Retur
        </a>
    </div>

    <?php if(session('error')): ?>
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold">
            <?php echo e(session('error')); ?>

        </div>
    <?php endif; ?>

    <div class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200 shadow-sm space-y-6">
        <div>
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Manajemen Pengembalian Barang</span>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight mt-1">Formulir Klaim Retur Penjualan (Sales Return)</h1>
            <p class="text-xs text-slate-500">Pilih pelanggan, tentukan kondisi fisik barang (Good Stock atau Bad Stock/Rusak), dan arahkan barang ke gudang penampungan.</p>
        </div>

        <form action="<?php echo e(route('returns.store')); ?>" method="POST" class="space-y-6">
            <?php echo csrf_field(); ?>

            <!-- Section 1: Customer & Branch Info -->
            <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-4">
                <h3 class="text-xs font-bold uppercase text-slate-600 tracking-wider">1. Pelanggan & Entitas</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kantor Cabang *</label>
                        <select name="branch_id" id="returnBranchSelect" required class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-600 focus:outline-none bg-white">
                            <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($b->id); ?>" <?php echo e(old('branch_id') == $b->id ? 'selected' : ''); ?>><?php echo e($b->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Pelanggan Pengaju *</label>
                        <select name="customer_id" id="returnCustomerSelect" required class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-600 focus:outline-none bg-white">
                            <option value="">-- Pilih Pelanggan --</option>
                            <?php $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($c->id); ?>" data-branch="<?php echo e($c->branch_id); ?>" <?php echo e(old('customer_id') == $c->id ? 'selected' : ''); ?>><?php echo e($c->name); ?> (<?php echo e($c->channel); ?>)</option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tipe Kondisi Retur *</label>
                        <select name="return_type" id="returnTypeSelect" required class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-600 focus:outline-none bg-white font-semibold">
                            <option value="BAD_STOCK_DAMAGED" <?php echo e(old('return_type', 'BAD_STOCK_DAMAGED') === 'BAD_STOCK_DAMAGED' ? 'selected' : ''); ?>>Bad Stock - Rusak Fisik / Bocor / Pecah</option>
                            <option value="BAD_STOCK_EXPIRED" <?php echo e(old('return_type') === 'BAD_STOCK_EXPIRED' ? 'selected' : ''); ?>>Bad Stock - Kedaluwarsa (Expired)</option>
                            <option value="GOOD_STOCK" <?php echo e(old('return_type') === 'GOOD_STOCK' ? 'selected' : ''); ?>>Good Stock - Barang Masih Bagus / Batal Toko</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Gudang Alokasi Masuk *</label>
                        <select name="warehouse_id" id="returnWarehouseSelect" required class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-600 focus:outline-none bg-white">
                            <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $wh): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($wh->id); ?>" data-type="<?php echo e($wh->type); ?>" data-branch="<?php echo e($wh->branch_id); ?>" <?php echo e(old('warehouse_id') == $wh->id ? 'selected' : ''); ?>><?php echo e($wh->name); ?> (<?php echo e($wh->type); ?>)</option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <span class="text-[10px] text-slate-400 mt-0.5 block">Saran otomatis: Gudang Bad Stock dipilih untuk barang rusak/expired.</span>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Referensi Faktur Penjualan Asal (Opsional)</label>
                        <select name="invoice_id" id="returnInvoiceSelect" class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-600 focus:outline-none bg-white">
                            <option value="">-- Tanpa Referensi Faktur Spesifik --</option>
                            <?php $__currentLoopData = $invoices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $inv): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($inv->id); ?>" data-customer="<?php echo e($inv->customer_id); ?>" <?php echo e(old('invoice_id') == $inv->id ? 'selected' : ''); ?>><?php echo e($inv->invoice_number); ?> - <?php echo e($inv->customer?->name); ?> (Rp <?php echo e(number_format($inv->grand_total, 0, ',', '.')); ?>)</option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Section 2: Product & Batch (Multi-Item) -->
            <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase text-slate-600 tracking-wider">2. Rincian Barang yang Diretur (Multi-Item)</h3>
                    <button type="button" onclick="addExtraReturnItemRow()" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-bold transition">
                        + Tambah Baris Retur
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 p-3 rounded-xl bg-white border border-slate-200">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Produk *</label>
                        <select name="items[0][product_id]" id="returnProductSelect" required class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-600 focus:outline-none bg-white">
                            <option value="">-- Pilih Produk --</option>
                            <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($p->id); ?>" data-cost="<?php echo e((float) $p->cost_price); ?>" <?php echo e(old('items.0.product_id', old('product_id')) == $p->id ? 'selected' : ''); ?>><?php echo e($p->sku); ?> - <?php echo e($p->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Satuan UOM *</label>
                        <select name="items[0][product_unit_id]" id="returnUnitSelect" required class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-600 focus:outline-none bg-white">
                            <option value="">-- Pilih Produk Dulu --</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Batch / Lot *</label>
                        <input type="text" name="items[0][batch_number]" id="returnBatchInput" list="return-batch-options" value="<?php echo e(old('items.0.batch_number', old('batch_number'))); ?>" required placeholder="Pilih batch produk..."
                               class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-600 focus:outline-none bg-white font-mono">
                        <datalist id="return-batch-options"></datalist>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah (Kuantitas) *</label>
                        <input type="number" name="items[0][qty]" value="<?php echo e(old('items.0.qty', old('qty', 1))); ?>" min="1" required
                               class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-600 focus:outline-none bg-white font-bold">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Harga Satuan Pengembalian (IDR) *</label>
                        <input type="number" step="any" name="items[0][unit_price]" id="returnUnitPriceInput" value="<?php echo e(old('items.0.unit_price', old('unit_price'))); ?>" min="0" required placeholder="Otomatis terisi sesuai satuan"
                               class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-600 focus:outline-none bg-white font-mono font-bold">
                    </div>

                    <div class="sm:col-span-3">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Alasan Retur Standar *</label>
                        <select name="items[0][reason]" required class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-600 focus:outline-none bg-white">
                            <option value="">-- Pilih Alasan Retur --</option>
                            <?php $__currentLoopData = $returnReasons ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $rVal => $rLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($rVal); ?>" <?php echo e(old('items.0.reason', old('reason')) === $rVal ? 'selected' : ''); ?>><?php echo e($rLabel); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                </div>

                <div id="extraReturnItemsContainer" class="space-y-3"></div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Tambahan (Opsional)</label>
                    <textarea name="notes" rows="2" placeholder="Detail kronologi kerusakan, kondisi segel, atau catatan supir..." class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-600 focus:outline-none bg-white"><?php echo e(old('notes')); ?></textarea>
                </div>
            </div>

            <script>
            (function () {
                const unitMap = <?php echo json_encode($unitMapPayload ?? [], 15, 512) ?>;
                const batchMap = <?php echo json_encode($batchMapPayload ?? [], 15, 512) ?>;

                const branchSel = document.getElementById('returnBranchSelect');
                const customerSel = document.getElementById('returnCustomerSelect');
                const returnTypeSel = document.getElementById('returnTypeSelect');
                const warehouseSel = document.getElementById('returnWarehouseSelect');
                const invoiceSel = document.getElementById('returnInvoiceSelect');
                const productSel = document.getElementById('returnProductSelect');
                const unitSel = document.getElementById('returnUnitSelect');
                const batchList = document.getElementById('return-batch-options');
                const batchInput = document.getElementById('returnBatchInput');
                const priceInput = document.getElementById('returnUnitPriceInput');

                function filterInvoicesByCustomer() {
                    const custId = customerSel.value;
                    Array.from(invoiceSel.options).forEach(function (opt) {
                        if (!opt.value) return;
                        const match = !custId || opt.dataset.customer === custId;
                        opt.hidden = !match;
                        opt.disabled = !match;
                    });
                    if (invoiceSel.selectedOptions[0]?.disabled) {
                        invoiceSel.value = '';
                    }
                    const selCust = customerSel.options[customerSel.selectedIndex];
                    if (selCust && selCust.dataset.branch) {
                        branchSel.value = selCust.dataset.branch;
                    }
                }

                function suggestWarehouseByReturnType() {
                    const isBad = returnTypeSel.value.startsWith('BAD_STOCK');
                    const preferred = Array.from(warehouseSel.options).find(opt => {
                        const type = (opt.dataset.type || '').toUpperCase();
                        return isBad ? type.includes('BAD') : !type.includes('BAD');
                    });
                    if (preferred && !<?php echo json_encode((bool) old('warehouse_id'), 15, 512) ?>) {
                        warehouseSel.value = preferred.value;
                    }
                }

                function syncProductUnitsAndBatches() {
                    const prodId = productSel.value;
                    const units = unitMap[prodId] || [];
                    const oldUnit = <?php echo json_encode(old('product_unit_id'), 15, 512) ?>;
                    unitSel.innerHTML = '';

                    if (!units.length) {
                        unitSel.innerHTML = '<option value="">-- Pilih Produk Dulu --</option>';
                    } else {
                        units.forEach(function (u, idx) {
                            const opt = document.createElement('option');
                            opt.value = u.id;
                            opt.dataset.factor = u.factor;
                            opt.textContent = u.label;
                            if (oldUnit ? String(oldUnit) === String(u.id) : idx === 0) opt.selected = true;
                            unitSel.appendChild(opt);
                        });
                    }

                    // Populate batch suggestions from real inventory
                    const batches = batchMap[prodId] || [];
                    batchList.innerHTML = '';
                    batches.forEach(function (b) {
                        const opt = document.createElement('option');
                        opt.value = b;
                        batchList.appendChild(opt);
                    });
                    if (!batchInput.value && batches.length > 0) {
                        batchInput.value = batches[0];
                    }

                    syncSuggestedPrice();
                }

                function syncSuggestedPrice() {
                    const prodOpt = productSel.options[productSel.selectedIndex];
                    const unitOpt = unitSel.options[unitSel.selectedIndex];
                    if (!prodOpt || !unitOpt || !prodOpt.dataset.cost) return;
                    const cost = parseFloat(prodOpt.dataset.cost) || 0;
                    const factor = parseInt(unitOpt.dataset.factor || '1', 10) || 1;
                    if (cost > 0) {
                        priceInput.value = Math.round(cost * factor);
                    }
                }

                customerSel.addEventListener('change', filterInvoicesByCustomer);
                returnTypeSel.addEventListener('change', suggestWarehouseByReturnType);
                productSel.addEventListener('change', function () {
                    batchInput.value = '';
                    syncProductUnitsAndBatches();
                });
                unitSel.addEventListener('change', syncSuggestedPrice);

                filterInvoicesByCustomer();
                suggestWarehouseByReturnType();
                syncProductUnitsAndBatches();

                let extraReturnIdx = 1;
                window.addExtraReturnItemRow = function () {
                    const idx = extraReturnIdx++;
                    const wrap = document.getElementById('extraReturnItemsContainer');
                    const prodOptions = Array.from(productSel.options).map(o => `<option value="${o.value}" data-cost="${o.dataset.cost || 0}">${o.textContent}</option>`).join('');
                    const div = document.createElement('div');
                    div.className = 'grid grid-cols-1 sm:grid-cols-12 gap-2.5 p-3 rounded-xl bg-white border border-slate-200 items-end';
                    div.innerHTML = `
                        <div class="sm:col-span-3">
                            <label class="block text-[10px] font-bold text-slate-600 mb-1">Produk *</label>
                            <select name="items[${idx}][product_id]" onchange="window.syncExtraReturnRow(${idx}, this)" required class="w-full text-xs px-2.5 py-2 rounded-lg border border-slate-300 bg-white">${prodOptions}</select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[10px] font-bold text-slate-600 mb-1">Satuan *</label>
                            <select name="items[${idx}][product_unit_id]" id="extraRetUnit_${idx}" required class="w-full text-xs px-2.5 py-2 rounded-lg border border-slate-300 bg-white"></select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[10px] font-bold text-slate-600 mb-1">Batch *</label>
                            <input type="text" name="items[${idx}][batch_number]" id="extraRetBatch_${idx}" required class="w-full text-xs px-2.5 py-2 rounded-lg border border-slate-300 font-mono">
                        </div>
                        <div class="sm:col-span-1">
                            <label class="block text-[10px] font-bold text-slate-600 mb-1">Qty *</label>
                            <input type="number" name="items[${idx}][qty]" value="1" min="1" required class="w-full text-xs px-2 py-2 rounded-lg border border-slate-300">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[10px] font-bold text-slate-600 mb-1">Harga *</label>
                            <input type="number" name="items[${idx}][unit_price]" id="extraRetPrice_${idx}" value="0" min="0" step="any" required class="w-full text-xs px-2 py-2 rounded-lg border border-slate-300 font-mono">
                        </div>
                        <div class="sm:col-span-1">
                            <input type="hidden" name="items[${idx}][reason]" value="Retur multi-item pelanggan">
                            <button type="button" onclick="this.closest('div.grid').remove()" class="w-full py-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold">✕</button>
                        </div>
                    `;
                    wrap.appendChild(div);
                };

                window.syncExtraReturnRow = function (idx, sel) {
                    const pid = sel.value;
                    const uSel = document.getElementById('extraRetUnit_' + idx);
                    const bInp = document.getElementById('extraRetBatch_' + idx);
                    const pInp = document.getElementById('extraRetPrice_' + idx);
                    const units = unitMap[pid] || [];
                    uSel.innerHTML = units.map(u => `<option value="${u.id}" data-factor="${u.factor}">${u.label}</option>`).join('');
                    const batches = batchMap[pid] || [];
                    if (batches.length) bInp.value = batches[0];
                    const cost = parseFloat(sel.options[sel.selectedIndex]?.dataset?.cost || '0') || 0;
                    if (cost > 0) pInp.value = Math.round(cost);
                };
            })();
            </script>

            <!-- Submit Button -->
            <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-100">
                <a href="<?php echo e(route('returns.index')); ?>" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-500/20 transition flex items-center space-x-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>Simpan Pengajuan Retur</span>
                </button>
            </div>
        </form>
    </div>

</div>
<?php $__env->stopSection(); ?>


<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/returns/create.blade.php ENDPATH**/ ?>