@extends('proforma.layout')
@section('title', 'Tableau de bord Proforma')
@section('proforma_content')
    <div class="stock-header" style="flex-direction:column;align-items:flex-start;gap:12px">
        <div>
            <h1>Tableau de bord Proforma</h1>
            <p>Vue d’ensemble des factures proforma, montants HT, statuts et accès rapide aux clients et articles.</p>
        </div>
        <div class="row-actions">
            @if(auth()->user()->canSubmenuAction('proforma.create', 'creer'))
                <a href="{{ route('devis.create') }}" class="btn btn-primary">+ Nouvelle Proforma</a>
            @endif
            @if(auth()->user()->canSubmenuAction('proforma.clients', 'creer'))
                <a href="{{ route('clients.create') }}" class="btn btn-secondary">+ Nouveau Client</a>
            @endif
        </div>
    </div>

    <div class="dashboard-stats" style="grid-template-columns:repeat(auto-fit,minmax(190px,1fr))">
        <div class="stat-card">
            <div class="stat-label">Nombre total de proformas</div>
            <div class="stat-value">{{ number_format($totalProformas, 0, ',', ' ') }}</div>
            <div class="stat-note">{{ $clientsCount }} client(s) · {{ $productsCount }} article(s)</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Total montant HT</div>
            <div class="stat-value" style="font-size:21px;color:#0A2A5E">{{ number_format($totalAmountHt, 0, ',', ' ') }} <span style="font-size:11px">FCFA</span></div>
            <div class="stat-note">Total TTC : {{ number_format($totalAmountTtc, 0, ',', ' ') }} FCFA</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Proformas Brouillon</div>
            <div class="stat-value" style="color:#637087">{{ number_format($draftCount, 0, ',', ' ') }}</div>
            <div class="stat-note">{{ $sentCount }} envoyée(s)</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Proformas Validées</div>
            <div class="stat-value" style="color:#055283">{{ number_format($validatedCount, 0, ',', ' ') }}</div>
            <div class="stat-note">Acceptées en attente de paiement</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Proformas Payées</div>
            <div class="stat-value" style="color:#278151">{{ number_format($paidCount, 0, ',', ' ') }}</div>
            <div class="stat-note">Encaissées en caisse</div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head" style="background:#0A2A5E;color:#fff;border-bottom:0">
            <div class="panel-title" style="color:#fff">Les 5 dernières proformas</div>
            <a href="{{ route('devis.index') }}" class="btn btn-primary btn-small">Voir toutes les proformas →</a>
        </div>
        <div class="table-wrap">
            <table class="data-table stock-table">
                <thead>
                    <tr>
                        <th>Notre référence</th>
                        <th>Client / Réf. client</th>
                        <th>Date</th>
                        <th style="text-align:right">Montant HT</th>
                        <th style="text-align:right">Total TTC</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($latestProformas as $quote)
                    @php
                        $isPaid = $quote->transaction !== null;
                        $statusLabel = $isPaid ? 'Payée' : ($quote->status === 'accepte' ? 'Validée' : (\App\Models\Devis::STATUS_LABELS[$quote->status] ?? ucfirst($quote->status)));
                        $badgeClass = $isPaid ? 'badge-green' : ($quote->status === 'accepte' ? 'badge-role-admin' : ($quote->status === 'refuse' ? 'badge-red' : ($quote->status === 'envoye' ? 'badge-orange' : 'badge-gray')));
                    @endphp
                    <tr>
                        <td><a href="{{ route('devis.show', $quote) }}" class="table-primary" style="text-decoration:none;color:#0A2A5E">{{ $quote->number }}</a></td>
                        <td>
                            <span class="table-primary">{{ $quote->client->name }}</span>
                            @if($quote->reference_client)<div class="table-muted">{{ \Illuminate\Support\Str::limit($quote->reference_client, 45) }}</div>@endif
                        </td>
                        <td>{{ $quote->devis_date->format('d/m/Y') }}</td>
                        <td style="text-align:right;white-space:nowrap">{{ number_format((float) $quote->subtotal, 0, ',', ' ') }} FCFA</td>
                        <td class="table-primary" style="text-align:right;white-space:nowrap">{{ number_format((float) $quote->total, 0, ',', ' ') }} FCFA</td>
                        <td><span class="badge {{ $badgeClass }}">{{ $statusLabel }}</span></td>
                        <td>
                            <div class="row-actions">
                                <a href="{{ route('devis.show', $quote) }}" class="btn btn-secondary btn-small">Voir</a>
                                <a href="{{ route('devis.pdf', $quote) }}" class="btn btn-secondary btn-small">PDF</a>
                                <form method="POST" action="{{ route('devis.duplicate', $quote) }}">@csrf<button class="btn btn-secondary btn-small">Dupliquer</button></form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-state">Aucune proforma enregistrée pour le moment.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
