@extends('stock.layout')
@section('title', 'Paramètres de gestion de stock')
@section('stock_content')
    <div class="stock-header">
        <div><h1>Paramètres de gestion de stock</h1><p>Préfixes, unités, motifs, règles de validation, emplacements/magasins, transferts et autorisations granulaires.</p></div>
    </div>

    <div class="dashboard-panels" style="margin-bottom:18px;align-items:start">
        <form method="POST" action="{{ route('stock.settings.update') }}" class="panel">
            @csrf @method('PUT')
            <div class="panel-head"><div class="panel-title">Préfixes, unités, motifs & validation</div></div>
            <div class="panel-body">
                <div class="form-grid">
                    <div class="field"><label for="prefix_article">Préfixe Articles</label><input id="prefix_article" name="prefix_article" class="input" value="{{ $settings->prefix_article }}" required></div>
                    <div class="field"><label for="prefix_entree">Préfixe Entrées</label><input id="prefix_entree" name="prefix_entree" class="input" value="{{ $settings->prefix_entree }}" required></div>
                    <div class="field"><label for="prefix_sortie">Préfixe Sorties</label><input id="prefix_sortie" name="prefix_sortie" class="input" value="{{ $settings->prefix_sortie }}" required></div>
                    <div class="field"><label for="prefix_retour">Préfixe Retours</label><input id="prefix_retour" name="prefix_retour" class="input" value="{{ $settings->prefix_retour }}" required></div>
                    <div class="field"><label for="prefix_inventaire">Préfixe Inventaires</label><input id="prefix_inventaire" name="prefix_inventaire" class="input" value="{{ $settings->prefix_inventaire }}" required></div>
                    <div class="field"><label for="prefix_transfert">Préfixe Transferts</label><input id="prefix_transfert" name="prefix_transfert" class="input" value="{{ $settings->prefix_transfert }}" required></div>
                    <div class="field wide"><label for="default_min_threshold">Seuil d’alerte par défaut</label><input id="default_min_threshold" type="number" min="0" name="default_min_threshold" class="input" value="{{ $settings->default_min_threshold }}" required></div>
                    <div class="field wide"><label for="units_text">Unités de mesure (séparées par des virgules)</label><textarea id="units_text" name="units_text" class="input">{{ implode(', ', $settings->units()) }}</textarea></div>
                    <div class="field wide"><label for="entry_motifs_text">Motifs d’entrée</label><input id="entry_motifs_text" name="entry_motifs_text" class="input" value="{{ implode(', ', $settings->entryMotifs()) }}"></div>
                    <div class="field wide"><label for="exit_motifs_text">Motifs de sortie</label><input id="exit_motifs_text" name="exit_motifs_text" class="input" value="{{ implode(', ', $settings->exitMotifs()) }}"></div>
                    <div class="field wide" style="display:flex;flex-wrap:wrap;gap:14px">
                        <label><input type="checkbox" name="require_validation_entree" value="1" @checked($settings->require_validation_entree)> Validation obligatoire (Entrées)</label>
                        <label><input type="checkbox" name="require_validation_sortie" value="1" @checked($settings->require_validation_sortie)> Validation obligatoire (Sorties)</label>
                        <label><input type="checkbox" name="require_validation_retour" value="1" @checked($settings->require_validation_retour)> Validation obligatoire (Retours)</label>
                        <label><input type="checkbox" name="require_validation_inventaire" value="1" @checked($settings->require_validation_inventaire)> Validation obligatoire (Inventaires)</label>
                    </div>
                </div>
            </div>
            <div class="panel-head" style="justify-content:flex-end"><button class="btn btn-primary">Enregistrer les paramètres</button></div>
        </form>

        <div style="display:grid;gap:18px">
            <div class="panel">
                <div class="panel-head"><div class="panel-title">Magasins & emplacements de stockage</div></div>
                <div class="panel-body" style="display:grid;gap:12px">
                    <form method="POST" action="{{ route('stock.settings.locations.store') }}" class="row-actions">
                        @csrf
                        <input name="name" class="input" style="flex:1" placeholder="Nouveau magasin / rayon" required>
                        <input name="code" class="input" style="max-width:100px" placeholder="Code">
                        <button class="btn btn-primary btn-small">Ajouter</button>
                    </form>
                    @foreach($locations as $loc)
                        <form method="POST" action="{{ route('stock.settings.locations.update', $loc) }}" class="row-actions">
                            @csrf @method('PUT')
                            <input name="name" class="input" style="flex:1;min-height:34px" value="{{ $loc->name }}" required>
                            <span class="table-muted">{{ $loc->articles_count }} art.</span>
                            <input type="hidden" name="is_active" value="{{ $loc->is_active ? 1 : 0 }}">
                            <button class="btn btn-secondary btn-small">Renommer</button>
                        </form>
                    @endforeach
                </div>
            </div>

            <form method="POST" action="{{ route('stock.settings.transfers.store') }}" class="panel">
                @csrf
                <div class="panel-head"><div class="panel-title">Transfert entre emplacements</div></div>
                <div class="panel-body">
                    <div class="form-grid">
                        <div class="field wide"><label for="t_article">Article *</label><select id="t_article" name="article_id" class="input" required><option value="">Sélectionner</option>@foreach($articles as $a)<option value="{{ $a->id }}">{{ $a->reference }} — {{ $a->name }} ({{ $a->location?->name ?? 'Sans emplacement' }} · Dispo: {{ $a->available_quantity }})</option>@endforeach</select></div>
                        <div class="field"><label for="t_loc">Nouvel emplacement *</label><select id="t_loc" name="to_location_id" class="input" required>@foreach($locations->where('is_active', true) as $loc)<option value="{{ $loc->id }}">{{ $loc->name }}</option>@endforeach</select></div>
                        <div class="field"><label for="t_qty">Quantité *</label><input id="t_qty" type="number" min="1" name="quantity" class="input" value="1" required></div>
                        <div class="field wide"><label for="t_notes">Motif</label><input id="t_notes" name="notes" class="input" placeholder="Ex. Réorganisation entrepôt"></div>
                    </div>
                </div>
                <div class="panel-head" style="justify-content:flex-end"><button class="btn btn-primary">Transférer</button></div>
            </form>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head"><div class="panel-title">Autorisations individuelles — Gestion de stock</div></div>
        <div class="table-wrap"><table class="data-table stock-table">
            <thead><tr><th>Utilisateur</th><th>Profil stock</th><th>Droits individuels</th><th>Action</th></tr></thead>
            <tbody>
            @foreach($users as $u)
                @php($perms = $u->effectiveStockPermissions())
                @php($profile = $u->stockPermission?->stock_profile ?? ($u->canManageUsers() ? 'admin' : 'personnalise'))
                <tr>
                    <td><div class="table-primary">{{ $u->name }}</div><div class="table-muted">{{ $u->email }}</div></td>
                    <td colspan="3">
                        @if($u->canManageUsers())
                            <span class="badge badge-role-admin">Administrateur / Direction — Accès complet permanent</span>
                        @else
                            <form method="POST" action="{{ route('stock.settings.permissions.update', $u) }}" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center">
                                @csrf @method('PUT')
                                <select name="stock_profile" class="input" style="max-width:190px;min-height:34px;font-size:11px">
                                    @foreach($profiles as $pk => $pl)
                                        <option value="{{ $pk }}" @selected($profile === $pk)>{{ $pl }}</option>
                                    @endforeach
                                </select>
                                @foreach(['can_view' => 'Consulter', 'can_create' => 'Créer', 'can_edit' => 'Modifier', 'can_validate' => 'Valider', 'can_print' => 'Imprimer', 'can_export' => 'Exporter', 'can_view_financials' => 'Finances', 'can_manage_settings' => 'Paramètres'] as $flag => $label)
                                    <label style="font-size:11px;display:inline-flex;align-items:center;gap:4px"><input type="checkbox" name="{{ $flag }}" value="1" @checked($perms[$flag])> {{ $label }}</label>
                                @endforeach
                                <button class="btn btn-primary btn-small">Enregistrer</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    </div>
@endsection
