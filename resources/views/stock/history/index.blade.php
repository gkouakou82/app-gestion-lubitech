@extends('stock.layout')
@section('title', 'Historique et traçabilité')
@section('stock_content')
    <div class="stock-header">
        <div><h1>Historique des mouvements & traçabilité</h1><p>Journal immuable : aucun mouvement validé ne peut être supprimé ; toute annulation génère un mouvement inverse.</p></div>
    </div>

    <form method="GET" action="{{ route('stock.history.index') }}" class="panel" style="margin-bottom:18px">
        <div class="panel-body" style="display:flex;align-items:end;gap:10px;flex-wrap:wrap">
            <div class="field" style="flex:1 1 200px"><label for="article_id">Article</label><select id="article_id" name="article_id" class="input"><option value="">Tous les articles</option>@foreach($articles as $a)<option value="{{ $a->id }}" @selected((string)$filters['articleId'] === (string)$a->id)>{{ $a->reference }} — {{ $a->name }}</option>@endforeach</select></div>
            <div class="field"><label for="type">Type</label><select id="type" name="type" class="input"><option value="">Tous</option>@foreach(\App\Models\Stock\StockMovement::TYPE_LABELS as $k => $l)<option value="{{ $k }}" @selected($filters['type'] === $k)>{{ $l }}</option>@endforeach</select></div>
            <div class="field"><label for="from">Du</label><input id="from" type="date" name="from" class="input" value="{{ $filters['from'] }}"></div>
            <div class="field"><label for="to">Au</label><input id="to" type="date" name="to" class="input" value="{{ $filters['to'] }}"></div>
            <button class="btn btn-primary">Filtrer</button>
        </div>
    </form>

    <div class="panel">
        <div class="table-wrap"><table class="data-table stock-table">
            <thead><tr><th>Date & heure</th><th>Type</th><th>N° Document</th><th>Article</th><th>Avant</th><th>Mouvement</th><th>Après</th><th>Effectué par</th><th>Validé par</th><th>Motif</th><th>Statut</th></tr></thead>
            <tbody>
            @forelse($movements as $m)
                <tr>
                    <td style="white-space:nowrap">{{ $m->movement_date->format('d/m/Y H:i') }}</td>
                    <td><span class="badge {{ $m->quantity_change > 0 ? 'badge-green' : ($m->quantity_change < 0 ? 'badge-red' : 'badge-gray') }}">{{ \App\Models\Stock\StockMovement::TYPE_LABELS[$m->type] ?? $m->type }}</span></td>
                    <td class="table-primary">{{ $m->document_number }}</td>
                    <td>{{ $m->article?->reference }} — {{ $m->article?->name }}</td>
                    <td>{{ $m->quantity_before }}</td>
                    <td class="table-primary" style="color:{{ $m->quantity_change >= 0 ? '#278151' : '#bb4b45' }}">{{ $m->quantity_change >= 0 ? '+'.$m->quantity_change : $m->quantity_change }}</td>
                    <td class="table-primary">{{ $m->quantity_after }}</td>
                    <td>{{ $m->performer?->name ?? '—' }}</td>
                    <td>{{ $m->validator?->name ?? '—' }}</td>
                    <td>{{ $m->motif ?: '—' }}</td>
                    <td><span class="badge badge-green">{{ ucfirst($m->status) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="11" class="empty-state">Aucun mouvement dans l’historique.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="pagination">{{ $movements->links() }}</div>
    </div>
@endsection
