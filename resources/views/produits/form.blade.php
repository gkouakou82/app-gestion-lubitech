@extends('layouts.app')
@section('title', $produit->exists ? 'Modifier le produit' : 'Nouveau produit')
@section('eyebrow', 'Gestion de stock')
@section('content')
    <div class="stock-header">
        <div>
            <h1>{{ $produit->exists ? 'Modifier le produit '.$produit->code : 'Nouveau Produit' }}</h1>
            <p>Définissez les caractéristiques du produit, son prix unitaire HT et son seuil d’alerte.</p>
        </div>
        <a href="{{ route('produits.index') }}" class="btn btn-secondary">← Retour au stock</a>
    </div>

    <form method="POST" action="{{ $produit->exists ? route('produits.update', $produit) : route('produits.store') }}" class="panel">
        @csrf
        @if($produit->exists) @method('PUT') @endif
        <div class="panel-head" style="background:#0A2A5E;color:#fff;border-bottom:0">
            <div class="panel-title" style="color:#fff">Fiche Produit</div>
        </div>
        <div class="panel-body">
            <div class="form-grid">
                <div class="field">
                    <label for="code">Code *</label>
                    <input id="code" name="code" class="input" value="{{ old('code', $produit->code) }}" placeholder="Ex. LUB-001" maxlength="60" required>
                </div>
                <div class="field">
                    <label for="unite">Unité *</label>
                    <select id="unite" name="unite" class="input" required>
                        @foreach(\App\Models\Produit::UNITES as $unite)
                            <option value="{{ $unite }}" @selected(old('unite', $produit->unite ?? 'Pcs') === $unite)>{{ $unite }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field wide">
                    <label for="description">Description *</label>
                    <input id="description" name="description" class="input" value="{{ old('description', $produit->description) }}" placeholder="Désignation complète du produit" maxlength="255" required>
                </div>
                <div class="field">
                    <label for="prix_ht">Prix HT (FCFA) *</label>
                    <input id="prix_ht" name="prix_ht" type="number" min="0" step="0.01" class="input" value="{{ old('prix_ht', $produit->prix_ht) }}" required>
                </div>
                <div class="field">
                    <label for="stock_minimum">Stock minimum (seuil d’alerte) *</label>
                    <input id="stock_minimum" name="stock_minimum" type="number" min="0" step="1" class="input" value="{{ old('stock_minimum', $produit->stock_minimum ?? 5) }}" required>
                </div>
                @if(! $produit->exists)
                    <div class="field">
                        <label for="stock_actuel">Stock initial *</label>
                        <input id="stock_actuel" name="stock_actuel" type="number" min="0" step="1" class="input" value="{{ old('stock_actuel', $produit->stock_actuel ?? 0) }}" required>
                    </div>
                @else
                    <div class="field">
                        <label for="stock_actuel_readonly">Stock actuel</label>
                        <input id="stock_actuel_readonly" type="text" class="input" value="{{ $produit->stock_actuel }} {{ $produit->unite }}" readonly style="background:#f8fafc">
                        <div class="table-muted">Utilisez les boutons Entrée / Sortie sur la liste des produits pour ajuster le stock.</div>
                    </div>
                @endif
            </div>
        </div>
        <div class="panel-head" style="justify-content:flex-end">
            <button class="btn btn-primary">{{ $produit->exists ? 'Enregistrer les modifications' : 'Créer le produit' }}</button>
        </div>
    </form>
@endsection
