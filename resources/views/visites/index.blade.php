@extends('visites.layout')
@section('title', 'Gestion des Visites Clients')
@section('visites_content')
    <div class="stock-header">
        <div>
            <h1>Gestion des Visites Clients</h1>
            <p>Suivez les visites terrain, les prospects, les offres en cours et les relances commerciales.</p>
        </div>
        @if(auth()->user()->canSubmenuAction('visites.create', 'creer') || auth()->user()->canSubmenuAction('visites.list', 'creer'))
            <a href="{{ route('visites.create') }}" class="btn btn-primary">+ Nouvelle Visite</a>
        @endif
    </div>

    <div class="dashboard-stats" style="grid-template-columns:repeat(auto-fit,minmax(175px,1fr))">
        <div class="stat-card">
            <div class="stat-label">Visites ce mois</div>
            <div class="stat-value" style="color:#0A2A5E">{{ $stats['month_visits'] }}</div>
            <div class="stat-note">{{ $canViewAll ? 'Toute l’équipe' : 'Vos visites' }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Prospects visités</div>
            <div class="stat-value" style="color:#055283">{{ $stats['prospects_visited'] }}</div>
            <div class="stat-note">Nouveaux comptes</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Clients récurrents visités</div>
            <div class="stat-value" style="color:#15803d">{{ $stats['recurrent_visited'] }}</div>
            <div class="stat-note">Portefeuille actif</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Offres en négociation</div>
            <div class="stat-value" style="color:#b45309">{{ $stats['offers_negotiating'] }}</div>
            <div class="stat-note">À suivre de près</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Relances à faire aujourd’hui</div>
            <div class="stat-value" style="color:{{ $stats['followups_today'] > 0 ? '#b91c1c' : '#17243b' }}">{{ $stats['followups_today'] }}</div>
            <div class="stat-note">{{ now()->format('d/m/Y') }}</div>
        </div>
    </div>

    <form method="GET" action="{{ route('visites.index') }}" class="panel" style="margin-bottom:18px">
        <div class="panel-body" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;align-items:end">
            <div class="field">
                <label for="q">Recherche (client / interlocuteur)</label>
                <input id="q" name="q" type="text" class="input" value="{{ $filters['q'] }}" placeholder="Nom client, société, contact…">
            </div>
            @if($canViewAll)
                <div class="field">
                    <label for="vendeur_id">Vendeur</label>
                    <select id="vendeur_id" name="vendeur_id" class="input">
                        <option value="">Tous les vendeurs</option>
                        @foreach($vendeurs as $v)
                            <option value="{{ $v->id }}" @selected($filters['vendeur_id'] === $v->id)>{{ $v->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="field">
                <label for="client_type">Type client</label>
                <select id="client_type" name="client_type" class="input">
                    <option value="">Tous</option>
                    @foreach(\App\Models\ClientVisit::CLIENT_TYPES as $key => $label)
                        <option value="{{ $key }}" @selected($filters['client_type'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="offer_status">Statut offre</label>
                <select id="offer_status" name="offer_status" class="input">
                    <option value="">Tous</option>
                    @foreach(\App\Models\ClientVisit::OFFER_STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected($filters['offer_status'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="date_from">Du</label>
                <input id="date_from" name="date_from" type="date" class="input" value="{{ $filters['date_from'] }}">
            </div>
            <div class="field">
                <label for="date_to">Au</label>
                <input id="date_to" name="date_to" type="date" class="input" value="{{ $filters['date_to'] }}">
            </div>
            <div class="row-actions">
                <button type="submit" class="btn btn-primary">Filtrer</button>
                <a href="{{ route('visites.index') }}" class="btn btn-secondary">Réinitialiser</a>
            </div>
        </div>
    </form>

    <div class="panel">
        <div class="panel-head" style="background:#0A2A5E;color:#fff;border-bottom:0">
            <div class="panel-title" style="color:#fff">Liste des visites ({{ $visits->total() }})</div>
        </div>
        <div class="table-wrap">
            <table class="data-table stock-table">
                <thead>
                    <tr>
                        <th>Date visite</th>
                        <th>Client visité</th>
                        <th>Type client</th>
                        <th>Interlocuteur</th>
                        <th>Motif</th>
                        <th>Statut offre</th>
                        <th>Vendeur</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($visits as $visit)
                        @php
                            $offerBadge = match($visit->offer_status) {
                                'offre_acceptee' => 'badge-green',
                                'offre_refusee' => 'badge-red',
                                'en_negociation', 'offre_envoyee', 'en_attente' => 'badge-orange',
                                default => 'badge-gray',
                            };
                        @endphp
                        <tr>
                            <td>
                                <span class="table-primary">{{ $visit->visit_date->format('d/m/Y') }}</span>
                                <div class="table-muted">{{ $visit->locationLabel() }}</div>
                            </td>
                            <td>
                                <a href="{{ route('visites.client', $visit->client) }}" class="table-primary" style="color:#0A2A5E;text-decoration:none">
                                    {{ $visit->client->name }}
                                </a>
                                @if($visit->client->company)
                                    <div class="table-muted">{{ $visit->client->company }}</div>
                                @endif
                            </td>
                            <td>
                                @if($visit->client_type === 'prospect')
                                    <span class="badge badge-role-admin">🔵 Prospect</span>
                                @else
                                    <span class="badge badge-green">🟢 Client récurrent</span>
                                @endif
                            </td>
                            <td>
                                <div class="table-primary">{{ $visit->interlocutor_name }}</div>
                                <div class="table-muted">
                                    {{ $visit->interlocutor_role ?: '' }}{{ $visit->interlocutor_role && $visit->interlocutor_phone ? ' · ' : '' }}{{ $visit->interlocutor_phone ?: '' }}
                                </div>
                            </td>
                            <td>{{ $visit->motifLabel() }}</td>
                            <td>
                                <span class="badge {{ $offerBadge }}">{{ $visit->offerStatusLabel() }}</span>
                                @if($visit->next_action_date)
                                    <div class="table-muted">Relance : {{ $visit->next_action_date->format('d/m/Y') }}</div>
                                @endif
                            </td>
                            <td>
                                <div>{{ $visit->vendeur?->name ?? '—' }}</div>
                                @if($visit->is_validated)
                                    <span class="badge badge-green" style="margin-top:3px">Validée</span>
                                @endif
                            </td>
                            <td>
                                <div class="row-actions">
                                    <a href="{{ route('visites.show', $visit) }}" class="btn btn-secondary btn-small">Voir</a>
                                    <a href="{{ route('visites.pdf', $visit) }}" class="btn btn-secondary btn-small">PDF</a>
                                    @if(auth()->user()->canSubmenuAction('visites.list', 'modifier'))
                                        <a href="{{ route('visites.edit', $visit) }}" class="btn btn-secondary btn-small">Modifier</a>
                                    @endif
                                    @if(auth()->user()->canSubmenuAction('visites.list', 'supprimer'))
                                        <form method="POST" action="{{ route('visites.destroy', $visit) }}" onsubmit="return confirm('Supprimer cette visite ?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-small">Supprimer</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-state">Aucune visite enregistrée pour ces critères.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $visits->links() }}</div>
    </div>
@endsection
