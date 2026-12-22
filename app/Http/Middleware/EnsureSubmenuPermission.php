<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSubmenuPermission
{
    public function handle(Request $request, Closure $next, string ...$keys): Response
    {
        $user = $request->user();

        if (! $user || ! $user->canAccessAnySubmenu($keys)) {
            abort(403, 'Accès non autorisé');
        }

        return $next($request);
    }
}
