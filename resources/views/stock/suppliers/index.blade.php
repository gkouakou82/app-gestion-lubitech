@extends('stock.layout')
@section('title', 'Fournisseurs')
@section('stock_content')
    <div class="stock-header">
        <div>
            <h1>Fournisseurs ({{ $suppliers->total() }})</h1>
            <p>Répertoire complet des fournisseurs par domaine d’activité, contacts, coordonnées, produits fournis et historique.</p>
        </div>
        @if(auth()->user()->hasStockPermission('create'))
            <a href="{{ route('excel-import.form', 'fournisseurs') }}" class="btn btn-primary">📥 Importer Excel</a>
        @endif
    </div>

    <form method="GET" action="{{ route('stock.suppliers.index') }}" class="panel" style="margin-bottom:16px">
        <div class="panel-body" style="display:flex;gap:12px;flex-wrap:wrap;align-items:end">
            <div class="field" style="flex:1;min-width:220px">
                <label for="q">Rechercher un fournisseur</label>
                <input id="q" name="q" class="input" value="{{ $search }}" placeholder="Nom, domaine, téléphone, e-mail, produit fourni…">
            </div>
            <div class="field" style="min-width:240px">
                <label for="domain">Domaine d’activité</label>
                <select id="domain" name="domain" class="input">
                    <option value="">Tous les domaines</option>
                    @foreach($domains as $dom)
                        <option value="{{ $dom }}" @selected($selectedDomain === $dom)>{{ $dom }}</option>
                    @endforeach
                </select>
            </div>
            <div style="display:flex;gap:8px">
                <button class="btn btn-primary">Filtrer</button>
                @if($search !== '' || $selectedDomain !== '')
                    <a href="{{ route('stock.suppliers.index') }}" class="btn btn-secondary">Réinitialiser</a>
                @endif
            </div>
        </div>
    </form>

    @if(auth()->user()->hasStockPermission('create'))
        <details class="panel" style="margin-bottom:18px" {{ $errors->any() ? 'open' : '' }}>
            <summary class="panel-head" style="cursor:pointer;list-style:none">
                <div class="panel-title">＋ Ajouter un fournisseur</div>
                <span class="btn btn-secondary btn-small">Ouvrir / Fermer</span>
            </summary>
            <form method="POST" action="{{ route('stock.suppliers.store') }}">
                @csrf
                <div class="panel-body">
                    <div class="form-grid">
                        <div class="field"><label for="name">Raison sociale *</label><input id="name" name="name" class="input" value="{{ old('name') }}" required></div>
                        <div class="field"><label for="activity_domain">Domaine d’activité</label><input id="activity_domain" name="activity_domain" class="input" value="{{ old('activity_domain') }}" placeholder="Ex. QUINCAILLERIE, FERRAILLE, EPI…"></div>
                        <div class="field"><label for="contact_name">Nom du contact</label><input id="contact_name" name="contact_name" class="input" value="{{ old('contact_name') }}"></div>
                        <div class="field"><label for="phone">Téléphone principal</label><input id="phone" name="phone" class="input" value="{{ old('phone') }}"></div>
                        <div class="field"><label for="secondary_phone">Autres téléphones</label><input id="secondary_phone" name="secondary_phone" class="input" value="{{ old('secondary_phone') }}" placeholder="Ex. 27-21-22-14-14 (Marcory)"></div>
                        <div class="field"><label for="whatsapp">WhatsApp</label><input id="whatsapp" name="whatsapp" class="input" value="{{ old('whatsapp') }}"></div>
                        <div class="field"><label for="email">E-mail principal</label><input id="email" type="email" name="email" class="input" value="{{ old('email') }}"></div>
                        <div class="field"><label for="secondary_email">Autres e-mails</label><input id="secondary_email" name="secondary_email" class="input" value="{{ old('secondary_email') }}" placeholder="Ex. commercial2@fournisseur.com"></div>
                        <div class="field"><label for="address">Adresse géographique</label><input id="address" name="address" class="input" value="{{ old('address') }}"></div>
                        <div class="field wide"><label for="products_supplied">Produits fournis</label><input id="products_supplied" name="products_supplied" class="input" value="{{ old('products_supplied') }}" placeholder="Ex. Vannes, tubes inox, roulements, EPI…"></div>
                        <div class="field wide"><label for="notes">Observations</label><input id="notes" name="notes" class="input" value="{{ old('notes') }}"></div>
                    </div>
                </div>
                <div class="panel-head" style="justify-content:flex-end"><button class="btn btn-primary">Enregistrer le fournisseur</button></div>
            </form>
        </details>
    @endif

    <div class="panel">
        <div class="table-wrap"><table class="data-table stock-table">
            <thead>
                <tr>
                    <th>Fournisseur</th>
                    <th>Domaine d’activité</th>
                    <th>Téléphones</th>
                    <th>Adresses e-mail</th>
                    <th>Produits / Observations</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse($suppliers as $s)
                <tr>
                    <td>
                        <a href="{{ route('stock.suppliers.show', $s) }}" class="table-primary" style="text-decoration:none;color:#0A2A5E">{{ $s->name }}</a>
                        @if($s->contact_name)<div class="table-muted">Contact : {{ $s->contact_name }}</div>@endif
                        @if($s->address)<div class="table-muted">{{ $s->address }}</div>@endif
                    </td>
                    <td>
                        @if($s->activity_domain)
                            @foreach(array_map('trim', explode('·', $s->activity_domain)) as $domBadge)
                                <span class="badge badge-gray" style="margin:0 4px 4px 0;display:inline-block">{{ $domBadge }}</span>
                            @endforeach
                        @else
                            <span class="table-muted">—</span>
                        @endif
                    </td>
                    <td style="white-space:nowrap">
                        @if($s->phone)<div class="table-primary">{{ $s->phone }}</div>@endif
                        @if($s->secondary_phone)<div class="table-muted">{{ $s->secondary_phone }}</div>@endif
                        @if($s->whatsapp)<div class="table-muted">WA : {{ $s->whatsapp }}</div>@endif
                        @if(! $s->phone && ! $s->secondary_phone && ! $s->whatsapp)<span class="table-muted">—</span>@endif
                    </td>
                    <td>
                        @if($s->email)<div><a href="mailto:{{ $s->email }}" style="color:#0A2A5E;text-decoration:none">{{ $s->email }}</a></div>@endif
                        @if($s->secondary_email)<div class="table-muted">{{ $s->secondary_email }}</div>@endif
                        @if(! $s->email && ! $s->secondary_email)<span class="table-muted">—</span>@endif
                    </td>
                    <td style="max-width:260px">
                        @if($s->products_supplied)<div style="font-size:12px">{{ $s->products_supplied }}</div>@endif
                        @if($s->notes && $s->notes !== $s->products_supplied)<div class="table-muted">{{ $s->notes }}</div>@endif
                        @if(! $s->products_supplied && ! $s->notes)<span class="table-muted">—</span>@endif
                    </td>
                    <td>
                        <a href="{{ route('stock.suppliers.show', $s) }}" class="btn btn-secondary btn-small">Fiche</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty-state">Aucun fournisseur trouvé.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="pagination">{{ $suppliers->links() }}</div>
    </div>
@endsection
