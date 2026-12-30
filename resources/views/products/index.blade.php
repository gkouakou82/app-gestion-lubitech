@extends('proforma.layout')
@section('title', 'Produits / Articles')
@section('proforma_content')
    <div class="page-heading">
        <div><h1>Produits & services</h1><p>Gérez votre catalogue pour accélérer la création des devis.</p></div>
        @if(auth()->user()->canSubmenuAction('proforma.products', 'creer'))
            <div class="row-actions">
                <a href="{{ route('excel-import.form', 'produits') }}" class="btn btn-secondary">📥 Importer Excel</a>
                <a href="{{ route('products.create') }}" class="btn btn-primary">＋ Ajouter au catalogue</a>
            </div>
        @endif
    </div>
    <div class="panel">
        <div class="panel-head"><div class="panel-title">Catalogue</div><span class="badge badge-gray">{{ $products->total() }} élément(s)</span></div>
        <div class="table-wrap"><table class="data-table">
            <thead><tr><th>Nom</th><th>Description</th><th>Prix unitaire</th><th>Actions</th></tr></thead><tbody>
            @forelse($products as $product)
                <tr><td class="table-primary">{{ $product->name }}</td><td>{{ \Illuminate\Support\Str::limit($product->description ?: '—', 90) }}</td><td class="table-primary">{{ number_format($product->price, 0, ',', ' ') }} FCFA</td>
                    <td><div class="row-actions">@if(auth()->user()->canSubmenuAction('proforma.products', 'modifier'))<a class="btn btn-secondary btn-small" href="{{ route('products.edit', $product) }}">Modifier</a>@endif @if(auth()->user()->canSubmenuAction('proforma.products', 'supprimer'))<form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Supprimer cet élément du catalogue ?')">@csrf @method('DELETE')<button class="btn btn-danger btn-small">Supprimer</button></form>@endif</div></td>
                </tr>
            @empty<tr><td colspan="4" class="empty-state">Le catalogue est vide. Ajoutez un produit ou service pour l’utiliser dans vos devis.</td></tr>@endforelse
            </tbody>
        </table></div>
        <div class="pagination">{{ $products->links() }}</div>
    </div>
@endsection
