@extends('stock.layout')
@section('title', 'Nouvel inventaire')
@section('stock_content')
    <div class="stock-header">
        <div><h1>Nouvel inventaire physique</h1><p>Saisissez le stock physique constaté ; les écarts et leur valeur sont calculés automatiquement.</p></div>
        <a href="{{ route('stock.inventories.index') }}" class="btn btn-secondary">← Retour aux inventaires</a>
    </div>

    <form method="POST" action="{{ route('stock.inventories.store') }}" class="panel">
        @csrf
        <div class="panel-body">
            <div class="form-grid" style="margin-bottom:18px">
                <div class="field"><label for="inventory_date">Date d’inventaire *</label><input id="inventory_date" type="date" name="inventory_date" class="input" value="{{ old('inventory_date', now()->toDateString()) }}" required></div>
                <div class="field"><label for="responsible_name">Responsable *</label><input id="responsible_name" name="responsible_name" class="input" value="{{ old('responsible_name', auth()->user()->name) }}" required></div>
                <div class="field"><label for="location_id">Emplacement</label><select id="location_id" name="location_id" class="input"><option value="">Tous les emplacements</option>@foreach($locations as $l)<option value="{{ $l->id }}" @selected((string)$selectedLocationId === (string)$l->id)>{{ $l->name }}</option>@endforeach</select></div>
                <div class="field"><label for="scope">Type d’inventaire *</label><select id="scope" name="scope" class="input" required><option value="complet">Complet</option><option value="partiel">Partiel</option></select></div>
                <div class="field wide"><label for="notes">Observations</label><input id="notes" name="notes" class="input"></div>
            </div>

            <div class="table-wrap"><table class="data-table stock-table">
                <thead><tr><th>Réf.</th><th>Désignation</th><th style="width:110px">Stock théorique</th><th style="width:130px">Stock physique *</th><th>Motif de l’écart</th></tr></thead>
                <tbody>
                @forelse($articles as $i => $a)
                    <tr>
                        <td class="table-primary">{{ $a->reference }}<input type="hidden" name="items[{{ $i }}][article_id]" value="{{ $a->id }}"></td>
                        <td>{{ $a->name }} ({{ $a->unit }})</td>
                        <td class="table-primary">{{ $a->available_quantity }}</td>
                        <td><input class="input" type="number" min="0" step="1" name="items[{{ $i }}][physical_quantity]" value="{{ $a->available_quantity }}" required></td>
                        <td><input class="input" name="items[{{ $i }}][reason]" placeholder="Si écart constaté…"></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-state">Aucun article actif à inventorier.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
        <div class="panel-head" style="justify-content:flex-end"><button class="btn btn-primary" @disabled($articles->isEmpty())>Enregistrer l’inventaire</button></div>
    </form>
@endsection
