<?php

namespace App\Http\Middleware;

use App\Models\ModuleSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleEnabled
{
    public function handle(Request $request, Closure $next, string $moduleKey): Response
    {
        if (! ModuleSetting::isEnabled($moduleKey)) {
            abort(403, 'Ce module est actuellement désactivé par l’administrateur.');
        }

        return $next($request);
    }
}
