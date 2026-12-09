<?php

namespace App\Http\Controllers;

use App\Models\Reklame;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArchivedReklameController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(): View
    {
        return view('admin.archived-reklames', [
            'archivedReklames' => Reklame::query()
                ->with('hiddenByUser')
                ->where('is_hidden', true)
                ->latest('hidden_at')
                ->get(),
            'pendingCount' => User::query()->where('status', User::STATUS_PENDING)->count(),
        ]);
    }

    public function restore(Request $request, Reklame $reklame): RedirectResponse
    {
        $reklame->update([
            'is_hidden' => false,
            'hidden_at' => null,
            'hidden_by' => null,
        ]);

        $resi = $reklame->external_key ? " ({$reklame->external_key})" : '';
        $this->logger->log(
            'reklame_restore',
            "Memulihkan kembali data reklame milik {$reklame->owner_name}{$resi}",
            $request->user(),
            $request
        );

        return back()->with('status', "Data reklame milik {$reklame->owner_name} berhasil dipulihkan ke peta.");
    }
}

