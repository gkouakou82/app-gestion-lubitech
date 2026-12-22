<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStockPermission
{
    public function handle(Request $request, Closure $next, string $ability = 'view'): Response
    {
        $user = $request->user();

        abort_unless($user && $user->hasStockPermission($ability), 403, 'Autorisation requise pour cette action de gestion de stock.');

        return $next($request);
    }
}
