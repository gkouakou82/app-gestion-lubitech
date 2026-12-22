<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || (! ($user->is_admin ?? false) && $user->role !== 'admin')) {
            return redirect('/connexion')->with('error', 'Accès réservé');
        }

        return $next($request);
    }
}
