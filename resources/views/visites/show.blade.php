@extends('visites.layout')
@section('title', 'Détail de la visite — '.$visit->client->name)
@section('visites_content')
    <div class="stock-header">
        <div>
            <h1>Visite du {{ $visit->visit_date->format('d/m/Y') }} — {{ $visit->client->name }}</h1>
            <p>{{ $visit->locationLabel() }} · Vendeur : {{ $visit->vendeur?->name ?? '—' }}</p>
        </div>
        <div class="row-actions no-print">
            <button type="button" class="btn btn-secondary" onclick="window.print()">🖨 Imprimer</button>
            <a href="{{ route('visites.pdf', $visit) }}" class="btn btn-primary">↓ Imprimer / PDF</a>
            <a href="{{ route('visites.client', $visit->client) }}" class="btn btn-secondary">Fiche client</a>
            @if(auth()->user()->canSubmenuAction('visites.list', 'modifier'))
                <a href="{{ route('visites.edit', $visit) }}" class="btn btn-secondary">Modifier</a>
            @endif
            @if(! $visit->is_validated && auth()->user()->canSubmenuAction('visites.list', 'valider'))
                <form method="POST" action="{{ route('visites.validate', $visit) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">✓ Valider la visite</button>
                </form>
            @endif
            <a href="{{ route('visites.index') }}" class="btn btn-secondary">← Retour</a>
        </div>
    </div>

    <div class="dashboard-panels">
        <div class="panel">
            <div class="panel-head"><div class="panel-title">Informations de la visite</div></div>
            <div class="panel-body" style="display:grid;gap:10px;font-size:13px">
                <div class="summary-row"><span>Client</span><strong><a href="{{ route('visites.client', $visit->client) }}" style="color:#0A2A5E">{{ $visit->client->name }}</a></strong></div>
                <div class="summary-row"><span>Type client</span><strong>{{ $visit->client_type === 'prospect' ? '🔵 Prospect' : '🟢 Client récurrent' }}</strong></div>
                <div class="summary-row"><span>Interlocuteur</span><strong>{{ $visit->interlocutor_name }}{{ $visit->interlocutor_role ? ' ('.$visit->interlocutor_role.')' : '' }}</strong></div>
                <div class="summary-row"><span>Téléphone interlocuteur</span><strong>{{ $visit->interlocutor_phone ?: '—' }}</strong></div>
                <div class="summary-row"><span>Lieu / Canal</span><strong>{{ $visit->locationLabel() }}</strong></div>
                <div class="summary-row"><span>Motif</span><strong>{{ $visit->motifLabel() }}</strong></div>
                <div class="summary-row"><span>Statut offre</span><strong>{{ $visit->offerStatusLabel() }}</strong></div>
                <div class="summary-row"><span>Validation</span><strong>{{ $visit->is_validated ? 'Validée par '.($visit->validatedBy?->name ?? 'Admin').' le '.$visit->validated_at?->format('d/m/Y') : 'En attente' }}</strong></div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><div class="panel-title">Compte rendu &amp; Prochaine action</div></div>
            <div class="panel-body" style="display:grid;gap:16px">
                <div>
                    <div class="table-muted" style="margin-bottom:6px;text-transform:uppercase;font-weight:700">Compte rendu de l’échange</div>
                    <div style="padding:14px;border-radius:10px;background:#f8fafc;border:1px solid #e2e8f0;white-space:pre-line;line-height:1.6;color:#17243b;font-size:13px">{{ $visit->report }}</div>
                </div>
                <div style="padding:14px;border-radius:10px;background:#fefce8;border:1px solid #fde047">
                    <div class="table-primary" style="color:#0A2A5E;margin-bottom:4px">Prochaine action / Relance</div>
                    <div style="font-size:12.5px;color:#334155">
                        <strong>Date :</strong> {{ $visit->next_action_date ? $visit->next_action_date->format('d/m/Y') : 'Aucune date définie' }}<br>
                        <strong>Action :</strong> {{ $visit->next_action_note ?: '—' }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="panel" style="margin-top:18px">
        <div class="panel-head" style="background:#0A2A5E;color:#fff;border-bottom:0">
            <div class="panel-title" style="color:#fff">Statut des offres en cours &amp; Proformas liées ({{ $clientProformas->count() }})</div>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>N° Proforma</th>
                        <th>Date</th>
                        <th>Réf. client</th>
                        <th>Montant HT</th>
                        <th>Total TTC</th>
                        <th>Statut offre</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($clientProformas as $proforma)
                        @php
                            $pPaid = $proforma->transaction !== null;
                            $pLabel = $pPaid ? 'Payée / Encaissée' : (\App\Models\Devis::STATUS_LABELS[$proforma->status] ?? ucfirst($proforma->status));
                            $pBadge = $pPaid ? 'badge-green' : ($proforma->status === 'accepte' ? 'badge-green' : ($proforma->status === 'refuse' ? 'badge-red' : 'badge-orange'));
                        @endphp
                        <tr>
                            <td class="table-primary"><a href="{{ route('devis.show', $proforma) }}" style="color:#0A2A5E;text-decoration:none">{{ $proforma->number }}</a></td>
                            <td>{{ $proforma->devis_date->format('d/m/Y') }}</td>
                            <td>{{ $proforma->reference_client ?: '—' }}</td>
                            <td>{{ number_format($proforma->subtotal, 0, ',', ' ') }} FCFA</td>
                            <td class="table-primary">{{ number_format($proforma->total, 0, ',', ' ') }} FCFA</td>
                            <td><span class="badge {{ $pBadge }}">{{ $pLabel }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">Aucune proforma enregistrée pour ce client.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
