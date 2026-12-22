@extends('proforma.layout')
@section('title', 'Bon de livraison '.$delivery->number)
@section('proforma_content')
    <div class="stock-header no-print">
        <div>
            <h1>Bon de livraison {{ $delivery->number }}</h1>
            <p>Date : {{ $delivery->delivery_date->format('d/m/Y') }} · Client : {{ $delivery->client->name }}@if($delivery->devis) · Proforma : {{ $delivery->devis->number }}@endif @if($delivery->bonCommande) · BC : {{ $delivery->bonCommande->number }}@endif</p>
        </div>
        <div class="row-actions">
            <button type="button" class="btn btn-secondary" onclick="window.print()">🖨 Imprimer</button>
            <a href="{{ route('bons-livraison.pdf', $delivery) }}" class="btn btn-primary">↓ Exporter PDF</a>
            <a href="{{ route('bons-livraison.index') }}" class="btn btn-secondary">← Liste</a>
        </div>
    </div>

    <div class="panel" style="margin-bottom:18px">
        <div class="panel-head">
            <div class="panel-title">Détails de la livraison</div>
            <span class="badge badge-green">{{ \App\Models\BonLivraison::STATUS_LABELS[$delivery->status] ?? ucfirst($delivery->status) }}</span>
        </div>
        <div class="panel-body" style="display:grid;gap:14px">
            <div class="form-grid">
                <div><strong>Client :</strong> {{ $delivery->client->name }}{{ $delivery->client->company ? ' — '.$delivery->client->company : '' }}</div>
                <div><strong>Fournisseur :</strong> {{ $delivery->supplier_name ?: '—' }}</div>
                <div><strong>Lieu de livraison :</strong> {{ $delivery->delivery_address ?: '—' }}</div>
                <div><strong>Livré par :</strong> {{ $delivery->delivered_by ?: '—' }}</div>
                <div><strong>Réceptionné par :</strong> {{ $delivery->received_by ?: '—' }}</div>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Pos.</th><th>Description</th><th>Qté commandée</th><th>Qté livrée</th><th>Unité</th><th>Observation</th></tr></thead>
                    <tbody>
                        @foreach($delivery->items as $item)
                            <tr>
                                <td>{{ $item->position }}</td>
                                <td class="table-primary">{{ $item->description }}</td>
                                <td>{{ rtrim(rtrim(number_format((float) $item->quantity_ordered, 2, ',', ' '), '0'), ',') }}</td>
                                <td class="table-primary" style="color:#15803d">{{ rtrim(rtrim(number_format((float) $item->quantity_delivered, 2, ',', ' '), '0'), ',') }}</td>
                                <td>{{ $item->unit }}</td>
                                <td>{{ $item->observation ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($delivery->notes)
                <div style="padding:12px;border-radius:9px;background:#f8fafc;border:1px solid #e2e8f0;font-size:12.5px"><strong>Observations :</strong> {{ $delivery->notes }}</div>
            @endif
        </div>
    </div>

    @if(auth()->user()->canSubmenuAction('proforma.deliveries', 'modifier'))
        <div class="panel no-print">
            <div class="panel-head"><div class="panel-title">Mettre à jour le statut de livraison</div></div>
            <div class="panel-body">
                <form method="POST" action="{{ route('bons-livraison.status', $delivery) }}" style="display:flex;gap:10px;align-items:end;max-width:420px">
                    @csrf @method('PATCH')
                    <div class="field" style="flex:1">
                        <label for="status">Statut</label>
                        <select id="status" name="status" class="input">
                            @foreach(\App\Models\BonLivraison::STATUS_LABELS as $k => $lbl)
                                <option value="{{ $k }}" @selected($delivery->status === $k)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Mettre à jour</button>
                </form>
            </div>
        </div>
    @endif
@endsection
