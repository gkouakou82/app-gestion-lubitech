@extends('visites.layout')
@section('title', 'Détail Client — '.$client->name)
@section('visites_content')
    <div class="stock-header">
        <div>
            <h1>{{ $client->name }}{{ $client->company ? ' — '.$client->company : '' }}</h1>
            <p>
                {{ $client->phone ?: 'Tél. non renseigné' }}
                @if($client->email) · {{ $client->email }} @endif
                @if($client->country) · {{ $client->country }} @endif
            </p>
        </div>
        <div class="row-actions">
            @if(auth()->user()->canSubmenuAction('visites.create', 'creer') || auth()->user()->canSubmenuAction('visites.list', 'creer'))
                <a href="{{ route('visites.create') }}" class="btn btn-primary">+ Nouvelle Visite</a>
            @endif
            <a href="{{ route('visites.index') }}" class="btn btn-secondary">← Liste des visites</a>
        </div>
    </div>

    <div class="dashboard-stats" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr))">
        <div class="stat-card">
            <div class="stat-label">Total visites</div>
            <div class="stat-value" style="color:#0A2A5E">{{ $visits->count() }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Proformas liées</div>
            <div class="stat-value" style="color:#055283">{{ $proformas->count() }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Offres en cours</div>
            <div class="stat-value" style="color:#b45309">{{ $activeOffers->count() }}</div>
        </div>
    </div>

    <div class="panel" style="margin-bottom:18px">
        <div class="panel-head" style="background:#0A2A5E;color:#fff;border-bottom:0">
            <div class="panel-title" style="color:#fff">Historique des visites ({{ $visits->count() }})</div>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Date</th><th>Type</th><th>Interlocuteur</th><th>Motif</th><th>Statut offre</th><th>Prochaine action</th><th>Vendeur</th><th></th></tr></thead>
                <tbody>
                    @forelse($visits as $v)
                        <tr>
                            <td class="table-primary">{{ $v->visit_date->format('d/m/Y') }}</td>
                            <td>{{ $v->client_type === 'prospect' ? '🔵 Prospect' : '🟢 Récurrent' }}</td>
                            <td>{{ $v->interlocutor_name }}{{ $v->interlocutor_role ? ' · '.$v->interlocutor_role : '' }}</td>
                            <td>{{ $v->motifLabel() }}</td>
                            <td><span class="badge badge-orange">{{ $v->offerStatusLabel() }}</span></td>
                            <td>{{ $v->next_action_date ? $v->next_action_date->format('d/m/Y').($v->next_action_note ? ' — '.$v->next_action_note : '') : '—' }}</td>
                            <td>{{ $v->vendeur?->name ?? '—' }}</td>
                            <td><a href="{{ route('visites.show', $v) }}" class="btn btn-secondary btn-small">Détail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-state">Aucune visite enregistrée pour ce client.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head" style="background:#0A2A5E;color:#fff;border-bottom:0">
            <div class="panel-title" style="color:#fff">Factures Proforma liées ({{ $proformas->count() }})</div>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Numéro</th><th>Date</th><th>Total TTC</th><th>Statut</th><th>Créée par</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse($proformas as $p)
                        <tr>
                            <td class="table-primary">{{ $p->number }}</td>
                            <td>{{ $p->devis_date->format('d/m/Y') }}</td>
                            <td class="table-primary">{{ number_format($p->total, 0, ',', ' ') }} FCFA</td>
                            <td><span class="badge badge-gray">{{ \App\Models\Devis::STATUS_LABELS[$p->status] ?? ucfirst($p->status) }}</span></td>
                            <td>{{ $p->createdBy?->name ?? '—' }}</td>
                            <td><a href="{{ route('devis.show', $p) }}" class="btn btn-secondary btn-small">Voir proforma</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">Aucune proforma liée à ce client.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
