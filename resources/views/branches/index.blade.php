@extends('layouts.app')

@section('title', 'Cabang Distribusi')
@section('page_title', 'Manajemen Cabang Distribusi')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h3 class="text-base font-bold text-slate-900">Daftar Cabang Perusahaan</h3>
            <p class="text-xs text-slate-500">
                Kelola kantor pusat, cabang regional, dan depo distribusi.
                @if($tenant)
                    Kuota aktif: <strong>{{ $branches->total() }} / {{ $tenant->max_branches }}</strong> cabang.
                @endif
            </p>
        </div>
        <button type="button" onclick="document.getElementById('modalAddBranch').classList.remove('hidden')"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-500/20 transition">
            + Tambah Cabang Baru
        </button>
    </div>

    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
        <form method="GET" action="{{ route('branches.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            <div class="sm:col-span-6">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama cabang, kode, atau kota..."
                       class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-600">
            </div>
            <div class="sm:col-span-3">
                <select name="status" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white">
                    <option value="">Semua Status</option>
                    <option value="active" @selected(request('status') === 'active')>Aktif</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
                </select>
            </div>
            <div class="sm:col-span-3 flex gap-2">
                <button type="submit" class="flex-1 py-2 px-3 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition">Filter</button>
                @if(request()->hasAny(['search', 'status']))
                    <a href="{{ route('branches.index') }}" class="py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[11px] font-semibold">
                    <tr>
                        <th class="py-3 px-5">Kode &amp; Nama Cabang</th>
                        <th class="py-3 px-5">Tipe</th>
                        <th class="py-3 px-5">Lokasi</th>
                        <th class="py-3 px-5 text-center">Gudang / Pelanggan / Staf</th>
                        <th class="py-3 px-5 text-center">Status</th>
                        <th class="py-3 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($branches as $b)
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="py-3.5 px-5">
                            <div class="font-bold text-slate-900">{{ $b->name }}</div>
                            <div class="font-mono text-[11px] text-slate-500">{{ $b->code }}</div>
                        </td>
                        <td class="py-3.5 px-5">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">{{ $b->type }}</span>
                        </td>
                        <td class="py-3.5 px-5 text-xs text-slate-600">
                            <div class="font-medium text-slate-800">{{ $b->city }}, {{ $b->province }}</div>
                            <div class="text-[11px] text-slate-400 truncate max-w-xs">{{ $b->address }}</div>
                        </td>
                        <td class="py-3.5 px-5 text-center text-xs text-slate-700 font-semibold">
                            {{ $b->warehouses_count }} / {{ $b->customers_count }} / {{ $b->users_count }}
                        </td>
                        <td class="py-3.5 px-5 text-center">
                            @if($b->is_active)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">Aktif</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">Nonaktif</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-5 text-right space-x-2">
                            <button type="button"
                                    onclick='openEditBranchModal(@json($b))'
                                    class="text-xs font-bold text-blue-600 hover:underline">Ubah</button>
                            <form action="{{ route('branches.destroy', $b->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus atau nonaktifkan cabang {{ $b->name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-bold text-rose-600 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-xs text-slate-500">Belum ada data cabang.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($branches->hasPages())
            <div class="p-4 border-t border-slate-100">{{ $branches->links() }}</div>
        @endif
    </div>
</div>

<!-- Modal Tambah Cabang -->
<div id="modalAddBranch" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h4 class="text-sm font-extrabold text-slate-900">Tambah Cabang Distribusi Baru</h4>
            <button type="button" onclick="document.getElementById('modalAddBranch').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">&times;</button>
        </div>
        <form action="{{ route('branches.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kode Cabang (Kosongkan = Otomatis)</label>
                    <input type="text" name="code" placeholder="Otomatis: BR-001" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono uppercase">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tipe Cabang *</label>
                    <select name="type" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        <option value="BRANCH">Cabang (BRANCH)</option>
                        <option value="HEAD_OFFICE">Kantor Pusat (HEAD_OFFICE)</option>
                        <option value="DEPO">Depo / Perwakilan (DEPO)</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Nama Cabang *</label>
                <input type="text" name="name" required placeholder="Contoh: Cabang Bandung Timur" class="w-full px-3 py-2 rounded-xl border border-slate-300">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Provinsi *</label>
                    <input type="text" name="province" required placeholder="Contoh: Jawa Barat" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kota / Kabupaten *</label>
                    <input type="text" name="city" required placeholder="Contoh: Bandung" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Alamat Lengkap *</label>
                <textarea name="address" rows="2" required class="w-full px-3 py-2 rounded-xl border border-slate-300"></textarea>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Nomor Telepon</label>
                <input type="text" name="phone" placeholder="022-..." class="w-full px-3 py-2 rounded-xl border border-slate-300">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modalAddBranch').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold">Simpan Cabang</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Cabang -->
<div id="modalEditBranch" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h4 class="text-sm font-extrabold text-slate-900">Ubah Data Cabang</h4>
            <button type="button" onclick="document.getElementById('modalEditBranch').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">&times;</button>
        </div>
        <form id="editBranchForm" method="POST" class="space-y-3 text-xs">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kode Cabang *</label>
                    <input type="text" name="code" id="editBranchCode" required class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono uppercase">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tipe Cabang *</label>
                    <select name="type" id="editBranchType" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        <option value="BRANCH">BRANCH</option>
                        <option value="HEAD_OFFICE">HEAD_OFFICE</option>
                        <option value="DEPO">DEPO</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Nama Cabang *</label>
                <input type="text" name="name" id="editBranchName" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Provinsi *</label>
                    <input type="text" name="province" id="editBranchProvince" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kota *</label>
                    <input type="text" name="city" id="editBranchCity" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Alamat *</label>
                <textarea name="address" id="editBranchAddress" rows="2" required class="w-full px-3 py-2 rounded-xl border border-slate-300"></textarea>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Telepon</label>
                    <input type="text" name="phone" id="editBranchPhone" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Status *</label>
                    <select name="is_active" id="editBranchActive" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modalEditBranch').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold">Perbarui</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditBranchModal(b) {
    document.getElementById('editBranchForm').action = '/branches/' + b.id;
    document.getElementById('editBranchCode').value = b.code || '';
    document.getElementById('editBranchType').value = b.type || 'BRANCH';
    document.getElementById('editBranchName').value = b.name || '';
    document.getElementById('editBranchProvince').value = b.province || '';
    document.getElementById('editBranchCity').value = b.city || '';
    document.getElementById('editBranchAddress').value = b.address || '';
    document.getElementById('editBranchPhone').value = b.phone || '';
    document.getElementById('editBranchActive').value = b.is_active ? '1' : '0';
    document.getElementById('modalEditBranch').classList.remove('hidden');
}
</script>
@endsection
