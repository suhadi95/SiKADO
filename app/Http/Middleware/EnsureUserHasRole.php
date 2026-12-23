<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();
        $expected = UserRole::tryFrom($role);

        $hasAccess = match ($expected) {
            UserRole::Admin => $user->isAdmin(),
            UserRole::Dosen => $user->isDosen(),
            default => false,
        };

        if (! $user || ! $expected || ! $hasAccess) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}
