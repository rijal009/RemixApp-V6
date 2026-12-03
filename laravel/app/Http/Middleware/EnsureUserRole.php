<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isActive()) {
            abort(403, 'Akun Anda sedang dinonaktifkan oleh Administrator.');
        }

        if (! in_array($user->role, $roles, true)) {
            abort(403, 'Level akun Anda tidak memiliki izin untuk mengakses tindakan ini.');
        }

        return $next($request);
    }
}
