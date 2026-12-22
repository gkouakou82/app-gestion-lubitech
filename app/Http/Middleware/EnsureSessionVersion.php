<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSessionVersion
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if ($user->is_active === false) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Votre compte a été désactivé. Contactez un administrateur.');
        }

        $sessionVersion = $request->session()->get('auth_version');

        if ($sessionVersion === null && Auth::viaRemember()) {
            $request->session()->put('auth_version', (int) $user->auth_version);
        } elseif ((int) ($sessionVersion ?? 0) !== (int) $user->auth_version) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Votre session a été déconnectée. Veuillez vous reconnecter.');
        }

        if ($user->must_change_password && ! $request->routeIs('password.change.*', 'logout', 'logout.all')) {
            return redirect()->route('password.change.form');
        }

        return $next($request);
    }
}
