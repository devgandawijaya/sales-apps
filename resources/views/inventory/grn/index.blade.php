@extends('layouts.app')

@section('title', 'Penerimaan Barang Pembelian (Inbound GRN)')
@section('page_title', 'Penerimaan Barang Pembelian (Inbound GRN)')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h3 class="text-base font-bold text-slate-900">Penerimaan Barang dari Supplier / Principal (GRN)</h3>
            <p class="text-xs text-slate-500 mt-1">Setiap penerimaan otomatis membentuk Nomor GRN, Nomor Batch/Lot terkelola, serta posting mutasi masuk (IN) ke Buku Besar Stok.</p>
        </div>
        <a href="{{ route('inventory.grn.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition">
            + Catat Penerimaan Barang (GRN)
        </a>
    </div>

    <form method="GET" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-5">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari No. GRN, Supplier, No. PO/SJ..."
                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
        </div>
        <div class="sm:col-span-4">
            <select name="warehouse_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                <option value="">Semua Gudang Penerima</option>
                @foreach($warehouses as $w)
                    <option value="{{ $w->id }}" {{ request('warehouse_id') == $w->id ? 'selected' : '' }}>{{ $w->code }} — {{ $w->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-3 flex gap-2">
            <button type="submit" class="flex-1 py-2 px-3 rounded-xl bg-slate-900 text-white text-xs font-bold">Filter</button>
            <a href="{{ route('inventory.grn.index') }}" class="py-2 px-3 rounded-xl border border-slate-300 text-xs font-bold text-slate-600">Reset</a>
        </div>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px] font-bold">
                    <tr>
                        <th class="py-3 px-4">No. GRN</th>
                        <th class="py-3 px-4">Tanggal</th>
                        <th class="py-3 px-4">Supplier / Principal</th>
                        <th class="py-3 px-4">Ref. PO / SJ</th>
                        <th class="py-3 px-4">Gudang Tujuan</th>
                        <th class="py-3 px-4 text-center">Item</th>
                        <th class="py-3 px-4 text-right">Total Nilai (HPP)</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($grns as $g)
                    <tr class="hover:bg-slate-50">
                        <td class="py-3 px-4 font-mono font-bold text-blue-700">{{ $g->grn_number }}</td>
                        <td class="py-3 px-4">{{ $g->received_date?->format('d M Y') }}</td>
                        <td class="py-3 px-4 font-semibold text-slate-800">{{ $g->supplier_name }}</td>
                        <td class="py-3 px-4 text-slate-600">
                            PO: {{ $g->supplier_po_number ?: '-' }}
                            <span class="block text-[10px] text-slate-400">SJ: {{ $g->supplier_do_number ?: '-' }}</span>
                        </td>
                        <td class="py-3 px-4">{{ $g->warehouse?->name ?? '-' }}</td>
                        <td class="py-3 px-4 text-center font-bold">{{ $g->items_count }}</td>
                        <td class="py-3 px-4 text-right font-mono font-bold text-slate-900">Rp {{ number_format($g->total_cost, 0, ',', '.') }}</td>
                        <td class="py-3 px-4 text-right">
                            <a href="{{ route('inventory.grn.show', $g->id) }}" class="text-blue-600 hover:underline font-bold">Detail</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-8 text-center text-slate-400">Belum ada dokumen Penerimaan Barang (GRN).</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($grns->hasPages())
            <div class="p-4 border-t border-slate-100">{{ $grns->links() }}</div>
        @endif
    </div>
</div>
@endsection
