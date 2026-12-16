<?php $__env->startSection('title', 'Catat Penerimaan Barang (Inbound GRN)'); ?>
<?php $__env->startSection('page_title', 'Buat Dokumen Penerimaan Barang (Inbound GRN)'); ?>

<?php $__env->startSection('content'); ?>
<div class="max-w-5xl mx-auto space-y-6">
    <form action="<?php echo e(route('inventory.grn.store')); ?>" method="POST" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-5">
        <?php echo csrf_field(); ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Gudang Penerima *</label>
                <select name="warehouse_id" id="grnWarehouseId" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $w): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($w->id); ?>"><?php echo e($w->code); ?> — <?php echo e($w->name); ?> (<?php echo e($w->type); ?>)</option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Supplier / Principal *</label>
                <input type="text" name="supplier_name" value="<?php echo e(old('supplier_name')); ?>" required placeholder="PT Principal Distribusi"
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Penerimaan *</label>
                <input type="date" name="received_date" value="<?php echo e(old('received_date', date('Y-m-d'))); ?>" required
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">No. PO Supplier</label>
                <input type="text" name="supplier_po_number" value="<?php echo e(old('supplier_po_number')); ?>" placeholder="PO-SUP-2026-001"
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">No. Surat Jalan Supplier</label>
                <input type="text" name="supplier_do_number" value="<?php echo e(old('supplier_do_number')); ?>" placeholder="SJ-SUP-2026-001"
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Catatan</label>
                <input type="text" name="notes" value="<?php echo e(old('notes')); ?>" placeholder="Kondisi segel/muatan"
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
            </div>
        </div>

        <div class="border-t border-slate-100 pt-4 space-y-3">
            <div class="flex items-center justify-between">
                <h4 class="text-sm font-bold text-slate-900">Rincian Barang Diterima (Batch Otomatis Terkelola)</h4>
                <button type="button" onclick="addGrnRow()" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-bold">+ Tambah Baris</button>
            </div>
            <div id="grnItemsBody" class="space-y-3"></div>
        </div>

        <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
            <a href="<?php echo e(route('inventory.grn.index')); ?>" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-700">Batal</a>
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm">
                Simpan & Posting ke Buku Besar Stok (IN)
            </button>
        </div>
    </form>
</div>

<script>
const grnProducts = <?php echo json_encode($productsJson, 15, 512) ?>;
let grnRowIdx = 0;

function addGrnRow() {
    const idx = grnRowIdx++;
    const container = document.getElementById('grnItemsBody');
    const div = document.createElement('div');
    div.className = 'grid grid-cols-1 md:grid-cols-12 gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200 items-end';
    const options = grnProducts.map(p => `<option value="${p.id}" data-cost="${p.cost_price}">${p.sku} — ${p.name}</option>`).join('');
    div.innerHTML = `
        <div class="md:col-span-3">
            <label class="block text-[10px] font-bold text-slate-500 mb-1">Produk *</label>
            <select name="items[${idx}][product_id]" onchange="onGrnProductChange(${idx}, this)" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
                <option value="">Pilih Produk...</option>${options}
            </select>
        </div>
        <div class="md:col-span-2">
            <label class="block text-[10px] font-bold text-slate-500 mb-1">Satuan</label>
            <select name="items[${idx}][product_unit_id]" id="grnUnit_${idx}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs"></select>
        </div>
        <div class="md:col-span-1">
            <label class="block text-[10px] font-bold text-slate-500 mb-1">Qty *</label>
            <input type="number" name="items[${idx}][qty_received]" value="1" min="1" required class="w-full rounded-lg border border-slate-300 px-2 py-2 text-xs">
        </div>
        <div class="md:col-span-2">
            <label class="block text-[10px] font-bold text-slate-500 mb-1">Batch (Auto jika kosong)</label>
            <input type="text" name="items[${idx}][batch_number]" id="grnBatch_${idx}" placeholder="Otomatis" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-xs font-mono">
        </div>
        <div class="md:col-span-2">
            <label class="block text-[10px] font-bold text-slate-500 mb-1">Kadaluwarsa *</label>
            <input type="date" name="items[${idx}][expiry_date]" value="<?php echo e(date('Y-m-d', strtotime('+1 year'))); ?>" required class="w-full rounded-lg border border-slate-300 px-2 py-2 text-xs">
        </div>
        <div class="md:col-span-2">
            <label class="block text-[10px] font-bold text-slate-500 mb-1">HPP / Base Unit</label>
            <input type="number" name="items[${idx}][unit_cost]" id="grnCost_${idx}" min="0" step="0.01" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-xs">
        </div>
    `;
    container.appendChild(div);
}

async function onGrnProductChange(idx, sel) {
    const pid = parseInt(sel.value, 10);
    const prod = grnProducts.find(p => p.id === pid);
    const unitSel = document.getElementById('grnUnit_' + idx);
    const costInp = document.getElementById('grnCost_' + idx);
    const batchInp = document.getElementById('grnBatch_' + idx);
    if (!prod) return;
    unitSel.innerHTML = prod.units.map(u => `<option value="${u.id}">${u.name} (x${u.factor})</option>`).join('');
    costInp.value = prod.cost_price;

    const whId = document.getElementById('grnWarehouseId').value;
    try {
        const resp = await fetch(`<?php echo e(route('api.generate-code')); ?>?type=batch&warehouse_id=${whId}&product_id=${pid}`);
        const data = await resp.json();
        if (data.code) batchInp.value = data.code;
    } catch (e) {}
}

document.addEventListener('DOMContentLoaded', () => addGrnRow());
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/inventory/grn/create.blade.php ENDPATH**/ ?>