@extends('proforma.layout')
@section('title', 'Bons de commande')
@section('proforma_content')
    <div class="stock-header">
        <div>
            <h1>Bons de commande</h1>
            <p>Créez des bons de commande depuis une Facture Proforma ou en saisie directe, suivez leur statut et exportez-les en PDF.</p>
        </div>
        @if(auth()->user()->canSubmenuAction('proforma.orders', 'creer'))
            <a href="{{ route('bons-commande.create') }}" class="btn btn-primary">+ Nouveau Bon de commande</a>
        @endif
    </div>

    <form method="GET" action="{{ route('bons-commande.index') }}" class="panel" style="margin-bottom:16px">
        <div class="panel-body" style="display:flex;gap:12px;align-items:end;flex-wrap:wrap">
            <div class="field" style="min-width:220px;flex:1">
                <label for="q">Recherche (N° BC, client, réf.)</label>
                <input id="q" name="q" class="input" value="{{ $search }}" placeholder="BC..., nom client…">
            </div>
            <div class="field" style="min-width:180px">
                <label for="status">Statut</label>
                <select id="status" name="status" class="input">
                    <option value="">Tous les statuts</option>
                    @foreach(\App\Models\BonCommande::STATUS_LABELS as $key => $label)
                        <option value="{{ $key }}" @selected($statusFilter === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-primary">Filtrer</button>
            <a href="{{ route('bons-commande.index') }}" class="btn btn-secondary">Réinitialiser</a>
        </div>
    </form>

    <div class="panel">
        <div class="panel-head" style="background:#0A2A5E;color:#fff;border-bottom:0">
            <div class="panel-title" style="color:#fff">Liste des bons de commande ({{ $orders->total() }})</div>
        </div>
        <div class="table-wrap">
            <table class="data-table stock-table">
                <thead>
                    <tr>
                        <th>N° Bon de commande</th>
                        <th>Date</th>
                        <th>Client</th>
                        <th>Fournisseur</th>
                        <th>Proforma liée</th>
                        <th>Total TTC</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        @php
                            $badge = match($order->status) {
                                'livre' => 'badge-green',
                                'annule' => 'badge-red',
                                'confirme', 'en_cours' => 'badge-orange',
                                default => 'badge-gray',
                            };
                        @endphp
                        <tr>
                            <td><a href="{{ route('bons-commande.show', $order) }}" class="table-primary" style="color:#0A2A5E;text-decoration:none">{{ $order->number }}</a></td>
                            <td>{{ $order->order_date->format('d/m/Y') }}</td>
                            <td>
                                <span class="table-primary">{{ $order->client->name }}</span>
                                @if($order->client->company)<div class="table-muted">{{ $order->client->company }}</div>@endif
                            </td>
                            <td>{{ $order->supplier_name ?: '—' }}</td>
                            <td>
                                @if($order->devis)
                                    <a href="{{ route('devis.show', $order->devis) }}" style="color:#055283;font-weight:700;text-decoration:none">{{ $order->devis->number }}</a>
                                @else
                                    <span class="table-muted">—</span>
                                @endif
                            </td>
                            <td class="table-primary">{{ number_format($order->total, 0, ',', ' ') }} FCFA</td>
                            <td><span class="badge {{ $badge }}">{{ \App\Models\BonCommande::STATUS_LABELS[$order->status] ?? ucfirst($order->status) }}</span></td>
                            <td>
                                <div class="row-actions">
                                    <a href="{{ route('bons-commande.show', $order) }}" class="btn btn-secondary btn-small">Voir</a>
                                    <a href="{{ route('bons-commande.pdf', $order) }}" class="btn btn-secondary btn-small">PDF</a>
                                    @if(auth()->user()->canSubmenuAction('proforma.orders', 'supprimer'))
                                        <form method="POST" action="{{ route('bons-commande.destroy', $order) }}" onsubmit="return confirm('Supprimer ce bon de commande ?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-small">Supprimer</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-state">Aucun bon de commande enregistré.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $orders->links() }}</div>
    </div>
@endsection
