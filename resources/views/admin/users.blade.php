<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User — Visual Dashboard Reklame</title>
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
                        <h1 class="text-base sm:text-lg font-extrabold tracking-tight text-slate-900">KELOLA USER &amp; PERSETUJUAN</h1>
                        <p class="text-xs text-slate-500">ACC pendaftar Admin baru, ubah role, dan reset password</p>
                    </div>
                </div>

                <button type="button" onclick="openAddUserModal()" class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition cursor-pointer shadow-sm">
                    + Tambah User
                </button>
            </div>
        </header>

        <main class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5 flex-1">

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

        <!-- Filter Tabs -->
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.users.index', ['status' => 'all']) }}" class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $statusFilter === 'all' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                Semua ({{ $pendingCount + $approvedCount + $rejectedCount }})
            </a>
            <a href="{{ route('admin.users.index', ['status' => 'pending']) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $statusFilter === 'pending' ? 'bg-amber-600 text-white' : 'bg-white text-amber-700 border border-amber-200 hover:bg-amber-50' }}">
                Menunggu ACC
                <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $statusFilter === 'pending' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-800' }}">{{ $pendingCount }}</span>
            </a>
            <a href="{{ route('admin.users.index', ['status' => 'approved']) }}" class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $statusFilter === 'approved' ? 'bg-emerald-600 text-white' : 'bg-white text-emerald-700 border border-emerald-200 hover:bg-emerald-50' }}">
                Disetujui ({{ $approvedCount }})
            </a>
            <a href="{{ route('admin.users.index', ['status' => 'rejected']) }}" class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $statusFilter === 'rejected' ? 'bg-rose-600 text-white' : 'bg-white text-rose-700 border border-rose-200 hover:bg-rose-50' }}">
                Ditolak ({{ $rejectedCount }})
            </a>
        </div>

        <!-- Users Table -->
        <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-600">
                        <tr>
                            <th class="px-5 py-3.5 font-bold">User</th>
                            <th class="px-5 py-3.5 font-bold">Role</th>
                            <th class="px-5 py-3.5 font-bold">Status</th>
                            <th class="px-5 py-3.5 font-bold">Terdaftar</th>
                            <th class="px-5 py-3.5 font-bold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($users as $user)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5">
                                    <div class="font-bold text-slate-900">
                                        {{ $user->name }}
                                        @if (auth()->id() === $user->id)
                                            <span class="ml-1 text-[10px] px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200 font-semibold">Anda</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-slate-500 font-mono">{{ $user->email }}</div>
                                </td>
                                <td class="px-5 py-3.5">
                                    @if (auth()->id() !== $user->id)
                                        <form method="POST" action="{{ route('admin.users.role', $user) }}" class="inline-flex items-center gap-1.5">
                                            @csrf
                                            @method('PATCH')
                                            <select name="role" onchange="this.form.submit()" class="px-2.5 py-1 rounded-lg border border-slate-300 text-xs font-semibold bg-white cursor-pointer">
                                                <option value="admin" {{ $user->isAdmin() ? 'selected' : '' }}>Admin</option>
                                                <option value="super_admin" {{ $user->isSuperAdmin() ? 'selected' : '' }}>Super Admin</option>
                                            </select>
                                        </form>
                                    @else
                                        <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                            {{ $user->roleLabel() }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    @if ($user->status === 'approved')
                                        <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Disetujui
                                        </span>
                                    @elseif ($user->status === 'pending')
                                        <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            Menunggu ACC
                                        </span>
                                    @else
                                        <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            Ditolak
                                        </span>
                                    @endif
                                    @if ($user->approver)
                                        <div class="text-[11px] text-slate-400 mt-0.5">Oleh: {{ $user->approver->name }}</div>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-500">
                                    {{ $user->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        @if ($user->status !== 'approved')
                                            <form method="POST" action="{{ route('admin.users.approve', $user) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer transition">
                                                    ACC
                                                </button>
                                            </form>
                                        @endif

                                        @if ($user->status !== 'rejected' && auth()->id() !== $user->id)
                                            <form method="POST" action="{{ route('admin.users.reject', $user) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-semibold cursor-pointer transition">
                                                    Tolak
                                                </button>
                                            </form>
                                        @endif

                                        <button
                                            type="button"
                                            onclick="openResetPasswordModal('{{ route('admin.users.reset-password', $user) }}', '{{ e($user->name) }}')"
                                            class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold cursor-pointer transition"
                                        >
                                            Reset Password
                                        </button>

                                        @if (auth()->id() !== $user->id)
                                            <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Hapus user {{ e($user->name) }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1.5 rounded-lg text-rose-600 hover:bg-rose-50 text-xs font-semibold cursor-pointer transition">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">
                                    Tidak ada user pada kategori ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        </main>
    </div>

    <!-- Add User Modal -->
    <div id="addUserModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                <h3 class="text-base font-bold text-slate-900">Tambah User Baru</h3>
                <button type="button" onclick="closeAddUserModal()" class="text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
            </div>
            <form method="POST" action="{{ route('admin.users.store') }}" class="p-5 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                    <input type="text" name="name" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm outline-none focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Email *</label>
                    <input type="email" name="email" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm outline-none focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Password (Min. 6 Karakter) *</label>
                    <input type="password" name="password" required minlength="6" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm outline-none focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Role *</label>
                    <select name="role" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm outline-none focus:border-blue-500 bg-white">
                        <option value="admin">Admin</option>
                        <option value="super_admin">Super Admin</option>
                    </select>
                </div>
                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" onclick="closeAddUserModal()" class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700 cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold cursor-pointer">Simpan User</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reset Password Modal -->
    <div id="resetPasswordModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                <h3 id="resetPasswordTitle" class="text-base font-bold text-slate-900">Reset Password</h3>
                <button type="button" onclick="closeResetPasswordModal()" class="text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
            </div>
            <form id="resetPasswordForm" method="POST" action="" class="p-5 space-y-4">
                @csrf
                @method('PATCH')
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Password Baru (Min. 6 Karakter) *</label>
                    <input type="password" name="password" required minlength="6" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm outline-none focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi Password Baru *</label>
                    <input type="password" name="password_confirmation" required minlength="6" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm outline-none focus:border-blue-500">
                </div>
                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" onclick="closeResetPasswordModal()" class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700 cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold cursor-pointer">Simpan Password</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddUserModal() {
            const m = document.getElementById('addUserModal');
            m.classList.remove('hidden');
            m.classList.add('flex');
        }
        function closeAddUserModal() {
            const m = document.getElementById('addUserModal');
            m.classList.add('hidden');
            m.classList.remove('flex');
        }
        function openResetPasswordModal(actionUrl, userName) {
            document.getElementById('resetPasswordForm').action = actionUrl;
            document.getElementById('resetPasswordTitle').textContent = `Reset Password — ${userName}`;
            const m = document.getElementById('resetPasswordModal');
            m.classList.remove('hidden');
            m.classList.add('flex');
        }
        function closeResetPasswordModal() {
            const m = document.getElementById('resetPasswordModal');
            m.classList.add('hidden');
            m.classList.remove('flex');
        }
    </script>
</body>
</html>

