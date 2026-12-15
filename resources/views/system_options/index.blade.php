@extends('layouts.app')

@section('title', 'Master Referensi & Dropdown Sistem')
@section('page_title', 'Master Referensi & Pengaturan Dropdown Terpusat')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h3 class="text-base font-bold text-slate-900">Sentralisasi Master Dropdown & Opsi Sistem</h3>
            <p class="text-xs text-slate-500 mt-1">
                Satu sumber kebenaran untuk seluruh dropdown di semua modul (Satuan/UOM, Channel, Gudang, Bank, Alasan Opname/Retur/Giro). Perubahan langsung menyegarkan cache secara otomatis.
            </p>
        </div>
        <form action="{{ route('master-options.flush-cache') }}" method="POST">
            @csrf
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-sm transition">
                Segarkan Cache Dropdown
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Daftar Grup Dropdown -->
        <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 shadow-sm p-4 space-y-1.5 max-h-[680px] overflow-y-auto">
            <div class="text-[11px] uppercase font-bold text-slate-400 px-2 pb-2 tracking-wider">Kategori Referensi ({{ count($groups) }})</div>
            @foreach($groups as $key => $meta)
                <a href="{{ route('master-options.index', ['group' => $key]) }}"
                   class="block px-3 py-2.5 rounded-xl border transition {{ $activeGroup === $key ? 'bg-blue-50 border-blue-300 text-blue-900' : 'border-transparent hover:bg-slate-50 text-slate-700' }}">
                    <div class="text-xs font-bold">{{ $meta['title'] }}</div>
                    <div class="text-[10px] text-slate-400">{{ $meta['module'] }} • <span class="font-mono">{{ $key }}</span></div>
                </a>
            @endforeach
        </div>

        <!-- Detail & Form Tambah / Override Opsi -->
        <div class="lg:col-span-8 space-y-5">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                <h4 class="text-sm font-bold text-slate-900 mb-1">Tambah atau Override Opsi: {{ $groups[$activeGroup]['title'] }}</h4>
                <p class="text-xs text-slate-500 mb-4">Gunakan kode yang sama dengan opsi bawaan untuk mengubah label/statusnya, atau buat kode baru khusus perusahaan Anda.</p>

                <form action="{{ route('master-options.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                    @csrf
                    <input type="hidden" name="group_key" value="{{ $activeGroup }}">
                    <div class="sm:col-span-3">
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Kode Opsi *</label>
                        <input type="text" name="code" required placeholder="Misal: KARTON_BESAR"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div class="sm:col-span-5">
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Label Tampilan *</label>
                        <input type="text" name="label" required placeholder="Label yang muncul di dropdown"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Urutan</label>
                        <input type="number" name="sort_order" value="0" min="0"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div class="sm:col-span-2 flex items-end">
                        <button type="submit" class="w-full py-2 px-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition">
                            + Simpan
                        </button>
                    </div>
                    @if(auth()->user()?->isSuperAdmin())
                    <div class="sm:col-span-12 flex items-center gap-4 pt-1 text-xs text-slate-600">
                        <label class="inline-flex items-center gap-1.5">
                            <input type="radio" name="scope" value="tenant" checked> Berlaku untuk Perusahaan Ini (Tenant)
                        </label>
                        <label class="inline-flex items-center gap-1.5">
                            <input type="radio" name="scope" value="global"> Berlaku Global (Semua Tenant)
                        </label>
                    </div>
                    @endif
                </form>
            </div>

            <!-- Tabel Opsi Efektif Aktif -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                    <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Opsi Aktif yang Digunakan Seluruh Modul ({{ count($effectiveOptions) }})</h4>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px] font-bold">
                            <tr>
                                <th class="py-2.5 px-4">Kode</th>
                                <th class="py-2.5 px-4">Label Dropdown</th>
                                <th class="py-2.5 px-4 text-center">Sumber</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($effectiveOptions as $code => $label)
                                @php $override = $dbOverrides->firstWhere('code', (string) $code); @endphp
                                <tr class="hover:bg-slate-50">
                                    <td class="py-2.5 px-4 font-mono font-bold text-slate-800">{{ $code }}</td>
                                    <td class="py-2.5 px-4 text-slate-700">{{ $label }}</td>
                                    <td class="py-2.5 px-4 text-center">
                                        @if($override)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $override->tenant_id ? 'bg-blue-100 text-blue-700' : 'bg-purple-100 text-purple-700' }}">
                                                {{ $override->tenant_id ? 'Kustom Tenant' : 'Global DB' }}
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">Standar Sistem</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if($dbOverrides->isNotEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100">
                    <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Daftar Kustomisasi / Override Tersimpan</h4>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px] font-bold">
                            <tr>
                                <th class="py-2.5 px-4">Kode</th>
                                <th class="py-2.5 px-4">Label</th>
                                <th class="py-2.5 px-4 text-center">Status</th>
                                <th class="py-2.5 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($dbOverrides as $ov)
                            <tr>
                                <td class="py-2.5 px-4 font-mono font-bold">{{ $ov->code }}</td>
                                <td class="py-2.5 px-4">{{ $ov->label }}</td>
                                <td class="py-2.5 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $ov->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                        {{ $ov->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-4 text-right space-x-2">
                                    <form action="{{ route('master-options.toggle', $ov->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="text-amber-600 hover:underline font-bold">
                                            {{ $ov->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('master-options.destroy', $ov->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus override ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:underline font-bold">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
