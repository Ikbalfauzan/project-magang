<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): View
    {
        $statusFilter = (string) $request->query('status', 'all');

        $usersQuery = User::query()
            ->with('approver')
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'approved' THEN 1 ELSE 2 END")
            ->latest();

        if (in_array($statusFilter, [User::STATUS_PENDING, User::STATUS_APPROVED, User::STATUS_REJECTED], true)) {
            $usersQuery->where('status', $statusFilter);
        }

        return view('admin.users', [
            'users' => $usersQuery->get(),
            'statusFilter' => $statusFilter,
            'pendingCount' => User::query()->where('status', User::STATUS_PENDING)->count(),
            'approvedCount' => User::query()->where('status', User::STATUS_APPROVED)->count(),
            'rejectedCount' => User::query()->where('status', User::STATUS_REJECTED)->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN])],
        ]);

        $created = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'status' => User::STATUS_APPROVED,
            'approved_at' => now(),
            'approved_by' => $request->user()?->id,
        ]);

        $this->logger->log(
            'user_create',
            "Menambahkan user baru {$created->name} ({$created->email}) sebagai {$created->roleLabel()}",
            $request->user(),
            $request
        );

        return back()->with('status', "User {$created->name} berhasil ditambahkan dan langsung aktif.");
    }

    public function approve(Request $request, User $user): RedirectResponse
    {
        $user->update([
            'status' => User::STATUS_APPROVED,
            'approved_at' => now(),
            'approved_by' => $request->user()?->id,
        ]);

        $this->logger->log(
            'user_approve',
            "Menyetujui (ACC) akun {$user->name} ({$user->email}) sebagai {$user->roleLabel()}",
            $request->user(),
            $request
        );

        return back()->with('status', "Akun {$user->name} berhasil di-ACC dan kini bisa login.");
    }

    public function reject(Request $request, User $user): RedirectResponse
    {
        if ($request->user()?->id === $user->id) {
            return back()->withErrors(['user' => 'Anda tidak dapat menolak akun Anda sendiri.']);
        }

        $user->update([
            'status' => User::STATUS_REJECTED,
        ]);

        $this->logger->log(
            'user_reject',
            "Menolak / menonaktifkan akun {$user->name} ({$user->email})",
            $request->user(),
            $request
        );

        return back()->with('status', "Akun {$user->name} ditandai sebagai Ditolak.");
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        if ($request->user()?->id === $user->id) {
            return back()->withErrors(['user' => 'Anda tidak dapat mengubah role akun Anda sendiri.']);
        }

        $validated = $request->validate([
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN])],
        ]);

        $oldRole = $user->roleLabel();
        $user->update(['role' => $validated['role']]);

        $this->logger->log(
            'user_role_change',
            "Mengubah role {$user->name} ({$user->email}) dari {$oldRole} menjadi {$user->roleLabel()}",
            $request->user(),
            $request
        );

        return back()->with('status', "Role {$user->name} berhasil diubah menjadi {$user->roleLabel()}.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        $this->logger->log(
            'user_reset_password',
            "Mereset password akun {$user->name} ({$user->email})",
            $request->user(),
            $request
        );

        return back()->with('status', "Password {$user->name} berhasil direset.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()?->id === $user->id) {
            return back()->withErrors(['user' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        $name = $user->name;
        $email = $user->email;
        $user->delete();

        $this->logger->log(
            'user_delete',
            "Menghapus akun {$name} ({$email})",
            $request->user(),
            $request
        );

        return back()->with('status', "Akun {$name} berhasil dihapus.");
    }
}

