<?php $__env->startSection('title', 'Gudang & Manajemen Stok FEFO'); ?>
<?php $__env->startSection('page_title', 'Persediaan Multi-Gudang & Alokasi FEFO'); ?>

<?php $__env->startSection('content'); ?>
<div class="space-y-6">

    <!-- Header Action -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h3 class="text-base font-bold text-slate-900">Manajemen Gudang, Pemetaan Produk & Kartu Stok FEFO</h3>
            <p class="text-xs text-slate-500">Produk bersifat master global; pemetaan lokasi rak, batas min/maks, dan saldo per batch dikelola di masing-masing gudang.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?php echo e(route('warehouses.index')); ?>" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                🏢 Kelola Master Gudang &rarr;
            </a>
            <button type="button" onclick="document.getElementById('modalAssignProduct').classList.remove('hidden')"
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-500/20 transition">
                + Petakan Produk & Stok ke Gudang
            </button>
        </div>
    </div>

    <!-- Filter Gudang Autocomplete & Auto-Filter Pencarian -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
        <form method="GET" action="<?php echo e(route('inventory.index')); ?>" data-auto-filter class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            <div class="sm:col-span-6">
                <input type="text" name="search" value="<?php echo e(request('search')); ?>" placeholder="Ketik otomatis cari nama barang, SKU, atau nomor batch lot..."
                       class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
            </div>

            <div class="sm:col-span-5 relative" data-warehouse-autocomplete data-endpoint="<?php echo e(route('api.warehouses.search')); ?>" data-auto-submit="true">
                <input type="hidden" name="warehouse_id" value="<?php echo e(request('warehouse_id')); ?>" data-warehouse-autocomplete-value>
                <div class="relative">
                    <input type="text"
                           data-warehouse-autocomplete-input
                           value="<?php echo e($selectedWarehouse ? $selectedWarehouse->code . ' - ' . $selectedWarehouse->name : ''); ?>"
                           placeholder="Cari gudang berdasarkan kode atau nama (Autocomplete)..."
                           autocomplete="off"
                           class="w-full px-3.5 py-2 pr-8 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                    <button type="button" data-warehouse-autocomplete-clear class="<?php echo e($selectedWarehouse ? '' : 'hidden'); ?> absolute right-2.5 top-2 text-slate-400 hover:text-slate-700 text-xs font-bold">✕</button>
                </div>
                <div data-warehouse-autocomplete-list class="hidden absolute z-30 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl max-h-56 overflow-y-auto"></div>
            </div>

            <div class="sm:col-span-1">
                <?php if(request()->anyFilled(['search', 'warehouse_id'])): ?>
                    <a href="<?php echo e(route('inventory.index')); ?>" class="block w-full py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold text-center transition">
                        Reset
                    </a>
                <?php else: ?>
                    <button type="submit" class="w-full py-2 px-3 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition">
                        Filter
                    </button>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Tabel Kartu Stok FEFO -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Kartu Stok Gudang (Prioritas FEFO)</h3>
                <p class="text-xs text-slate-500">Urutan barang siap jual berdasarkan masa kedaluwarsa terdekat beserta indikator batas minimum stok</p>
            </div>
            <span class="text-xs px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 font-bold border border-emerald-200">
                FEFO Priority Engine
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[11px] font-semibold">
                    <tr>
                        <th class="py-3.5 px-5">Gudang & Rak</th>
                        <th class="py-3.5 px-5">SKU & Nama Produk</th>
                        <th class="py-3.5 px-5">Nomor Lot / Batch</th>
                        <th class="py-3.5 px-5 text-center">Kedaluwarsa</th>
                        <th class="py-3.5 px-5 text-center">Status FEFO</th>
                        <th class="py-3.5 px-5 text-right">Stok Fisik</th>
                        <th class="py-3.5 px-5 text-right">Reserved</th>
                        <th class="py-3.5 px-5 text-right">Tersedia</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php $__empty_1 = true; $__currentLoopData = $stocks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php
                        $isExpired = strtotime($s->expiry_date) < time();
                        $isLowStock = ($s->min_stock ?? 0) > 0 && $s->qty_on_hand <= $s->min_stock;
                    ?>
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="py-4 px-5">
                            <span class="font-bold text-slate-800 block"><?php echo e($s->warehouse_name); ?></span>
                            <span class="text-[10px] text-slate-400 uppercase font-mono">
                                <?php echo e($s->warehouse_code); ?> • <?php echo e($s->warehouse_type); ?>

                                <?php if($s->rack_location): ?> • Rak: <?php echo e($s->rack_location); ?> <?php endif; ?>
                            </span>
                        </td>
                        <td class="py-4 px-5">
                            <span class="font-semibold text-slate-900 block"><?php echo e($s->product_name); ?></span>
                            <span class="font-mono text-[11px] text-slate-400"><?php echo e($s->product_sku); ?></span>
                            <?php if($s->min_stock || $s->max_stock): ?>
                                <span class="block text-[10px] <?php echo e($isLowStock ? 'text-rose-600 font-bold' : 'text-slate-400'); ?>">
                                    Min: <?php echo e($s->min_stock ?? 0); ?> / Maks: <?php echo e($s->max_stock ?? '-'); ?>

                                    <?php if($isLowStock): ?> (Stok Menipis!) <?php endif; ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="py-4 px-5 font-mono text-slate-700"><?php echo e($s->batch_number); ?></td>
                        <td class="py-4 px-5 text-center whitespace-nowrap <?php echo e($isExpired ? 'text-rose-600 font-bold' : 'text-slate-700'); ?>">
                            <?php echo e($s->expiry_date); ?>

                        </td>
                        <td class="py-4 px-5 text-center">
                            <?php if($isExpired): ?>
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-300">
                                ⚠️ Kedaluwarsa
                            </span>
                            <?php else: ?>
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                ✓ Siap Alokasi
                            </span>
                            <?php endif; ?>
                        </td>
                        <td class="py-4 px-5 text-right font-bold text-slate-900"><?php echo e(number_format($s->qty_on_hand, 0, ',', '.')); ?> <?php echo e($s->base_uom); ?></td>
                        <td class="py-4 px-5 text-right text-amber-600 font-medium">
                            <?php if((int) $s->qty_reserved > 0): ?>
                                <button type="button"
                                        onclick="openReservedDrilldown(<?php echo e($s->warehouse_id); ?>, <?php echo e($s->product_id); ?>, <?php echo \Illuminate\Support\Js::from($s->product_name)->toHtml() ?>, <?php echo \Illuminate\Support\Js::from($s->warehouse_name)->toHtml() ?>)"
                                        class="underline decoration-dotted font-bold hover:text-amber-800 cursor-pointer"
                                        title="Klik untuk rincian Sales Order yang mengunci stok">
                                    <?php echo e(number_format($s->qty_reserved, 0, ',', '.')); ?> 🔍
                                </button>
                            <?php else: ?>
                                0
                            <?php endif; ?>
                        </td>
                        <td class="py-4 px-5 text-right font-extrabold text-indigo-600">
                            <?php echo e(number_format($s->qty_on_hand - $s->qty_reserved, 0, ',', '.')); ?> <?php echo e($s->base_uom); ?>

                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="8" class="py-8 text-center text-slate-500">Tidak ada stok yang sesuai kriteria pencarian.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if($stocks->hasPages()): ?>
        <div class="p-4 border-t border-slate-100">
            <?php echo e($stocks->links()); ?>

        </div>
        <?php endif; ?>
    </div>

    <!-- Stock Transfers Antar Cabang -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Transfer Antar-Cabang & Status In-Transit Terbaru</h3>
                <p class="text-xs text-slate-500">Pelacakan logistik armada kirim dari gudang asal menuju gudang tujuan</p>
            </div>
            <a href="<?php echo e(route('transfers.index')); ?>" class="text-xs font-bold text-blue-600 hover:underline">Lihat Semua Transfer &rarr;</a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[11px] font-semibold">
                    <tr>
                        <th class="py-3 px-6">Nomor Transfer</th>
                        <th class="py-3 px-6">Gudang Asal</th>
                        <th class="py-3 px-6">Gudang Tujuan</th>
                        <th class="py-3 px-6">Armada / Pengemudi</th>
                        <th class="py-3 px-6 text-center">Status</th>
                        <th class="py-3 px-6">Waktu Kirim</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php $__empty_1 = true; $__currentLoopData = $transfers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="py-3.5 px-6 font-bold text-blue-600 font-mono">
                            <a href="<?php echo e(route('transfers.show', $t->id)); ?>" class="hover:underline"><?php echo e($t->transfer_number); ?></a>
                        </td>
                        <td class="py-3.5 px-6 text-slate-700"><?php echo e($t->from_warehouse_name); ?></td>
                        <td class="py-3.5 px-6 text-slate-700"><?php echo e($t->to_warehouse_name); ?></td>
                        <td class="py-3.5 px-6 text-slate-600"><?php echo e($t->driver_name ?? '-'); ?> <?php echo e($t->vehicle_number ? '(' . $t->vehicle_number . ')' : ''); ?></td>
                        <td class="py-3.5 px-6 text-center">
                            <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                <?php echo e($t->status); ?>

                            </span>
                        </td>
                        <td class="py-3.5 px-6 text-slate-500"><?php echo e($t->sent_date ?? '-'); ?></td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="6" class="py-6 text-center text-slate-500">Belum ada mutasi transfer antar-cabang.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Modal Mapping Produk ke Gudang & Stok Awal -->
<div id="modalAssignProduct" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-100 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Petakan Produk ke Gudang & Stok Awal</h3>
                <p class="text-[11px] text-slate-500">Atur batas min/maks stok, lokasi rak, dan saldo awal (tercatat otomatis di Buku Besar Stok).</p>
            </div>
            <button type="button" onclick="document.getElementById('modalAssignProduct').classList.add('hidden')" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-400">✕</button>
        </div>

        <form action="<?php echo e(route('inventory.assign-product')); ?>" method="POST" class="space-y-3.5 text-xs">
            <?php echo csrf_field(); ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Gudang Tujuan *</label>
                    <select name="warehouse_id" id="assignWarehouseId" onchange="syncAssignProductStock()" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $wh): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($wh->id); ?>" <?php echo e(request('warehouse_id') == $wh->id ? 'selected' : ''); ?>><?php echo e($wh->code); ?> - <?php echo e($wh->name); ?> (<?php echo e($wh->type); ?>)</option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Produk Master *</label>
                    <select name="product_id" id="assignProductId" onchange="syncAssignProductStock()" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        <option value="">-- Pilih Produk --</option>
                        <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $prod): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($prod->id); ?>"><?php echo e($prod->sku); ?> - <?php echo e($prod->name); ?> (<?php echo e($prod->base_uom); ?>)</option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <div id="assignStockStatusBanner" class="hidden mt-2 p-2.5 rounded-xl text-[11px] font-semibold"></div>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Stok Minimum (Reorder Point) *</label>
                    <input type="number" name="min_stock" id="assignMinStock" value="10" min="0" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Stok Maksimum (Kapasitas) *</label>
                    <input type="number" name="max_stock" id="assignMaxStock" value="500" min="0" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Zona Gudang</label>
                    <input type="text" name="zone_code" id="assignZoneCode" placeholder="Contoh: ZONA-A" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono uppercase">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Lorong / Rak</label>
                    <input type="text" name="rack_location" id="assignRackLocation" placeholder="Contoh: RACK-A01-L2" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono uppercase">
                </div>

                <div class="sm:col-span-2 pt-2 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-[11px] font-bold text-blue-700 uppercase">Saldo Awal & Nomor Batch Otomatis</span>
                    <button type="button" onclick="regenerateAssignBatch()" class="text-[11px] font-bold text-indigo-600 hover:underline">↻ Generate Ulang Batch</button>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Qty Awal (Satuan Dasar)</label>
                    <input type="number" name="initial_qty" id="assignInitialQty" min="0" placeholder="Otomatis / Input Produk Baru" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">No. Batch / Lot (Auto)</label>
                    <input type="text" name="batch_number" id="assignBatchNumber" placeholder="Otomatis oleh sistem" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono uppercase">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Tanggal Kedaluwarsa Batch</label>
                    <input type="date" name="expiry_date" id="assignExpiryDate" value="<?php echo e(date('Y-m-d', strtotime('+12 months'))); ?>" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalAssignProduct').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 font-bold text-slate-700">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold shadow-md">Simpan Mapping</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Drill-Down Qty Reserved (Rincian SO Pengunci Stok) -->
<div id="modalReservedDrilldown" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-2xl w-full p-6 shadow-2xl border border-slate-100 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Rincian Dokumen Pengunci Stok (Qty Reserved)</h3>
                <p id="reservedDrilldownSubtitle" class="text-xs text-slate-500 mt-0.5"></p>
            </div>
            <button type="button" onclick="document.getElementById('modalReservedDrilldown').classList.add('hidden')" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-400">✕</button>
        </div>
        <div id="reservedDrilldownBody" class="text-xs max-h-80 overflow-y-auto">Memuat data...</div>
    </div>
</div>

<script>
async function syncAssignProductStock() {
    const whId = document.getElementById('assignWarehouseId')?.value;
    const prodId = document.getElementById('assignProductId')?.value;
    const qtyInput = document.getElementById('assignInitialQty');
    const batchInput = document.getElementById('assignBatchNumber');
    const banner = document.getElementById('assignStockStatusBanner');
    if (!whId || !prodId) {
        banner.classList.add('hidden');
        return;
    }
    try {
        const res = await fetch(`<?php echo e(route('api.inventory.product-stock-status')); ?>?warehouse_id=${whId}&product_id=${prodId}`);
        const data = await res.json();
        if (data.mapping) {
            document.getElementById('assignMinStock').value = data.mapping.min_stock ?? 10;
            document.getElementById('assignMaxStock').value = data.mapping.max_stock ?? 500;
            document.getElementById('assignRackLocation').value = data.mapping.rack_location ?? '';
            document.getElementById('assignZoneCode').value = data.mapping.zone_code ?? '';
        }
        batchInput.value = data.suggested_batch_number || '';
        banner.classList.remove('hidden', 'bg-amber-50', 'text-amber-800', 'border-amber-200', 'bg-emerald-50', 'text-emerald-800', 'border-emerald-200');
        if (data.has_existing_stock) {
            qtyInput.value = data.existing_warehouse_qty;
            qtyInput.readOnly = true;
            qtyInput.classList.add('bg-slate-100', 'text-slate-500', 'cursor-not-allowed');
            banner.classList.add('bg-amber-50', 'text-amber-800', 'border', 'border-amber-200');
            banner.innerText = `🔒 Stok eksisting gudang terdeteksi (${data.existing_warehouse_qty} unit; total seluruh gudang: ${data.existing_system_qty}). Input manual qty awal dikunci otomatis.`;
        } else {
            qtyInput.value = '';
            qtyInput.readOnly = false;
            qtyInput.classList.remove('bg-slate-100', 'text-slate-500', 'cursor-not-allowed');
            banner.classList.add('bg-emerald-50', 'text-emerald-800', 'border', 'border-emerald-200');
            banner.innerText = `✓ Belum ada stok di gudang ini (Total stok gudang lain: ${data.existing_system_qty}). Input saldo awal diizinkan dengan Batch otomatis.`;
        }
    } catch (e) {}
}

async function regenerateAssignBatch() {
    const whId = document.getElementById('assignWarehouseId')?.value;
    const prodId = document.getElementById('assignProductId')?.value;
    if (!whId || !prodId) return;
    const res = await fetch(`<?php echo e(route('api.generate-code')); ?>?type=batch&warehouse_id=${whId}&product_id=${prodId}`);
    const data = await res.json();
    if (data.code) document.getElementById('assignBatchNumber').value = data.code;
}

async function openReservedDrilldown(warehouseId, productId, productName, warehouseName) {
    const modal = document.getElementById('modalReservedDrilldown');
    const sub = document.getElementById('reservedDrilldownSubtitle');
    const body = document.getElementById('reservedDrilldownBody');
    sub.innerText = `${productName} • ${warehouseName}`;
    body.innerHTML = '<div class="py-6 text-center text-slate-400">Mengambil rincian pesanan...</div>';
    modal.classList.remove('hidden');
    try {
        const res = await fetch(`<?php echo e(route('api.inventory.reserved-breakdown')); ?>?warehouse_id=${warehouseId}&product_id=${productId}`);
        const data = await res.json();
        if (!data.orders || data.orders.length === 0) {
            body.innerHTML = '<div class="py-6 text-center text-slate-400">Tidak ada pesanan aktif yang mengunci stok saat ini.</div>';
            return;
        }
        const rows = data.orders.map(o => `
            <tr class="border-b border-slate-100">
                <td class="py-2 px-3 font-mono font-bold text-blue-600"><a href="${o.url}" class="hover:underline">${o.so_number}</a></td>
                <td class="py-2 px-3">${o.customer_name}</td>
                <td class="py-2 px-3 text-center"><span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">${o.status}</span></td>
                <td class="py-2 px-3 text-right font-mono font-bold">${o.qty_reserved_base}</td>
            </tr>`).join('');
        body.innerHTML = `<table class="w-full text-left"><thead class="bg-slate-50 text-[10px] uppercase text-slate-500"><tr><th class="py-2 px-3">No. SO</th><th class="py-2 px-3">Pelanggan</th><th class="py-2 px-3 text-center">Status</th><th class="py-2 px-3 text-right">Qty Terkunci</th></tr></thead><tbody>${rows}</tbody></table>`;
    } catch (e) {
        body.innerHTML = '<div class="py-6 text-center text-rose-600">Gagal memuat rincian reservasi.</div>';
    }
}
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/inventory/index.blade.php ENDPATH**/ ?>