@extends('stock.layout')
@section('title', 'Inventaire '.$inventory->number)
@section('stock_content')
    <div class="stock-header">
        <div>
            <h1>Fiche d’inventaire {{ $inventory->number }}</h1>
            <p>Date : {{ $inventory->inventory_date->format('d/m/Y') }} · Responsable : {{ $inventory->responsible_name }} · Statut : {{ \App\Models\Stock\StockInventory::STATUS_LABELS[$inventory->status] ?? $inventory->status }}</p>
        </div>
        <div class="row-actions">
            <a href="{{ route('stock.inventories.index') }}" class="btn btn-secondary">← Retour</a>
            @if(auth()->user()->hasStockPermission('export'))
                <a href="{{ route('stock.inventories.excel', $inventory) }}" class="btn btn-secondary">↓ Excel (CSV)</a>
            @endif
            @if(auth()->user()->hasStockPermission('print'))
                <a href="{{ route('stock.inventories.pdf', $inventory) }}" class="btn btn-primary">↓ Fiche PDF</a>
            @endif
        </div>
    </div>

    <div class="panel" style="margin-bottom:18px">
        <div class="table-wrap"><table class="data-table stock-table">
            <thead><tr><th>Réf.</th><th>Désignation</th><th>Théorique</th><th>Physique</th><th>Écart</th>@if($canViewFinancials)<th style="text-align:right">Valeur écart</th>@endif<th>Motif</th></tr></thead>
            <tbody>
            @foreach($inventory->items as $item)
                <tr class="{{ $item->variance !== 0 ? 'stock-row-alert' : '' }}">
                    <td class="table-primary">{{ $item->article?->reference }}</td>
                    <td>{{ $item->article?->name }}</td>
                    <td>{{ $item->theoretical_quantity }}</td>
                    <td class="table-primary">{{ $item->physical_quantity }}</td>
                    <td class="table-primary" style="color:{{ $item->variance > 0 ? '#278151' : ($item->variance < 0 ? '#bb4b45' : '#48566c') }}">{{ $item->variance > 0 ? '+'.$item->variance : $item->variance }}</td>
                    @if($canViewFinancials)<td class="table-primary" style="text-align:right">{{ number_format((float) $item->variance_value, 0, ',', ' ') }} FCFA</td>@endif
                    <td>{{ $item->reason ?: '—' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        @if($canViewFinancials)
            <div class="panel-head" style="justify-content:flex-end"><strong>Valeur totale des écarts : {{ number_format((float) $inventory->total_variance_value, 0, ',', ' ') }} FCFA</strong></div>
        @endif
    </div>

    @if(auth()->user()->hasStockPermission('validate') && $inventory->status === 'en_attente')
        <form method="POST" action="{{ route('stock.inventories.validate', $inventory) }}" onsubmit="return confirm('Valider cet inventaire et appliquer les régularisations de quantités au stock ?')">
            @csrf
            <button class="btn btn-primary">Valider et régulariser le stock</button>
        </form>
    @endif
@endsection
