@php
    $currentUser = auth()->user();
    $isSuperAdmin = $currentUser?->isSuperAdmin() ?? false;
    $sidebarPendingCount = $pendingCount ?? $pendingUsersCount ?? ($isSuperAdmin ? \App\Models\User::query()->where('status', \App\Models\User::STATUS_PENDING)->count() : 0);
    $showDashboardActions = $showDashboardActions ?? false;
@endphp

<!-- Mobile Backdrop -->
<div
    id="sidebarBackdrop"
    onclick="toggleSidebar(false)"
    class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-xs hidden lg:hidden"
></div>

<!-- Sidebar -->
<aside
    id="appSidebar"
    class="fixed inset-y-0 left-0 z-50 w-72 bg-slate-900 text-slate-100 flex flex-col transform -translate-x-full lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen transition-transform duration-200 ease-out shrink-0 border-r border-slate-800"
>
    <!-- Brand -->
    <div class="px-5 py-5 border-b border-slate-800 flex items-center justify-between gap-2">
        <a href="{{ route('reklames.dashboard') }}" class="flex items-center gap-3.5 min-w-0">
            <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 text-white flex items-center justify-center shadow-md shadow-blue-600/25 shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
            <div class="min-w-0">
                <div class="text-base font-extrabold tracking-tight text-white truncate">VISUAL DASHBOARD</div>
                <div class="text-xs text-slate-300 truncate">Lokasi Reklame PUPR</div>
            </div>
        </a>

        <button
            type="button"
            onclick="toggleSidebar(false)"
            class="lg:hidden p-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800 cursor-pointer"
            aria-label="Tutup menu"
        >
            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 px-4 py-5 space-y-7 overflow-y-auto">
        <!-- Menu Utama (Kedua Role) -->
        <div class="space-y-2">
            <div class="px-3 text-xs font-bold uppercase tracking-wider text-slate-400">
                Menu Utama
            </div>

            <a
                href="{{ route('reklames.dashboard') }}"
                class="flex items-center gap-3.5 px-3.5 py-3 rounded-xl text-[15px] font-semibold transition {{ request()->routeIs('reklames.dashboard') ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/30' : 'text-slate-200 hover:bg-slate-800 hover:text-white' }}"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                </svg>
                <span>Peta Lokasi Reklame</span>
            </a>

            @if ($showDashboardActions)
                <button
                    type="button"
                    id="syncSheetBtn"
                    class="w-full flex items-center gap-3.5 px-3.5 py-3 rounded-xl text-[15px] font-semibold text-emerald-300 hover:bg-emerald-500/15 hover:text-emerald-200 transition cursor-pointer text-left"
                >
                    <svg id="syncSheetIcon" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span id="syncSheetText">Perbarui Data Sheet</span>
                </button>

                <button
                    type="button"
                    id="openAddModalBtn"
                    class="w-full flex items-center gap-3.5 px-3.5 py-3 rounded-xl text-[15px] font-semibold text-slate-200 hover:bg-slate-800 hover:text-white transition cursor-pointer text-left"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Tambah Titik Baru</span>
                </button>
            @endif
        </div>

        <!-- Menu Administrasi (Khusus Super Admin) -->
        @if ($isSuperAdmin)
            <div class="space-y-2">
                <div class="px-3 text-xs font-bold uppercase tracking-wider text-slate-400">
                    Menu Super Admin
                </div>

                <a
                    href="{{ route('admin.users.index') }}"
                    class="flex items-center justify-between gap-2 px-3.5 py-3 rounded-xl text-[15px] font-semibold transition {{ request()->routeIs('admin.users.*') ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/30' : 'text-slate-200 hover:bg-slate-800 hover:text-white' }}"
                >
                    <span class="flex items-center gap-3.5 min-w-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                        <span class="truncate">Kelola Akun Petugas</span>
                    </span>
                    @if ($sidebarPendingCount > 0)
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-400 text-slate-950 shrink-0">
                            {{ $sidebarPendingCount }}
                        </span>
                    @endif
                </a>

                <a
                    href="{{ route('admin.activity-logs') }}"
                    class="flex items-center gap-3.5 px-3.5 py-3 rounded-xl text-[15px] font-semibold transition {{ request()->routeIs('admin.activity-logs') ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/30' : 'text-slate-200 hover:bg-slate-800 hover:text-white' }}"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                    </svg>
                    <span>Catatan Aktivitas</span>
                </a>
            </div>
        @endif
    </nav>

    <!-- User Profile & Logout -->
    <div class="p-4 border-t border-slate-800 bg-slate-950/40 space-y-3">
        <div class="flex items-center gap-3 px-1">
            <div class="w-10 h-10 rounded-full {{ $isSuperAdmin ? 'bg-indigo-500/25 text-indigo-200 border border-indigo-400/40' : 'bg-emerald-500/25 text-emerald-200 border border-emerald-400/40' }} flex items-center justify-center font-bold text-base shrink-0">
                {{ mb_strtoupper(mb_substr($currentUser?->name ?? 'U', 0, 1)) }}
            </div>
            <div class="min-w-0 flex-1">
                <div class="text-sm font-bold text-white truncate">{{ $currentUser?->name }}</div>
                <div class="text-xs text-slate-300 truncate">{{ $currentUser?->email }}</div>
                <span class="inline-flex items-center mt-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $isSuperAdmin ? 'bg-indigo-500/25 text-indigo-200 border border-indigo-400/30' : 'bg-emerald-500/25 text-emerald-200 border border-emerald-400/30' }}">
                    {{ $currentUser?->roleLabel() }}
                </span>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-rose-500/20 hover:bg-rose-500/30 text-rose-200 border border-rose-400/30 text-sm font-bold transition cursor-pointer"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                Keluar Akun
            </button>
        </form>
    </div>
</aside>

<script>
    window.toggleSidebar = function (open) {
        const sidebar = document.getElementById('appSidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        if (!sidebar || !backdrop) {
            return;
        }
        if (open) {
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
        } else {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
        }
    };
</script>
