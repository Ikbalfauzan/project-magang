<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsSuperAdmin
{
    /**
     * Restrict route access exclusively to Super Admin users.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isSuperAdmin()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akses ditolak. Fitur ini khusus untuk Super Admin.'], 403);
            }

            abort(403, 'Akses ditolak. Halaman ini khusus untuk Super Admin.');
        }

        return $next($request);
    }
}
