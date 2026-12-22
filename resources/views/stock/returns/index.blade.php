@extends('stock.layout')
@section('title', 'Retours de matériel')
@section('stock_content')
    <div class="stock-header">
        <div><h1>Retours de matériel</h1><p>Les articles utilisables (neuf / bon état) sont réintégrés au stock après validation ; les défectueux sont isolés en quarantaine.</p></div>
    </div>

    @if(auth()->user()->hasStockPermission('create'))
        <form method="POST" action="{{ route('stock.returns.store') }}" class="panel" style="margin-bottom:18px">
            @csrf
            <div class="panel-head"><div class="panel-title">Enregistrer un bon de retour</div></div>
            <div class="panel-body">
                <div class="form-grid">
                    <div class="field"><label for="return_date">Date *</label><input id="return_date" type="date" name="return_date" class="input" value="{{ old('return_date', now()->toDateString()) }}" required></div>
                    <div class="field"><label for="return_type">Type de retour *</label><select id="return_type" name="return_type" class="input" required>@foreach(\App\Models\Stock\StockReturn::TYPE_LABELS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                    <div class="field"><label for="article_id">Article concerné *</label><select id="article_id" name="article_id" class="input" required><option value="">Sélectionner</option>@foreach($articles as $a)<option value="{{ $a->id }}">{{ $a->reference }} — {{ $a->name }} (Dispo: {{ $a->available_quantity }})</option>@endforeach</select></div>
                    <div class="field"><label for="quantity">Quantité retournée *</label><input id="quantity" type="number" min="1" step="1" name="quantity" class="input" value="1" required></div>
                    <div class="field"><label for="condition">État du produit *</label><select id="condition" name="condition" class="input" required>@foreach(\App\Models\Stock\StockReturn::CONDITION_LABELS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                    <div class="field"><label for="initial_reference">Réf. mouvement initial</label><input id="initial_reference" name="initial_reference" class="input" placeholder="Ex. BS-20261210-001"></div>
                    <div class="field"><label for="responsible_name">Responsable</label><input id="responsible_name" name="responsible_name" class="input" value="{{ auth()->user()->name }}"></div>
                    <div class="field"><label for="motif">Motif du retour *</label><input id="motif" name="motif" class="input" required placeholder="Ex. Surplus chantier / défaut constaté"></div>
                    <div class="field wide"><label for="notes">Observations</label><input id="notes" name="notes" class="input"></div>
                </div>
            </div>
            <div class="panel-head" style="justify-content:flex-end;gap:10px">
                <button name="validate_now" value="0" class="btn btn-secondary">Enregistrer en attente</button>
                @if(auth()->user()->hasStockPermission('validate'))
                    <button name="validate_now" value="1" class="btn btn-primary">Enregistrer et valider</button>
                @endif
            </div>
        </form>
    @endif

    <div class="panel">
        <div class="table-wrap"><table class="data-table stock-table">
            <thead><tr><th>N° Retour</th><th>Date</th><th>Type</th><th>Article</th><th>Qté</th><th>État produit</th><th>Motif</th><th>Statut</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($returns as $ret)
                <tr>
                    <td class="table-primary">{{ $ret->number }}</td>
                    <td>{{ $ret->return_date->format('d/m/Y') }}</td>
                    <td>{{ \App\Models\Stock\StockReturn::TYPE_LABELS[$ret->return_type] ?? $ret->return_type }}</td>
                    <td>{{ $ret->article?->reference }} — {{ $ret->article?->name }}</td>
                    <td class="table-primary">{{ $ret->quantity }}</td>
                    <td><span class="badge {{ in_array($ret->condition, ['neuf','bon_etat']) ? 'badge-green' : 'badge-red' }}">{{ \App\Models\Stock\StockReturn::CONDITION_LABELS[$ret->condition] ?? $ret->condition }}</span></td>
                    <td>{{ $ret->motif }}</td>
                    <td><span class="badge {{ $ret->status === 'valide' ? 'badge-green' : ($ret->status === 'en_attente' ? 'badge-orange' : 'badge-gray') }}">{{ \App\Models\Stock\StockReturn::STATUS_LABELS[$ret->status] ?? $ret->status }}</span></td>
                    <td><div class="row-actions">
                        @if(auth()->user()->hasStockPermission('validate') && $ret->status === 'en_attente')
                            <form method="POST" action="{{ route('stock.returns.validate', $ret) }}" onsubmit="return confirm('Valider ce retour ?')">@csrf<button class="btn btn-primary btn-small">Valider</button></form>
                            <form method="POST" action="{{ route('stock.returns.cancel', $ret) }}">@csrf<button class="btn btn-danger btn-small">Annuler</button></form>
                        @endif
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="9" class="empty-state">Aucun bon de retour enregistré.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="pagination">{{ $returns->links() }}</div>
    </div>
@endsection
