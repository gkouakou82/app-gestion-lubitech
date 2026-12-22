@extends('stock.layout')
@section('title', 'Nouveau bon de sortie')
@section('stock_content')
    <div class="stock-header">
        <div><h1>Nouveau bon de sortie / Demande de matériel</h1><p>Toute sortie supérieure au stock disponible est automatiquement bloquée.</p></div>
        <a href="{{ route('stock.exits.index') }}" class="btn btn-secondary">← Retour aux sorties</a>
    </div>

    <form method="POST" action="{{ route('stock.exits.store') }}" class="panel">
        @csrf
        <div class="panel-body">
            <div class="form-grid" style="margin-bottom:20px">
                <div class="field"><label for="exit_date">Date de sortie *</label><input id="exit_date" type="date" name="exit_date" class="input" value="{{ old('exit_date', now()->toDateString()) }}" required>@include('components.date-backdate-tools', ['targetId' => 'exit_date'])</div>
                <div class="field"><label for="client_id">Client (existant)</label><select id="client_id" name="client_id" class="input"><option value="">Aucun client</option>@foreach($clients as $c)<option value="{{ $c->id }}" @selected(old('client_id') == $c->id)>{{ $c->name }}{{ $c->company ? ' — '.$c->company : '' }}</option>@endforeach</select></div>
                <div class="field"><label for="beneficiary">Service ou bénéficiaire</label><input id="beneficiary" name="beneficiary" class="input" value="{{ old('beneficiary') }}" placeholder="Ex. Service technique"></div>
                <div class="field"><label for="project_name">Projet concerné</label><input id="project_name" name="project_name" class="input" value="{{ old('project_name') }}"></div>
                <div class="field"><label for="po_reference">Réf. bon de commande</label><input id="po_reference" name="po_reference" class="input" value="{{ old('po_reference') }}"></div>
                <div class="field"><label for="motif">Motif de la sortie *</label><select id="motif" name="motif" class="input" required>@foreach($motifs as $m)<option value="{{ $m }}" @selected(old('motif') === $m)>{{ $m }}</option>@endforeach</select></div>
                <div class="field"><label for="requested_by">Demandé par</label><input id="requested_by" name="requested_by" class="input" value="{{ old('requested_by', auth()->user()->name) }}"></div>
                <div class="field"><label for="authorized_by">Autorisé par</label><input id="authorized_by" name="authorized_by" class="input" value="{{ old('authorized_by') }}"></div>
                <div class="field"><label for="received_by">Réceptionné par</label><input id="received_by" name="received_by" class="input" value="{{ old('received_by') }}"></div>
                <div class="field"><label for="location_id">Emplacement</label><select id="location_id" name="location_id" class="input"><option value="">Emplacement de l’article</option>@foreach($locations as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach</select></div>
                <div class="field wide"><label for="notes">Observations</label><input id="notes" name="notes" class="input" value="{{ old('notes') }}"></div>
            </div>

            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
                <div class="panel-title">Articles à sortir</div>
                <button type="button" id="add-exit-row" class="btn btn-secondary btn-small">+ Ajouter un article</button>
            </div>
            <div class="table-wrap"><table class="data-table" style="min-width:740px">
                <thead><tr><th>Article *</th><th style="width:110px">Disponible</th><th style="width:120px">Qté demandée *</th><th style="width:120px">Qté sortie *</th><th style="width:110px">Restant</th><th style="width:46px"></th></tr></thead>
                <tbody id="exit-items">
                    <tr class="exit-row">
                        <td><select name="items[0][article_id]" class="input exit-article" required><option value="">Sélectionner</option>@foreach($articles as $a)<option value="{{ $a->id }}" data-avail="{{ $a->available_quantity }}">{{ $a->reference }} — {{ $a->name }} (Dispo: {{ $a->available_quantity }} {{ $a->unit }})</option>@endforeach</select></td>
                        <td class="table-primary exit-avail">—</td>
                        <td><input name="items[0][quantity_requested]" type="number" min="1" step="1" value="1" class="input exit-req" required></td>
                        <td><input name="items[0][quantity_issued]" type="number" min="1" step="1" value="1" class="input exit-iss" required></td>
                        <td class="table-primary exit-rem">—</td>
                        <td><button type="button" class="btn btn-danger btn-small remove-exit-row">×</button></td>
                    </tr>
                </tbody>
            </table></div>
            <template id="exit-row-tpl"><tr class="exit-row">
                <td><select name="items[__I__][article_id]" class="input exit-article" required><option value="">Sélectionner</option>@foreach($articles as $a)<option value="{{ $a->id }}" data-avail="{{ $a->available_quantity }}">{{ $a->reference }} — {{ $a->name }} (Dispo: {{ $a->available_quantity }} {{ $a->unit }})</option>@endforeach</select></td>
                <td class="table-primary exit-avail">—</td>
                <td><input name="items[__I__][quantity_requested]" type="number" min="1" step="1" value="1" class="input exit-req" required></td>
                <td><input name="items[__I__][quantity_issued]" type="number" min="1" step="1" value="1" class="input exit-iss" required></td>
                <td class="table-primary exit-rem">—</td>
                <td><button type="button" class="btn btn-danger btn-small remove-exit-row">×</button></td>
            </tr></template>
        </div>
        <div class="panel-head" style="justify-content:flex-end;gap:10px">
            <button name="action" value="brouillon" class="btn btn-secondary">Brouillon</button>
            <button name="action" value="en_attente" class="btn btn-secondary">Soumettre pour validation</button>
            @if(auth()->user()->hasStockPermission('validate'))
                <button name="action" value="valide" class="btn btn-primary">Valider et sortir du stock</button>
            @endif
        </div>
    </form>

    <script>
        (() => {
            const tbody = document.getElementById('exit-items');
            const tpl = document.getElementById('exit-row-tpl');
            const recalc = () => {
                tbody.querySelectorAll('.exit-row').forEach(r => {
                    const opt = r.querySelector('.exit-article').selectedOptions[0];
                    const avail = opt && opt.dataset.avail !== undefined ? Number(opt.dataset.avail) : null;
                    const iss = Number(r.querySelector('.exit-iss').value || 0);
                    r.querySelector('.exit-avail').textContent = avail === null ? '—' : String(avail);
                    r.querySelector('.exit-rem').textContent = avail === null ? '—' : String(avail - iss);
                    r.querySelector('.exit-rem').style.color = (avail !== null && avail - iss < 0) ? '#bb4b45' : '#0A2A5E';
                });
            };
            document.getElementById('add-exit-row').addEventListener('click', () => {
                tbody.insertAdjacentHTML('beforeend', tpl.innerHTML.replaceAll('__I__', String(Date.now())));
            });
            tbody.addEventListener('input', e => {
                if (e.target.matches('.exit-req')) {
                    e.target.closest('tr').querySelector('.exit-iss').value = e.target.value;
                }
                recalc();
            });
            tbody.addEventListener('change', recalc);
            tbody.addEventListener('click', e => {
                if (e.target.matches('.remove-exit-row') && tbody.querySelectorAll('.exit-row').length > 1) {
                    e.target.closest('tr').remove();
                }
            });
        })();
    </script>
@endsection
