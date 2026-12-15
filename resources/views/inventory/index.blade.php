@extends('layouts.app')

@section('title', 'Gudang & Manajemen Stok FEFO')
@section('page_title', 'Persediaan Multi-Gudang & Alokasi FEFO')

@section('content')
<div class="space-y-6">

    <!-- Header Action -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h3 class="text-base font-bold text-slate-900">Manajemen Gudang, Pemetaan Produk & Kartu Stok FEFO</h3>
            <p class="text-xs text-slate-500">Produk bersifat master global; pemetaan lokasi rak, batas min/maks, dan saldo per batch dikelola di masing-masing gudang.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('warehouses.index') }}" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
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
        <form method="GET" action="{{ route('inventory.index') }}" data-auto-filter class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            <div class="sm:col-span-6">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Ketik otomatis cari nama barang, SKU, atau nomor batch lot..."
                       class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
            </div>

            <div class="sm:col-span-5 relative" data-warehouse-autocomplete data-endpoint="{{ route('api.warehouses.search') }}" data-auto-submit="true">
                <input type="hidden" name="warehouse_id" value="{{ request('warehouse_id') }}" data-warehouse-autocomplete-value>
                <div class="relative">
                    <input type="text"
                           data-warehouse-autocomplete-input
                           value="{{ $selectedWarehouse ? $selectedWarehouse->code . ' - ' . $selectedWarehouse->name : '' }}"
                           placeholder="Cari gudang berdasarkan kode atau nama (Autocomplete)..."
                           autocomplete="off"
                           class="w-full px-3.5 py-2 pr-8 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600 bg-white">
                    <button type="button" data-warehouse-autocomplete-clear class="{{ $selectedWarehouse ? '' : 'hidden' }} absolute right-2.5 top-2 text-slate-400 hover:text-slate-700 text-xs font-bold">✕</button>
                </div>
                <div data-warehouse-autocomplete-list class="hidden absolute z-30 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl max-h-56 overflow-y-auto"></div>
            </div>

            <div class="sm:col-span-1">
                @if(request()->anyFilled(['search', 'warehouse_id']))
                    <a href="{{ route('inventory.index') }}" class="block w-full py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold text-center transition">
                        Reset
                    </a>
                @else
                    <button type="submit" class="w-full py-2 px-3 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition">
                        Filter
                    </button>
                @endif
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
                    @forelse($stocks as $s)
                    @php
                        $isExpired = strtotime($s->expiry_date) < time();
                        $isLowStock = ($s->min_stock ?? 0) > 0 && $s->qty_on_hand <= $s->min_stock;
                    @endphp
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="py-4 px-5">
                            <span class="font-bold text-slate-800 block">{{ $s->warehouse_name }}</span>
                            <span class="text-[10px] text-slate-400 uppercase font-mono">
                                {{ $s->warehouse_code }} • {{ $s->warehouse_type }}
                                @if($s->rack_location) • Rak: {{ $s->rack_location }} @endif
                            </span>
                        </td>
                        <td class="py-4 px-5">
                            <span class="font-semibold text-slate-900 block">{{ $s->product_name }}</span>
                            <span class="font-mono text-[11px] text-slate-400">{{ $s->product_sku }}</span>
                            @if($s->min_stock || $s->max_stock)
                                <span class="block text-[10px] {{ $isLowStock ? 'text-rose-600 font-bold' : 'text-slate-400' }}">
                                    Min: {{ $s->min_stock ?? 0 }} / Maks: {{ $s->max_stock ?? '-' }}
                                    @if($isLowStock) (Stok Menipis!) @endif
                                </span>
                            @endif
                        </td>
                        <td class="py-4 px-5 font-mono text-slate-700">{{ $s->batch_number }}</td>
                        <td class="py-4 px-5 text-center whitespace-nowrap {{ $isExpired ? 'text-rose-600 font-bold' : 'text-slate-700' }}">
                            {{ $s->expiry_date }}
                        </td>
                        <td class="py-4 px-5 text-center">
                            @if($isExpired)
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-300">
                                ⚠️ Kedaluwarsa
                            </span>
                            @else
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                ✓ Siap Alokasi
                            </span>
                            @endif
                        </td>
                        <td class="py-4 px-5 text-right font-bold text-slate-900">{{ number_format($s->qty_on_hand, 0, ',', '.') }} {{ $s->base_uom }}</td>
                        <td class="py-4 px-5 text-right text-amber-600 font-medium">{{ number_format($s->qty_reserved, 0, ',', '.') }}</td>
                        <td class="py-4 px-5 text-right font-extrabold text-indigo-600">
                            {{ number_format($s->qty_on_hand - $s->qty_reserved, 0, ',', '.') }} {{ $s->base_uom }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-8 text-center text-slate-500">Tidak ada stok yang sesuai kriteria pencarian.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($stocks->hasPages())
        <div class="p-4 border-t border-slate-100">
            {{ $stocks->links() }}
        </div>
        @endif
    </div>

    <!-- Stock Transfers Antar Cabang -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Transfer Antar-Cabang & Status In-Transit Terbaru</h3>
                <p class="text-xs text-slate-500">Pelacakan logistik armada kirim dari gudang asal menuju gudang tujuan</p>
            </div>
            <a href="{{ route('transfers.index') }}" class="text-xs font-bold text-blue-600 hover:underline">Lihat Semua Transfer &rarr;</a>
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
                    @forelse($transfers as $t)
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="py-3.5 px-6 font-bold text-blue-600 font-mono">
                            <a href="{{ route('transfers.show', $t->id) }}" class="hover:underline">{{ $t->transfer_number }}</a>
                        </td>
                        <td class="py-3.5 px-6 text-slate-700">{{ $t->from_warehouse_name }}</td>
                        <td class="py-3.5 px-6 text-slate-700">{{ $t->to_warehouse_name }}</td>
                        <td class="py-3.5 px-6 text-slate-600">{{ $t->driver_name ?? '-' }} {{ $t->vehicle_number ? '(' . $t->vehicle_number . ')' : '' }}</td>
                        <td class="py-3.5 px-6 text-center">
                            <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                {{ $t->status }}
                            </span>
                        </td>
                        <td class="py-3.5 px-6 text-slate-500">{{ $t->sent_date ?? '-' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-6 text-center text-slate-500">Belum ada mutasi transfer antar-cabang.</td>
                    </tr>
                    @endforelse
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

        <form action="{{ route('inventory.assign-product') }}" method="POST" class="space-y-3.5 text-xs">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Gudang Tujuan *</label>
                    <select name="warehouse_id" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        @foreach($warehouses as $wh)
                            <option value="{{ $wh->id }}" {{ request('warehouse_id') == $wh->id ? 'selected' : '' }}>{{ $wh->code }} - {{ $wh->name }} ({{ $wh->type }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Produk Master *</label>
                    <select name="product_id" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        <option value="">-- Pilih Produk --</option>
                        @foreach($products as $prod)
                            <option value="{{ $prod->id }}">{{ $prod->sku }} - {{ $prod->name }} ({{ $prod->base_uom }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Stok Minimum (Reorder Point) *</label>
                    <input type="number" name="min_stock" value="10" min="0" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Stok Maksimum (Kapasitas) *</label>
                    <input type="number" name="max_stock" value="500" min="0" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Lokasi Rak / Bin (Opsional)</label>
                    <input type="text" name="rack_location" placeholder="Contoh: RACK-A01-L2" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono uppercase">
                </div>

                <div class="sm:col-span-2 pt-2 border-t border-slate-100">
                    <span class="text-[11px] font-bold text-blue-700 uppercase">Tambah Saldo Awal Batch (Opsional)</span>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Qty Awal (Satuan Dasar)</label>
                    <input type="number" name="initial_qty" min="0" placeholder="Kosongkan jika 0" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">No. Batch / Lot</label>
                    <input type="text" name="batch_number" placeholder="LOT-{{ date('Ym') }}-01" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono uppercase">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Tanggal Kedaluwarsa Batch</label>
                    <input type="date" name="expiry_date" value="{{ date('Y-m-d', strtotime('+12 months')) }}" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalAssignProduct').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 font-bold text-slate-700">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold shadow-md">Simpan Mapping</button>
            </div>
        </form>
    </div>
</div>
@endsection
