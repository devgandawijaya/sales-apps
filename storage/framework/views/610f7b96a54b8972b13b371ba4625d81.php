

<?php $__env->startSection('title', 'Tambah Produk Baru'); ?>
<?php $__env->startSection('page_title', 'Registrasi Produk & Multi-UOM'); ?>

<?php $__env->startSection('content'); ?>
<div class="max-w-4xl mx-auto space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <div class="flex items-center space-x-2 text-xs text-slate-500 mb-1">
                <a href="<?php echo e(route('products.index')); ?>" class="hover:underline">Katalog Produk</a>
                <span>&rsaquo;</span>
                <span class="text-slate-800 font-bold">Tambah Produk</span>
            </div>
            <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">Formulir Pendaftaran Produk Baru</h1>
            <p class="text-xs text-slate-500">Lengkapi data pokok produk dan konfigurasi satuan bertingkat (multi-UOM).</p>
        </div>
        <a href="<?php echo e(route('products.index')); ?>" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
            &larr; Kembali
        </a>
    </div>

    <form action="<?php echo e(route('products.store')); ?>" method="POST" enctype="multipart/form-data" class="space-y-6">
        <?php echo csrf_field(); ?>

        <!-- Informasi Utama Produk -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3">Informasi Utama Produk</h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Produk <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="<?php echo e(old('name')); ?>" required placeholder="Contoh: Kopi Susu Gula Aren 250ml"
                           class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-[11px] text-rose-500"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-semibold text-slate-700">Kode SKU Produk <span class="text-slate-400 font-normal">(Auto jika kosong)</span></label>
                        <button type="button" onclick="autoGenProductCode('sku', 'skuInput')" class="text-[11px] font-bold text-blue-600 hover:underline">↻ Auto-Generate</button>
                    </div>
                    <input type="text" id="skuInput" name="sku" value="<?php echo e(old('sku')); ?>" placeholder="Kosongkan untuk auto-generate SKU"
                           class="w-full px-3.5 py-2 text-xs font-mono uppercase rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <?php $__errorArgs = ['sku'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-[11px] text-rose-500"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-semibold text-slate-700">Barcode Utama (EAN-13 Auto)</label>
                        <button type="button" onclick="autoGenProductCode('barcode', 'barcodeInput')" class="text-[11px] font-bold text-indigo-600 hover:underline">↻ Generate EAN-13</button>
                    </div>
                    <input type="text" id="barcodeInput" name="barcode" value="<?php echo e(old('barcode')); ?>" placeholder="Otomatis EAN-13 jika kosong"
                           class="w-full px-3.5 py-2 text-xs font-mono rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <?php $__errorArgs = ['barcode'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-[11px] text-rose-500"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori Barang <span class="text-rose-500">*</span></label>
                    <select name="category_id" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                        <option value="">-- Pilih Kategori --</option>
                        <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($cat->id); ?>" <?php echo e(old('category_id') == $cat->id ? 'selected' : ''); ?>>
                                <?php echo e($cat->name); ?>

                            </option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <?php $__errorArgs = ['category_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-[11px] text-rose-500"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Merek / Brand</label>
                    <input type="text" name="brand" list="brandOptionsList" value="<?php echo e(old('brand')); ?>" placeholder="Pilih merek terdaftar atau ketik merek baru"
                           class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <datalist id="brandOptionsList">
                        <?php $__currentLoopData = $existingBrands; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $br): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($br); ?>"></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </datalist>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Foto Utama Produk (Thumbnail)</label>
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp"
                           class="w-full px-3 py-1.5 text-xs rounded-xl border border-slate-300 bg-white">
                    <span class="text-[10px] text-slate-400">Format JPG/PNG/WEBP, maksimal 2 MB.</span>
                    <?php $__errorArgs = ['image'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-[11px] text-rose-500 block"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Galeri Foto Tambahan (Opsional, maks. 5)</label>
                    <input type="file" name="gallery[]" multiple accept="image/jpeg,image/png,image/webp"
                           class="w-full px-3 py-1.5 text-xs rounded-xl border border-slate-300 bg-white">
                    <span class="text-[10px] text-slate-400">Foto tampak samping, kemasan karton, atau barcode.</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Harga Modal Pokok / COGS (Rp) <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.01" min="0" name="cost_price" value="<?php echo e(old('cost_price', 0)); ?>" required
                           class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <span class="text-[10px] text-slate-400">Harga per satuan dasar untuk valuasi aset gudang.</span>
                    <?php $__errorArgs = ['cost_price'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-[11px] text-rose-500"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Satuan Dasar Terkecil <span class="text-rose-500">*</span></label>
                    <select name="base_uom" id="base_uom_input" required
                            class="w-full px-3 py-2 text-xs font-bold text-blue-700 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                        <?php $__currentLoopData = $baseUoms; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($code); ?>" <?php echo e(strtoupper(old('base_uom', 'PCS')) === $code ? 'selected' : ''); ?>><?php echo e($label); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <span class="text-[10px] text-slate-400">Satuan terkecil standar untuk pencatatan stok (dropdown terkunci agar seragam).</span>
                    <?php $__errorArgs = ['base_uom'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-[11px] text-rose-500"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori Pajak SKU (PPN)</label>
                    <select name="tax_category" id="taxCategorySelect" onchange="document.getElementById('taxRateInput').value = this.value === 'PPN' ? 11 : 0"
                            class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white focus:ring-2 focus:ring-blue-600">
                        <?php $__currentLoopData = $taxCategories ?? \App\Support\MasterOptions::TAX_CATEGORIES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tcCode => $tcLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($tcCode); ?>" <?php echo e(old('tax_category', 'PPN') === $tcCode ? 'selected' : ''); ?>><?php echo e($tcLabel); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tarif Pajak (%)</label>
                    <input type="number" id="taxRateInput" step="0.01" min="0" max="100" name="tax_rate" value="<?php echo e(old('tax_rate', 11)); ?>"
                           class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Berat Per Satuan Dasar (Gram)</label>
                    <input type="number" step="0.01" min="0" name="weight_gram" value="<?php echo e(old('weight_gram', 0)); ?>"
                           class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Volume Per Satuan Dasar (CBM)</label>
                    <input type="number" step="0.0001" min="0" name="volume_cbm" value="<?php echo e(old('volume_cbm', 0)); ?>"
                           class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
            </div>
        </div>

        <!-- Hierarki Multi-Satuan UOM -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Satuan Bertingkat Tambahan (Multi-UOM)</h3>
                    <p class="text-xs text-slate-500">Daftarkan satuan penjualan grosir/retail seperti Dus, Karton, atau Pak beserta rasio konversinya.</p>
                </div>
                <button type="button" id="btn-add-unit" 
                        class="px-3 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold transition">
                    + Tambah Satuan
                </button>
            </div>

            <!-- Satuan Dasar Info Box -->
            <div class="p-3.5 rounded-xl bg-blue-50/70 border border-blue-200 text-xs text-blue-800 flex items-center justify-between">
                <div>
                    <span class="font-bold">Satuan Dasar Terdaftar:</span>
                    <span id="label-base-uom" class="font-mono font-bold text-blue-900 uppercase">PCS</span>
                    <span class="text-blue-600 ml-1">(Faktor Konversi: 1)</span>
                </div>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-200 text-blue-900">Terkunci Otomatis</span>
            </div>

            <div id="units-container" class="space-y-3">
                <!-- Baris Satuan Dinamis -->
                <div class="unit-row grid grid-cols-1 sm:grid-cols-12 gap-3 items-center p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="sm:col-span-4">
                        <label class="block text-[10px] font-bold text-slate-500 mb-1">NAMA SATUAN KEMASAN</label>
                        <select name="units[0][unit_name]"
                                class="w-full px-3 py-1.5 text-xs font-bold uppercase rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                            <option value="">-- Pilih Satuan Tambahan (Opsional) --</option>
                            <?php $__currentLoopData = $packageUoms; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($code); ?>"><?php echo e($label); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="sm:col-span-4">
                        <label class="block text-[10px] font-bold text-slate-500 mb-1">FAKTOR KONVERSI (KE BASE UOM)</label>
                        <div class="flex items-center gap-1.5">
                            <span class="text-xs text-slate-500 font-bold">=</span>
                            <input type="number" name="units[0][conversion_factor]" min="2" placeholder="Misal: 24"
                                   class="w-full px-3 py-1.5 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                            <span class="text-xs text-slate-500 base-uom-suffix font-semibold">PCS</span>
                        </div>
                    </div>
                    <div class="sm:col-span-3">
                        <label class="block text-[10px] font-bold text-slate-500 mb-1">BARCODE SATUAN</label>
                        <input type="text" name="units[0][barcode]" placeholder="Barcode kardus (opsional)"
                               class="w-full px-3 py-1.5 text-xs font-mono rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>
                    <div class="sm:col-span-1 text-center pt-4">
                        <button type="button" class="btn-remove-unit text-rose-500 hover:text-rose-700 text-xs font-bold" title="Hapus Satuan">
                            ✕
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="<?php echo e(route('products.index')); ?>" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-600 text-xs font-bold hover:bg-slate-100 transition">
                Batal
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-lg shadow-blue-500/20 transition">
                Simpan Produk Baru
            </button>
        </div>
    </form>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const baseUomInput = document.getElementById('base_uom_input');
    const labelBaseUom = document.getElementById('label-base-uom');
    const container = document.getElementById('units-container');
    const btnAdd = document.getElementById('btn-add-unit');
    let unitIndex = 1;

    function updateBaseUomLabels() {
        const val = (baseUomInput.value || 'PCS').toUpperCase();
        labelBaseUom.textContent = val;
        document.querySelectorAll('.base-uom-suffix').forEach(el => el.textContent = val);
    }

    const packageUomOptionsHtml = `<option value="">-- Pilih Satuan Tambahan --</option>` +
        Object.entries(<?php echo json_encode($packageUoms, 15, 512) ?>).map(([k, v]) => `<option value="${k}">${v}</option>`).join('');

    baseUomInput.addEventListener('change', updateBaseUomLabels);

    btnAdd.addEventListener('click', function () {
        const row = document.createElement('div');
        row.className = 'unit-row grid grid-cols-1 sm:grid-cols-12 gap-3 items-center p-3 rounded-xl bg-slate-50 border border-slate-200';
        row.innerHTML = `
            <div class="sm:col-span-4">
                <label class="block text-[10px] font-bold text-slate-500 mb-1">NAMA SATUAN KEMASAN</label>
                <select name="units[${unitIndex}][unit_name]"
                        class="w-full px-3 py-1.5 text-xs font-bold uppercase rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                    ${packageUomOptionsHtml}
                </select>
            </div>
            <div class="sm:col-span-4">
                <label class="block text-[10px] font-bold text-slate-500 mb-1">FAKTOR KONVERSI (KE BASE UOM)</label>
                <div class="flex items-center gap-1.5">
                    <span class="text-xs text-slate-500 font-bold">=</span>
                    <input type="number" name="units[${unitIndex}][conversion_factor]" min="2" placeholder="Misal: 6"
                           class="w-full px-3 py-1.5 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <span class="text-xs text-slate-500 base-uom-suffix font-semibold">${baseUomInput.value || 'PCS'}</span>
                </div>
            </div>
            <div class="sm:col-span-3">
                <label class="block text-[10px] font-bold text-slate-500 mb-1">BARCODE SATUAN</label>
                <input type="text" name="units[${unitIndex}][barcode]" placeholder="Barcode opsional"
                       class="w-full px-3 py-1.5 text-xs font-mono rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
            </div>
            <div class="sm:col-span-1 text-center pt-4">
                <button type="button" class="btn-remove-unit text-rose-500 hover:text-rose-700 text-xs font-bold" title="Hapus Satuan">
                    ✕
                </button>
            </div>
        `;
        container.appendChild(row);
        unitIndex++;
    });

    container.addEventListener('click', function (e) {
        if (e.target.classList.contains('btn-remove-unit')) {
            e.target.closest('.unit-row').remove();
        }
    });

    updateBaseUomLabels();
});

async function autoGenProductCode(type, targetInputId) {
    const catId = document.querySelector('select[name="category_id"]')?.value || '';
    const res = await fetch(`<?php echo e(route('api.generate-code')); ?>?type=${type}&category_id=${catId}`);
    const data = await res.json();
    if (data.code) {
        document.getElementById(targetInputId).value = data.code;
    }
}
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/products/create.blade.php ENDPATH**/ ?>