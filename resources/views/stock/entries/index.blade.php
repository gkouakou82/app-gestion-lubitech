@extends('stock.layout')
@section('title', 'Entrées de stock')
@section('stock_content')
    <div class="stock-header">
        <div><h1>Entrées de stock</h1><p>Enregistrez, validez et imprimez vos bons d’entrée avec mise à jour automatique du stock et du CMP.</p></div>
        @if(auth()->user()->hasStockPermission('create'))
            <a href="{{ route('stock.entries.create') }}" class="btn btn-primary">+ Nouveau bon d’entrée</a>
        @endif
    </div>

    <div class="row-actions" style="margin-bottom:14px">
        <a href="{{ route('stock.entries.index') }}" class="btn btn-small {{ !$status ? 'btn-primary' : 'btn-secondary' }}">Tous</a>
        @foreach(\App\Models\Stock\StockEntry::STATUS_LABELS as $key => $label)
            <a href="{{ route('stock.entries.index', ['status' => $key]) }}" class="btn btn-small {{ $status === $key ? 'btn-primary' : 'btn-secondary' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="panel">
        <div class="table-wrap"><table class="data-table stock-table">
            <thead><tr><th>N° Bon</th><th>Date</th><th>Fournisseur</th><th>Motif</th><th>Lignes</th>@if($canViewFinancials)<th style="text-align:right">Montant total</th>@endif<th>Statut</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($entries as $e)
                <tr>
                    <td class="table-primary"><a href="{{ route('stock.entries.show', $e) }}" style="text-decoration:none;color:#0A2A5E">{{ $e->number }}</a></td>
                    <td>{{ $e->entry_date->format('d/m/Y') }}</td>
                    <td>{{ $e->supplier?->name ?? '—' }}</td>
                    <td>{{ $e->motif }}</td>
                    <td>{{ $e->items_count }}</td>
                    @if($canViewFinancials)<td class="table-primary" style="text-align:right;white-space:nowrap">{{ number_format((float) $e->total_amount, 0, ',', ' ') }} FCFA</td>@endif
                    <td><span class="badge {{ $e->status === 'valide' ? 'badge-green' : ($e->status === 'en_attente' ? 'badge-orange' : ($e->status === 'annule' ? 'badge-red' : 'badge-gray')) }}">{{ \App\Models\Stock\StockEntry::STATUS_LABELS[$e->status] ?? $e->status }}</span></td>
                    <td><div class="row-actions">
                        <a href="{{ route('stock.entries.show', $e) }}" class="btn btn-secondary btn-small">Voir</a>
                        @if(auth()->user()->hasStockPermission('print'))
                            <a href="{{ route('stock.entries.pdf', $e) }}" class="btn btn-secondary btn-small">PDF</a>
                        @endif
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="{{ $canViewFinancials ? 8 : 7 }}" class="empty-state">Aucun bon d’entrée enregistré.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="pagination">{{ $entries->links() }}</div>
    </div>
@endsection
