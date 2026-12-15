@extends('layouts.app')

@section('title', 'Detail Inbound GRN ' . $grn->grn_number)
@section('page_title', 'Detail Penerimaan Barang: ' . $grn->grn_number)

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-4">
            <div>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">{{ $grn->status }}</span>
                <h3 class="text-lg font-extrabold text-slate-900 font-mono mt-1">{{ $grn->grn_number }}</h3>
                <p class="text-xs text-slate-500">Supplier: <strong>{{ $grn->supplier_name }}</strong> • Gudang: <strong>{{ $grn->warehouse?->name }}</strong></p>
            </div>
            <div class="text-right text-xs text-slate-600">
                <div>Tanggal Terima: <strong>{{ $grn->received_date?->format('d M Y') }}</strong></div>
                <div>No. PO Supplier: <span class="font-mono font-bold">{{ $grn->supplier_po_number ?: '-' }}</span></div>
                <div>No. SJ Supplier: <span class="font-mono font-bold">{{ $grn->supplier_do_number ?: '-' }}</span></div>
            </div>
        </div>

        <div class="overflow-x-auto mt-4">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px] font-bold">
                    <tr>
                        <th class="py-2.5 px-4">SKU & Produk</th>
                        <th class="py-2.5 px-4">Batch / Lot</th>
                        <th class="py-2.5 px-4">Kadaluwarsa</th>
                        <th class="py-2.5 px-4 text-right">Qty Terima</th>
                        <th class="py-2.5 px-4 text-right">Qty Base UOM</th>
                        <th class="py-2.5 px-4 text-right">HPP / Base</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($grn->items as $item)
                    <tr>
                        <td class="py-3 px-4 font-semibold text-slate-800">{{ $item->product?->sku }} — {{ $item->product?->name }}</td>
                        <td class="py-3 px-4 font-mono font-bold text-blue-700">{{ $item->batch_number }}</td>
                        <td class="py-3 px-4">{{ $item->expiry_date?->format('d M Y') }}</td>
                        <td class="py-3 px-4 text-right font-bold">{{ $item->qty_received }} {{ $item->productUnit?->unit_name ?? $item->product?->base_uom }}</td>
                        <td class="py-3 px-4 text-right font-mono">{{ number_format($item->qty_base) }} {{ $item->product?->base_uom }}</td>
                        <td class="py-3 px-4 text-right font-mono">Rp {{ number_format($item->unit_cost, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4 pt-4 border-t border-slate-100 flex items-center justify-between">
            <a href="{{ route('inventory.grn.index') }}" class="text-xs font-bold text-slate-600 hover:underline">← Kembali ke Daftar GRN</a>
            <div class="text-sm font-extrabold text-slate-900">Total Nilai Masuk: Rp {{ number_format($grn->total_cost, 0, ',', '.') }}</div>
        </div>
    </div>
</div>
@endsection
