<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Admin — Visual Dashboard Reklame</title>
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
            <h1 class="text-2xl font-extrabold tracking-tight text-[#1B2D62]">PENDAFTARAN ADMIN</h1>
            <p class="text-base text-slate-600">Buat akun Admin untuk mengakses Peta Lokasi Reklame</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xl shadow-slate-200/60 p-6 sm:p-8 space-y-5">
            <div class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-900">
                <strong class="block font-bold mb-0.5">Memerlukan Persetujuan Super Admin</strong>
                Akun yang didaftarkan otomatis menjadi <strong>Admin</strong> dan baru bisa masuk setelah disetujui (ACC) oleh <strong>Super Admin</strong>.
            </div>

            @if ($errors->any())
                <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm font-semibold text-rose-700 space-y-1">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('register.post') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="name" class="block text-sm font-bold text-slate-800 mb-1.5">Nama Lengkap</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        autofocus
                        placeholder="Contoh: Budi Santoso"
                        class="w-full px-4 py-3 rounded-xl border border-slate-300 bg-slate-50/70 focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-500/15 outline-none text-base text-slate-900 transition"
                    >
                </div>

                <div>
                    <label for="email" class="block text-sm font-bold text-slate-800 mb-1.5">Alamat Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        placeholder="nama@pupr.go.id"
                        class="w-full px-4 py-3 rounded-xl border border-slate-300 bg-slate-50/70 focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-500/15 outline-none text-base text-slate-900 transition"
                    >
                </div>

                <div>
                    <label for="password" class="block text-sm font-bold text-slate-800 mb-1.5">Kata Sandi (Min. 6 Karakter)</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        placeholder="••••••••"
                        class="w-full px-4 py-3 rounded-xl border border-slate-300 bg-slate-50/70 focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-500/15 outline-none text-base text-slate-900 transition"
                    >
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-bold text-slate-800 mb-1.5">Ulangi Kata Sandi</label>
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        required
                        placeholder="••••••••"
                        class="w-full px-4 py-3 rounded-xl border border-slate-300 bg-slate-50/70 focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-500/15 outline-none text-base text-slate-900 transition"
                    >
                </div>

                <button
                    type="submit"
                    class="w-full py-3 px-4 rounded-xl bg-[#1B2D62] hover:bg-[#14224A] active:scale-[0.99] text-white font-bold text-base shadow-md shadow-[#1B2D62]/25 border-b-2 border-[#F6B60B] transition cursor-pointer"
                >
                    Daftar Sekarang
                </button>
            </form>

            <div class="pt-4 border-t border-slate-100 text-center text-sm text-slate-600">
                Sudah punya akun yang aktif?
                <a href="{{ route('login') }}" class="font-bold text-[#1B2D62] hover:text-[#2A428A] ml-1">
                    ← Kembali ke Halaman Login
                </a>
            </div>
        </div>
    </div>

</body>
</html>

