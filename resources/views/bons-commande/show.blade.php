@extends('proforma.layout')
@section('title', 'Bon de commande '.$order->number)
@section('proforma_content')
    <div class="stock-header no-print">
        <div>
            <h1>Bon de commande {{ $order->number }}</h1>
            <p>Date : {{ $order->order_date->format('d/m/Y') }} · Client : {{ $order->client->name }}@if($order->devis) · Proforma : {{ $order->devis->number }}@endif</p>
        </div>
        <div class="row-actions">
            @if(auth()->user()->canSubmenuAction('proforma.deliveries', 'creer'))
                <form method="POST" action="{{ route('bons-livraison.from-order', $order) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">→ Générer Bon de livraison</button>
                </form>
            @endif
            <button type="button" class="btn btn-secondary" onclick="window.print()">🖨 Imprimer</button>
            <a href="{{ route('bons-commande.pdf', $order) }}" class="btn btn-primary">↓ Exporter PDF</a>
            <a href="{{ route('bons-commande.index') }}" class="btn btn-secondary">← Liste</a>
        </div>
    </div>

    <div class="panel" style="margin-bottom:18px">
        <div class="panel-head">
            <div class="panel-title">Détails &amp; Articles commandés</div>
            <span class="badge badge-orange">{{ \App\Models\BonCommande::STATUS_LABELS[$order->status] ?? ucfirst($order->status) }}</span>
        </div>
        <div class="panel-body" style="display:grid;gap:14px">
            <div class="form-grid">
                <div><strong>Client :</strong> {{ $order->client->name }}{{ $order->client->company ? ' — '.$order->client->company : '' }}</div>
                <div><strong>Fournisseur :</strong> {{ $order->supplier_name ?: '—' }}</div>
                <div><strong>Réf. client :</strong> {{ $order->reference_client ?: '—' }}</div>
                <div><strong>Délai livraison :</strong> {{ $order->delai_livraison ?: '—' }}</div>
                <div><strong>Mode de paiement :</strong> {{ $order->mode_paiement ?: '—' }}</div>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Pos.</th><th>Description</th><th>Qté</th><th>Unité</th><th>P.U HT</th><th>Total HT</th></tr></thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr>
                                <td>{{ $item->position }}</td>
                                <td class="table-primary">{{ $item->description }}</td>
                                <td>{{ rtrim(rtrim(number_format((float) $item->quantity, 2, ',', ' '), '0'), ',') }}</td>
                                <td>{{ $item->unit }}</td>
                                <td>{{ number_format($item->unit_price, 0, ',', ' ') }} FCFA</td>
                                <td class="table-primary">{{ number_format($item->line_total, 0, ',', ' ') }} FCFA</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div style="margin-left:auto;min-width:260px">
                <div class="summary-row"><span>TOTAL HT</span><strong>{{ number_format($order->subtotal, 0, ',', ' ') }} FCFA</strong></div>
                @if((float) $order->discount > 0)
                    <div class="summary-row"><span>Remise</span><strong>−{{ number_format($order->discount, 0, ',', ' ') }} FCFA</strong></div>
                @endif
                <div class="summary-row"><span>TVA ({{ $order->tax_rate }}%)</span><strong>{{ number_format($order->tax_amount, 0, ',', ' ') }} FCFA</strong></div>
                <div class="summary-row" style="border-top:2px solid #0A2A5E;font-size:15px"><strong>TOTAL TTC</strong><strong style="color:#0A2A5E">{{ number_format($order->total, 0, ',', ' ') }} FCFA</strong></div>
            </div>
        </div>
    </div>

    <div class="dashboard-panels no-print">
        @if(auth()->user()->canSubmenuAction('proforma.orders', 'modifier'))
            <div class="panel">
                <div class="panel-head"><div class="panel-title">Mettre à jour le statut</div></div>
                <div class="panel-body">
                    <form method="POST" action="{{ route('bons-commande.status', $order) }}" style="display:flex;gap:10px;align-items:end">
                        @csrf @method('PATCH')
                        <div class="field" style="flex:1">
                            <label for="status">Statut</label>
                            <select id="status" name="status" class="input">
                                @foreach(\App\Models\BonCommande::STATUS_LABELS as $k => $lbl)
                                    <option value="{{ $k }}" @selected($order->status === $k)>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Mettre à jour</button>
                    </form>
                </div>
            </div>
        @endif

        <div class="panel">
            <div class="panel-head"><div class="panel-title">Bons de livraison liés ({{ $order->bonsLivraison->count() }})</div></div>
            <div class="panel-body">
                @forelse($order->bonsLivraison as $bl)
                    <div class="summary-row">
                        <a href="{{ route('bons-livraison.show', $bl) }}" style="font-weight:700;color:#0A2A5E">{{ $bl->number }} ({{ $bl->delivery_date->format('d/m/Y') }})</a>
                        <span class="badge badge-green">{{ \App\Models\BonLivraison::STATUS_LABELS[$bl->status] ?? ucfirst($bl->status) }}</span>
                    </div>
                @empty
                    <div class="table-muted">Aucun bon de livraison généré pour cette commande.</div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
