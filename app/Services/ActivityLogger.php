<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

class ActivityLogger
{
    /**
     * Record an audit log entry for an authenticated or specific user.
     */
    public function log(string $action, string $description, ?User $actor = null, ?Request $request = null): ActivityLog
    {
        $req = $request ?? request();
        $user = $actor ?? $req?->user();

        return ActivityLog::query()->create([
            'user_id' => $user?->id,
            'user_name' => $user?->name ?? 'Sistem',
            'user_role' => $user?->role,
            'action' => $action,
            'description' => $description,
            'ip_address' => $req?->ip(),
        ]);
    }
}

