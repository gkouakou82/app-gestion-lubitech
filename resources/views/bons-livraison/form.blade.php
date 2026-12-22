@extends('proforma.layout')
@section('title', 'Nouveau Bon de livraison')
@section('proforma_content')
    @php
        $source = $sourceOrder ?: $sourceDevis;
        $prefillItems = old('items', $source
            ? $source->items->map(fn ($i) => [
                'stock_article_id' => $i->stock_article_id,
                'description' => $i->description,
                'quantity_ordered' => $i->quantity,
                'quantity_delivered' => $i->quantity,
                'unit' => $i->unit ?: 'PCE',
                'observation' => '',
            ])->all()
            : [['stock_article_id' => '', 'description' => '', 'quantity_ordered' => 1, 'quantity_delivered' => 1, 'unit' => 'PCE', 'observation' => '']]);
    @endphp
    <div class="stock-header">
        <div>
            <h1>Nouveau Bon de livraison</h1>
            <p>Numéro généré automatiquement au format <strong>BLjjmmaa-XX</strong>.</p>
        </div>
        <a href="{{ route('bons-livraison.index') }}" class="btn btn-secondary">← Liste des bons de livraison</a>
    </div>

    <form method="POST" action="{{ route('bons-livraison.store') }}" class="panel">
        @csrf
        <div class="panel-body" style="display:grid;gap:18px">
            <div class="form-grid">
                <div class="field">
                    <label for="client_id">Client *</label>
                    <select id="client_id" name="client_id" class="input" required>
                        <option value="">Sélectionner un client</option>
                        @foreach($clients as $c)
                            <option value="{{ $c->id }}" @selected(old('client_id', $source?->client_id) == $c->id)>{{ $c->name }}{{ $c->company ? ' — '.$c->company : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="delivery_date">Date de livraison *</label>
                    <input id="delivery_date" name="delivery_date" type="date" class="input" value="{{ old('delivery_date', now()->toDateString()) }}" required>
                    @include('components.date-backdate-tools', ['targetId' => 'delivery_date'])
                </div>
                <div class="field">
                    <label for="devis_id">Proforma liée (facultatif)</label>
                    <select id="devis_id" name="devis_id" class="input">
                        <option value="">Aucune proforma</option>
                        @foreach($proformas as $p)
                            <option value="{{ $p->id }}" @selected(old('devis_id', $sourceOrder?->devis_id ?? $sourceDevis?->id) == $p->id)>{{ $p->number }} — {{ $p->client?->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="bon_commande_id">Bon de commande lié (facultatif)</label>
                    <select id="bon_commande_id" name="bon_commande_id" class="input">
                        <option value="">Aucun bon de commande</option>
                        @foreach($orders as $o)
                            <option value="{{ $o->id }}" @selected(old('bon_commande_id', $sourceOrder?->id) == $o->id)>{{ $o->number }} — {{ $o->client?->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="supplier_name">Fournisseur</label>
                    <input id="supplier_name" name="supplier_name" list="bl-suppliers-list" class="input" value="{{ old('supplier_name', $sourceOrder?->supplier_name) }}" placeholder="Nom du fournisseur (ou choisir)">
                    <datalist id="bl-suppliers-list">
                        @foreach($suppliers as $supplierName)
                            <option value="{{ $supplierName }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="field">
                    <label for="delivery_address">Adresse / Lieu de livraison</label>
                    <input id="delivery_address" name="delivery_address" class="input" value="{{ old('delivery_address') }}" placeholder="Ex. Zone Industrielle Yopougon">
                </div>
                <div class="field">
                    <label for="delivered_by">Livré par (Livreur / Chauffeur)</label>
                    <input id="delivered_by" name="delivered_by" class="input" value="{{ old('delivered_by', auth()->user()->name) }}">
                </div>
                <div class="field wide">
                    <label for="received_by">Réceptionné par (Nom côté client)</label>
                    <input id="received_by" name="received_by" class="input" value="{{ old('received_by') }}" placeholder="Nom du réceptionnaire client">
                </div>
            </div>

            <div style="display:flex;justify-content:space-between;align-items:center">
                <div class="panel-title">Articles livrés</div>
                <button type="button" id="add-bl-item" class="btn btn-secondary btn-small">+ Ajouter une ligne</button>
            </div>
            <div class="table-wrap">
                <table class="data-table" style="min-width:780px">
                    <thead><tr><th>Description *</th><th style="width:105px">Qté cmd. *</th><th style="width:105px">Qté livrée *</th><th style="width:90px">Unité</th><th>Observation</th><th style="width:48px"></th></tr></thead>
                    <tbody id="bl-items">
                        @foreach($prefillItems as $idx => $row)
                            <tr class="bl-row">
                                <td>
                                    <input type="hidden" name="items[{{ $idx }}][stock_article_id]" value="{{ $row['stock_article_id'] ?? '' }}">
                                    <input name="items[{{ $idx }}][description]" class="input" value="{{ $row['description'] ?? '' }}" required placeholder="Désignation">
                                </td>
                                <td><input name="items[{{ $idx }}][quantity_ordered]" type="number" min="0" step="0.01" class="input" value="{{ $row['quantity_ordered'] ?? 1 }}" required></td>
                                <td><input name="items[{{ $idx }}][quantity_delivered]" type="number" min="0.01" step="0.01" class="input" value="{{ $row['quantity_delivered'] ?? 1 }}" required></td>
                                <td><input name="items[{{ $idx }}][unit]" class="input" value="{{ $row['unit'] ?? 'PCE' }}"></td>
                                <td><input name="items[{{ $idx }}][observation]" class="input" value="{{ $row['observation'] ?? '' }}" placeholder="RAS"></td>
                                <td><button type="button" class="btn btn-danger btn-small" onclick="if(document.querySelectorAll('.bl-row').length>1)this.closest('tr').remove()">×</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="field">
                <label for="notes">Observations générales</label>
                <textarea id="notes" name="notes" class="input" rows="3">{{ old('notes') }}</textarea>
            </div>
        </div>
        <div class="panel-head" style="justify-content:flex-end">
            <button type="submit" class="btn btn-primary">Enregistrer le bon de livraison</button>
        </div>
    </form>

    <script>
        document.getElementById('add-bl-item')?.addEventListener('click', () => {
            const idx = Date.now();
            document.getElementById('bl-items').insertAdjacentHTML('beforeend', `
                <tr class="bl-row">
                    <td><input name="items[${idx}][description]" class="input" required placeholder="Désignation"></td>
                    <td><input name="items[${idx}][quantity_ordered]" type="number" min="0" step="0.01" class="input" value="1" required></td>
                    <td><input name="items[${idx}][quantity_delivered]" type="number" min="0.01" step="0.01" class="input" value="1" required></td>
                    <td><input name="items[${idx}][unit]" class="input" value="PCE"></td>
                    <td><input name="items[${idx}][observation]" class="input" placeholder="RAS"></td>
                    <td><button type="button" class="btn btn-danger btn-small" onclick="if(document.querySelectorAll('.bl-row').length>1)this.closest('tr').remove()">×</button></td>
                </tr>
            `);
        });
    </script>
@endsection
