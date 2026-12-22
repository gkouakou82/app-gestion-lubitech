@extends('stock.layout')
@section('title', 'Alertes de stock')
@section('stock_content')
    <div class="stock-header">
        <div><h1>Alertes et notifications de stock</h1><p>Suivi automatique des ruptures, seuils bas, validations en attente, articles endommagés et écarts d’inventaire.</p></div>
    </div>

    <div class="dashboard-panels" style="margin-bottom:18px">
        <div class="panel">
            <div class="panel-head"><div class="panel-title">Articles en rupture ({{ $outOfStock->count() }})</div><span class="badge badge-red">Critique</span></div>
            <div class="table-wrap"><table class="data-table">
                <thead><tr><th>Réf.</th><th>Article</th><th>Fournisseur</th><th>Action</th></tr></thead>
                <tbody>
                @forelse($outOfStock as $a)
                    <tr class="stock-row-alert">
                        <td class="table-primary">{{ $a->reference }}</td>
                        <td>{{ $a->name }}</td>
                        <td>{{ $a->supplier?->name ?? '—' }}</td>
                        <td><a href="{{ route('stock.entries.create') }}" class="btn btn-primary btn-small">Réapprovisionner</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty-state">Aucune rupture de stock.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>

        <div class="panel">
            <div class="panel-head"><div class="panel-title">Stock faible ({{ $lowStock->count() }})</div><span class="badge badge-orange">À surveiller</span></div>
            <div class="table-wrap"><table class="data-table">
                <thead><tr><th>Réf.</th><th>Article</th><th>Dispo / Seuil</th><th>Action</th></tr></thead>
                <tbody>
                @forelse($lowStock as $a)
                    <tr>
                        <td class="table-primary">{{ $a->reference }}</td>
                        <td>{{ $a->name }}</td>
                        <td class="table-primary">{{ $a->available_quantity }} / {{ $a->min_threshold }} {{ $a->unit }}</td>
                        <td><a href="{{ route('stock.articles.show', $a) }}" class="btn btn-secondary btn-small">Voir</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty-state">Aucun article en stock faible.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>

    <div class="dashboard-panels" style="margin-bottom:18px">
        <div class="panel">
            <div class="panel-head"><div class="panel-title">Opérations en attente de validation</div><span class="badge badge-orange">{{ $pendingEntries->count() + $pendingExits->count() + $pendingReturns->count() }}</span></div>
            <div class="table-wrap"><table class="data-table">
                <thead><tr><th>Type</th><th>Numéro</th><th>Date</th><th>Action</th></tr></thead>
                <tbody>
                @foreach($pendingEntries as $e)
                    <tr><td><span class="badge badge-green">Entrée</span></td><td class="table-primary">{{ $e->number }}</td><td>{{ $e->entry_date->format('d/m/Y') }}</td><td><a href="{{ route('stock.entries.show', $e) }}" class="btn btn-primary btn-small">Ouvrir</a></td></tr>
                @endforeach
                @foreach($pendingExits as $e)
                    <tr><td><span class="badge badge-red">Sortie</span></td><td class="table-primary">{{ $e->number }}</td><td>{{ $e->exit_date->format('d/m/Y') }}</td><td><a href="{{ route('stock.exits.show', $e) }}" class="btn btn-primary btn-small">Ouvrir</a></td></tr>
                @endforeach
                @foreach($pendingReturns as $r)
                    <tr><td><span class="badge badge-orange">Retour</span></td><td class="table-primary">{{ $r->number }}</td><td>{{ $r->return_date->format('d/m/Y') }}</td><td><a href="{{ route('stock.returns.index') }}" class="btn btn-primary btn-small">Ouvrir</a></td></tr>
                @endforeach
                @if($pendingEntries->isEmpty() && $pendingExits->isEmpty() && $pendingReturns->isEmpty())
                    <tr><td colspan="4" class="empty-state">Aucune opération en attente de validation.</td></tr>
                @endif
                </tbody>
            </table></div>
        </div>

        <div class="panel">
            <div class="panel-head"><div class="panel-title">Articles endommagés / Quarantaine ({{ $damagedArticles->count() }})</div></div>
            <div class="table-wrap"><table class="data-table">
                <thead><tr><th>Réf.</th><th>Article</th><th>En quarantaine</th></tr></thead>
                <tbody>
                @forelse($damagedArticles as $a)
                    <tr><td class="table-primary">{{ $a->reference }}</td><td>{{ $a->name }}</td><td class="table-primary" style="color:#bb4b45">{{ $a->quarantine_quantity }} {{ $a->unit }}</td></tr>
                @empty
                    <tr><td colspan="3" class="empty-state">Aucun article en quarantaine.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head"><div class="panel-title">Derniers écarts d’inventaire constatés</div></div>
        <div class="table-wrap"><table class="data-table">
            <thead><tr><th>Inventaire</th><th>Article</th><th>Théorique</th><th>Physique</th><th>Écart</th><th>Motif</th></tr></thead>
            <tbody>
            @forelse($inventoryVariances as $v)
                <tr>
                    <td class="table-primary"><a href="{{ route('stock.inventories.show', $v->inventory) }}" style="text-decoration:none;color:#0A2A5E">{{ $v->inventory?->number }}</a></td>
                    <td>{{ $v->article?->reference }} — {{ $v->article?->name }}</td>
                    <td>{{ $v->theoretical_quantity }}</td>
                    <td>{{ $v->physical_quantity }}</td>
                    <td class="table-primary" style="color:{{ $v->variance > 0 ? '#278151' : '#bb4b45' }}">{{ $v->variance > 0 ? '+'.$v->variance : $v->variance }}</td>
                    <td>{{ $v->reason ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty-state">Aucun écart d’inventaire enregistré.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
@endsection
