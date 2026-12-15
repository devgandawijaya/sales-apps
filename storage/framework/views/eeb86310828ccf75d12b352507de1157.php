

<?php $__env->startSection('title', 'Tambah Pelanggan Baru'); ?>
<?php $__env->startSection('page_title', 'Registrasi Pelanggan Baru (GT & MT)'); ?>

<?php $__env->startSection('content'); ?>
<div class="max-w-4xl mx-auto space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <h3 class="text-base font-bold text-slate-900">Form Pendaftaran Toko / Ritel</h3>
            <p class="text-xs text-slate-500">Pemberian kode unik otomatis, penetapan plafon kredit, dan parameter Modern Trade.</p>
        </div>
        <a href="<?php echo e(route('customers.index')); ?>" class="text-xs font-semibold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 px-3 py-1.5 rounded-xl transition">
            &larr; Kembali ke Daftar
        </a>
    </div>

    <?php if($errors->any()): ?>
        <div class="p-4 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 text-xs space-y-1">
            <b class="font-bold">Gagal menyimpan data:</b>
            <ul class="list-disc list-inside">
                <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $err): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li><?php echo e($err); ?></li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="<?php echo e(route('customers.store')); ?>" method="POST" class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200/80 shadow-sm space-y-6">
        <?php echo csrf_field(); ?>

        <!-- Bagian 1: Identitas & Saluran Bisnis -->
        <div>
            <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-3">1. Identitas & Saluran Bisnis</h4>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Toko / Perusahaan <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="<?php echo e(old('name')); ?>" required placeholder="Contoh: Toko Sembako Makmur / PT Indomarco"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Pemilik / PIC Toko</label>
                    <input type="text" name="owner_name" value="<?php echo e(old('owner_name')); ?>" placeholder="Contoh: H. Ahmad Subarjo"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Saluran Bisnis (Channel) <span class="text-rose-500">*</span></label>
                    <select name="channel" id="channelSelect" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white" onchange="toggleMtaSection()">
                        <option value="GT" <?php echo e(old('channel') === 'GT' ? 'selected' : ''); ?>>General Trade (GT) - Warung / Toko Kelontong / Grosir</option>
                        <option value="MT" <?php echo e(old('channel') === 'MT' ? 'selected' : ''); ?>>Modern Trade (MT) - Supermarket / Minimarket / DC</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Sub-Saluran (Sub-Channel) <span class="text-rose-500">*</span></label>
                    <select name="sub_channel" id="subChannelSelect" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                        <?php $__currentLoopData = \App\Support\MasterOptions::SUB_CHANNELS[old('channel', 'GT')]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($code); ?>" <?php echo e(strtoupper(old('sub_channel', 'WARUNG')) === $code ? 'selected' : ''); ?>><?php echo e($label); ?> (<?php echo e($code); ?>)</option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Cabang Penanggung Jawab (Branch) <span class="text-rose-500">*</span></label>
                    <select name="branch_id" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                        <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($b->id); ?>" <?php echo e(old('branch_id') == $b->id ? 'selected' : ''); ?>><?php echo e($b->name); ?> (<?php echo e($b->code); ?>)</option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Daftar Harga Khusus (Price List)</label>
                    <select name="price_list_id" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                        <option value="">-- Gunakan Harga Standar Saluran --</option>
                        <?php $__currentLoopData = $priceLists; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pl): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($pl->id); ?>" <?php echo e(old('price_list_id') == $pl->id ? 'selected' : ''); ?>><?php echo e($pl->name); ?> (<?php echo e($pl->code); ?>)</option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
            </div>
        </div>

        <!-- Bagian 2: Alamat & Kontak -->
        <div class="pt-4 border-t border-slate-100">
            <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-3">2. Alamat & Kontak</h4>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Lengkap Toko / Gudang <span class="text-rose-500">*</span></label>
                    <textarea name="address" rows="2" required placeholder="Jl. Pasar Baru No. 12, RT 02/05..."
                              class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600"><?php echo e(old('address')); ?></textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kota / Kabupaten <span class="text-rose-500">*</span></label>
                    <select name="city" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                        <option value="">-- Pilih Kota / Kabupaten --</option>
                        <?php $__currentLoopData = \App\Support\MasterOptions::allCities(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cityVal => $cityLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($cityVal); ?>" <?php echo e(old('city') === $cityVal ? 'selected' : ''); ?>><?php echo e($cityLabel); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Telepon / WhatsApp</label>
                    <input type="tel" name="phone" value="<?php echo e(old('phone')); ?>" placeholder="Contoh: 081234567890"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Email</label>
                    <input type="email" name="email" value="<?php echo e(old('email')); ?>" placeholder="toko@domain.com"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">NPWP Perusahaan / Toko</label>
                    <input type="text" name="tax_id_npwp" value="<?php echo e(old('tax_id_npwp')); ?>" placeholder="01.234.567.8-901.000"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">NIK Pemilik (16 Digit, Opsional)</label>
                    <input type="text" name="nik" value="<?php echo e(old('nik')); ?>" maxlength="16" pattern="[0-9]{16}" placeholder="16 digit NIK KTP"
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
            </div>
        </div>

        <!-- Bagian 3: Kebijakan Kredit & Pembayaran -->
        <div class="pt-4 border-t border-slate-100">
            <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-3">3. Batas Plafon Kredit & Ketentuan Pembayaran</h4>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Plafon Kredit (Credit Limit Rp) <span class="text-rose-500">*</span></label>
                    <input type="number" step="any" min="0" name="credit_limit" value="<?php echo e(old('credit_limit', 10000000)); ?>" required
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <span class="text-[10px] text-slate-400 mt-0.5 block">Isi 0 jika transaksi hanya boleh Tunai / COD</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tenor Pembayaran (TOP) <span class="text-rose-500">*</span></label>
                    <select name="term_of_payment" id="topSelect" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                        <?php $__currentLoopData = \App\Support\MasterOptions::PAYMENT_TERMS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $days => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($days); ?>" <?php echo e((int) old('term_of_payment', 14) === $days ? 'selected' : ''); ?>><?php echo e($label); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <span class="text-[10px] text-slate-400 mt-0.5 block">GT: 7–14 hari; MT: 30–60 hari</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Metode Pembayaran Default <span class="text-rose-500">*</span></label>
                    <select name="payment_type" id="paymentTypeSelect" required onchange="syncPaymentTerm()" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                        <option value="CREDIT" <?php echo e(old('payment_type', 'CREDIT') === 'CREDIT' ? 'selected' : ''); ?>>Kredit / Tempo</option>
                        <option value="CASH" <?php echo e(old('payment_type') === 'CASH' ? 'selected' : ''); ?>>Tunai (Cash)</option>
                        <option value="COD" <?php echo e(old('payment_type') === 'COD' ? 'selected' : ''); ?>>Bayar di Tempat (COD)</option>
                        <option value="GIRO" <?php echo e(old('payment_type') === 'GIRO' ? 'selected' : ''); ?>>Giro / Cek Mundur</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Bagian 4: Parameter Kontrak Modern Trade (MTA) -->
        <div id="mtaSection" class="pt-4 border-t border-slate-100 hidden">
            <h4 class="text-xs font-bold text-blue-700 uppercase tracking-wider mb-3">4. Kontrak Dagang Modern Trade Agreement (MTA)</h4>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 p-4 rounded-xl bg-blue-50/50 border border-blue-100">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Biaya Pendaftaran SKU (Listing Fee Rp)</label>
                    <input type="number" step="any" min="0" name="listing_fee" value="<?php echo e(old('listing_fee', 0)); ?>"
                           class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Sewa Rak Display (Slotting Fee Rp)</label>
                    <input type="number" step="any" min="0" name="slotting_fee" value="<?php echo e(old('slotting_fee', 0)); ?>"
                           class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Rabat Target Tahunan (Rebate %)</label>
                    <input type="number" step="0.1" min="0" max="100" name="target_rebate_percent" value="<?php echo e(old('target_rebate_percent', 0)); ?>"
                           class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                </div>
            </div>
        </div>

        <div class="pt-4 flex items-center justify-end space-x-3">
            <a href="<?php echo e(route('customers.index')); ?>" class="px-5 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                Batal
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-lg shadow-blue-500/20 transition">
                Simpan Pelanggan Baru &rarr;
            </button>
        </div>
    </form>

</div>

<script>
    const subChannelOptions = <?php echo json_encode(\App\Support\MasterOptions::SUB_CHANNELS, 15, 512) ?>;

    function toggleMtaSection() {
        const channel = document.getElementById('channelSelect').value;
        const mta = document.getElementById('mtaSection');
        if (channel === 'MT') {
            mta.classList.remove('hidden');
        } else {
            mta.classList.add('hidden');
        }

        const subSelect = document.getElementById('subChannelSelect');
        if (subSelect && subChannelOptions[channel]) {
            const currentVal = subSelect.value;
            subSelect.innerHTML = '';
            Object.entries(subChannelOptions[channel]).forEach(([code, label]) => {
                const opt = document.createElement('option');
                opt.value = code;
                opt.textContent = `${label} (${code})`;
                if (code === currentVal) opt.selected = true;
                subSelect.appendChild(opt);
            });
        }
    }

    function syncPaymentTerm() {
        const payType = document.getElementById('paymentTypeSelect')?.value;
        const topSel = document.getElementById('topSelect');
        if (topSel && (payType === 'CASH' || payType === 'COD')) {
            topSel.value = '0';
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        toggleMtaSection();
        syncPaymentTerm();
    });
</script>
<?php $__env->stopSection(); ?>


<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/customers/create.blade.php ENDPATH**/ ?>