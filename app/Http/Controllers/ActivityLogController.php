<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $actionFilter = trim((string) $request->query('action', ''));
        $search = trim((string) $request->query('q', ''));

        $logsQuery = ActivityLog::query()->latest();

        if ($actionFilter !== '') {
            $logsQuery->where('action', $actionFilter);
        }

        if ($search !== '') {
            $logsQuery->where(function ($q) use ($search): void {
                $q->where('user_name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $availableActions = ActivityLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return view('admin.activity-logs', [
            'logs' => $logsQuery->paginate(20)->withQueryString(),
            'actionFilter' => $actionFilter,
            'search' => $search,
            'availableActions' => $availableActions,
            'pendingCount' => User::query()->where('status', User::STATUS_PENDING)->count(),
        ]);
    }
}

