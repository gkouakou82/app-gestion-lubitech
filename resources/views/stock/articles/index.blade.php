@extends('stock.layout')
@section('title', 'Gestion de stock — Articles')
@section('stock_content')
    <div class="stock-header">
        <div>
            <h1>Articles et produits</h1>
            <p>Catalogue complet du stock LUBITECH avec références automatiques, seuils et photos.</p>
        </div>
        <div class="row-actions">
            @if(auth()->user()->hasStockPermission('create'))
                <a href="{{ route('stock.articles.import') }}" class="btn btn-secondary">Importer Excel / CSV</a>
                <a href="{{ route('stock.articles.create') }}" class="btn btn-primary">+ Nouvel article</a>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('stock.articles.index') }}" class="panel" style="margin-bottom:18px">
        <div class="panel-body" style="display:flex;align-items:end;gap:12px;flex-wrap:wrap">
            <div class="field" style="flex:1 1 220px"><label for="q">Recherche (référence, code-barres, nom, marque)</label><input id="q" class="input" name="q" value="{{ $search }}" placeholder="Ex. ART-0001…"></div>
            <div class="field"><label for="category_id">Catégorie</label><select id="category_id" name="category_id" class="input"><option value="">Toutes</option>@foreach($categories as $cat)<option value="{{ $cat->id }}" @selected((string)$categoryId === (string)$cat->id)>{{ $cat->name }}</option>@endforeach</select></div>
            <div class="field"><label for="status">Statut</label><select id="status" name="status" class="input"><option value="actif" @selected($status === 'actif')>Actifs</option><option value="archive" @selected($status === 'archive')>Archivés</option><option value="tous" @selected($status === 'tous')>Tous</option></select></div>
            <button class="btn btn-primary">Filtrer</button>
        </div>
    </form>

    <div class="panel">
        <div class="panel-head" style="background:#0A2A5E;color:#fff;border-bottom:0">
            <div class="panel-title" style="color:#fff">Référentiel articles</div>
            <span class="badge" style="background:#e3d908;color:#0A2A5E">{{ $articles->total() }} article(s)</span>
        </div>
        <div class="table-wrap"><table class="data-table stock-table">
            <thead><tr><th>Réf.</th><th>Article</th><th>Catégorie</th><th>Emplacement</th><th>Disponible</th><th>Seuil</th>@if($canViewFinancials)<th style="text-align:right">Prix achat</th>@endif<th>État</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($articles as $article)
                @php($state = $article->stockState())
                <tr>
                    <td class="table-primary" style="white-space:nowrap">{{ $article->reference }}</td>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px">
                            @if($article->photo_path)
                                <img src="{{ route('stock.articles.photo', $article) }}" alt="{{ $article->name }}" style="width:36px;height:36px;border-radius:8px;object-fit:cover;border:1px solid #e2e8f0">
                            @endif
                            <div>
                                <a href="{{ route('stock.articles.show', $article) }}" class="table-primary" style="text-decoration:none">{{ $article->name }}</a>
                                <div class="table-muted">{{ collect([$article->brand, $article->unit, $article->barcode])->filter()->implode(' · ') }}</div>
                            </div>
                        </div>
                    </td>
                    <td>{{ $article->category?->name ?? '—' }}@if($article->subcategory)<div class="table-muted">{{ $article->subcategory->name }}</div>@endif</td>
                    <td>{{ $article->location?->name ?? '—' }}</td>
                    <td class="table-primary">{{ $article->available_quantity }} {{ $article->unit }}</td>
                    <td>{{ $article->min_threshold }}</td>
                    @if($canViewFinancials)
                        <td class="table-primary" style="text-align:right;white-space:nowrap">{{ number_format((float) $article->purchase_price, 0, ',', ' ') }} FCFA</td>
                    @endif
                    <td>
                        <span class="badge {{ $state === 'normal' ? 'badge-green' : ($state === 'faible' ? 'badge-orange' : ($state === 'rupture' ? 'badge-red' : 'badge-gray')) }}">
                            {{ match($state) { 'normal' => 'Disponible', 'faible' => 'Stock faible', 'rupture' => 'Rupture', default => 'Archivé' } }}
                        </span>
                    </td>
                    <td><div class="row-actions">
                        <a href="{{ route('stock.articles.show', $article) }}" class="btn btn-secondary btn-small">Fiche</a>
                        @if(auth()->user()->hasStockPermission('edit'))
                            <a href="{{ route('stock.articles.edit', $article) }}" class="btn btn-secondary btn-small">Modifier</a>
                            <form method="POST" action="{{ route('stock.articles.archive', $article) }}">@csrf @method('PATCH')<button class="btn btn-secondary btn-small">{{ $article->status === 'archive' ? 'Réactiver' : 'Archiver' }}</button></form>
                        @endif
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="{{ $canViewFinancials ? 9 : 8 }}" class="empty-state">Aucun article trouvé.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="pagination">{{ $articles->links() }}</div>
    </div>
@endsection
