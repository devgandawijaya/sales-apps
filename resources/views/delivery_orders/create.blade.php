@extends('layouts.app')

@section('title', 'Terbitkan Surat Jalan Baru')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <div class="flex items-center justify-between">
        <a href="{{ route('delivery-orders.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 px-3 py-1.5 rounded-xl transition">
            &larr; Kembali ke Daftar Surat Jalan
        </a>
    </div>

    <!-- Alert Error -->
    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold">
            {{ session('error') }}
        </div>
    @endif

    <div class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200 shadow-sm space-y-6">
        <div>
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Pemenuhan Logistik Gudang</span>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight mt-1">Formulir Penerbitan Surat Jalan (DO)</h1>
            <p class="text-xs text-slate-500">Pilih Sales Order yang telah disetujui, alokasikan armada pengiriman, dan terbitkan dokumen resmi.</p>
        </div>

        <form action="{{ route('delivery-orders.store') }}" method="POST" class="space-y-6">
            @csrf

            <!-- Section 1: Select Sales Order -->
            <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-4">
                <h3 class="text-xs font-bold uppercase text-slate-600 tracking-wider">1. Pilih Pesanan Penjualan (Sales Order)</h3>
                
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Sales Order Disetujui *</label>
                    <select name="sales_order_id" required class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-600 focus:outline-none bg-white" onchange="window.location.href='{{ route('delivery-orders.create') }}?sales_order_id=' + this.value">
                        <option value="">-- Pilih Sales Order --</option>
                        @foreach($approvedOrders as $so)
                            <option value="{{ $so->id }}" {{ (old('sales_order_id', $selectedOrder?->id) == $so->id) ? 'selected' : '' }}>
                                {{ $so->so_number }} - {{ $so->customer?->name }} (Rp {{ number_format($so->grand_total, 0, ',', '.') }}) [{{ $so->channel }}]
                            </option>
                        @endforeach
                    </select>
                </div>

                @if($selectedOrder)
                    <div class="mt-3 p-3 bg-white rounded-lg border border-slate-200 text-xs space-y-1">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Pelanggan:</span>
                            <span class="font-bold text-slate-900">{{ $selectedOrder->customer?->name }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Alamat Kirim:</span>
                            <span class="text-slate-700">{{ $selectedOrder->customer?->address }}, {{ $selectedOrder->customer?->city }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Gudang Asal:</span>
                            <span class="font-semibold text-slate-800">{{ $selectedOrder->warehouse?->name }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Total Nilai Pesanan:</span>
                            <span class="font-extrabold text-blue-600">Rp {{ number_format($selectedOrder->grand_total, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <!-- Rincian Qty Kirim Parsial per Item -->
                    <div class="mt-3 p-3 bg-white rounded-lg border border-slate-200 space-y-2">
                        <div class="text-[11px] font-bold text-slate-700 uppercase">Pengaturan Qty Kirim (Mendukung Pengiriman Parsial dalam Base UOM)</div>
                        <table class="w-full text-left text-xs">
                            <thead class="text-[10px] text-slate-500 uppercase border-b border-slate-100">
                                <tr>
                                    <th class="py-1.5">Produk</th>
                                    <th class="py-1.5 text-center">Sisa Belum Dikirim</th>
                                    <th class="py-1.5 text-right">Qty Kirim Sekarang</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($selectedOrder->items as $soItem)
                                    @php $rem = max(0, (int) $soItem->qty_in_base_uom - (int) $soItem->qty_delivered_base_uom); @endphp
                                    @if($rem > 0)
                                    <tr>
                                        <td class="py-2 font-semibold text-slate-800">{{ $soItem->product?->sku }} — {{ $soItem->product?->name }}</td>
                                        <td class="py-2 text-center font-mono">{{ $rem }} {{ $soItem->product?->base_uom }}</td>
                                        <td class="py-2 text-right">
                                            <input type="number" name="item_quantities[{{ $soItem->id }}]" value="{{ old('item_quantities.' . $soItem->id, $rem) }}" min="0" max="{{ $rem }}"
                                                   class="w-28 px-2 py-1 text-xs font-mono font-bold text-right border border-slate-300 rounded-lg">
                                        </td>
                                    </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- Section 2: Logistics & Dispatch Details -->
            <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-4">
                <h3 class="text-xs font-bold uppercase text-slate-600 tracking-wider">2. Rincian Pengiriman & Armada</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Supir / Kurir *</label>
                        <input type="text" name="driver_name" list="recent-do-drivers" value="{{ old('driver_name') }}" required placeholder="Pilih atau ketik nama supir..."
                               class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-600 focus:outline-none bg-white">
                        <datalist id="recent-do-drivers">
                            @foreach($recentDrivers ?? [] as $drv)
                                <option value="{{ $drv }}"></option>
                            @endforeach
                        </datalist>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Plat Kendaraan *</label>
                        <input type="text" name="vehicle_plate_number" list="recent-do-plates" value="{{ old('vehicle_plate_number') }}" required placeholder="Contoh: B 9482 SXZ"
                               class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-600 focus:outline-none bg-white font-mono uppercase">
                        <datalist id="recent-do-plates">
                            @foreach($recentPlates ?? [] as $plate)
                                <option value="{{ $plate }}"></option>
                            @endforeach
                        </datalist>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Metode Pengiriman *</label>
                        @php
                            $defaultDeliveryType = old('delivery_type', ($selectedOrder?->channel === 'MT') ? 'CENTRAL_DC' : 'DIRECT_STORE');
                        @endphp
                        <select name="delivery_type" required class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-600 focus:outline-none bg-white">
                            <option value="DIRECT_STORE" {{ $defaultDeliveryType === 'DIRECT_STORE' ? 'selected' : '' }}>Kirim Langsung ke Toko (Direct Store Delivery)</option>
                            <option value="CENTRAL_DC" {{ $defaultDeliveryType === 'CENTRAL_DC' ? 'selected' : '' }}>Kirim ke Distribution Center (Central DC)</option>
                            <option value="CANVASS_DIRECT" {{ $defaultDeliveryType === 'CANVASS_DIRECT' ? 'selected' : '' }}>Serah Terima Kanvas Mobil</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Tambahan</label>
                        <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Instruksi khusus bongkar muat..."
                               class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-600 focus:outline-none bg-white">
                    </div>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-100">
                <a href="{{ route('delivery-orders.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-500/20 transition flex items-center space-x-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>Terbitkan Surat Jalan (DO)</span>
                </button>
            </div>
        </form>
    </div>

</div>
@endsection

