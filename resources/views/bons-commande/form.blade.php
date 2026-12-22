@extends('proforma.layout')
@section('title', 'Nouveau Bon de commande')
@section('proforma_content')
    @php
        $prefillItems = old('items', $sourceDevis
            ? $sourceDevis->items->map(fn ($i) => [
                'stock_article_id' => $i->stock_article_id,
                'description' => $i->description,
                'quantity' => $i->quantity,
                'unit' => $i->unit ?: 'PCE',
                'unit_price' => $i->unit_price,
            ])->all()
            : [['stock_article_id' => '', 'description' => '', 'quantity' => 1, 'unit' => 'PCE', 'unit_price' => '']]);
    @endphp
    <div class="stock-header">
        <div>
            <h1>Nouveau Bon de commande</h1>
            <p>Numéro généré automatiquement au format <strong>BCjjmmaa-XX</strong>.</p>
        </div>
        <a href="{{ route('bons-commande.index') }}" class="btn btn-secondary">← Liste des bons de commande</a>
    </div>

    <form method="POST" action="{{ route('bons-commande.store') }}" class="panel">
        @csrf
        <div class="panel-body" style="display:grid;gap:18px">
            <div class="form-grid">
                <div class="field">
                    <label for="client_id">Client *</label>
                    <select id="client_id" name="client_id" class="input" required>
                        <option value="">Sélectionner un client</option>
                        @foreach($clients as $c)
                            <option value="{{ $c->id }}" @selected(old('client_id', $sourceDevis?->client_id) == $c->id)>{{ $c->name }}{{ $c->company ? ' — '.$c->company : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="order_date">Date du bon de commande *</label>
                    <input id="order_date" name="order_date" type="date" class="input" value="{{ old('order_date', now()->toDateString()) }}" required>
                    @include('components.date-backdate-tools', ['targetId' => 'order_date'])
                </div>
                <div class="field">
                    <label for="devis_id">Proforma liée (facultatif)</label>
                    <select id="devis_id" name="devis_id" class="input">
                        <option value="">Aucune proforma</option>
                        @foreach($proformas as $p)
                            <option value="{{ $p->id }}" @selected(old('devis_id', $sourceDevis?->id) == $p->id)>{{ $p->number }} — {{ $p->client?->name }} ({{ number_format($p->total, 0, ',', ' ') }} FCFA)</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="supplier_name">Fournisseur</label>
                    <input id="supplier_name" name="supplier_name" list="bc-suppliers-list" class="input" value="{{ old('supplier_name') }}" placeholder="Nom du fournisseur (ou choisir)">
                    <datalist id="bc-suppliers-list">
                        @foreach($suppliers as $supplierName)
                            <option value="{{ $supplierName }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="field">
                    <label for="reference_client">Référence client</label>
                    <input id="reference_client" name="reference_client" class="input" value="{{ old('reference_client', $sourceDevis?->reference_client) }}">
                </div>
                <div class="field">
                    <label for="delai_livraison">Délai de livraison</label>
                    <input id="delai_livraison" name="delai_livraison" class="input" value="{{ old('delai_livraison', $sourceDevis?->delai_livraison ?? 'Disponible sauf vente') }}">
                </div>
                <div class="field">
                    <label for="mode_paiement">Mode de paiement</label>
                    <select id="mode_paiement" name="mode_paiement" class="input">
                        @foreach(\App\Models\Devis::PAYMENT_MODES as $mode)
                            <option value="{{ $mode }}" @selected(old('mode_paiement', $sourceDevis?->mode_paiement ?? 'Virement') === $mode)>{{ $mode }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="tax_rate">TVA (%) *</label>
                    <input id="tax_rate" name="tax_rate" type="number" min="0" max="100" step="0.01" class="input" value="{{ old('tax_rate', $sourceDevis?->tax_rate ?? $defaultTaxRate) }}" required>
                </div>
                <div class="field">
                    <label for="discount">Remise (FCFA)</label>
                    <input id="discount" name="discount" type="number" min="0" step="0.01" class="input" value="{{ old('discount', $sourceDevis?->discount ?? 0) }}">
                </div>
            </div>

            <div style="display:flex;justify-content:space-between;align-items:center">
                <div class="panel-title">Articles commandés</div>
                <button type="button" id="add-bc-item" class="btn btn-secondary btn-small">+ Ajouter une ligne</button>
            </div>
            <div class="table-wrap">
                <table class="data-table" style="min-width:740px">
                    <thead><tr><th>Description *</th><th style="width:95px">Qté *</th><th style="width:95px">Unité</th><th style="width:140px">P.U HT *</th><th style="width:48px"></th></tr></thead>
                    <tbody id="bc-items">
                        @foreach($prefillItems as $idx => $row)
                            <tr class="bc-row">
                                <td>
                                    <input type="hidden" name="items[{{ $idx }}][stock_article_id]" value="{{ $row['stock_article_id'] ?? '' }}">
                                    <input name="items[{{ $idx }}][description]" class="input" value="{{ $row['description'] ?? '' }}" required placeholder="Désignation">
                                </td>
                                <td><input name="items[{{ $idx }}][quantity]" type="number" min="0.01" step="0.01" class="input" value="{{ $row['quantity'] ?? 1 }}" required></td>
                                <td><input name="items[{{ $idx }}][unit]" class="input" value="{{ $row['unit'] ?? 'PCE' }}"></td>
                                <td><input name="items[{{ $idx }}][unit_price]" type="number" min="0" step="0.01" class="input" value="{{ $row['unit_price'] ?? 0 }}" required></td>
                                <td><button type="button" class="btn btn-danger btn-small" onclick="if(document.querySelectorAll('.bc-row').length>1)this.closest('tr').remove()">×</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="field">
                <label for="notes">Observations</label>
                <textarea id="notes" name="notes" class="input" rows="3">{{ old('notes', $sourceDevis?->notes) }}</textarea>
            </div>
        </div>
        <div class="panel-head" style="justify-content:flex-end">
            <button type="submit" class="btn btn-primary">Enregistrer le bon de commande</button>
        </div>
    </form>

    <script>
        document.getElementById('add-bc-item')?.addEventListener('click', () => {
            const idx = Date.now();
            document.getElementById('bc-items').insertAdjacentHTML('beforeend', `
                <tr class="bc-row">
                    <td><input name="items[${idx}][description]" class="input" required placeholder="Désignation"></td>
                    <td><input name="items[${idx}][quantity]" type="number" min="0.01" step="0.01" class="input" value="1" required></td>
                    <td><input name="items[${idx}][unit]" class="input" value="PCE"></td>
                    <td><input name="items[${idx}][unit_price]" type="number" min="0" step="0.01" class="input" value="0" required></td>
                    <td><button type="button" class="btn btn-danger btn-small" onclick="if(document.querySelectorAll('.bc-row').length>1)this.closest('tr').remove()">×</button></td>
                </tr>
            `);
        });
    </script>
@endsection
