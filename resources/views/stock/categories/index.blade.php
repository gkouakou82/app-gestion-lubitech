@extends('stock.layout')
@section('title', 'Gestion de stock — Catégories')
@section('stock_content')
    <div class="stock-header">
        <div><h1>Catégories & sous-catégories</h1><p>Organisez les familles d’articles selon les activités de LUBITECH.</p></div>
    </div>

    @if(auth()->user()->hasStockPermission('create'))
        <form method="POST" action="{{ route('stock.categories.store') }}" class="panel" style="margin-bottom:18px">
            @csrf
            <div class="panel-head"><div class="panel-title">Ajouter une catégorie ou sous-catégorie</div></div>
            <div class="panel-body">
                <div class="form-grid">
                    <div class="field"><label for="name">Nom *</label><input id="name" name="name" class="input" required placeholder="Ex. Huiles hydrauliques"></div>
                    <div class="field"><label for="parent_id">Catégorie parente (facultatif)</label><select id="parent_id" name="parent_id" class="input"><option value="">Catégorie principale</option>@foreach($parents as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
                    <div class="field wide"><label for="description">Description</label><input id="description" name="description" class="input"></div>
                </div>
            </div>
            <div class="panel-head" style="justify-content:flex-end"><button class="btn btn-primary">Créer la catégorie</button></div>
        </form>
    @endif

    <div class="panel">
        <div class="panel-head" style="background:#0A2A5E;color:#fff;border-bottom:0"><div class="panel-title" style="color:#fff">Liste des catégories</div><span class="badge" style="background:#e3d908;color:#0A2A5E">{{ $categories->count() }}</span></div>
        <div class="table-wrap"><table class="data-table stock-table">
            <thead><tr><th>Catégorie</th><th>Type</th><th>Articles</th><th>Statut</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($categories as $cat)
                @php($count = $cat->articles_count + $cat->subcategory_articles_count)
                <tr>
                    <td>
                        <div class="table-primary">{{ $cat->parent ? '↳ '.$cat->name : $cat->name }}</div>
                        @if($cat->description)<div class="table-muted">{{ $cat->description }}</div>@endif
                    </td>
                    <td>{{ $cat->parent ? 'Sous-catégorie de '.$cat->parent->name : 'Principale' }}</td>
                    <td><a href="{{ route('stock.articles.index', ['category_id' => $cat->id]) }}" class="dashboard-more">{{ $count }} article(s) →</a></td>
                    <td><span class="badge {{ $cat->is_archived ? 'badge-gray' : 'badge-green' }}">{{ $cat->is_archived ? 'Archivée' : 'Active' }}</span></td>
                    <td>
                        <div class="row-actions">
                            @if(auth()->user()->hasStockPermission('edit'))
                                <form method="POST" action="{{ route('stock.categories.update', $cat) }}" class="row-actions">
                                    @csrf @method('PUT')
                                    <input class="input" style="min-height:31px;max-width:165px;font-size:11px" name="name" value="{{ $cat->name }}" required>
                                    <input type="hidden" name="parent_id" value="{{ $cat->parent_id }}">
                                    <button class="btn btn-secondary btn-small">Renommer</button>
                                </form>
                                <form method="POST" action="{{ route('stock.categories.archive', $cat) }}">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-secondary btn-small">{{ $cat->is_archived ? 'Réactiver' : 'Archiver' }}</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty-state">Aucune catégorie enregistrée.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
@endsection
