@extends('stock.layout')
@section('title', 'Nouveau bon d’entrée')
@section('stock_content')
    <div class="stock-header">
        <div><h1>Nouveau bon d’entrée</h1><p>Numéro généré automatiquement ({{ $settings->prefix_entree }}-AAAAMMJJ-XXX).</p></div>
        <a href="{{ route('stock.entries.index') }}" class="btn btn-secondary">← Retour aux entrées</a>
    </div>

    <form method="POST" action="{{ route('stock.entries.store') }}" enctype="multipart/form-data" class="panel">
        @csrf
        <div class="panel-body">
            <div class="form-grid" style="margin-bottom:20px">
                <div class="field"><label for="entry_date">Date d’entrée *</label><input id="entry_date" type="date" name="entry_date" class="input" value="{{ old('entry_date', now()->toDateString()) }}" required>@include('components.date-backdate-tools', ['targetId' => 'entry_date'])</div>
                <div class="field"><label for="supplier_id">Fournisseur</label><select id="supplier_id" name="supplier_id" class="input"><option value="">Non précisé</option>@foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(old('supplier_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
                <div class="field"><label for="location_id">Emplacement de stockage</label><select id="location_id" name="location_id" class="input"><option value="">Emplacement de l’article</option>@foreach($locations as $l)<option value="{{ $l->id }}" @selected(old('location_id') == $l->id)>{{ $l->name }}</option>@endforeach</select></div>
                <div class="field"><label for="motif">Motif de l’entrée *</label><select id="motif" name="motif" class="input" required>@foreach($motifs as $m)<option value="{{ $m }}" @selected(old('motif') === $m)>{{ $m }}</option>@endforeach</select></div>
                <div class="field"><label for="po_reference">Réf. bon de commande</label><input id="po_reference" name="po_reference" class="input" value="{{ old('po_reference') }}"></div>
                <div class="field"><label for="invoice_reference">Réf. facture</label><input id="invoice_reference" name="invoice_reference" class="input" value="{{ old('invoice_reference') }}"></div>
                <div class="field"><label for="delivery_note_reference">Réf. bon de livraison</label><input id="delivery_note_reference" name="delivery_note_reference" class="input" value="{{ old('delivery_note_reference') }}"></div>
                <div class="field"><label for="received_by">Réceptionné par</label><input id="received_by" name="received_by" class="input" value="{{ old('received_by', auth()->user()->name) }}"></div>
                <div class="field"><label for="attachment">Pièce justificative (PDF / Image)</label><input id="attachment" type="file" name="attachment" accept=".pdf,image/*" class="input"></div>
                <div class="field"><label for="notes">Observations</label><input id="notes" name="notes" class="input" value="{{ old('notes') }}"></div>
            </div>

            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
                <div class="panel-title">Articles reçus</div>
                <button type="button" id="add-entry-row" class="btn btn-secondary btn-small">+ Ajouter un article</button>
            </div>
            <div class="table-wrap"><table class="data-table" style="min-width:700px">
                <thead><tr><th>Article *</th><th style="width:120px">Quantité *</th><th style="width:160px">Prix achat (FCFA) *</th><th style="width:150px">Total ligne</th><th style="width:50px"></th></tr></thead>
                <tbody id="entry-items">
                    <tr class="entry-row">
                        <td><select name="items[0][article_id]" class="input entry-article" required><option value="">Sélectionner</option>@foreach($articles as $a)<option value="{{ $a->id }}" data-price="{{ $a->purchase_price }}">{{ $a->reference }} — {{ $a->name }} ({{ $a->unit }})</option>@endforeach</select></td>
                        <td><input name="items[0][quantity]" type="number" min="1" step="1" value="1" class="input entry-qty" required></td>
                        <td><input name="items[0][unit_price]" type="number" min="0" step="0.01" value="0" class="input entry-price" required></td>
                        <td class="table-primary entry-line-total">0 FCFA</td>
                        <td><button type="button" class="btn btn-danger btn-small remove-entry-row">×</button></td>
                    </tr>
                </tbody>
            </table></div>
            <div style="text-align:right;margin-top:12px;font-size:15px;font-weight:800;color:#0A2A5E">Montant total : <span id="entry-grand-total">0 FCFA</span></div>

            <template id="entry-row-tpl"><tr class="entry-row">
                <td><select name="items[__I__][article_id]" class="input entry-article" required><option value="">Sélectionner</option>@foreach($articles as $a)<option value="{{ $a->id }}" data-price="{{ $a->purchase_price }}">{{ $a->reference }} — {{ $a->name }} ({{ $a->unit }})</option>@endforeach</select></td>
                <td><input name="items[__I__][quantity]" type="number" min="1" step="1" value="1" class="input entry-qty" required></td>
                <td><input name="items[__I__][unit_price]" type="number" min="0" step="0.01" value="0" class="input entry-price" required></td>
                <td class="table-primary entry-line-total">0 FCFA</td>
                <td><button type="button" class="btn btn-danger btn-small remove-entry-row">×</button></td>
            </tr></template>
        </div>
        <div class="panel-head" style="justify-content:flex-end;gap:10px">
            <button name="action" value="brouillon" class="btn btn-secondary">Enregistrer en brouillon</button>
            <button name="action" value="en_attente" class="btn btn-secondary">Soumettre pour validation</button>
            @if(auth()->user()->hasStockPermission('validate'))
                <button name="action" value="valide" class="btn btn-primary">Enregistrer et valider</button>
            @endif
        </div>
    </form>

    <script>
        (() => {
            const tbody = document.getElementById('entry-items');
            const tpl = document.getElementById('entry-row-tpl');
            const money = v => `${new Intl.NumberFormat('fr-FR', {maximumFractionDigits: 0}).format(v)} FCFA`;
            const recalc = () => {
                let total = 0;
                tbody.querySelectorAll('.entry-row').forEach(r => {
                    const line = Number(r.querySelector('.entry-qty').value || 0) * Number(r.querySelector('.entry-price').value || 0);
                    total += line;
                    r.querySelector('.entry-line-total').textContent = money(line);
                });
                document.getElementById('entry-grand-total').textContent = money(total);
            };
            document.getElementById('add-entry-row').addEventListener('click', () => {
                tbody.insertAdjacentHTML('beforeend', tpl.innerHTML.replaceAll('__I__', String(Date.now())));
            });
            tbody.addEventListener('input', recalc);
            tbody.addEventListener('change', e => {
                if (e.target.matches('.entry-article')) {
                    const p = e.target.selectedOptions[0]?.dataset.price;
                    if (p !== undefined) e.target.closest('tr').querySelector('.entry-price').value = p;
                    recalc();
                }
            });
            tbody.addEventListener('click', e => {
                if (e.target.matches('.remove-entry-row') && tbody.querySelectorAll('.entry-row').length > 1) {
                    e.target.closest('tr').remove();
                    recalc();
                }
            });
            recalc();
        })();
    </script>
@endsection
