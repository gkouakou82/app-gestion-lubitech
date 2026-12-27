<?php

namespace App\Http\Middleware;

use App\Services\IpsSecurityService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IpsProtection
{
    public function __construct(private readonly IpsSecurityService $ips) {}

    public function handle(Request $request, Closure $next): Response
    {
        $ip = (string) ($request->ip() ?: '0.0.0.0');

        if ($block = $this->ips->activeBlockFor($ip)) {
            $until = $block->blocked_until
                ? ' jusqu’au '.$block->blocked_until->format('d/m/Y H:i')
                : ' de manière permanente';

            return response(
                "Accès bloqué par le système de prévention d’intrusion (IPS){$until}. Motif : {$block->reason}",
                403,
                ['Content-Type' => 'text/plain; charset=UTF-8']
            );
        }

        if ($threat = $this->ips->inspectRequest($request)) {
            $this->ips->recordEvent(
                $request,
                $threat['type'],
                $threat['severity'],
                $threat['details'],
                blocked: true,
                addStrike: true
            );

            return response(
                'Requête bloquée par le système de prévention d’intrusion (IPS).',
                403,
                ['Content-Type' => 'text/plain; charset=UTF-8']
            );
        }

        $response = $next($request);

        if ($response->getStatusCode() === 403 && ! $request->routeIs('admin.ips.*')) {
            $this->ips->recordEvent(
                $request,
                'access_denied',
                'low',
                'Tentative d’accès à une ressource non autorisée (HTTP 403).',
                blocked: true,
                addStrike: false
            );
        }

        return $response;
    }
}
