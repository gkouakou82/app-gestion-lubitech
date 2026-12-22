@extends('stock.layout')
@section('title', 'Inventaires de stock')
@section('stock_content')
    <div class="stock-header">
        <div><h1>Inventaires de stock</h1><p>Réalisez des inventaires complets ou partiels et régularisez les écarts après validation.</p></div>
        @if(auth()->user()->hasStockPermission('create'))
            <a href="{{ route('stock.inventories.create') }}" class="btn btn-primary">+ Nouvel inventaire</a>
        @endif
    </div>

    <div class="panel">
        <div class="table-wrap"><table class="data-table stock-table">
            <thead><tr><th>N° Inventaire</th><th>Date</th><th>Responsable</th><th>Emplacement</th><th>Portée</th><th>Articles</th>@if($canViewFinancials)<th style="text-align:right">Valeur écart</th>@endif<th>Statut</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($inventories as $inv)
                <tr>
                    <td class="table-primary"><a href="{{ route('stock.inventories.show', $inv) }}" style="text-decoration:none;color:#0A2A5E">{{ $inv->number }}</a></td>
                    <td>{{ $inv->inventory_date->format('d/m/Y') }}</td>
                    <td>{{ $inv->responsible_name }}</td>
                    <td>{{ $inv->location?->name ?? 'Tous' }}</td>
                    <td>{{ ucfirst($inv->scope) }}</td>
                    <td>{{ $inv->items_count }}</td>
                    @if($canViewFinancials)<td class="table-primary" style="text-align:right">{{ number_format((float) $inv->total_variance_value, 0, ',', ' ') }} FCFA</td>@endif
                    <td><span class="badge {{ $inv->status === 'valide' ? 'badge-green' : 'badge-orange' }}">{{ \App\Models\Stock\StockInventory::STATUS_LABELS[$inv->status] ?? $inv->status }}</span></td>
                    <td><div class="row-actions">
                        <a href="{{ route('stock.inventories.show', $inv) }}" class="btn btn-secondary btn-small">Consulter</a>
                        @if(auth()->user()->hasStockPermission('print'))
                            <a href="{{ route('stock.inventories.pdf', $inv) }}" class="btn btn-secondary btn-small">PDF</a>
                        @endif
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="{{ $canViewFinancials ? 9 : 8 }}" class="empty-state">Aucun inventaire réalisé.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="pagination">{{ $inventories->links() }}</div>
    </div>
@endsection
