@extends('layouts.app')

@section('title', 'Master Data Gudang')
@section('page_title', 'Manajemen Master Gudang Multi-Cabang')

@section('content')
<div class="space-y-6">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h3 class="text-base font-bold text-slate-900">Master Data Gudang & Lokasi Penyimpanan</h3>
            <p class="text-xs text-slate-500">Kelola gudang pusat, gudang cabang, armada kanvas, gudang karantina bad stock, dan PIC gudang.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('inventory.index') }}" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                &larr; Kartu Stok Gudang
            </a>
            <button type="button" onclick="document.getElementById('modalAddWarehouse').classList.remove('hidden')"
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-500/20 transition">
                + Tambah Gudang Baru
            </button>
        </div>
    </div>

    <!-- Auto-Filter Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
        <form method="GET" action="{{ route('warehouses.index') }}" data-auto-filter class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            <div class="sm:col-span-4">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Ketik otomatis cari kode, nama gudang, atau PIC..."
                       class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-600 focus:outline-none">
            </div>
            <div class="sm:col-span-3">
                <select name="branch_id" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white">
                    <option value="">Semua Cabang</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ request('branch_id') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <select name="type" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white">
                    <option value="">Semua Tipe</option>
                    @foreach($warehouseTypes as $tCode => $tLabel)
                        <option value="{{ $tCode }}" {{ request('type') === $tCode ? 'selected' : '' }}>{{ $tCode }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <select name="status" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white">
                    <option value="">Semua Status</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>
            <div class="sm:col-span-1">
                @if(request()->anyFilled(['search', 'branch_id', 'type', 'status']))
                    <a href="{{ route('warehouses.index') }}" class="block w-full py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold text-center">Reset</a>
                @else
                    <button type="submit" class="w-full py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">Filter</button>
                @endif
            </div>
        </form>
    </div>

    <!-- Table Warehouses -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px] font-bold">
                    <tr>
                        <th class="py-3.5 px-5">Kode & Nama Gudang</th>
                        <th class="py-3.5 px-5">Cabang & Tipe</th>
                        <th class="py-3.5 px-5">PIC & Alamat</th>
                        <th class="py-3.5 px-5 text-center">SKU / Batch</th>
                        <th class="py-3.5 px-5 text-right">Total Unit Fisik</th>
                        <th class="py-3.5 px-5 text-center">Status</th>
                        <th class="py-3.5 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($warehouses as $wh)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 px-5">
                                <span class="font-mono font-bold text-blue-700 block">{{ $wh->code }}</span>
                                <span class="font-bold text-slate-900">{{ $wh->name }}</span>
                            </td>
                            <td class="py-3.5 px-5">
                                <span class="font-semibold text-slate-800 block">{{ $wh->branch?->name ?? '-' }}</span>
                                <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold mt-0.5 {{ $wh->type === 'BAD_STOCK' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-700' }}">{{ $wh->type }}</span>
                            </td>
                            <td class="py-3.5 px-5">
                                <span class="font-semibold text-slate-800 block">{{ $wh->pic_name ?? '-' }} {{ $wh->pic_phone ? '(' . $wh->pic_phone . ')' : '' }}</span>
                                <span class="text-[11px] text-slate-400 block truncate max-w-xs">{{ $wh->address ?? '-' }}</span>
                            </td>
                            <td class="py-3.5 px-5 text-center font-mono text-slate-600">
                                {{ $wh->product_mappings_count }} SKU / {{ $wh->stocks_count }} Batch
                            </td>
                            <td class="py-3.5 px-5 text-right font-mono font-bold text-slate-900">
                                {{ number_format((int) ($wh->total_qty_on_hand ?? 0), 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-5 text-center">
                                @if($wh->is_active)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Aktif</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">Nonaktif</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('inventory.index', ['warehouse_id' => $wh->id]) }}" class="px-2 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-[11px]">Stok</a>
                                    <button type="button" onclick="openEditWarehouseModal(@json($wh))" class="px-2 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-[11px]">Ubah</button>
                                    <form action="{{ route('warehouses.toggle-status', $wh->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px]">
                                            {{ $wh->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('warehouses.destroy', $wh->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus atau nonaktifkan gudang ini secara aman?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-[11px]">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-slate-400">Belum ada gudang terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($warehouses->hasPages())
            <div class="p-4 border-t border-slate-100">{{ $warehouses->links() }}</div>
        @endif
    </div>
</div>

<!-- Modal Tambah Gudang -->
<div id="modalAddWarehouse" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-100 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-base font-extrabold text-slate-900">Tambah Gudang Baru</h3>
            <button type="button" onclick="document.getElementById('modalAddWarehouse').classList.add('hidden')" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-400">✕</button>
        </div>
        <form action="{{ route('warehouses.store') }}" method="POST" class="space-y-3.5 text-xs">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block font-bold text-slate-700">Kode Gudang <span class="text-slate-400 font-normal">(Otomatis)</span></label>
                        <button type="button" onclick="fetch('/api/generate-code?type=warehouse&branch_id=' + encodeURIComponent(document.querySelector('#modalAddWarehouse [name=branch_id]')?.value || '')).then(r=>r.json()).then(d=>{ if(d.code) document.getElementById('newWhCodeInput').value = d.code; })" class="text-[10px] font-bold text-blue-600 hover:underline">Auto</button>
                    </div>
                    <input type="text" id="newWhCodeInput" name="code" placeholder="Kosongkan = auto-generate" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono uppercase">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kantor Cabang *</label>
                    <select name="branch_id" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}">{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Nama Gudang *</label>
                    <input type="text" name="name" required placeholder="Contoh: Gudang Utama Surabaya" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Tipe Gudang *</label>
                    <select name="type" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        @foreach($warehouseTypes as $tCode => $tLabel)
                            <option value="{{ $tCode }}">{{ $tLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Kepala Gudang (PIC)</label>
                    <input type="text" name="pic_name" placeholder="Contoh: Hendra Wijaya" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">No. Telepon PIC</label>
                    <input type="tel" name="pic_phone" placeholder="0812xxxxxxxx" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Alamat Lengkap Gudang</label>
                    <textarea name="address" rows="2" placeholder="Kawasan Industri..." class="w-full px-3 py-2 rounded-xl border border-slate-300"></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalAddWarehouse').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 font-bold text-slate-700">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold shadow-md">Simpan Gudang</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Gudang -->
<div id="modalEditWarehouse" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-100 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-base font-extrabold text-slate-900">Ubah Data Gudang</h3>
            <button type="button" onclick="document.getElementById('modalEditWarehouse').classList.add('hidden')" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-400">✕</button>
        </div>
        <form id="formEditWarehouse" method="POST" class="space-y-3.5 text-xs">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kode Gudang *</label>
                    <input type="text" name="code" id="editWhCode" required class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono uppercase">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kantor Cabang *</label>
                    <select name="branch_id" id="editWhBranch" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}">{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Nama Gudang *</label>
                    <input type="text" name="name" id="editWhName" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tipe Gudang *</label>
                    <select name="type" id="editWhType" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        @foreach($warehouseTypes as $tCode => $tLabel)
                            <option value="{{ $tCode }}">{{ $tLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Status *</label>
                    <select name="is_active" id="editWhActive" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama PIC</label>
                    <input type="text" name="pic_name" id="editWhPic" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Telepon PIC</label>
                    <input type="tel" name="pic_phone" id="editWhPhone" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Alamat Lengkap</label>
                    <textarea name="address" id="editWhAddress" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-300"></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalEditWarehouse').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 font-bold text-slate-700">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold shadow-md">Perbarui</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditWarehouseModal(wh) {
    document.getElementById('formEditWarehouse').action = '/warehouses/' + wh.id;
    document.getElementById('editWhCode').value = wh.code || '';
    document.getElementById('editWhBranch').value = wh.branch_id || '';
    document.getElementById('editWhName').value = wh.name || '';
    document.getElementById('editWhType').value = wh.type || 'BRANCH_MAIN';
    document.getElementById('editWhActive').value = wh.is_active ? '1' : '0';
    document.getElementById('editWhPic').value = wh.pic_name || '';
    document.getElementById('editWhPhone').value = wh.pic_phone || '';
    document.getElementById('editWhAddress').value = wh.address || '';
    document.getElementById('modalEditWarehouse').classList.remove('hidden');
}
</script>
@endsection
