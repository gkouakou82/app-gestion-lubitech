@extends('proforma.layout')
@section('title', $client->exists ? 'Modifier le client' : 'Nouveau client')
@section('proforma_content')
    <div class="page-heading"><div><h1>{{ $client->exists ? 'Modifier le client' : 'Ajouter un client' }}</h1><p>Les champs nom et coordonnées facilitent la préparation de vos devis.</p></div><a href="{{ route('clients.index') }}" class="btn btn-secondary">← Retour</a></div>
    <form method="POST" action="{{ $client->exists ? route('clients.update', $client) : route('clients.store') }}" class="panel">
        @csrf @if($client->exists) @method('PUT') @endif
        <div class="panel-body"><div class="form-grid">
            <div class="field"><label for="company">Entreprise *</label><input id="company" name="company" class="input" value="{{ old('company', $client->company ?: $client->name) }}" required></div>
            <div class="field"><label for="referent">Référent / Interlocuteur</label><input id="referent" name="referent" class="input" value="{{ old('referent', $client->referent) }}" placeholder="Ex. M. Kouassi, Resp. Achats…"></div>
            <div class="field"><label for="country">Pays</label><input id="country" name="country" class="input" value="{{ old('country', $client->country ?? 'Côte d’Ivoire') }}" placeholder="Côte d’Ivoire"></div>
            <div class="field"><label for="phone">Téléphone</label><input id="phone" name="phone" class="input" value="{{ old('phone', $client->phone) }}" placeholder="+225 ..."></div>
            <div class="field"><label for="email">E-mail</label><input id="email" name="email" type="email" class="input" value="{{ old('email', $client->email) }}"></div>
            <div class="field"><label for="address">Situation géographique</label><input id="address" name="address" class="input" value="{{ old('address', $client->address) }}" placeholder="Ex. Zone industrielle Yopougon, Marcory VGE…"></div>
        </div></div>
        <div class="panel-head" style="justify-content:flex-end"><button class="btn btn-primary">{{ $client->exists ? 'Enregistrer les modifications' : 'Créer le client' }}</button></div>
    </form>
@endsection
