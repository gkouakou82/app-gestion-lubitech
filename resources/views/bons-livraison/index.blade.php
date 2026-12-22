@extends('proforma.layout')
@section('title', 'Bons de livraison')
@section('proforma_content')
    <div class="stock-header">
        <div>
            <h1>Bons de livraison</h1>
            <p>Suivez vos livraisons clients liées aux factures proforma et bons de commande, avec impression PDF et signatures.</p>
        </div>
        @if(auth()->user()->canSubmenuAction('proforma.deliveries', 'creer'))
            <a href="{{ route('bons-livraison.create') }}" class="btn btn-primary">+ Nouveau Bon de livraison</a>
        @endif
    </div>

    <form method="GET" action="{{ route('bons-livraison.index') }}" class="panel" style="margin-bottom:16px">
        <div class="panel-body" style="display:flex;gap:12px;align-items:end;flex-wrap:wrap">
            <div class="field" style="min-width:220px;flex:1">
                <label for="q">Recherche (N° BL, client, livreur)</label>
                <input id="q" name="q" class="input" value="{{ $search }}" placeholder="BL..., nom client, livreur…">
            </div>
            <div class="field" style="min-width:180px">
                <label for="status">Statut</label>
                <select id="status" name="status" class="input">
                    <option value="">Tous les statuts</option>
                    @foreach(\App\Models\BonLivraison::STATUS_LABELS as $key => $label)
                        <option value="{{ $key }}" @selected($statusFilter === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-primary">Filtrer</button>
            <a href="{{ route('bons-livraison.index') }}" class="btn btn-secondary">Réinitialiser</a>
        </div>
    </form>

    <div class="panel">
        <div class="panel-head" style="background:#0A2A5E;color:#fff;border-bottom:0">
            <div class="panel-title" style="color:#fff">Liste des bons de livraison ({{ $deliveries->total() }})</div>
        </div>
        <div class="table-wrap">
            <table class="data-table stock-table">
                <thead>
                    <tr>
                        <th>N° Bon de livraison</th>
                        <th>Date</th>
                        <th>Client</th>
                        <th>Fournisseur</th>
                        <th>Proforma / BC</th>
                        <th>Livreur / Réception</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($deliveries as $delivery)
                        @php
                            $badge = match($delivery->status) {
                                'livre' => 'badge-green',
                                'annule' => 'badge-red',
                                'partiel' => 'badge-orange',
                                default => 'badge-gray',
                            };
                        @endphp
                        <tr>
                            <td><a href="{{ route('bons-livraison.show', $delivery) }}" class="table-primary" style="color:#0A2A5E;text-decoration:none">{{ $delivery->number }}</a></td>
                            <td>{{ $delivery->delivery_date->format('d/m/Y') }}</td>
                            <td>
                                <span class="table-primary">{{ $delivery->client->name }}</span>
                                @if($delivery->client->company)<div class="table-muted">{{ $delivery->client->company }}</div>@endif
                            </td>
                            <td>{{ $delivery->supplier_name ?: '—' }}</td>
                            <td>
                                @if($delivery->devis)
                                    <div><a href="{{ route('devis.show', $delivery->devis) }}" style="color:#055283;font-weight:700;text-decoration:none">{{ $delivery->devis->number }}</a></div>
                                @endif
                                @if($delivery->bonCommande)
                                    <div class="table-muted"><a href="{{ route('bons-commande.show', $delivery->bonCommande) }}" style="color:#475569;text-decoration:none">{{ $delivery->bonCommande->number }}</a></div>
                                @endif
                                @if(! $delivery->devis && ! $delivery->bonCommande)
                                    <span class="table-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <div>{{ $delivery->delivered_by ?: '—' }}</div>
                                @if($delivery->received_by)<div class="table-muted">Reçu par : {{ $delivery->received_by }}</div>@endif
                            </td>
                            <td><span class="badge {{ $badge }}">{{ \App\Models\BonLivraison::STATUS_LABELS[$delivery->status] ?? ucfirst($delivery->status) }}</span></td>
                            <td>
                                <div class="row-actions">
                                    <a href="{{ route('bons-livraison.show', $delivery) }}" class="btn btn-secondary btn-small">Voir</a>
                                    <a href="{{ route('bons-livraison.pdf', $delivery) }}" class="btn btn-secondary btn-small">PDF</a>
                                    @if(auth()->user()->canSubmenuAction('proforma.deliveries', 'supprimer'))
                                        <form method="POST" action="{{ route('bons-livraison.destroy', $delivery) }}" onsubmit="return confirm('Supprimer ce bon de livraison ?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-small">Supprimer</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-state">Aucun bon de livraison enregistré.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $deliveries->links() }}</div>
    </div>
@endsection
