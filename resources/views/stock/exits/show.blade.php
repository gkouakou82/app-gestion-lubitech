@extends('stock.layout')
@section('title', 'Bon de sortie '.$exit->number)
@section('stock_content')
    <div class="stock-header">
        <div>
            <h1>Bon de sortie {{ $exit->number }}</h1>
            <p>Date : {{ $exit->exit_date->format('d/m/Y') }} · Statut : {{ \App\Models\Stock\StockExit::STATUS_LABELS[$exit->status] ?? $exit->status }}</p>
        </div>
        <div class="row-actions">
            <a href="{{ route('stock.exits.index') }}" class="btn btn-secondary">← Retour</a>
            @if(auth()->user()->hasStockPermission('print'))
                <a href="{{ route('stock.exits.pdf', $exit) }}" class="btn btn-primary">↓ Bon de sortie PDF</a>
            @endif
        </div>
    </div>

    <div class="panel" style="margin-bottom:18px">
        <div class="panel-body">
            <div class="form-grid">
                <div><strong>Client / Bénéficiaire :</strong> {{ $exit->client?->name ?? $exit->beneficiary ?? '—' }}</div>
                <div><strong>Projet :</strong> {{ $exit->project_name ?: '—' }}</div>
                <div><strong>Motif :</strong> {{ $exit->motif }}</div>
                <div><strong>Réf. BC :</strong> {{ $exit->po_reference ?: '—' }}</div>
                <div><strong>Demandé / Autorisé / Reçu par :</strong> {{ collect([$exit->requested_by, $exit->authorized_by, $exit->received_by])->filter()->implode(' / ') ?: '—' }}</div>
                <div><strong>Validé par :</strong> {{ $exit->validatedBy?->name ?? 'En attente' }}</div>
            </div>
            @if($exit->notes)<p class="table-muted" style="margin-top:10px">{{ $exit->notes }}</p>@endif
        </div>
        <div class="table-wrap"><table class="data-table stock-table">
            <thead><tr><th>Réf.</th><th>Article</th><th>Dispo avant</th><th>Demandée</th><th>Sortie</th><th>Restant après</th>@if($canViewFinancials)<th style="text-align:right">Valorisation</th>@endif</tr></thead>
            <tbody>
            @foreach($exit->items as $item)
                <tr>
                    <td class="table-primary">{{ $item->article?->reference }}</td>
                    <td>{{ $item->article?->name }}</td>
                    <td>{{ $item->available_before }}</td>
                    <td>{{ $item->quantity_requested }}</td>
                    <td class="table-primary">{{ $item->quantity_issued }} {{ $item->article?->unit }}</td>
                    <td class="table-primary">{{ $item->available_after }}</td>
                    @if($canViewFinancials)<td class="table-primary" style="text-align:right">{{ number_format((float) $item->line_total, 0, ',', ' ') }} FCFA</td>@endif
                </tr>
            @endforeach
            </tbody>
        </table></div>
    </div>

    @if(auth()->user()->hasStockPermission('validate'))
        <div class="row-actions">
            @if(in_array($exit->status, ['brouillon', 'en_attente'], true))
                <form method="POST" action="{{ route('stock.exits.validate', $exit) }}" onsubmit="return confirm('Valider ce bon de sortie et déduire les quantités du stock ?')">@csrf<button class="btn btn-primary">Valider la sortie</button></form>
                <form method="POST" action="{{ route('stock.exits.refuse', $exit) }}" onsubmit="return confirm('Refuser cette demande de sortie ?')">@csrf<button class="btn btn-danger">Refuser</button></form>
            @endif
            @if($exit->status !== 'annule')
                <form method="POST" action="{{ route('stock.exits.cancel', $exit) }}" onsubmit="return confirm('Annuler ce bon de sortie ? Si déjà validé, un mouvement inverse recréditera le stock.')">@csrf<button class="btn btn-danger">Annuler</button></form>
            @endif
        </div>
    @endif
@endsection
