@extends('admin.layout')
@section('title', 'Gestion des modules')
@section('eyebrow', 'Administration · Gestion des modules')
@section('content')
    <div class="stock-header">
        <div>
            <h1>Gestion des modules</h1>
            <p>Activez, désactivez, renommez, réordonnez et configurez les paramètres métier de chaque module de la plateforme.</p>
        </div>
        <div class="row-actions">
            <a href="{{ route('admin.permissions.index') }}" class="btn btn-primary">Gérer les droits par utilisateur</a>
        </div>
    </div>

    <div style="display:grid;gap:18px">
        @foreach($modules as $moduleKey => $module)
            @php
                $openRoute = match($moduleKey) {
                    'proforma' => route('proforma.dashboard'),
                    'approcaisse' => route('caisses.index'),
                    'stock' => route('stock.dashboard'),
                    'visites' => route('visites.index'),
                    default => route('dashboard'),
                };
            @endphp
            <div class="panel" style="{{ $module->is_enabled ? '' : 'opacity:.78' }}">
                <div class="panel-head" style="background:#0A2A5E;color:#fff;border-bottom:0">
                    <div class="row-actions">
                        <span class="panel-title" style="color:#fff">{{ $module->label }}</span>
                        <span class="badge {{ $module->is_enabled ? 'badge-green' : 'badge-red' }}">{{ $module->is_enabled ? 'Actif' : 'Désactivé' }}</span>
                        <span class="badge badge-gray">Ordre #{{ $module->sort_order }}</span>
                    </div>
                    <div class="row-actions">
                        @if($module->is_enabled)
                            <a href="{{ $openRoute }}" class="btn btn-secondary btn-small">Ouvrir le module ↗</a>
                        @endif
                        <a href="{{ route('module-permissions.index', $moduleKey) }}" class="btn btn-secondary btn-small">Droits d’accès</a>
                        <form method="POST" action="{{ route('admin.modules.toggle', $moduleKey) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn {{ $module->is_enabled ? 'btn-danger' : 'btn-primary' }} btn-small">
                                {{ $module->is_enabled ? 'Désactiver' : 'Activer' }}
                            </button>
                        </form>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.modules.update', $moduleKey) }}">
                    @csrf
                    @method('PUT')
                    <div class="panel-body" style="display:grid;gap:16px">
                        <div class="form-grid" style="grid-template-columns:repeat(auto-fit,minmax(200px,1fr))">
                            <div class="field">
                                <label for="label-{{ $moduleKey }}">Nom affiché du module *</label>
                                <input id="label-{{ $moduleKey }}" name="label" class="input" value="{{ $module->label }}" required>
                            </div>
                            <div class="field">
                                <label for="order-{{ $moduleKey }}">Ordre dans le menu *</label>
                                <input id="order-{{ $moduleKey }}" name="sort_order" type="number" min="1" max="20" class="input" value="{{ $module->sort_order }}" required>
                            </div>
                            <div class="field">
                                <label for="desc-{{ $moduleKey }}">Description</label>
                                <input id="desc-{{ $moduleKey }}" name="description" class="input" value="{{ $module->description }}">
                            </div>
                            <div class="field" style="align-content:end">
                                <label style="display:flex;align-items:center;gap:8px;padding:10px 12px;border:1px solid #dfe5ee;border-radius:9px;background:#f8fafc;cursor:pointer">
                                    <input type="checkbox" name="is_enabled" value="1" @checked($module->is_enabled)>
                                    <span>Module activé sur la plateforme</span>
                                </label>
                            </div>
                        </div>

                        <div style="padding:14px;border:1px solid #e8edf4;border-radius:10px;background:#fafbfd">
                            <div class="table-primary" style="color:#0A2A5E;margin-bottom:12px">Paramètres spécifiques — {{ $module->label }}</div>

                            @if($moduleKey === 'proforma')
                                <div class="form-grid" style="grid-template-columns:repeat(auto-fit,minmax(190px,1fr))">
                                    <div class="field">
                                        <label>Préfixe numérotation</label>
                                        <input name="config[number_prefix]" class="input" value="{{ $module->configValue('number_prefix', 'FP') }}" required>
                                    </div>
                                    <div class="field">
                                        <label>TVA par défaut (%)</label>
                                        <input name="config[default_tax_rate]" type="number" step="0.01" min="0" max="100" class="input" value="{{ $module->configValue('default_tax_rate', 18) }}" required>
                                    </div>
                                    <div class="field">
                                        <label>Délai de livraison par défaut</label>
                                        <input name="config[default_delivery_delay]" class="input" value="{{ $module->configValue('default_delivery_delay', 'Disponible sauf vente') }}">
                                    </div>
                                    <div class="field">
                                        <label>Validité de l’offre par défaut</label>
                                        <input name="config[default_validity]" class="input" value="{{ $module->configValue('default_validity', '1 mois') }}">
                                    </div>
                                    <div class="field">
                                        <label>Mode de paiement par défaut</label>
                                        <select name="config[default_payment_mode]" class="input">
                                            @foreach($proformaModes as $m)
                                                <option value="{{ $m }}" @selected($module->configValue('default_payment_mode', 'Virement') === $m)>{{ $m }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div style="display:flex;gap:16px;flex-wrap:wrap;margin-top:12px">
                                    <label style="display:flex;align-items:center;gap:7px;font-size:12.5px;cursor:pointer">
                                        <input type="checkbox" name="config[block_out_of_stock]" value="1" @checked($module->configValue('block_out_of_stock', true))>
                                        <span>Bloquer la facturation si stock vide / insuffisant</span>
                                    </label>
                                    <label style="display:flex;align-items:center;gap:7px;font-size:12.5px;cursor:pointer">
                                        <input type="checkbox" name="config[auto_deduct_stock]" value="1" @checked($module->configValue('auto_deduct_stock', true))>
                                        <span>Générer automatiquement une sortie de stock à l’encaissement</span>
                                    </label>
                                </div>
                            @elseif($moduleKey === 'approcaisse')
                                <div class="form-grid" style="grid-template-columns:repeat(auto-fit,minmax(200px,1fr))">
                                    <div class="field">
                                        <label>Devise affichée</label>
                                        <input name="config[currency]" class="input" value="{{ $module->configValue('currency', 'FCFA') }}" required>
                                    </div>
                                    <div class="field">
                                        <label>Mode de paiement par défaut</label>
                                        <select name="config[default_payment_mode]" class="input">
                                            @foreach($cashModes as $k => $lbl)
                                                <option value="{{ $k }}" @selected($module->configValue('default_payment_mode', 'especes') === $k)>{{ $lbl }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="field" style="align-content:end">
                                        <label style="display:flex;align-items:center;gap:7px;font-size:12.5px;cursor:pointer;padding:10px 0">
                                            <input type="checkbox" name="config[require_proforma_on_client_payment]" value="1" @checked($module->configValue('require_proforma_on_client_payment', true))>
                                            <span>Exiger une proforma liée pour « Paiement Client »</span>
                                        </label>
                                    </div>
                                </div>
                            @elseif($moduleKey === 'stock')
                                <div class="form-grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr))">
                                    <div class="field"><label>Préfixe Entrées</label><input name="config[entry_prefix]" class="input" value="{{ $module->configValue('entry_prefix', 'BE') }}" required></div>
                                    <div class="field"><label>Préfixe Sorties</label><input name="config[exit_prefix]" class="input" value="{{ $module->configValue('exit_prefix', 'BS') }}" required></div>
                                    <div class="field"><label>Préfixe Retours</label><input name="config[return_prefix]" class="input" value="{{ $module->configValue('return_prefix', 'BR') }}" required></div>
                                    <div class="field"><label>Préfixe Inventaires</label><input name="config[inventory_prefix]" class="input" value="{{ $module->configValue('inventory_prefix', 'INV') }}" required></div>
                                    <div class="field"><label>Seuil alerte par défaut</label><input name="config[default_min_threshold]" type="number" min="0" class="input" value="{{ $module->configValue('default_min_threshold', 5) }}" required></div>
                                </div>
                                <div style="margin-top:12px">
                                    <label style="display:flex;align-items:center;gap:7px;font-size:12.5px;cursor:pointer">
                                        <input type="checkbox" name="config[require_validation]" value="1" @checked($module->configValue('require_validation', true))>
                                        <span>Exiger une validation avant mise à jour du stock sur les bons</span>
                                    </label>
                                </div>
                            @elseif($moduleKey === 'visites')
                                <div class="form-grid" style="grid-template-columns:repeat(auto-fit,minmax(200px,1fr))">
                                    <div class="field">
                                        <label>Type de client par défaut</label>
                                        <select name="config[default_client_type]" class="input">
                                            @foreach($visitClientTypes as $k => $lbl)
                                                <option value="{{ $k }}" @selected($module->configValue('default_client_type', 'prospect') === $k)>{{ $lbl }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="field">
                                        <label>Lieu / canal par défaut</label>
                                        <select name="config[default_location]" class="input">
                                            @foreach($visitLocations as $k => $lbl)
                                                <option value="{{ $k }}" @selected($module->configValue('default_location', 'sur_place') === $k)>{{ $lbl }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="field">
                                        <label>Note de pied de page (Rapport PDF)</label>
                                        <input name="config[pdf_footer_note]" class="input" value="{{ $module->configValue('pdf_footer_note', '') }}" placeholder="Ex. Confidentiel — Usage interne commercial">
                                    </div>
                                </div>
                                <div style="margin-top:12px">
                                    <label style="display:flex;align-items:center;gap:7px;font-size:12.5px;cursor:pointer">
                                        <input type="checkbox" name="config[allow_vendeur_see_all]" value="1" @checked($module->configValue('allow_vendeur_see_all', false))>
                                        <span>Autoriser les vendeurs à voir les visites de toute l’équipe</span>
                                    </label>
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="panel-head" style="justify-content:flex-end;border-top:1px solid #edf0f5">
                        <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
                    </div>
                </form>
            </div>
        @endforeach
    </div>
@endsection
