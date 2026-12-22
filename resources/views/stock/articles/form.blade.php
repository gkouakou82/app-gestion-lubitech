@extends('stock.layout')
@section('title', $article->exists ? 'Modifier article '.$article->reference : 'Nouvel article')
@section('stock_content')
    <div class="stock-header">
        <div>
            <h1>{{ $article->exists ? 'Modifier l’article '.$article->reference : 'Nouvel article de stock' }}</h1>
            <p>La référence unique est générée automatiquement. Renseignez les caractéristiques, le seuil et les tarifs.</p>
        </div>
        <a href="{{ route('stock.articles.index') }}" class="btn btn-secondary">← Retour aux articles</a>
    </div>

    <form method="POST" action="{{ $article->exists ? route('stock.articles.update', $article) : route('stock.articles.store') }}" enctype="multipart/form-data" class="panel">
        @csrf @if($article->exists) @method('PUT') @endif
        <div class="panel-body">
            <div class="form-grid">
                <div class="field"><label for="name">Désignation *</label><input id="name" name="name" class="input" value="{{ old('name', $article->name) }}" required></div>
                <div class="field"><label for="barcode">Code-barres / QR code (facultatif)</label><input id="barcode" name="barcode" class="input" value="{{ old('barcode', $article->barcode) }}"></div>
                <div class="field"><label for="category_id">Catégorie</label><select id="category_id" name="category_id" class="input"><option value="">Aucune</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $article->category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
                <div class="field"><label for="subcategory_id">Sous-catégorie</label><select id="subcategory_id" name="subcategory_id" class="input"><option value="">Aucune</option>@foreach($subcategories as $sc)<option value="{{ $sc->id }}" @selected(old('subcategory_id', $article->subcategory_id) == $sc->id)>{{ $sc->name }}</option>@endforeach</select></div>
                <div class="field"><label for="brand">Marque</label><input id="brand" name="brand" class="input" value="{{ old('brand', $article->brand) }}"></div>
                <div class="field"><label for="packaging">Conditionnement</label><input id="packaging" name="packaging" class="input" value="{{ old('packaging', $article->packaging) }}" placeholder="Ex. Carton de 12"></div>
                <div class="field"><label for="unit">Unité de mesure *</label><select id="unit" name="unit" class="input" required>@foreach($units as $u)<option value="{{ $u }}" @selected(old('unit', $article->unit) === $u)>{{ $u }}</option>@endforeach</select></div>
                <div class="field"><label for="location_id">Emplacement de stockage</label><select id="location_id" name="location_id" class="input"><option value="">Non précisé</option>@foreach($locations as $loc)<option value="{{ $loc->id }}" @selected(old('location_id', $article->location_id) == $loc->id)>{{ $loc->name }}</option>@endforeach</select></div>
                <div class="field"><label for="supplier_id">Fournisseur</label><select id="supplier_id" name="supplier_id" class="input"><option value="">Non précisé</option>@foreach($suppliers as $sup)<option value="{{ $sup->id }}" @selected(old('supplier_id', $article->supplier_id) == $sup->id)>{{ $sup->name }}</option>@endforeach</select></div>
                <div class="field"><label for="recorded_at">Date d’enregistrement</label><input id="recorded_at" name="recorded_at" type="date" class="input" value="{{ old('recorded_at', optional($article->recorded_at)->format('Y-m-d') ?? now()->toDateString()) }}"></div>
                @if(! $article->exists)
                    <div class="field"><label for="initial_quantity">Quantité initiale *</label><input id="initial_quantity" name="initial_quantity" type="number" min="0" step="1" class="input" value="{{ old('initial_quantity', 0) }}" required></div>
                @else
                    <div class="field"><label>Quantité disponible</label><input class="input" value="{{ $article->available_quantity }} {{ $article->unit }}" readonly style="background:#f8fafc"></div>
                @endif
                <div class="field"><label for="min_threshold">Seuil minimum de stock *</label><input id="min_threshold" name="min_threshold" type="number" min="0" step="1" class="input" value="{{ old('min_threshold', $article->min_threshold ?? 5) }}" required></div>
                <div class="field"><label for="purchase_price">Prix d’achat unitaire (FCFA) *</label><input id="purchase_price" name="purchase_price" type="number" min="0" step="0.01" class="input" value="{{ old('purchase_price', $article->purchase_price ?? 0) }}" required></div>
                <div class="field"><label for="sale_price">Prix de vente unitaire (FCFA, facultatif)</label><input id="sale_price" name="sale_price" type="number" min="0" step="0.01" class="input" value="{{ old('sale_price', $article->sale_price) }}"></div>
                <div class="field"><label for="photo">Photo du produit (PNG, JPG, WEBP)</label><input id="photo" name="photo" type="file" accept="image/png,image/jpeg,image/webp" class="input"></div>
                <div class="field"><label for="status">Statut</label><select id="status" name="status" class="input"><option value="actif" @selected(old('status', $article->status) === 'actif')>Actif</option><option value="archive" @selected(old('status', $article->status) === 'archive')>Archivé</option></select></div>
                <div class="field wide"><label for="description">Description et caractéristiques</label><textarea id="description" name="description" class="input">{{ old('description', $article->description) }}</textarea></div>
                <div class="field wide"><label for="notes">Observations</label><textarea id="notes" name="notes" class="input">{{ old('notes', $article->notes) }}</textarea></div>
            </div>
        </div>
        <div class="panel-head" style="justify-content:flex-end"><button class="btn btn-primary">{{ $article->exists ? 'Enregistrer les modifications' : 'Créer l’article' }}</button></div>
    </form>
@endsection
