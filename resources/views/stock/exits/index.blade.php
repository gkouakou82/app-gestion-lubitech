@extends('stock.layout')
@section('title', 'Sorties de stock')
@section('stock_content')
    <div class="stock-header">
        <div><h1>Sorties de stock</h1><p>Enregistrez vos demandes et bons de sortie avec contrôle strict du stock disponible.</p></div>
        <a href="{{ route('stock.exits.create') }}" class="btn btn-primary">+ Nouveau bon de sortie</a>
    </div>

    <div class="row-actions" style="margin-bottom:14px">
        <a href="{{ route('stock.exits.index') }}" class="btn btn-small {{ !$status ? 'btn-primary' : 'btn-secondary' }}">Tous</a>
        @foreach(\App\Models\Stock\StockExit::STATUS_LABELS as $key => $label)
            <a href="{{ route('stock.exits.index', ['status' => $key]) }}" class="btn btn-small {{ $status === $key ? 'btn-primary' : 'btn-secondary' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="panel">
        <div class="table-wrap"><table class="data-table stock-table">
            <thead><tr><th>N° Bon</th><th>Date</th><th>Client / Bénéficiaire</th><th>Projet</th><th>Motif</th><th>Lignes</th><th>Statut</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($exits as $ex)
                <tr>
                    <td class="table-primary"><a href="{{ route('stock.exits.show', $ex) }}" style="text-decoration:none;color:#0A2A5E">{{ $ex->number }}</a></td>
                    <td>{{ $ex->exit_date->format('d/m/Y') }}</td>
                    <td>{{ $ex->client?->name ?? $ex->beneficiary ?? '—' }}</td>
                    <td>{{ $ex->project_name ?: '—' }}</td>
                    <td>{{ $ex->motif }}</td>
                    <td>{{ $ex->items_count }}</td>
                    <td><span class="badge {{ $ex->status === 'valide' ? 'badge-green' : ($ex->status === 'en_attente' ? 'badge-orange' : (in_array($ex->status, ['refuse','annule']) ? 'badge-red' : 'badge-gray')) }}">{{ \App\Models\Stock\StockExit::STATUS_LABELS[$ex->status] ?? $ex->status }}</span></td>
                    <td><div class="row-actions">
                        <a href="{{ route('stock.exits.show', $ex) }}" class="btn btn-secondary btn-small">Voir</a>
                        @if(auth()->user()->hasStockPermission('print'))
                            <a href="{{ route('stock.exits.pdf', $ex) }}" class="btn btn-secondary btn-small">PDF</a>
                        @endif
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty-state">Aucun bon de sortie enregistré.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="pagination">{{ $exits->links() }}</div>
    </div>
@endsection
