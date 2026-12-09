<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Aktivitas — Visual Dashboard Reklame</title>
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
                        <h1 class="text-base sm:text-lg font-extrabold tracking-tight text-slate-900">LOG AKTIVITAS SISTEM</h1>
                        <p class="text-xs text-slate-500">Riwayat aktivitas login, reklame, sinkronisasi, dan manajemen user</p>
                    </div>
                </div>
            </div>
        </header>

        <main class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5 flex-1">

        <!-- Filter Form -->
        <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4">
            <form method="GET" action="{{ route('admin.activity-logs') }}" class="flex flex-col sm:flex-row gap-3">
                <input
                    type="text"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nama user atau deskripsi aktivitas..."
                    class="flex-1 px-4 py-2 rounded-xl border border-slate-300 text-sm outline-none focus:border-blue-500"
                >
                <select name="action" class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white outline-none focus:border-blue-500">
                    <option value="">Semua Jenis Aksi</option>
                    @foreach ($availableActions as $act)
                        <option value="{{ $act }}" {{ $actionFilter === $act ? 'selected' : '' }}>{{ $act }}</option>
                    @endforeach
                </select>
                <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold cursor-pointer">
                    Filter
                </button>
                @if ($search !== '' || $actionFilter !== '')
                    <a href="{{ route('admin.activity-logs') }}" class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold text-center">
                        Reset
                    </a>
                @endif
            </form>
        </section>

        <!-- Logs Table -->
        <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-600">
                        <tr>
                            <th class="px-5 py-3.5 font-bold">Waktu</th>
                            <th class="px-5 py-3.5 font-bold">Pengguna</th>
                            <th class="px-5 py-3.5 font-bold">Aksi</th>
                            <th class="px-5 py-3.5 font-bold">Keterangan</th>
                            <th class="px-5 py-3.5 font-bold">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($logs as $log)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3 text-xs text-slate-500 whitespace-nowrap font-mono">
                                    {{ $log->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <div class="font-bold text-slate-900 text-xs">{{ $log->user_name }}</div>
                                    @if ($log->user_role)
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold mt-0.5 {{ $log->user_role === 'super_admin' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                                            {{ $log->user_role === 'super_admin' ? 'Super Admin' : 'Admin' }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <span class="inline-flex px-2.5 py-1 rounded-md text-[11px] font-mono font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                        {{ $log->action }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-700">
                                    {{ $log->description }}
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-400 font-mono whitespace-nowrap">
                                    {{ $log->ip_address ?? '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">
                                    Belum ada aktivitas yang tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50">
                    {{ $logs->links() }}
                </div>
            @endif
        </section>
        </main>
    </div>

</body>
</html>

