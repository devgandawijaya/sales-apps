@extends('layouts.app')

@section('title', 'Manajemen Tutorial (PPT & Video)')
@section('page_title', 'Manajemen Tutorial & Panduan Pengguna')

@section('content')
<div class="space-y-6">
    <!-- Header Banner & Super Admin Sync Toolbar -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">Pusat &amp; Manajemen Tutorial</h1>
                    @if($isSuperAdmin)
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-purple-100 text-purple-800 border border-purple-200">
                            Mode Super Admin
                        </span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                            Akses Baca &amp; Tonton
                        </span>
                    @endif
                </div>
                <p class="text-sm text-slate-500 mt-1">
                    Panduan operasional per modul dalam format <strong>Presentasi (PPT Embed)</strong> dan <strong>Video Tutorial (YouTube Embed)</strong>.
                </p>
                <div class="flex flex-wrap items-center gap-3 mt-3 text-xs text-slate-600">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 font-semibold">
                        <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                        PPT: {{ $stats['ppt_ready'] }}/{{ $stats['ppt_total'] }} link terisi
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 font-semibold">
                        <span class="w-2 h-2 rounded-full bg-red-600"></span>
                        Video YouTube: {{ $stats['video_ready'] }}/{{ $stats['video_total'] }} link terisi
                    </span>
                    @if($latestSync)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 font-medium">
                            Sinkronisasi terakhir: {{ $latestSync->finished_at?->format('d M Y H:i') ?? $latestSync->created_at->format('d M Y H:i') }}
                            (+{{ $latestSync->created_count }} / ~{{ $latestSync->updated_count }} / -{{ $latestSync->deleted_count }})
                        </span>
                    @endif
                </div>
            </div>

            @if($isSuperAdmin)
            <div class="flex flex-wrap items-center gap-2.5">
                <form action="{{ route('tutorials.sync') }}" method="POST" class="inline-flex items-center gap-2" onsubmit="this.querySelector('button[type=submit]').disabled = true; this.querySelector('.sync-label').textContent = 'Menyinkronkan...';">
                    @csrf
                    <input type="hidden" name="tab" value="{{ $activeTab }}">
                    <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 cursor-pointer select-none" title="Perbarui ulang semua kartu modul dari definisi sistem (tautan embed yang sudah diisi tetap aman)">
                        <input type="checkbox" name="force_rebuild" value="1" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span>Paksa Perbarui</span>
                    </label>
                    <button type="submit" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span class="sync-label">Sinkronisasi Sistem</span>
                    </button>
                </form>

                <button type="button" onclick="openManualModal()" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Tambah Manual</span>
                </button>

                <button type="button" onclick="document.getElementById('syncHistoryModal').classList.remove('hidden')" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-bold transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Riwayat Sync</span>
                </button>
            </div>
            @endif
        </div>
    </div>

    <!-- 2 Tabs (PPT & Video) + Search Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="inline-flex p-1 bg-slate-200/80 rounded-2xl self-start">
            <a href="{{ route('tutorials.index', ['tab' => 'ppt', 'search' => $search]) }}"
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-bold transition {{ $activeTab === 'ppt' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                <span>Presentasi (PPT)</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] {{ $activeTab === 'ppt' ? 'bg-blue-100 text-blue-700' : 'bg-slate-300/70 text-slate-700' }}">{{ $pptItems->count() }}</span>
            </a>

            <a href="{{ route('tutorials.index', ['tab' => 'video', 'search' => $search]) }}"
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-bold transition {{ $activeTab === 'video' ? 'bg-white text-red-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Video Tutorial (YouTube)</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] {{ $activeTab === 'video' ? 'bg-red-100 text-red-700' : 'bg-slate-300/70 text-slate-700' }}">{{ $videoItems->count() }}</span>
            </a>
        </div>

        <form method="GET" action="{{ route('tutorials.index') }}" class="flex items-center gap-2 w-full sm:w-auto">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            <div class="relative flex-1 sm:w-72">
                <input type="text" id="tutorialQuickSearch" name="search" value="{{ $search }}"
                       placeholder="Cari modul, fitur, atau role..."
                       class="w-full pl-9 pr-3 py-2 text-sm bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>
            @if($search !== '')
                <a href="{{ route('tutorials.index', ['tab' => $activeTab]) }}" class="px-3 py-2 text-xs font-semibold text-slate-600 bg-white border border-slate-200 rounded-xl hover:bg-slate-50">Reset</a>
            @endif
        </form>
    </div>

    @php
        $currentItems = $activeTab === 'video' ? $videoItems : $pptItems;
    @endphp

    @if($currentItems->isEmpty())
        <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-12 text-center">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-slate-100 flex items-center justify-center text-slate-400 mb-3">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            </div>
            <h3 class="text-base font-bold text-slate-800">Belum Ada Kartu Tutorial {{ $activeTab === 'video' ? 'Video' : 'PPT' }}</h3>
            <p class="text-sm text-slate-500 mt-1 max-w-md mx-auto">
                @if($isSuperAdmin)
                    Klik tombol <strong>Sinkronisasi Sistem</strong> di atas agar sistem otomatis membuat seluruh kartu modul PPT &amp; Video dari struktur aplikasi.
                @else
                    Materi tutorial sedang disiapkan oleh Super Admin. Silakan cek kembali beberapa saat lagi.
                @endif
            </p>
        </div>
    @else
        <!-- Card Grid per Modul -->
        <div id="tutorialCardGrid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
            @foreach($currentItems as $item)
                @php
                    $accent = '#' . ltrim($item->accent_hex ?: '1D4ED8', '#');
                    $thumbUrl = $item->resolvedThumbnailUrl();
                    $hasEmbed = $item->hasEmbed();
                    $steps = data_get($item->storyboard_json, 'steps', []);
                    $cardPayload = [
                        'id' => $item->id,
                        'module_no' => $item->module_no,
                        'type' => $item->type,
                        'source' => $item->source,
                        'title' => $item->title,
                        'subtitle' => $item->subtitle,
                        'description' => $item->description,
                        'target_roles' => $item->target_roles,
                        'embed_url' => $item->embed_url,
                        'normalized_embed_url' => $item->normalized_embed_url,
                        'embed_provider' => $item->embed_provider,
                        'is_active' => $item->is_active,
                        'steps' => $steps,
                        'update_url' => $isSuperAdmin ? route('tutorials.embed.update', $item->id) : null,
                    ];
                @endphp

                <div class="tutorial-card bg-white rounded-2xl border border-slate-200 shadow-sm hover:shadow-md transition flex flex-col overflow-hidden"
                     data-search="{{ mb_strtolower($item->module_no . ' ' . $item->title . ' ' . $item->description . ' ' . $item->target_roles) }}">
                    <!-- Card Visual Header -->
                    <div class="relative h-44 overflow-hidden flex flex-col justify-between p-4 text-white"
                         style="background: linear-gradient(135deg, #0F172A 0%, {{ $accent }} 100%);">
                        @if($thumbUrl)
                            <img src="{{ $thumbUrl }}" alt="{{ $item->title }}" class="absolute inset-0 w-full h-full object-cover opacity-55">
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/40 to-slate-950/60"></div>
                        @endif

                        <div class="relative z-10 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5">
                                <span class="px-2.5 py-0.5 rounded-lg text-[11px] font-extrabold bg-white/20 backdrop-blur-sm border border-white/25">
                                    MODUL {{ $item->module_no }}
                                </span>
                                <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold {{ $item->isSystemManaged() ? 'bg-sky-500/30 text-sky-100 border border-sky-300/30' : 'bg-amber-500/30 text-amber-100 border border-amber-300/30' }}">
                                    {{ $item->isSystemManaged() ? 'SISTEM' : 'MANUAL' }}
                                </span>
                            </div>

                            @if($hasEmbed)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/90 text-white shadow-sm">
                                    {{ $item->embed_provider ?: ($item->isVideo() ? 'YouTube' : 'Embed PPT') }}
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-900/70 text-slate-200 border border-white/20">
                                    Belum Ada Link
                                </span>
                            @endif
                        </div>

                        <!-- Center Play / Slide Icon -->
                        <div class="relative z-10 flex items-center justify-center my-1">
                            @if($hasEmbed)
                                <button type="button" onclick='openViewerModal(@json($cardPayload))'
                                        class="w-12 h-12 rounded-full {{ $item->isVideo() ? 'bg-red-600 hover:bg-red-500' : 'bg-white/20 hover:bg-white/30 backdrop-blur-sm border border-white/40' }} flex items-center justify-center shadow-lg transition transform hover:scale-105"
                                        title="{{ $item->isVideo() ? 'Putar Video YouTube' : 'Buka Presentasi PPT' }}">
                                    @if($item->isVideo())
                                        <svg class="w-6 h-6 text-white ml-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                    @else
                                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    @endif
                                </button>
                            @else
                                <div class="w-11 h-11 rounded-full bg-white/10 border border-white/20 flex items-center justify-center text-white/70">
                                    @if($item->isVideo())
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                    @else
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div class="relative z-10 flex items-center justify-between text-[11px] text-white/85">
                            <span>{{ $item->step_count > 0 ? $item->step_count . ' Langkah Operasional' : ($item->subtitle ?: 'Materi Panduan') }}</span>
                            @if($item->isPpt() && $item->slide_count > 0)
                                <span class="font-semibold">{{ $item->slide_count }} Slide</span>
                            @endif
                        </div>
                    </div>

                    <!-- Card Body -->
                    <div class="p-5 flex-1 flex flex-col">
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="text-sm font-extrabold text-slate-900 leading-snug">{{ $item->title }}</h3>
                            @if(!$item->is_active)
                                <span class="shrink-0 px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-700">Nonaktif</span>
                            @endif
                        </div>

                        <p class="text-xs text-slate-500 mt-2 line-clamp-3 flex-1">
                            {{ $item->description ?: ($item->subtitle ?: 'Panduan penggunaan modul aplikasi secara bertahap.') }}
                        </p>

                        @if($item->target_roles)
                            <div class="mt-3 pt-3 border-t border-slate-100 text-[11px] text-slate-500 truncate" title="{{ $item->target_roles }}">
                                <span class="font-bold text-slate-700">Role:</span> {{ $item->target_roles }}
                            </div>
                        @endif

                        <!-- Action Footer -->
                        <div class="mt-4 flex items-center gap-2">
                            <button type="button" onclick='openViewerModal(@json($cardPayload))'
                                    class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold transition {{ $hasEmbed ? ($item->isVideo() ? 'bg-red-600 hover:bg-red-700 text-white' : 'bg-blue-600 hover:bg-blue-700 text-white') : 'bg-slate-100 hover:bg-slate-200 text-slate-700' }}">
                                @if($hasEmbed)
                                    <span>{{ $item->isVideo() ? 'Tonton Video' : 'Buka Presentasi' }}</span>
                                @else
                                    <span>Lihat Alur Langkah</span>
                                @endif
                            </button>

                            @if($isSuperAdmin)
                                <button type="button" onclick='openEmbedModal(@json($cardPayload))'
                                        class="inline-flex items-center justify-center gap-1 px-3 py-2 rounded-xl bg-purple-50 hover:bg-purple-100 text-purple-800 border border-purple-200 text-xs font-bold transition"
                                        title="Atur Link Embed (Khusus Super Admin)">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                                    <span>{{ $hasEmbed ? 'Ubah Link' : 'Isi Link' }}</span>
                                </button>

                                @if(!$item->isSystemManaged())
                                    <form action="{{ route('tutorials.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Hapus kartu tutorial tambahan ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 transition" title="Hapus Kartu Manual">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<!-- ========================================================================= -->
<!-- MODAL 1: VIEWER EMBED PPT / VIDEO YOUTUBE + DAFTAR LANGKAH (SEMUA USER)   -->
<!-- ========================================================================= -->
<div id="viewerModal" class="hidden fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-6xl max-h-[92vh] flex flex-col overflow-hidden">
        <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between gap-4">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <span id="viewerBadge" class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-blue-600 text-white">MODUL</span>
                    <span id="viewerProvider" class="text-xs text-slate-300 font-semibold"></span>
                </div>
                <h3 id="viewerTitle" class="text-base sm:text-lg font-extrabold truncate mt-0.5"></h3>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a id="viewerExternalLink" href="#" target="_blank" rel="noopener noreferrer"
                   class="hidden px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-xs font-bold text-white transition">
                    Buka di Tab Baru ↗
                </a>
                <button type="button" onclick="closeViewerModal()" class="p-2 rounded-lg bg-white/10 hover:bg-white/20 text-white transition" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        <div class="flex-1 overflow-y-auto grid grid-cols-1 lg:grid-cols-12">
            <!-- Embed Player Area -->
            <div class="lg:col-span-8 bg-slate-950 flex items-center justify-center min-h-[340px] lg:min-h-[500px] relative">
                <iframe id="viewerIframe"
                        src="about:blank"
                        class="hidden w-full h-full min-h-[360px] lg:min-h-[500px] border-0"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen"
                        allowfullscreen
                        referrerpolicy="strict-origin-when-cross-origin"></iframe>

                <div id="viewerEmptyState" class="hidden p-8 text-center max-w-md text-slate-300">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-slate-800 flex items-center justify-center text-slate-400 mb-3">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                    </div>
                    <h4 class="text-sm font-bold text-white">Tautan Embed Belum Diisi</h4>
                    <p id="viewerEmptyHint" class="text-xs text-slate-400 mt-1.5">
                        Super Admin belum mengisi tautan embed untuk modul ini. Anda tetap dapat membaca daftar langkah operasional di panel sebelah kanan.
                    </p>
                </div>
            </div>

            <!-- Chapter / Step Outline Panel -->
            <div class="lg:col-span-4 bg-slate-50 border-t lg:border-t-0 lg:border-l border-slate-200 p-5 overflow-y-auto max-h-[520px]">
                <h4 class="text-xs uppercase tracking-wider font-extrabold text-slate-500 mb-3">Ringkasan &amp; Alur Langkah Modul</h4>
                <p id="viewerDesc" class="text-xs text-slate-600 mb-4 leading-relaxed"></p>
                <div id="viewerStepsList" class="space-y-2.5"></div>
            </div>
        </div>
    </div>
</div>

@if($isSuperAdmin)
<!-- ========================================================================= -->
<!-- MODAL 2: ISI / UBAH LINK EMBED (KHUSUS SUPER ADMIN)                       -->
<!-- ========================================================================= -->
<div id="embedModal" class="hidden fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-xl overflow-hidden">
        <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
            <div>
                <span class="text-[10px] uppercase tracking-wider font-bold text-purple-300">Khusus Super Admin</span>
                <h3 id="embedModalTitle" class="text-base font-extrabold mt-0.5">Atur Tautan Embed</h3>
            </div>
            <button type="button" onclick="closeEmbedModal()" class="p-1.5 rounded-lg hover:bg-white/10 text-slate-300">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="embedForm" method="POST" action="" class="p-6 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1" id="embedInputLabel">Tautan Embed</label>
                <input type="url" name="embed_url" id="embedUrlInput"
                       placeholder="https://..."
                       class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
                <p id="embedHelpText" class="text-[11px] text-slate-500 mt-1.5 leading-relaxed"></p>
            </div>

            <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" id="embedActiveCheckbox" value="1" class="rounded border-slate-300 text-blue-600">
                    <span>Tampilkan kartu ini ke semua pengguna</span>
                </label>

                <button type="button" onclick="document.getElementById('embedUrlInput').value='';" class="text-xs font-semibold text-rose-600 hover:underline">
                    Kosongkan Link
                </button>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3">
                <button type="button" onclick="closeEmbedModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm">
                    Simpan Tautan Embed
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL 3: TAMBAH KARTU MANUAL (KHUSUS SUPER ADMIN)                         -->
<!-- ========================================================================= -->
<div id="manualModal" class="hidden fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-xl overflow-hidden">
        <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
            <div>
                <span class="text-[10px] uppercase tracking-wider font-bold text-amber-300">Konten Tambahan (Tidak Terhapus Saat Sync)</span>
                <h3 class="text-base font-extrabold mt-0.5">Tambah Kartu Tutorial Manual</h3>
            </div>
            <button type="button" onclick="document.getElementById('manualModal').classList.add('hidden')" class="p-1.5 rounded-lg hover:bg-white/10 text-slate-300">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form method="POST" action="{{ route('tutorials.manual.store') }}" class="p-6 space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Konten</label>
                    <select name="type" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl">
                        <option value="PPT" {{ $activeTab === 'ppt' ? 'selected' : '' }}>Presentasi (PPT Embed)</option>
                        <option value="VIDEO" {{ $activeTab === 'video' ? 'selected' : '' }}>Video Tutorial (YouTube Embed)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Target Role</label>
                    <input type="text" name="target_roles" value="Semua Pengguna" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Judul Tutorial</label>
                <input type="text" name="title" required placeholder="Contoh: Onboarding Salesman Lapangan Baru" class="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-xl">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Tautan Embed (YouTube / Google Slides / Canva / OneDrive)</label>
                <input type="url" name="embed_url" required placeholder="https://www.youtube.com/watch?v=... atau https://docs.google.com/presentation/d/..." class="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-xl">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Deskripsi Ringkas</label>
                <textarea name="description" rows="2" class="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-xl" placeholder="Penjelasan singkat isi materi..."></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('manualModal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">
                    Simpan Kartu Tutorial
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL 4: RIWAYAT SINKRONISASI SISTEM (KHUSUS SUPER ADMIN)                 -->
<!-- ========================================================================= -->
<div id="syncHistoryModal" class="hidden fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-3xl max-h-[85vh] flex flex-col overflow-hidden">
        <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
            <div>
                <h3 class="text-base font-extrabold">Riwayat Sinkronisasi Tutorial Sistem</h3>
                <p class="text-xs text-slate-400">Catatan pembuatan, pembaruan, dan penghapusan otomatis kartu modul PPT &amp; Video.</p>
            </div>
            <button type="button" onclick="document.getElementById('syncHistoryModal').classList.add('hidden')" class="p-1.5 rounded-lg hover:bg-white/10 text-slate-300">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="p-5 overflow-y-auto">
            @if($syncLogs->isEmpty())
                <p class="text-sm text-slate-500 text-center py-8">Belum ada riwayat sinkronisasi.</p>
            @else
                <table class="w-full text-xs text-left">
                    <thead class="text-[11px] uppercase bg-slate-100 text-slate-600">
                        <tr>
                            <th class="px-3 py-2 rounded-l-lg">Waktu</th>
                            <th class="px-3 py-2">Dijalankan Oleh</th>
                            <th class="px-3 py-2">Status</th>
                            <th class="px-3 py-2 text-center">Dibuat</th>
                            <th class="px-3 py-2 text-center">Diubah</th>
                            <th class="px-3 py-2 text-center">Dihapus</th>
                            <th class="px-3 py-2 text-center rounded-r-lg">Tetap</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($syncLogs as $log)
                            <tr>
                                <td class="px-3 py-2.5 text-slate-700 font-medium">{{ $log->started_at?->format('d M Y H:i:s') }}</td>
                                <td class="px-3 py-2.5 text-slate-600">{{ $log->triggeredBy?->name ?? 'Sistem' }}</td>
                                <td class="px-3 py-2.5">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $log->status === 'COMPLETED' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                        {{ $log->status }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 text-center font-bold text-emerald-600">+{{ $log->created_count }}</td>
                                <td class="px-3 py-2.5 text-center font-bold text-blue-600">~{{ $log->updated_count }}</td>
                                <td class="px-3 py-2.5 text-center font-bold text-rose-600">-{{ $log->deleted_count }}</td>
                                <td class="px-3 py-2.5 text-center text-slate-500">{{ $log->unchanged_count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</div>
@endif

<script>
    function openViewerModal(item) {
        const modal = document.getElementById('viewerModal');
        const iframe = document.getElementById('viewerIframe');
        const emptyState = document.getElementById('viewerEmptyState');
        const extLink = document.getElementById('viewerExternalLink');
        const badge = document.getElementById('viewerBadge');
        const provider = document.getElementById('viewerProvider');
        const title = document.getElementById('viewerTitle');
        const desc = document.getElementById('viewerDesc');
        const stepsList = document.getElementById('viewerStepsList');

        badge.textContent = (item.type === 'VIDEO' ? 'VIDEO • MODUL ' : 'PPT • MODUL ') + item.module_no;
        badge.className = 'px-2 py-0.5 rounded text-[10px] font-extrabold text-white ' + (item.type === 'VIDEO' ? 'bg-red-600' : 'bg-blue-600');
        provider.textContent = item.embed_provider ? ('• ' + item.embed_provider) : '';
        title.textContent = item.title;
        desc.textContent = item.description || item.subtitle || '';

        if (item.normalized_embed_url) {
            iframe.src = item.normalized_embed_url;
            iframe.classList.remove('hidden');
            emptyState.classList.add('hidden');
            extLink.href = item.embed_url || item.normalized_embed_url;
            extLink.classList.remove('hidden');
        } else {
            iframe.src = 'about:blank';
            iframe.classList.add('hidden');
            emptyState.classList.remove('hidden');
            extLink.classList.add('hidden');
        }

        stepsList.innerHTML = '';
        if (Array.isArray(item.steps) && item.steps.length > 0) {
            item.steps.forEach((step) => {
                const row = document.createElement('div');
                row.className = 'p-3 rounded-xl bg-white border border-slate-200 shadow-sm';
                row.innerHTML =
                    '<div class="flex items-start gap-2.5">' +
                    '<span class="shrink-0 w-5 h-5 rounded-full bg-slate-900 text-white text-[10px] font-extrabold flex items-center justify-center">' + step.step_no + '</span>' +
                    '<div class="min-w-0">' +
                    '<div class="text-xs font-bold text-slate-800 leading-snug"></div>' +
                    '<div class="text-[11px] text-slate-500 mt-0.5"></div>' +
                    '</div></div>';
                row.querySelector('.text-slate-800').textContent = step.title || '';
                row.querySelector('.text-slate-500').textContent = (step.screen_name || '') + (step.route ? ' (' + step.route + ')' : '');
                stepsList.appendChild(row);
            });
        } else {
            stepsList.innerHTML = '<p class="text-xs text-slate-400 italic">Tidak ada daftar langkah tambahan untuk materi ini.</p>';
        }

        modal.classList.remove('hidden');
    }

    function closeViewerModal() {
        const modal = document.getElementById('viewerModal');
        const iframe = document.getElementById('viewerIframe');
        iframe.src = 'about:blank';
        modal.classList.add('hidden');
    }

    function openEmbedModal(item) {
        const modal = document.getElementById('embedModal');
        const form = document.getElementById('embedForm');
        const title = document.getElementById('embedModalTitle');
        const label = document.getElementById('embedInputLabel');
        const input = document.getElementById('embedUrlInput');
        const help = document.getElementById('embedHelpText');
        const activeCb = document.getElementById('embedActiveCheckbox');

        form.action = item.update_url;
        title.textContent = (item.type === 'VIDEO' ? 'Atur Link YouTube — ' : 'Atur Link Embed PPT — ') + item.title;
        label.textContent = item.type === 'VIDEO' ? 'Tautan Video YouTube' : 'Tautan Embed Presentasi (PPT)';
        input.value = item.embed_url || '';
        input.placeholder = item.type === 'VIDEO'
            ? 'https://www.youtube.com/watch?v=dQw4w9WgXcQ atau https://youtu.be/...'
            : 'https://docs.google.com/presentation/d/.../edit atau link Canva / OneDrive / .pptx HTTPS';
        help.textContent = item.type === 'VIDEO'
            ? 'Sistem otomatis mengubah tautan youtube.com/watch, youtu.be, atau shorts menjadi player embed YouTube aman beserta thumbnail otomatis.'
            : 'Mendukung Google Slides (otomatis diubah ke mode /embed), Google Drive (/preview), Canva (?embed), OneDrive/SharePoint, file .pptx HTTPS (Office Viewer), maupun URL embed HTTPS lainnya.';
        activeCb.checked = !!item.is_active;

        modal.classList.remove('hidden');
    }

    function closeEmbedModal() {
        document.getElementById('embedModal').classList.add('hidden');
    }

    function openManualModal() {
        document.getElementById('manualModal').classList.remove('hidden');
    }

    // Client-side instant auto-filter
    (function () {
        const input = document.getElementById('tutorialQuickSearch');
        const cards = document.querySelectorAll('.tutorial-card');
        if (!input || !cards.length) return;
        input.addEventListener('input', function () {
            const q = input.value.trim().toLowerCase();
            cards.forEach((card) => {
                const hay = card.getAttribute('data-search') || '';
                card.style.display = (q === '' || hay.includes(q)) ? '' : 'none';
            });
        });
    })();

    // Close modals with Escape
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (!document.getElementById('viewerModal').classList.contains('hidden')) closeViewerModal();
            const em = document.getElementById('embedModal');
            if (em && !em.classList.contains('hidden')) closeEmbedModal();
            const mm = document.getElementById('manualModal');
            if (mm && !mm.classList.contains('hidden')) mm.classList.add('hidden');
            const sh = document.getElementById('syncHistoryModal');
            if (sh && !sh.classList.contains('hidden')) sh.classList.add('hidden');
        }
    });
</script>
@endsection
