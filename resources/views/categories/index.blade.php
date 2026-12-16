@extends('layouts.app')

@section('title', 'Kategori Produk')
@section('page_title', 'Master Kategori Produk')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h3 class="text-base font-bold text-slate-900">Pengelolaan Kategori Produk</h3>
            <p class="text-xs text-slate-500">Kategori khusus perusahaan Anda terisolasi penuh dan otomatis tersedia pada katalog produk.</p>
        </div>
        <button type="button" onclick="document.getElementById('modalAddCategory').classList.remove('hidden')"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-500/20 transition">
            + Tambah Kategori
        </button>
    </div>

    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
        <form method="GET" action="{{ route('categories.index') }}" class="flex flex-wrap gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau kode kategori..."
                   class="flex-1 min-w-[220px] px-3.5 py-2 text-xs rounded-xl border border-slate-300">
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold">Cari</button>
            @if(request('search'))
                <a href="{{ route('categories.index') }}" class="px-3.5 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold">Reset</a>
            @endif
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[11px] font-semibold">
                    <tr>
                        <th class="py-3 px-5">Kode</th>
                        <th class="py-3 px-5">Nama Kategori</th>
                        <th class="py-3 px-5 text-center">Cakupan</th>
                        <th class="py-3 px-5 text-center">Jumlah SKU</th>
                        <th class="py-3 px-5 text-center">Status</th>
                        <th class="py-3 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($categories as $cat)
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="py-3.5 px-5 font-mono text-xs font-bold text-slate-800">{{ $cat->code }}</td>
                        <td class="py-3.5 px-5 font-semibold text-slate-900">{{ $cat->name }}</td>
                        <td class="py-3.5 px-5 text-center">
                            @if($cat->tenant_id === null)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">Standar Global</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700">Khusus Perusahaan</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-5 text-center font-bold text-slate-700">{{ $cat->products_count }}</td>
                        <td class="py-3.5 px-5 text-center">
                            @if($cat->is_active)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">Aktif</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">Nonaktif</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-5 text-right space-x-2">
                            @if($cat->tenant_id !== null || auth()->user()?->isSuperAdmin())
                                <button type="button" onclick='openEditCategoryModal(@json($cat))' class="text-xs font-bold text-blue-600 hover:underline">Ubah</button>
                                <form action="{{ route('categories.destroy', $cat->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus atau nonaktifkan kategori {{ $cat->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-bold text-rose-600 hover:underline">Hapus</button>
                                </form>
                            @else
                                <span class="text-[11px] text-slate-400">Terkunci</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-xs text-slate-500">Belum ada kategori produk.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($categories->hasPages())
            <div class="p-4 border-t border-slate-100">{{ $categories->links() }}</div>
        @endif
    </div>
</div>

<!-- Modal Tambah Kategori -->
<div id="modalAddCategory" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h4 class="text-sm font-extrabold text-slate-900">Tambah Kategori Produk Baru</h4>
            <button type="button" onclick="document.getElementById('modalAddCategory').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">&times;</button>
        </div>
        <form action="{{ route('categories.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 mb-1">Kode Kategori (Kosongkan = Otomatis)</label>
                <input type="text" name="code" placeholder="Otomatis: CAT-001" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono uppercase">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Nama Kategori *</label>
                <input type="text" name="name" required placeholder="Contoh: Susu & Produk Olahan" class="w-full px-3 py-2 rounded-xl border border-slate-300">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modalAddCategory').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Kategori -->
<div id="modalEditCategory" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h4 class="text-sm font-extrabold text-slate-900">Ubah Kategori Produk</h4>
            <button type="button" onclick="document.getElementById('modalEditCategory').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">&times;</button>
        </div>
        <form id="editCategoryForm" method="POST" class="space-y-3 text-xs">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-bold text-slate-700 mb-1">Kode Kategori *</label>
                <input type="text" name="code" id="editCatCode" required class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono uppercase">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Nama Kategori *</label>
                <input type="text" name="name" id="editCatName" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Status *</label>
                <select name="is_active" id="editCatActive" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modalEditCategory').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold">Perbarui</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditCategoryModal(cat) {
    document.getElementById('editCategoryForm').action = '/categories/' + cat.id;
    document.getElementById('editCatCode').value = cat.code || '';
    document.getElementById('editCatName').value = cat.name || '';
    document.getElementById('editCatActive').value = cat.is_active ? '1' : '0';
    document.getElementById('modalEditCategory').classList.remove('hidden');
}
</script>
@endsection
