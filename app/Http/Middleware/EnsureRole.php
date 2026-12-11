<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RBAC sederhana: route()->middleware('role:dosen') atau 'role:dosen,koordinator'.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (! $user || ! in_array($user->role, $roles, true)) {
            abort(403, 'Halaman ini tidak tersedia untuk peran Anda.');
        }
        return $next($request);
    }
}
