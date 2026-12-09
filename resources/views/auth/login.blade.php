<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — Visual Dashboard Reklame</title>
    <link rel="icon" type="image/webp" href="{{ asset('images/logo-pupr.webp') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-100 via-amber-50/35 to-blue-100/50 text-slate-800 flex items-center justify-center p-4">

    <div class="w-full max-w-md space-y-5">
        <div class="text-center space-y-2">
            <img
                src="{{ asset('images/logo-pupr.webp') }}"
                alt="Logo PUPR"
                class="w-16 h-16 rounded-2xl object-cover mx-auto shadow-lg shadow-[#1B2D62]/20 border-2 border-[#1B2D62]/20"
            >
            <h1 class="text-2xl font-extrabold tracking-tight text-[#1B2D62]">VISUAL DASHBOARD</h1>
            <p class="text-base text-slate-600">Masuk untuk mengakses Peta Lokasi Reklame</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xl shadow-slate-200/60 p-6 sm:p-8 space-y-5">
            @if (session('status'))
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-semibold text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm font-semibold text-rose-700 space-y-1">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-bold text-slate-800 mb-1.5">Alamat Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        placeholder="nama@pupr.go.id"
                        class="w-full px-4 py-3 rounded-xl border border-slate-300 bg-slate-50/70 focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-500/15 outline-none text-base text-slate-900 transition"
                    >
                </div>

                <div>
                    <label for="password" class="block text-sm font-bold text-slate-800 mb-1.5">Kata Sandi (Password)</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        placeholder="••••••••"
                        class="w-full px-4 py-3 rounded-xl border border-slate-300 bg-slate-50/70 focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-500/15 outline-none text-base text-slate-900 transition"
                    >
                </div>

                <div class="flex items-center justify-between text-sm">
                    <label class="inline-flex items-center gap-2.5 text-slate-700 cursor-pointer select-none font-medium">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500" {{ old('remember') ? 'checked' : '' }}>
                        Ingat akun saya
                    </label>
                </div>

                <button
                    type="submit"
                    class="w-full py-3 px-4 rounded-xl bg-[#1B2D62] hover:bg-[#14224A] active:scale-[0.99] text-white font-bold text-base shadow-md shadow-[#1B2D62]/25 border-b-2 border-[#F6B60B] transition cursor-pointer"
                >
                    Masuk ke Dashboard
                </button>
            </form>

            <div class="pt-4 border-t border-slate-100 text-center text-sm text-slate-600">
                Belum punya akun petugas?
                <a href="{{ route('register') }}" class="font-bold text-[#1B2D62] hover:text-[#2A428A] ml-1">
                    Daftar sebagai Admin →
                </a>
            </div>
        </div>
    </div>

</body>
</html>

