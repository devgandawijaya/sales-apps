@extends('layouts.app')

@section('title', 'Ubah Produk - ' . $product->name)
@section('page_title', 'Ubah Data Produk & Multi-UOM')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <div class="flex items-center space-x-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('products.index') }}" class="hover:underline">Katalog Produk</a>
                <span>&rsaquo;</span>
                <span class="text-slate-800 font-bold">Ubah Produk</span>
            </div>
            <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">Perbarui Produk: {{ $product->name }}</h1>
            <p class="text-xs text-slate-500">Perbarui spesifikasi produk, harga modal standar, status keaktifan, dan satuan bertingkat.</p>
        </div>
        <a href="{{ route('products.show', $product->id) }}" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
            Lihat Detail &rarr;
        </a>
    </div>

    <form action="{{ route('products.update', $product->id) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- Informasi Utama Produk -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3">Informasi Utama Produk</h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Produk <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $product->name) }}" required
                           class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    @error('name') <span class="text-[11px] text-rose-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kode SKU Produk <span class="text-rose-500">*</span></label>
                    <input type="text" name="sku" value="{{ old('sku', $product->sku) }}" required
                           class="w-full px-3.5 py-2 text-xs font-mono uppercase rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    @error('sku') <span class="text-[11px] text-rose-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Barcode Utama (EAN/UPC)</label>
                    <input type="text" name="barcode" value="{{ old('barcode', $product->barcode) }}"
                           class="w-full px-3.5 py-2 text-xs font-mono rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    @error('barcode') <span class="text-[11px] text-rose-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori Barang <span class="text-rose-500">*</span></label>
                    <select name="category_id" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Merek / Brand</label>
                    <input type="text" name="brand" list="brandOptionsListEdit" value="{{ old('brand', $product->brand) }}"
                           class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <datalist id="brandOptionsListEdit">
                        @foreach($existingBrands as $br)
                            <option value="{{ $br }}"></option>
                        @endforeach
                    </datalist>
                </div>

                <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Ganti Foto Utama Produk (Thumbnail)</label>
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp"
                               class="w-full px-3 py-1.5 text-xs rounded-xl border border-slate-300 bg-white">
                        <span class="text-[10px] text-slate-400">JPG/PNG/WEBP maks. 2 MB. Kosongkan jika tidak ingin mengganti.</span>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tambah Foto Galeri (Maks. 5)</label>
                        <input type="file" name="gallery[]" multiple accept="image/jpeg,image/png,image/webp"
                               class="w-full px-3 py-1.5 text-xs rounded-xl border border-slate-300 bg-white">
                    </div>
                    @if($product->images->isNotEmpty())
                        <div class="md:col-span-2 flex flex-wrap gap-3 pt-1">
                            @foreach($product->images as $img)
                                <div class="relative w-20 h-20 rounded-xl overflow-hidden border {{ $img->is_primary ? 'border-blue-500 ring-2 ring-blue-200' : 'border-slate-200' }}">
                                    <img src="{{ str_starts_with($img->image_path, 'http') || str_starts_with($img->image_path, '/') ? $img->image_path : '/storage/' . ltrim($img->image_path, '/') }}" alt="Foto Produk" class="w-full h-full object-cover">
                                    @if($img->is_primary)
                                        <span class="absolute bottom-0 inset-x-0 bg-blue-600/85 text-white text-[9px] font-bold text-center py-0.5">UTAMA</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Harga Modal Pokok / COGS (Rp) <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.01" min="0" name="cost_price" value="{{ old('cost_price', $product->cost_price) }}" required
                           class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Satuan Dasar Terkecil <span class="text-rose-500">*</span></label>
                    @if($hasStockOrTransactions)
                        <input type="hidden" name="base_uom" id="base_uom_input" value="{{ strtoupper($product->base_uom) }}">
                        <div class="w-full px-3.5 py-2 text-xs font-bold text-blue-800 bg-blue-50 rounded-xl border border-blue-200 flex items-center justify-between">
                            <span>{{ strtoupper($product->base_uom) }}</span>
                            <span class="text-[10px] font-semibold text-blue-600">Terkunci (Sudah Ada Stok/Transaksi)</span>
                        </div>
                    @else
                        <select name="base_uom" id="base_uom_input" required
                                class="w-full px-3 py-2 text-xs font-bold text-blue-700 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                            @foreach($baseUoms as $code => $label)
                                <option value="{{ $code }}" {{ strtoupper(old('base_uom', $product->base_uom)) === strtoupper($code) ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status Keaktifan Produk <span class="text-rose-500">*</span></label>
                    <select name="is_active" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                        <option value="1" {{ old('is_active', $product->is_active) ? 'selected' : '' }}>Aktif (Dapat Dipesan)</option>
                        <option value="0" {{ !old('is_active', $product->is_active) ? 'selected' : '' }}>Nonaktif (Ditutup)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Berat Per Satuan Dasar (Gram)</label>
                    <input type="number" step="0.01" name="weight_gram" value="{{ old('weight_gram', $product->weight_gram) }}"
                           class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Volume Per Satuan Dasar (CBM)</label>
                    <input type="number" step="0.0001" name="volume_cbm" value="{{ old('volume_cbm', $product->volume_cbm) }}"
                           class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
            </div>
        </div>

        <!-- Hierarki Multi-Satuan UOM -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Satuan Bertingkat Tambahan (Multi-UOM)</h3>
                    <p class="text-xs text-slate-500">Konfigurasi satuan Dus, Karton, atau Pak beserta faktor pengali ke satuan dasar.</p>
                </div>
                <button type="button" id="btn-add-unit" 
                        class="px-3 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold transition">
                    + Tambah Satuan
                </button>
            </div>

            <div class="p-3.5 rounded-xl bg-blue-50/70 border border-blue-200 text-xs text-blue-800 flex items-center justify-between">
                <div>
                    <span class="font-bold">Satuan Dasar Terdaftar:</span>
                    <span id="label-base-uom" class="font-mono font-bold text-blue-900 uppercase">{{ $product->base_uom }}</span>
                    <span class="text-blue-600 ml-1">(Faktor Konversi: 1)</span>
                </div>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-200 text-blue-900">Satuan Pokok</span>
            </div>

            <div id="units-container" class="space-y-3">
                @php
                    $secondaryUnits = $product->units->where('is_base_unit', false)->values();
                @endphp
                @forelse($secondaryUnits as $idx => $u)
                @php $rowUnitOptions = \App\Support\MasterOptions::withExisting($packageUoms, strtoupper($u->unit_name)); @endphp
                <div class="unit-row grid grid-cols-1 sm:grid-cols-12 gap-3 items-center p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="sm:col-span-4">
                        <label class="block text-[10px] font-bold text-slate-500 mb-1">NAMA SATUAN KEMASAN</label>
                        <select name="units[{{ $idx }}][unit_name]" required
                                class="w-full px-3 py-1.5 text-xs font-bold uppercase rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                            @foreach($rowUnitOptions as $code => $label)
                                <option value="{{ $code }}" {{ strtoupper($u->unit_name) === strtoupper($code) ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-4">
                        <label class="block text-[10px] font-bold text-slate-500 mb-1">FAKTOR KONVERSI</label>
                        <div class="flex items-center gap-1.5">
                            <span class="text-xs text-slate-500 font-bold">=</span>
                            <input type="number" name="units[{{ $idx }}][conversion_factor]" value="{{ $u->conversion_factor }}" min="2" required
                                   class="w-full px-3 py-1.5 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                            <span class="text-xs text-slate-500 base-uom-suffix font-semibold">{{ $product->base_uom }}</span>
                        </div>
                    </div>
                    <div class="sm:col-span-3">
                        <label class="block text-[10px] font-bold text-slate-500 mb-1">BARCODE SATUAN</label>
                        <input type="text" name="units[{{ $idx }}][barcode]" value="{{ $u->barcode }}"
                               class="w-full px-3 py-1.5 text-xs font-mono rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>
                    <div class="sm:col-span-1 text-center pt-4">
                        <button type="button" class="btn-remove-unit text-rose-500 hover:text-rose-700 text-xs font-bold" title="Hapus Satuan">
                            ✕
                        </button>
                    </div>
                </div>
                @empty
                <!-- Baris default kosong -->
                <div class="unit-row grid grid-cols-1 sm:grid-cols-12 gap-3 items-center p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="sm:col-span-4">
                        <label class="block text-[10px] font-bold text-slate-500 mb-1">NAMA SATUAN KEMASAN</label>
                        <select name="units[0][unit_name]"
                                class="w-full px-3 py-1.5 text-xs font-bold uppercase rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                            <option value="">-- Pilih Satuan Tambahan --</option>
                            @foreach($packageUoms as $code => $label)
                                <option value="{{ $code }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-4">
                        <label class="block text-[10px] font-bold text-slate-500 mb-1">FAKTOR KONVERSI</label>
                        <div class="flex items-center gap-1.5">
                            <span class="text-xs text-slate-500 font-bold">=</span>
                            <input type="number" name="units[0][conversion_factor]" min="2" placeholder="Misal: 24"
                                   class="w-full px-3 py-1.5 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                            <span class="text-xs text-slate-500 base-uom-suffix font-semibold">{{ $product->base_uom }}</span>
                        </div>
                    </div>
                    <div class="sm:col-span-3">
                        <label class="block text-[10px] font-bold text-slate-500 mb-1">BARCODE SATUAN</label>
                        <input type="text" name="units[0][barcode]" placeholder="Barcode opsional"
                               class="w-full px-3 py-1.5 text-xs font-mono rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>
                    <div class="sm:col-span-1 text-center pt-4">
                        <button type="button" class="btn-remove-unit text-rose-500 hover:text-rose-700 text-xs font-bold" title="Hapus Satuan">
                            ✕
                        </button>
                    </div>
                </div>
                @endforelse
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('products.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-600 text-xs font-bold hover:bg-slate-100 transition">
                Batal
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-lg shadow-blue-500/20 transition">
                Simpan Perubahan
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
    let unitIndex = {{ max(1, count($product->units)) }};

    function updateBaseUomLabels() {
        const val = (baseUomInput.value || 'PCS').toUpperCase();
        labelBaseUom.textContent = val;
        document.querySelectorAll('.base-uom-suffix').forEach(el => el.textContent = val);
    }

    const packageUomOptionsHtml = `<option value="">-- Pilih Satuan Tambahan --</option>` +
        Object.entries(@json($packageUoms)).map(([k, v]) => `<option value="${k}">${v}</option>`).join('');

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
                <label class="block text-[10px] font-bold text-slate-500 mb-1">FAKTOR KONVERSI</label>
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
</script>
@endsection
