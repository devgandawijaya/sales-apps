@extends('layouts.app')

@section('title', 'Matriks Peran & Hak Akses Pengguna')

@section('content')
<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('users.index') }}" class="hover:text-blue-600 font-semibold">Pengguna</a>
                <span>&rsaquo;</span>
                <span class="text-slate-800 font-bold">Matriks Peran & Hak Akses</span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Katalog {{ $roles->count() }} Peran &amp; Matriks Otorisasi</h1>
            <p class="text-xs text-slate-500">Prinsip otorisasi aman yang membatasi hak akses sesuai tugas dan tanggung jawab masing-masing staf.</p>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" onclick="document.getElementById('modalAddRole').classList.remove('hidden')"
               class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm transition">
                + Buat Peran Kustom
            </button>
            <a href="{{ route('users.index') }}" 
               class="px-4 py-2.5 rounded-xl border border-slate-300 hover:bg-slate-50 text-slate-700 font-bold text-xs transition">
                &larr; Kembali ke Daftar Pengguna
            </a>
        </div>
    </div>

    <!-- Alert Success -->
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
            {{ session('success') }}
        </div>
    @endif

    <!-- Roles Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($roles as $role)
            <div class="p-5 rounded-2xl bg-white border border-slate-200 shadow-sm flex flex-col justify-between hover:border-blue-400 transition space-y-4">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $role->is_system ? 'bg-purple-100 text-purple-700' : 'bg-slate-100 text-slate-700' }}">
                            {{ $role->is_system ? 'System Role' : 'Custom Role' }}
                        </span>
                        <span class="text-[11px] font-semibold text-slate-500">{{ $role->users->count() }} User</span>
                    </div>
                    <h3 class="text-sm font-extrabold text-slate-900 mt-2">{{ $role->name }}</h3>
                    <p class="text-xs text-slate-500 mt-1 line-clamp-2">{{ $role->description ?? 'Peran standar sistem distribusi.' }}</p>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                    <span class="text-slate-500 text-[11px]">
                        <strong>{{ $role->permissions->count() }}</strong> Hak Akses Aktif
                    </span>
                    <div class="flex items-center gap-1.5">
                        @if(!$role->is_system && $role->tenant_id !== null)
                            <form action="{{ route('roles.destroy', $role->id) }}" method="POST" onsubmit="return confirm('Hapus peran kustom {{ $role->name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-[11px] transition">
                                    Hapus
                                </button>
                            </form>
                        @endif
                        <a href="{{ route('roles.show', $role->id) }}" 
                           class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-bold text-[11px] transition">
                            Atur Akses &rarr;
                        </a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

</div>

<!-- Modal Tambah Peran Kustom -->
<div id="modalAddRole" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h4 class="text-sm font-extrabold text-slate-900">Buat Peran Kustom Perusahaan</h4>
            <button type="button" onclick="document.getElementById('modalAddRole').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">&times;</button>
        </div>
        <form action="{{ route('roles.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 mb-1">Nama Peran *</label>
                <input type="text" name="name" required placeholder="Contoh: Koordinator Area Barat" class="w-full px-3 py-2 rounded-xl border border-slate-300">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Deskripsi Tugas</label>
                <textarea name="description" rows="2" placeholder="Ringkasan tanggung jawab peran..." class="w-full px-3 py-2 rounded-xl border border-slate-300"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modalAddRole').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold">Buat &amp; Atur Izin</button>
            </div>
        </form>
    </div>
</div>
@endsection

