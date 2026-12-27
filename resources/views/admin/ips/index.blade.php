@extends('admin.layout')
@section('title', 'Sécurité IPS')
@section('eyebrow', 'Prévention d’intrusion (IPS)')
@section('content')
    <div class="page-heading">
        <div>
            <h1>Sécurité IPS &amp; Journal d’intrusion</h1>
            <p>Détection automatique (SQLi, XSS, Path Traversal, scans sensibles, password spraying) et blocage d’adresses IP en temps réel.</p>
        </div>
        <form method="POST" action="{{ route('admin.ips.purge') }}" onsubmit="return confirm('Purger les événements IPS de plus de 30 jours ?')">
            @csrf
            <button class="btn btn-secondary">Purger &gt; 30 jours</button>
        </form>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px;margin-bottom:18px">
        <div class="stat-card">
            <div class="stat-label">IPs actuellement bloquées</div>
            <div class="stat-value" style="color:{{ $stats['active_blocks'] > 0 ? '#b91c1c' : '#0A2A5E' }}">{{ $stats['active_blocks'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Alertes IPS (24 h)</div>
            <div class="stat-value">{{ $stats['alerts_24h'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Requêtes bloquées (24 h)</div>
            <div class="stat-value" style="color:#0A2A5E">{{ $stats['blocked_24h'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Échecs connexion (24 h)</div>
            <div class="stat-value">{{ $stats['failed_logins_24h'] }}</div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,360px),1fr));gap:18px;margin-bottom:20px">
        <form method="POST" action="{{ route('admin.ips.block') }}" class="panel">
            @csrf
            <div class="panel-head"><div class="panel-title">Bloquer une adresse IP manuellement</div></div>
            <div class="panel-body" style="display:grid;gap:12px">
                <div class="form-grid">
                    <div class="field">
                        <label for="ip_address">Adresse IP *</label>
                        <input id="ip_address" name="ip_address" class="input" placeholder="Ex. 192.168.1.50" value="{{ old('ip_address') }}" required>
                    </div>
                    <div class="field">
                        <label for="duration_minutes">Durée (minutes)</label>
                        <input id="duration_minutes" name="duration_minutes" type="number" min="1" class="input" placeholder="Vide = permanent" value="{{ old('duration_minutes', 60) }}">
                    </div>
                    <div class="field wide">
                        <label for="reason">Motif du blocage *</label>
                        <input id="reason" name="reason" class="input" placeholder="Ex. Tentatives répétées d’intrusion" value="{{ old('reason') }}" required>
                    </div>
                </div>
                <button class="btn btn-primary">Bloquer cette IP</button>
            </div>
        </form>

        <div class="panel">
            <div class="panel-head"><div class="panel-title">Liste des adresses IP bloquées ({{ $blockedIps->count() }})</div></div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>IP</th><th>Motif</th><th>Expiration</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        @forelse($blockedIps as $entry)
                            <tr>
                                <td class="table-primary">{{ $entry->ip_address }}</td>
                                <td>{{ $entry->reason }}</td>
                                <td>
                                    @if(! $entry->isActive())
                                        <span class="badge badge-gray">Expiré</span>
                                    @elseif($entry->blocked_until)
                                        <span class="badge badge-orange">{{ $entry->blocked_until->format('d/m/Y H:i') }}</span>
                                    @else
                                        <span class="badge badge-red">Permanent</span>
                                    @endif
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('admin.ips.unblock', $entry) }}">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-secondary btn-small">Débloquer</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty-state">Aucune adresse IP bloquée.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.ips.index') }}" class="panel" style="margin-bottom:16px">
        <div class="panel-body" style="display:flex;gap:12px;flex-wrap:wrap;align-items:end">
            <div class="field" style="min-width:190px">
                <label for="filter_ip">Adresse IP</label>
                <input id="filter_ip" name="ip" class="input" value="{{ $filters['ip'] }}" placeholder="Ex. 127.0.0.1">
            </div>
            <div class="field" style="min-width:210px">
                <label for="filter_type">Type d’événement</label>
                <select id="filter_type" name="type" class="input">
                    <option value="">Tous les types</option>
                    @foreach($eventTypes as $key => $label)
                        <option value="{{ $key }}" @selected($filters['type'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" style="min-width:160px">
                <label for="filter_severity">Gravité</label>
                <select id="filter_severity" name="severity" class="input">
                    <option value="">Toutes</option>
                    <option value="critical" @selected($filters['severity'] === 'critical')>Critique</option>
                    <option value="high" @selected($filters['severity'] === 'high')>Élevée</option>
                    <option value="medium" @selected($filters['severity'] === 'medium')>Moyenne</option>
                    <option value="low" @selected($filters['severity'] === 'low')>Faible</option>
                </select>
            </div>
            <div style="display:flex;gap:8px">
                <button class="btn btn-primary">Filtrer</button>
                @if($filters['ip'] !== '' || $filters['type'] !== '' || $filters['severity'] !== '')
                    <a href="{{ route('admin.ips.index') }}" class="btn btn-secondary">Réinitialiser</a>
                @endif
            </div>
        </div>
    </form>

    <div class="panel">
        <div class="panel-head"><div class="panel-title">Journal des événements de sécurité ({{ $events->total() }})</div></div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>IP</th>
                        <th>Type</th>
                        <th>Gravité</th>
                        <th>Requête</th>
                        <th>Détails</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($events as $event)
                        <tr>
                            <td style="white-space:nowrap">{{ $event->created_at?->format('d/m/Y H:i:s') }}</td>
                            <td class="table-primary">{{ $event->ip_address }}@if($event->user)<div class="table-muted">{{ $event->user->email }}</div>@endif</td>
                            <td>{{ $event->typeLabel() }}</td>
                            <td><span class="badge {{ $event->severityBadgeClass() }}">{{ strtoupper($event->severity) }}</span></td>
                            <td><code>{{ $event->method }} {{ $event->path }}</code></td>
                            <td>{{ $event->details ?: '—' }}</td>
                            <td>
                                @if($event->blocked)
                                    <span class="badge badge-red">Bloqué</span>
                                @else
                                    <span class="badge badge-gray">Journalisé</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">Aucun événement de sécurité enregistré.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $events->links() }}</div>
    </div>
@endsection
