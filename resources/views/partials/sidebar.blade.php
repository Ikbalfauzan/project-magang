@php
    $currentUser = auth()->user();
    $isSuperAdmin = $currentUser?->isSuperAdmin() ?? false;
    $sidebarPendingCount = $pendingCount ?? $pendingUsersCount ?? ($isSuperAdmin ? \App\Models\User::query()->where('status', \App\Models\User::STATUS_PENDING)->count() : 0);
    $sidebarArchivedCount = $archivedCount ?? ($isSuperAdmin ? \App\Models\Reklame::query()->where('is_hidden', true)->count() : 0);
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
    class="fixed inset-y-0 left-0 z-50 w-72 bg-[#1B2D62] text-slate-100 flex flex-col transform -translate-x-full lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen transition-transform duration-200 ease-out shrink-0 border-r border-[#2A3F7A]"
>
    <!-- Brand -->
    <div class="px-5 py-5 border-b border-[#2A3F7A] flex items-center justify-between gap-2">
        <a href="{{ route('reklames.dashboard') }}" class="flex items-center gap-3.5 min-w-0">
            <img
                src="{{ asset('images/logo-pupr.webp') }}"
                alt="Logo PUPR"
                class="w-11 h-11 rounded-xl object-cover border border-amber-400/60 shadow-md shrink-0"
            >
            <div class="min-w-0">
                <div class="text-base font-extrabold tracking-tight text-white truncate">VISUAL DASHBOARD</div>
                <div class="text-xs font-medium text-amber-300 truncate">Lokasi Reklame PUPR</div>
            </div>
        </a>

        <button
            type="button"
            onclick="toggleSidebar(false)"
            class="lg:hidden p-2 rounded-lg text-slate-200 hover:text-white hover:bg-[#253B7A] cursor-pointer"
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
            <div class="px-3 text-xs font-bold uppercase tracking-wider text-amber-200/80">
                Menu Utama
            </div>

            <div>
                <div class="flex items-center gap-1 rounded-xl transition {{ request()->routeIs('reklames.dashboard') ? 'bg-[#F6B60B] text-[#1B2D62] shadow-sm shadow-amber-500/25' : 'text-slate-100 hover:bg-[#253B7A] hover:text-white' }}">
                    <a
                        href="{{ route('reklames.dashboard') }}"
                        class="flex-1 flex items-center gap-3.5 px-3.5 py-3 text-[15px] font-semibold min-w-0"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                        </svg>
                        <span class="truncate">Peta Lokasi Reklame</span>
                    </a>
                    <button
                        type="button"
                        id="togglePetaSubfolderBtn"
                        aria-expanded="true"
                        aria-controls="petaSubfolderMenu"
                        title="Buka / Tutup Submenu Peta"
                        class="p-2.5 mr-1 rounded-lg hover:bg-black/15 transition cursor-pointer shrink-0"
                    >
                        <svg id="petaSubfolderChevron" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 transition-transform duration-200 rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                </div>

                <div id="petaSubfolderMenu" class="ml-5 pl-3 border-l border-[#344E96] space-y-1.5 mt-1.5">
                    @if ($showDashboardActions)
                        <button
                            type="button"
                            id="syncSheetBtn"
                            class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-[14px] font-semibold text-amber-300 hover:bg-[#F6B60B]/15 hover:text-amber-200 transition cursor-pointer text-left"
                        >
                            <svg id="syncSheetIcon" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            <span id="syncSheetText">Perbarui Data Sheet</span>
                        </button>

                        <button
                            type="button"
                            id="openAddModalBtn"
                            class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-[14px] font-semibold text-slate-100 hover:bg-[#253B7A] hover:text-white transition cursor-pointer text-left"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>Tambah Titik Baru</span>
                        </button>

                        <button
                            type="button"
                            id="openImportModalBtn"
                            class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-[14px] font-semibold text-slate-100 hover:bg-[#253B7A] hover:text-white transition cursor-pointer text-left"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5-5m0 0l5 5m-5-5v12" />
                            </svg>
                            <span>Import Sheet / File</span>
                        </button>
                    @else
                        <a
                            href="{{ route('reklames.dashboard', ['action' => 'sync']) }}"
                            class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-[14px] font-semibold text-amber-300 hover:bg-[#F6B60B]/15 hover:text-amber-200 transition"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            <span>Perbarui Data Sheet</span>
                        </a>

                        <a
                            href="{{ route('reklames.dashboard', ['action' => 'add']) }}"
                            class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-[14px] font-semibold text-slate-100 hover:bg-[#253B7A] hover:text-white transition"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>Tambah Titik Baru</span>
                        </a>

                        <a
                            href="{{ route('reklames.dashboard', ['action' => 'import']) }}"
                            class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-[14px] font-semibold text-slate-100 hover:bg-[#253B7A] hover:text-white transition"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5-5m0 0l5 5m-5-5v12" />
                            </svg>
                            <span>Import Sheet / File</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <!-- Menu Administrasi (Khusus Super Admin) -->
        @if ($isSuperAdmin)
            <div class="space-y-2">
                <div class="px-3 text-xs font-bold uppercase tracking-wider text-amber-200/80">
                    Menu Super Admin
                </div>

                <a
                    href="{{ route('admin.users.index') }}"
                    class="flex items-center justify-between gap-2 px-3.5 py-3 rounded-xl text-[15px] font-semibold transition {{ request()->routeIs('admin.users.*') ? 'bg-[#F6B60B] text-[#1B2D62] shadow-sm shadow-amber-500/25' : 'text-slate-100 hover:bg-[#253B7A] hover:text-white' }}"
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
                    href="{{ route('admin.archived-reklames.index') }}"
                    class="flex items-center justify-between gap-2 px-3.5 py-3 rounded-xl text-[15px] font-semibold transition {{ request()->routeIs('admin.archived-reklames.*') ? 'bg-[#F6B60B] text-[#1B2D62] shadow-sm shadow-amber-500/25' : 'text-slate-100 hover:bg-[#253B7A] hover:text-white' }}"
                >
                    <span class="flex items-center gap-3.5 min-w-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                        </svg>
                        <span class="truncate">Data Terhapus</span>
                    </span>
                    @if ($sidebarArchivedCount > 0)
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-700 text-slate-100 shrink-0">
                            {{ $sidebarArchivedCount }}
                        </span>
                    @endif
                </a>

                <a
                    href="{{ route('admin.activity-logs') }}"
                    class="flex items-center gap-3.5 px-3.5 py-3 rounded-xl text-[15px] font-semibold transition {{ request()->routeIs('admin.activity-logs') ? 'bg-[#F6B60B] text-[#1B2D62] shadow-sm shadow-amber-500/25' : 'text-slate-100 hover:bg-[#253B7A] hover:text-white' }}"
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
    <div class="p-4 border-t border-[#2A3F7A] bg-[#132047] space-y-3">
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

    (function () {
        const storageKey = 'sidebar_peta_subfolder_open';
        const toggleBtn = document.getElementById('togglePetaSubfolderBtn');
        const submenu = document.getElementById('petaSubfolderMenu');
        const chevron = document.getElementById('petaSubfolderChevron');
        if (!toggleBtn || !submenu || !chevron) {
            return;
        }

        function applyState(isOpen) {
            submenu.classList.toggle('hidden', !isOpen);
            chevron.classList.toggle('rotate-180', isOpen);
            toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        }

        let isOpen = localStorage.getItem(storageKey) !== 'false';
        applyState(isOpen);

        toggleBtn.addEventListener('click', function () {
            isOpen = !isOpen;
            localStorage.setItem(storageKey, isOpen ? 'true' : 'false');
            applyState(isOpen);
        });
    })();
</script>
