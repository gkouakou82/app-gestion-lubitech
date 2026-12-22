@extends('stock.layout')
@section('title', 'État du stock en temps réel')
@section('stock_content')
    <div class="stock-header">
        <div>
            <h1>État du stock en temps réel</h1>
            <p>Formule : Stock disponible = Stock initial + Entrées − Sorties + Ajustements d’inventaire · Valeur = Disponible × CMP.</p>
        </div>
        <div class="row-actions">
            @if(auth()->user()->hasStockPermission('export'))
                <a href="{{ route('stock.state.excel', request()->query()) }}" class="btn btn-secondary">↓ Exporter Excel (CSV)</a>
            @endif
            @if(auth()->user()->hasStockPermission('print'))
                <a href="{{ route('stock.state.pdf', request()->query()) }}" class="btn btn-primary">↓ Exporter PDF</a>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('stock.state.index') }}" class="panel" style="margin-bottom:18px">
        <div class="panel-body" style="display:flex;align-items:end;gap:10px;flex-wrap:wrap">
            <div class="field" style="flex:1 1 200px"><label for="q">Recherche</label><input id="q" name="q" class="input" value="{{ $filters['q'] }}" placeholder="Référence ou désignation…"></div>
            <div class="field"><label for="category_id">Catégorie</label><select id="category_id" name="category_id" class="input"><option value="">Toutes</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected((string)$filters['category_id'] === (string)$c->id)>{{ $c->name }}</option>@endforeach</select></div>
            <div class="field"><label for="location_id">Emplacement</label><select id="location_id" name="location_id" class="input"><option value="">Tous</option>@foreach($locations as $l)<option value="{{ $l->id }}" @selected((string)$filters['location_id'] === (string)$l->id)>{{ $l->name }}</option>@endforeach</select></div>
            <div class="field"><label for="state">État</label><select id="state" name="state" class="input"><option value="">Tous</option><option value="normal" @selected($filters['state'] === 'normal')>Vert (Normal)</option><option value="faible" @selected($filters['state'] === 'faible')>Orange (Stock faible)</option><option value="rupture" @selected($filters['state'] === 'rupture')>Rouge (Rupture)</option><option value="archive" @selected($filters['state'] === 'archive')>Gris (Archivé)</option></select></div>
            <div class="field"><label for="sort">Trier par</label><select id="sort" name="sort" class="input"><option value="reference" @selected($filters['sort'] === 'reference')>Référence</option><option value="name" @selected($filters['sort'] === 'name')>Désignation</option><option value="available_quantity" @selected($filters['sort'] === 'available_quantity')>Stock disponible</option><option value="average_cost" @selected($filters['sort'] === 'average_cost')>CMP</option></select></div>
            <button class="btn btn-primary">Filtrer</button>
        </div>
    </form>

    <div class="panel">
        <div class="table-wrap"><table class="data-table stock-table">
            <thead>
                <tr>
                    <th>Référence</th><th>Photo</th><th>Désignation</th><th>Catégorie</th><th>Unité</th>
                    <th>Initial</th><th>Entrées</th><th>Sorties</th><th>Disponible</th><th>Min.</th>
                    @if($canViewFinancials)<th>CMP</th><th>Valeur totale</th>@endif
                    <th>Emplacement</th><th>État</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse($articles as $a)
                @php($st = $a->stockState())
                <tr>
                    <td class="table-primary" style="white-space:nowrap">{{ $a->reference }}</td>
                    <td>@if($a->photo_path)<img src="{{ route('stock.articles.photo', $a) }}" alt="" style="width:30px;height:30px;border-radius:6px;object-fit:cover">@else — @endif</td>
                    <td class="table-primary">{{ $a->name }}</td>
                    <td>{{ $a->category?->name ?? '—' }}</td>
                    <td>{{ $a->unit }}</td>
                    <td>{{ $a->initial_quantity }}</td>
                    <td style="color:#278151">+{{ (int) ($a->total_entries ?? 0) }}</td>
                    <td style="color:#bb4b45">{{ (int) abs((int) ($a->total_exits ?? 0)) }}</td>
                    <td class="table-primary">{{ $a->available_quantity }}</td>
                    <td>{{ $a->min_threshold }}</td>
                    @if($canViewFinancials)
                        <td style="white-space:nowrap">{{ number_format((float) $a->average_cost, 0, ',', ' ') }} FCFA</td>
                        <td class="table-primary" style="white-space:nowrap">{{ number_format($a->stockValue(), 0, ',', ' ') }} FCFA</td>
                    @endif
                    <td>{{ $a->location?->name ?? '—' }}</td>
                    <td>
                        <span class="badge {{ $st === 'normal' ? 'badge-green' : ($st === 'faible' ? 'badge-orange' : ($st === 'rupture' ? 'badge-red' : 'badge-gray')) }}">
                            {{ match($st) { 'normal' => 'Normal', 'faible' => 'Stock faible', 'rupture' => 'Rupture', default => 'Archivé' } }}
                        </span>
                    </td>
                    <td><a href="{{ route('stock.articles.show', $a) }}" class="btn btn-secondary btn-small">Voir</a></td>
                </tr>
            @empty
                <tr><td colspan="{{ $canViewFinancials ? 15 : 13 }}" class="empty-state">Aucun article à afficher.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="pagination">{{ $articles->links() }}</div>
    </div>
@endsection
