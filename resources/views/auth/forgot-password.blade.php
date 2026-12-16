<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Kata Sandi - Enterprise Sales & Distribution</title>
    @include('partials.assets')
</head>
<body class="bg-slate-900 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-3xl p-8 shadow-2xl space-y-5">
        <div>
            <a href="{{ route('login') }}" class="text-xs font-bold text-blue-600 hover:underline">&larr; Kembali ke Login</a>
            <h1 class="text-xl font-extrabold text-slate-900 mt-3">Atur Ulang Kata Sandi</h1>
            <p class="text-xs text-slate-500 mt-1">Masukkan alamat email terdaftar untuk menerima tautan pengaturan ulang kata sandi.</p>
        </div>

        @if(session('success'))
            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs">
                {{ session('success') }}
                @if(session('dev_reset_url'))
                    <a href="{{ session('dev_reset_url') }}" class="block mt-2 font-bold text-blue-700 underline break-all">Buka Tautan Reset (Mode Lokal) &rarr;</a>
                @endif
            </div>
        @endif

        @if($errors->any())
            <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">{{ $errors->first() }}</div>
        @endif

        <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="nama@perusahaan.co.id"
                       class="w-full px-4 py-2.5 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-blue-600 focus:outline-none">
            </div>
            <button type="submit" class="w-full py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm transition">
                Kirim Tautan Reset &rarr;
            </button>
        </form>
    </div>
</body>
</html>
