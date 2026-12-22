@extends('proforma.layout')
@section('title', $product->exists ? 'Modifier un élément' : 'Ajouter au catalogue')
@section('proforma_content')
    <div class="page-heading"><div><h1>{{ $product->exists ? 'Modifier un élément' : 'Ajouter au catalogue' }}</h1><p>Définissez une description claire et un prix en FCFA.</p></div><a href="{{ route('products.index') }}" class="btn btn-secondary">← Retour</a></div>
    <form method="POST" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" class="panel">
        @csrf @if($product->exists) @method('PUT') @endif
        <div class="panel-body"><div class="form-grid">
            <div class="field"><label for="name">Nom *</label><input id="name" name="name" class="input" value="{{ old('name', $product->name) }}" required></div>
            <div class="field"><label for="price">Prix unitaire (FCFA) *</label><input id="price" name="price" type="number" min="0" step="0.01" class="input" value="{{ old('price', $product->price) }}" required></div>
            <div class="field wide"><label for="description">Description</label><textarea id="description" name="description" class="input">{{ old('description', $product->description) }}</textarea></div>
        </div></div>
        <div class="panel-head" style="justify-content:flex-end"><button class="btn btn-primary">{{ $product->exists ? 'Enregistrer les modifications' : 'Ajouter au catalogue' }}</button></div>
    </form>
@endsection
