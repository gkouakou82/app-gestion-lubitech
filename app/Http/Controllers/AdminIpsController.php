<?php

namespace App\Http\Controllers;

use App\Models\BlockedIp;
use App\Models\SecurityEvent;
use App\Services\IpsSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminIpsController extends Controller
{
    public function __construct(private readonly IpsSecurityService $ips) {}

    public function index(Request $request): View
    {
        $type = trim((string) $request->query('type', ''));
        $severity = trim((string) $request->query('severity', ''));
        $ip = trim((string) $request->query('ip', ''));

        $events = SecurityEvent::with('user')
            ->when($type !== '', fn ($q) => $q->where('event_type', $type))
            ->when($severity !== '', fn ($q) => $q->where('severity', $severity))
            ->when($ip !== '', fn ($q) => $q->where('ip_address', 'like', "%{$ip}%"))
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        $blockedIps = BlockedIp::with('blockedBy')
            ->latest('updated_at')
            ->get();

        $since = now()->subDay();

        return view('admin.ips.index', [
            'events' => $events,
            'blockedIps' => $blockedIps,
            'stats' => [
                'active_blocks' => BlockedIp::active()->count(),
                'alerts_24h' => SecurityEvent::where('created_at', '>=', $since)->count(),
                'blocked_24h' => SecurityEvent::where('created_at', '>=', $since)->where('blocked', true)->count(),
                'failed_logins_24h' => SecurityEvent::where('created_at', '>=', $since)->whereIn('event_type', ['login_failed', 'login_throttled'])->count(),
            ],
            'filters' => [
                'type' => $type,
                'severity' => $severity,
                'ip' => $ip,
            ],
            'eventTypes' => SecurityEvent::TYPE_LABELS,
        ]);
    }

    public function block(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ip_address' => ['required', 'ip'],
            'reason' => ['required', 'string', 'max:255'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:525600'],
        ]);

        if ($data['ip_address'] === $request->ip()) {
            return back()->with('error', 'Vous ne pouvez pas bloquer votre propre adresse IP active.');
        }

        $minutes = isset($data['duration_minutes']) && $data['duration_minutes'] !== null
            ? (int) $data['duration_minutes']
            : null;

        $this->ips->blockIp($data['ip_address'], $data['reason'], $minutes, auth()->id());

        return back()->with('success', "L’adresse IP {$data['ip_address']} a été bloquée.");
    }

    public function unblock(BlockedIp $blockedIp): RedirectResponse
    {
        $ip = $blockedIp->ip_address;
        $this->ips->unblockIp($ip);

        return back()->with('success', "L’adresse IP {$ip} a été débloquée.");
    }

    public function purge(): RedirectResponse
    {
        $deleted = SecurityEvent::where('created_at', '<', now()->subDays(30))->delete();

        return back()->with('success', "{$deleted} événement(s) de plus de 30 jours purgé(s).");
    }
}
