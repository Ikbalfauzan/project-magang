<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Terhapus — Visual Dashboard Reklame</title>
    <link rel="icon" type="image/webp" href="{{ asset('images/logo-pupr.webp') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', ui-monospace, monospace; }
    </style>
</head>
<body class="bg-slate-100/80 text-slate-800 antialiased min-h-screen flex">

    @include('partials.sidebar')

    <div class="flex-1 min-w-0 flex flex-col">
        <!-- Slim Top Header -->
        <header class="bg-white/95 backdrop-blur-md border-b-2 border-[#F6B60B]/70 sticky top-0 z-20 shadow-2xs">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        onclick="toggleSidebar(true)"
                        class="lg:hidden p-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-[#1B2D62] cursor-pointer"
                        aria-label="Buka menu"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <div>
                        <h1 class="text-lg font-extrabold tracking-tight text-slate-900">DATA REKLAME TERHAPUS (ARSIP SHEET)</h1>
                        <p class="text-sm text-slate-500">Daftar data Google Sheet yang dihapus dari peta — dapat dipulihkan kembali</p>
                    </div>
                </div>
            </div>
        </header>

        <main class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5 flex-1">

            @if (session('status'))
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-semibold text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            <div class="rounded-xl bg-blue-50 border border-blue-200 px-4 py-3 text-sm text-blue-900">
                Data reklame yang berasal dari Google Sheet dan dihapus di website otomatis disimpan di sini agar <strong>tidak muncul kembali saat Auto-Sync berjalan</strong>. Klik tombol <strong>Pulihkan ke Peta</strong> jika ingin menampilkannya lagi.
            </div>

            <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-600">
                            <tr>
                                <th class="px-5 py-3.5 font-bold">Pemilik &amp; No. Resi</th>
                                <th class="px-5 py-3.5 font-bold">Ukuran</th>
                                <th class="px-5 py-3.5 font-bold">Koordinat</th>
                                <th class="px-5 py-3.5 font-bold">Dihapus Oleh</th>
                                <th class="px-5 py-3.5 font-bold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($archivedReklames as $item)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-5 py-3.5">
                                        <div class="font-bold text-slate-900">{{ $item->owner_name }}</div>
                                        @if ($item->external_key)
                                            <span class="inline-block mt-1 px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200 font-mono text-xs font-semibold">
                                                {{ $item->external_key }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-700">{{ $item->size }}</td>
                                    <td class="px-5 py-3.5 font-mono text-xs text-slate-600">
                                        {{ sprintf('%.6f, %.6f', $item->latitude, $item->longitude) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-xs text-slate-600">
                                        <div class="font-semibold text-slate-800">{{ $item->hiddenByUser?->name ?? '-' }}</div>
                                        <div>{{ $item->hidden_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</div>
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        <form method="POST" action="{{ route('admin.archived-reklames.restore', $item) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer transition shadow-2xs">
                                                Pulihkan ke Peta
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">
                                        Belum ada data reklame yang dihapus.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

</body>
</html>

