@extends('approcaisse.layout')
@section('title', 'Catégories de caisse')
@section('approcaisse_content')
    <div class="stock-header">
        <div><h1>Catégories de caisse</h1><p>Personnalisez les catégories d’entrées et de sorties utilisées dans vos opérations.</p></div>
        <a href="{{ route('caisses.index') }}" class="btn btn-secondary">← Retour à la caisse</a>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,360px),1fr));gap:18px;align-items:start">
        <form method="POST" action="{{ route('categories-caisse.store') }}" class="panel">
            @csrf
            <div class="panel-head"><div class="panel-title">Ajouter une catégorie</div></div>
            <div class="panel-body" style="display:grid;gap:14px">
                <div class="field"><label for="name">Nom *</label><input class="input" id="name" name="name" value="{{ old('name') }}" placeholder="Ex. Prestation" maxlength="80" required></div>
                <div class="field"><label for="type">Type d’opération *</label><select class="input" id="type" name="type" required><option value="entree" @selected(old('type') === 'entree')>Entrée</option><option value="sortie" @selected(old('type') === 'sortie')>Sortie</option></select></div>
                <button class="btn btn-primary">Créer la catégorie</button>
            </div>
        </form>
        <div class="panel">
            <div class="panel-head"><div class="panel-title">Règles de gestion</div></div>
            <div class="panel-body" style="color:#68758a;font-size:12px;line-height:1.8">
                <p style="margin-top:0">Les catégories d’entrée et de sortie sont distinctes : un même nom peut être utilisé pour les deux types.</p>
                <p>Les catégories déjà associées à des opérations restent dans l’historique et ne peuvent pas être supprimées.</p>
                <p style="margin-bottom:0">Pour préserver le sens des opérations passées, le type d’une catégorie utilisée ne peut pas être modifié.</p>
            </div>
        </div>
    </div>
    <div class="panel" style="margin-top:18px">
        <div class="panel-head"><div class="panel-title">Catégories enregistrées</div><span class="badge badge-gray">{{ $categories->count() }} catégorie(s)</span></div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Catégorie</th><th>Type</th><th>Opérations liées</th><th>Modifier</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse($categories as $category)
                    <tr>
                        <td class="table-primary">{{ $category->name }}</td>
                        <td><span class="badge {{ $category->type === 'entree' ? 'badge-green' : 'badge-orange' }}">{{ $category->type === 'entree' ? 'Entrée' : 'Sortie' }}</span></td>
                        <td>{{ $category->transactions_count }}</td>
                        <td>
                            <form method="POST" action="{{ route('categories-caisse.update', $category) }}" class="row-actions">
                                @csrf @method('PUT')
                                <input class="input" name="name" value="{{ $category->name }}" maxlength="80" required style="max-width:180px">
                                <select class="input" name="type" required style="max-width:125px" @disabled($category->transactions_count > 0)>
                                    <option value="entree" @selected($category->type === 'entree')>Entrée</option>
                                    <option value="sortie" @selected($category->type === 'sortie')>Sortie</option>
                                </select>
                                @if($category->transactions_count > 0)<input type="hidden" name="type" value="{{ $category->type }}">@endif
                                <button class="btn btn-secondary btn-small">Enregistrer</button>
                            </form>
                        </td>
                        <td>
                            @if($category->transactions_count > 0)
                                <span class="table-muted">Historique conservé</span>
                            @else
                                <form method="POST" action="{{ route('categories-caisse.destroy', $category) }}" onsubmit="return confirm('Supprimer cette catégorie ?')">
                                    @csrf @method('DELETE')<button class="btn btn-danger btn-small">Supprimer</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-state">Aucune catégorie enregistrée.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
