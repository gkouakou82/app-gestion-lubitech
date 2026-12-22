@extends('proforma.layout')
@section('title', $devis->exists ? 'Modifier la facture proforma' : 'Nouvelle facture proforma')
@section('proforma_content')
    @php
        $formItems = old('items', $devis->exists
            ? $devis->items->map(fn ($item, int $idx) => [
                'position' => $item->position ?: ($idx + 1),
                'product_id' => $item->product_id,
                'stock_article_id' => $item->stock_article_id,
                'description' => $item->description,
                'quantity' => $item->quantity,
                'unit' => $item->unit ?: 'PCE',
                'unit_price' => $item->unit_price,
            ])->all()
            : [['position' => 1, 'product_id' => '', 'stock_article_id' => '', 'description' => '', 'quantity' => 1, 'unit' => 'PCE', 'unit_price' => '']]);
    @endphp
    <div class="page-heading">
        <div>
            <h1>{{ $devis->exists ? 'Modifier la facture proforma '.$devis->number : 'Nouvelle facture proforma' }}</h1>
            <p>Numéro généré automatiquement au format <strong>FPjjmmaa-XX</strong> (ex. FP281026-02). Les totaux HT, TVA et TTC sont recalculés côté serveur.</p>
        </div>
        <a href="{{ $devis->exists ? route('devis.show', $devis) : route('devis.index') }}" class="btn btn-secondary">← Retour</a>
    </div>
    @if($clients->isEmpty())
        <div class="flash flash-error">Ajoutez au moins un client avant de créer une facture proforma.
            <a href="{{ route('clients.create') }}">Créer un client</a>
        </div>
    @endif
    <form method="POST" action="{{ $devis->exists ? route('devis.update', $devis) : route('devis.store') }}" class="panel" id="quote-form">
        @csrf @if($devis->exists) @method('PUT') @endif
        <div class="panel-body">
            <div class="form-grid" style="margin-bottom:22px">
                <div class="field">
                    <label for="client_id">Client *</label>
                    <select class="input" name="client_id" id="client_id" required>
                        <option value="">Choisir un client</option>
                        @foreach($clients as $client)
                            <option value="{{ $client->id }}" @selected(old('client_id', $devis->client_id) == $client->id)>{{ $client->name }}{{ $client->company ? ' — '.$client->company : '' }}{{ $client->country ? ' ('.$client->country.')' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="devis_date">Date *</label>
                    <input class="input" type="date" name="devis_date" id="devis_date" value="{{ old('devis_date', optional($devis->devis_date)->format('Y-m-d') ?? now()->toDateString()) }}" required>
                    @include('components.date-backdate-tools', ['targetId' => 'devis_date'])
                </div>
                <div class="field wide">
                    <label for="reference_client">Votre référence (Référence client)</label>
                    <input class="input" type="text" name="reference_client" id="reference_client" value="{{ old('reference_client', $devis->reference_client) }}" placeholder="Ex. RFQ-FAB YOP-ADM-COLIS FIN D'ANNEE FLT">
                </div>
            </div>

            <div style="margin-bottom:22px;padding:16px;border:1px solid #edf0f5;border-radius:12px;background:#fafbfd">
                <div class="panel-title" style="margin-bottom:12px">Suivi de l’affaire & conditions commerciales</div>
                <div class="form-grid">
                    <div class="field">
                        <label for="affaire_suivi_par">Affaire suivie par</label>
                        <input class="input" type="text" name="affaire_suivi_par" id="affaire_suivi_par" value="{{ old('affaire_suivi_par', $devis->affaire_suivi_par) }}" placeholder="Ex. ROSE-MONDE OULAI">
                    </div>
                    <div class="field">
                        <label for="telephone_suivi">Téléphone suivi</label>
                        <input class="input" type="text" name="telephone_suivi" id="telephone_suivi" value="{{ old('telephone_suivi', $devis->telephone_suivi) }}" placeholder="01 71 17 97 21">
                    </div>
                    <div class="field">
                        <label for="fax_suivi">Fax suivi</label>
                        <input class="input" type="text" name="fax_suivi" id="fax_suivi" value="{{ old('fax_suivi', $devis->fax_suivi) }}" placeholder="Fax (facultatif)">
                    </div>
                    <div class="field">
                        <label for="email_suivi">E-mail suivi</label>
                        <input class="input" type="email" name="email_suivi" id="email_suivi" value="{{ old('email_suivi', $devis->email_suivi) }}" placeholder="commercial@lubitech-ci.com">
                    </div>
                    <div class="field">
                        <label for="numero_compte">Notre n° de compte</label>
                        <input class="input" type="text" name="numero_compte" id="numero_compte" value="{{ old('numero_compte', $devis->numero_compte) }}" placeholder="N° de compte (facultatif)">
                    </div>
                    <div class="field">
                        <label for="ref_ddp">Réf. DDP</label>
                        <input class="input" type="text" name="ref_ddp" id="ref_ddp" value="{{ old('ref_ddp', $devis->ref_ddp) }}" placeholder="Réf. DDP (facultatif)">
                    </div>
                    <div class="field">
                        <label for="mode_paiement">Mode de paiement</label>
                        <select class="input" name="mode_paiement" id="mode_paiement">
                            @foreach(\App\Models\Devis::PAYMENT_MODES as $mode)
                                <option value="{{ $mode }}" @selected(old('mode_paiement', $devis->mode_paiement ?? 'Virement') === $mode)>{{ $mode }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="delai_livraison">Délai de livraison</label>
                        <input class="input" type="text" name="delai_livraison" id="delai_livraison" value="{{ old('delai_livraison', $devis->delai_livraison ?? 'Disponible sauf vente') }}" placeholder="Disponible sauf vente">
                    </div>
                    <div class="field">
                        <label for="validite_offre">Validité de l’offre</label>
                        <input class="input" type="text" name="validite_offre" id="validite_offre" value="{{ old('validite_offre', $devis->validite_offre ?? '1 mois') }}" placeholder="1 mois">
                    </div>
                    <div class="field">
                        <label for="tax_rate">TVA (%) *</label>
                        <input class="input" type="number" min="0" max="100" step="0.01" name="tax_rate" id="tax_rate" value="{{ old('tax_rate', $devis->tax_rate ?? 18) }}" required>
                    </div>
                    <div class="field">
                        <label for="valid_until">Date d’échéance (facultatif)</label>
                        <input class="input" type="date" name="valid_until" id="valid_until" value="{{ old('valid_until', optional($devis->valid_until)->format('Y-m-d')) }}">
                    </div>
                </div>
            </div>

            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px">
                <div class="panel-title">Lignes de la facture proforma</div>
                <button type="button" class="btn btn-secondary btn-small" id="add-item">＋ Ajouter une ligne</button>
            </div>
            <datalist id="unit-options">
                @foreach(\App\Models\Devis::DEFAULT_UNITS as $unitOption)
                    <option value="{{ $unitOption }}"></option>
                @endforeach
            </datalist>
            <div id="stock-warning-banner" class="flash flash-error" style="display:none;margin-bottom:12px"></div>
            <div class="table-wrap">
                <table class="data-table" style="min-width:1040px">
                    <thead>
                        <tr>
                            <th style="width:68px">Pos.</th>
                            <th style="width:20%">Article Stock (temps réel)</th>
                            <th style="width:14%">Catalogue</th>
                            <th>Description *</th>
                            <th style="width:88px">Qté *</th>
                            <th style="width:86px">Unité</th>
                            <th style="width:130px">PU HT *</th>
                            <th style="width:125px">Total HT</th>
                            <th style="width:44px"></th>
                        </tr>
                    </thead>
                    <tbody id="items">
                    @foreach($formItems as $index => $item)
                        <tr class="quote-item">
                            <td><input class="input item-position" type="number" min="1" step="1" name="items[{{ $index }}][position]" value="{{ $item['position'] ?? ($loop->iteration) }}"></td>
                            <td>
                                <select class="input item-stock" name="items[{{ $index }}][stock_article_id]">
                                    <option value="">Hors stock (prestation)</option>
                                    @foreach($stockArticles as $article)
                                        @php($isEmpty = (float) $article->available_quantity <= 0)
                                        <option
                                            value="{{ $article->id }}"
                                            data-name="{{ $article->name }}"
                                            data-price="{{ (float) ($article->sale_price ?: $article->purchase_price) }}"
                                            data-unit="{{ strtoupper($article->unit ?: 'PCE') }}"
                                            data-stock="{{ (float) $article->available_quantity }}"
                                            @selected(($item['stock_article_id'] ?? '') == $article->id)
                                        >
                                            {{ $article->reference }} — {{ $article->name }} ({{ $isEmpty ? 'RUPTURE : 0' : 'Stock : '.rtrim(rtrim(number_format((float) $article->available_quantity, 2, '.', ''), '0'), '.') }})
                                        </option>
                                    @endforeach
                                </select>
                                <div class="item-stock-badge" style="font-size:11px;margin-top:3px"></div>
                            </td>
                            <td>
                                <select class="input item-product" name="items[{{ $index }}][product_id]">
                                    <option value="">Personnalisé</option>
                                    @foreach($products as $product)
                                        <option value="{{ $product->id }}" data-name="{{ $product->name }}" data-price="{{ $product->price }}" @selected(($item['product_id'] ?? '') == $product->id)>{{ $product->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td><input class="input item-description" name="items[{{ $index }}][description]" value="{{ $item['description'] ?? '' }}" placeholder="Désignation de l’article ou prestation" required></td>
                            <td><input class="input item-quantity" type="number" min="0.01" step="0.01" name="items[{{ $index }}][quantity]" value="{{ $item['quantity'] ?? 1 }}" required></td>
                            <td><input class="input item-unit" list="unit-options" name="items[{{ $index }}][unit]" value="{{ $item['unit'] ?? 'PCE' }}" placeholder="PCE"></td>
                            <td><input class="input item-price" type="number" min="0" step="0.01" name="items[{{ $index }}][unit_price]" value="{{ $item['unit_price'] ?? '' }}" required></td>
                            <td class="item-total table-primary">0 FCFA</td>
                            <td><button type="button" class="btn btn-danger btn-small remove-item" aria-label="Retirer la ligne">×</button></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <template id="item-template"><tr class="quote-item">
                <td><input class="input item-position" type="number" min="1" step="1" name="items[__INDEX__][position]" value="__POS__"></td>
                <td>
                    <select class="input item-stock" name="items[__INDEX__][stock_article_id]">
                        <option value="">Hors stock (prestation)</option>
                        @foreach($stockArticles as $article)
                            @php($isEmpty = (float) $article->available_quantity <= 0)
                            <option value="{{ $article->id }}" data-name="{{ $article->name }}" data-price="{{ (float) ($article->sale_price ?: $article->purchase_price) }}" data-unit="{{ strtoupper($article->unit ?: 'PCE') }}" data-stock="{{ (float) $article->available_quantity }}">
                                {{ $article->reference }} — {{ $article->name }} ({{ $isEmpty ? 'RUPTURE : 0' : 'Stock : '.rtrim(rtrim(number_format((float) $article->available_quantity, 2, '.', ''), '0'), '.') }})
                            </option>
                        @endforeach
                    </select>
                    <div class="item-stock-badge" style="font-size:11px;margin-top:3px"></div>
                </td>
                <td><select class="input item-product" name="items[__INDEX__][product_id]"><option value="">Personnalisé</option>@foreach($products as $product)<option value="{{ $product->id }}" data-name="{{ $product->name }}" data-price="{{ $product->price }}">{{ $product->name }}</option>@endforeach</select></td>
                <td><input class="input item-description" name="items[__INDEX__][description]" placeholder="Désignation de l’article ou prestation" required></td>
                <td><input class="input item-quantity" type="number" min="0.01" step="0.01" name="items[__INDEX__][quantity]" value="1" required></td>
                <td><input class="input item-unit" list="unit-options" name="items[__INDEX__][unit]" value="PCE" placeholder="PCE"></td>
                <td><input class="input item-price" type="number" min="0" step="0.01" name="items[__INDEX__][unit_price]" required></td>
                <td class="item-total table-primary">0 FCFA</td>
                <td><button type="button" class="btn btn-danger btn-small remove-item" aria-label="Retirer la ligne">×</button></td>
            </tr></template>

            <div class="form-grid" style="margin-top:22px;align-items:start">
                <div class="field"><label for="notes">Observations complémentaires</label><textarea class="input" id="notes" name="notes" placeholder="Précisions techniques, mentions particulières…">{{ old('notes', $devis->notes) }}</textarea></div>
                <div style="padding:15px 17px;border:1px solid #e8edf4;border-radius:12px;background:#fafbfd">
                    <div class="field" style="margin-bottom:10px"><label for="discount">Remise éventuelle (FCFA)</label><input class="input" type="number" min="0" step="0.01" name="discount" id="discount" value="{{ old('discount', $devis->discount ?? 0) }}"></div>
                    <div class="summary-row"><span>TOTAL HT</span><strong id="subtotal-preview">0 FCFA</strong></div>
                    <div class="summary-row"><span id="tax-label">TVA (18%)</span><strong id="tax-preview">0 FCFA</strong></div>
                    <div class="summary-row" style="border-top:2px solid #055283;padding-top:13px;font-size:15px"><strong style="color:#14213a">TOTAL TTC</strong><strong id="total-preview" style="color:#055283">0 FCFA</strong></div>
                </div>
            </div>
        </div>
        <div class="panel-head" style="justify-content:flex-end">
            <button id="submit-proforma-btn" class="btn btn-primary" @disabled($clients->isEmpty())>{{ $devis->exists ? 'Enregistrer la proforma' : 'Créer la facture proforma' }}</button>
        </div>
    </form>
    <script>
        (() => {
            const list = document.getElementById('items');
            const template = document.getElementById('item-template');
            const stockBanner = document.getElementById('stock-warning-banner');
            const submitBtn = document.getElementById('submit-proforma-btn');
            const hasNoClients = {{ $clients->isEmpty() ? 'true' : 'false' }};
            const money = value => `${new Intl.NumberFormat('fr-FR', {maximumFractionDigits: 0}).format(value)} FCFA`;
            const refresh = () => {
                let subtotal = 0;
                const requestedByArticle = {};
                const rows = [...list.querySelectorAll('.quote-item')];
                rows.forEach(row => {
                    const qty = Number(row.querySelector('.item-quantity').value || 0);
                    const price = Number(row.querySelector('.item-price').value || 0);
                    const line = qty * price;
                    subtotal += line;
                    row.querySelector('.item-total').textContent = money(line);
                    const stockSelect = row.querySelector('.item-stock');
                    if (stockSelect && stockSelect.value) {
                        requestedByArticle[stockSelect.value] = (requestedByArticle[stockSelect.value] || 0) + qty;
                    }
                });

                const stockErrors = [];
                rows.forEach(row => {
                    const stockSelect = row.querySelector('.item-stock');
                    const badge = row.querySelector('.item-stock-badge');
                    if (!stockSelect || !badge) return;
                    if (!stockSelect.value) {
                        badge.textContent = '';
                        return;
                    }
                    const opt = stockSelect.selectedOptions[0];
                    const avail = Number(opt?.dataset.stock || 0);
                    const totalReq = requestedByArticle[stockSelect.value] || 0;
                    if (avail <= 0) {
                        badge.innerHTML = '<span style="color:#b91c1c;font-weight:700">⚠ Stock vide (0) — impossible de facturer</span>';
                        stockErrors.push(`Stock vide pour « ${opt.dataset.name} » : impossible de facturer.`);
                    } else if (totalReq > avail) {
                        badge.innerHTML = `<span style="color:#b91c1c;font-weight:700">⚠ Insuffisant (dispo : ${avail})</span>`;
                        stockErrors.push(`Stock insuffisant pour « ${opt.dataset.name} » (demandé : ${totalReq}, disponible : ${avail}).`);
                    } else {
                        badge.innerHTML = `<span style="color:#15803d;font-weight:600">✓ Disponible : ${avail}</span>`;
                    }
                });

                if (stockErrors.length > 0) {
                    stockBanner.style.display = 'block';
                    stockBanner.textContent = stockErrors[0];
                    if (submitBtn) submitBtn.disabled = true;
                } else {
                    stockBanner.style.display = 'none';
                    stockBanner.textContent = '';
                    if (submitBtn) submitBtn.disabled = hasNoClients;
                }

                const discount = Math.min(Number(document.getElementById('discount').value || 0), subtotal);
                const taxRate = Number(document.getElementById('tax_rate').value || 0);
                const tax = Math.max(0, subtotal - discount) * taxRate / 100;
                document.getElementById('tax-label').textContent = `TVA (${taxRate}%)`;
                document.getElementById('subtotal-preview').textContent = money(subtotal);
                document.getElementById('tax-preview').textContent = money(tax);
                document.getElementById('total-preview').textContent = money(subtotal - discount + tax);
            };
            document.getElementById('add-item').addEventListener('click', () => {
                const index = Date.now();
                const nextPos = list.querySelectorAll('.quote-item').length + 1;
                const html = template.innerHTML
                    .replaceAll('__INDEX__', String(index))
                    .replaceAll('__POS__', String(nextPos));
                list.insertAdjacentHTML('beforeend', html);
                refresh();
            });
            list.addEventListener('input', refresh);
            list.addEventListener('change', event => {
                const row = event.target.closest('tr');
                if (event.target.matches('.item-stock')) {
                    const option = event.target.selectedOptions[0];
                    if (option.value) {
                        if (option.dataset.name) row.querySelector('.item-description').value = option.dataset.name;
                        if (option.dataset.price) row.querySelector('.item-price').value = option.dataset.price;
                        if (option.dataset.unit) row.querySelector('.item-unit').value = option.dataset.unit;
                    }
                    refresh();
                } else if (event.target.matches('.item-product')) {
                    const option = event.target.selectedOptions[0];
                    if (option.dataset.name) row.querySelector('.item-description').value = option.dataset.name;
                    if (option.dataset.price) row.querySelector('.item-price').value = option.dataset.price;
                    refresh();
                }
            });
            list.addEventListener('click', event => {
                if (event.target.matches('.remove-item')) {
                    if (list.querySelectorAll('.quote-item').length > 1) event.target.closest('tr').remove();
                    refresh();
                }
            });
            document.getElementById('discount').addEventListener('input', refresh);
            document.getElementById('tax_rate').addEventListener('input', refresh);
            refresh();
        })();
    </script>
@endsection
