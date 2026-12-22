@extends('stock.layout')
@section('title', 'Gestion de stock — Tableau de bord')
@section('stock_content')
    <div class="stock-header">
        <div>
            <h1>Tableau de bord du stock</h1>
            <p>Suivi en temps réel du {{ \Carbon\Carbon::parse($from)->format('d/m/Y') }} au {{ \Carbon\Carbon::parse($to)->format('d/m/Y') }}.</p>
        </div>
        <div class="row-actions">
            @if(auth()->user()->hasStockPermission('create'))
                <a href="{{ route('stock.articles.create') }}" class="btn btn-primary">+ Article</a>
                <a href="{{ route('stock.entries.create') }}" class="btn btn-secondary">+ Entrée</a>
                <a href="{{ route('stock.exits.create') }}" class="btn btn-secondary">+ Sortie</a>
                <a href="{{ route('stock.inventories.create') }}" class="btn btn-secondary">+ Inventaire</a>
            @else
                <a href="{{ route('stock.exits.create') }}" class="btn btn-primary">+ Demande de matériel</a>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('stock.dashboard') }}" class="panel" style="margin-bottom:18px">
        <div class="panel-body" style="display:flex;align-items:end;gap:10px;flex-wrap:wrap">
            <div class="row-actions">
                @foreach(['jour' => 'Jour', 'semaine' => 'Semaine', 'mois' => 'Mois', 'annee' => 'Année'] as $key => $label)
                    <a href="{{ route('stock.dashboard', ['period' => $key]) }}" class="btn btn-small {{ $period === $key ? 'btn-primary' : 'btn-secondary' }}">{{ $label }}</a>
                @endforeach
            </div>
            <input type="hidden" name="period" value="personnalise">
            <div class="field"><label for="from">Du</label><input id="from" class="input" type="date" name="from" value="{{ $from }}"></div>
            <div class="field"><label for="to">Au</label><input id="to" class="input" type="date" name="to" value="{{ $to }}"></div>
            <button class="btn btn-secondary">Appliquer</button>
        </div>
    </form>

    <div class="dashboard-stats" style="grid-template-columns:repeat(auto-fit,minmax(195px,1fr))">
        <div class="stat-card"><div class="stat-label">Articles référencés</div><div class="stat-value">{{ number_format($totalArticles, 0, ',', ' ') }}</div></div>
        <div class="stat-card"><div class="stat-label">Articles disponibles</div><div class="stat-value" style="color:#278151">{{ number_format($availableArticles, 0, ',', ' ') }}</div></div>
        @if($canViewFinancials)
            <div class="stat-card"><div class="stat-label">Valeur totale du stock</div><div class="stat-value" style="font-size:21px;color:#0A2A5E">{{ number_format($totalStockValue, 0, ',', ' ') }} <span style="font-size:11px">FCFA</span></div></div>
        @endif
        <div class="stat-card"><div class="stat-label">Entrées validées</div><div class="stat-value">{{ number_format($periodEntriesCount, 0, ',', ' ') }}</div></div>
        <div class="stat-card"><div class="stat-label">Sorties validées</div><div class="stat-value">{{ number_format($periodExitsCount, 0, ',', ' ') }}</div></div>
        <div class="stat-card"><div class="stat-label">Stock faible</div><div class="stat-value" style="color:#b45309">{{ number_format($lowStockCount, 0, ',', ' ') }}</div></div>
        <div class="stat-card"><div class="stat-label">Rupture de stock</div><div class="stat-value" style="color:#bb4b45">{{ number_format($outOfStockCount, 0, ',', ' ') }}</div></div>
        <div class="stat-card"><div class="stat-label">En attente de validation</div><div class="stat-value" style="color:#055283">{{ number_format($pendingCount, 0, ',', ' ') }}</div></div>
    </div>

    <div class="dashboard-panels" style="margin-bottom:18px">
        <div class="panel">
            <div class="panel-head"><div class="panel-title">Évolution des entrées et sorties (6 mois)</div></div>
            <div class="panel-body">
                @php($maxEvo = max(1, $evolution->max(fn ($m) => max($m['entries'], $m['exits']))))
                <div style="display:grid;grid-template-columns:repeat(6,minmax(38px,1fr));gap:10px;align-items:end;height:185px">
                    @foreach($evolution as $m)
                        <div style="height:100%;display:flex;flex-direction:column;justify-content:end;align-items:center;gap:6px">
                            <div style="height:140px;display:flex;align-items:end;gap:4px">
                                <span title="Entrées : {{ $m['entries'] }}" style="width:14px;height:{{ max(4, $m['entries'] / $maxEvo * 130) }}px;background:#278151;border-radius:4px 4px 0 0"></span>
                                <span title="Sorties : {{ $m['exits'] }}" style="width:14px;height:{{ max(4, $m['exits'] / $maxEvo * 130) }}px;background:#e3d908;border-radius:4px 4px 0 0"></span>
                            </div>
                            <span class="table-muted">{{ $m['label'] }}</span>
                        </div>
                    @endforeach
                </div>
                <div style="display:flex;justify-content:center;gap:18px;margin-top:10px;font-size:11px;color:#64748b">
                    <span><span style="display:inline-block;width:9px;height:9px;background:#278151;border-radius:2px;margin-right:5px"></span>Entrées</span>
                    <span><span style="display:inline-block;width:9px;height:9px;background:#e3d908;border-radius:2px;margin-right:5px"></span>Sorties</span>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><div class="panel-title">Répartition du stock par catégorie</div></div>
            <div class="panel-body" style="display:grid;gap:11px">
                @php($maxCatQty = max(1, $byCategory->max('quantity') ?: 1))
                @forelse($byCategory as $cat)
                    <div>
                        <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px">
                            <strong>{{ $cat['name'] }}</strong>
                            <span>{{ number_format($cat['quantity'], 0, ',', ' ') }} unités @if($canViewFinancials)· {{ number_format($cat['value'], 0, ',', ' ') }} FCFA @endif</span>
                        </div>
                        <div style="height:9px;background:#edf2f7;border-radius:99px;overflow:hidden">
                            <div style="height:100%;width:{{ min(100, round($cat['quantity'] / $maxCatQty * 100)) }}%;background:#0A2A5E;border-radius:99px"></div>
                        </div>
                    </div>
                @empty
                    <div class="empty-state">Aucune donnée de stock par catégorie pour le moment.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="dashboard-panels" style="margin-bottom:18px">
        <div class="panel">
            <div class="panel-head"><div class="panel-title">Articles nécessitant un réapprovisionnement</div><a href="{{ route('stock.alerts.index') }}" class="dashboard-more">Toutes les alertes →</a></div>
            <div class="table-wrap"><table class="data-table">
                <thead><tr><th>Référence / Article</th><th>Disponible</th><th>Seuil</th><th>État</th></tr></thead>
                <tbody>
                @forelse($restockNeeded as $art)
                    <tr>
                        <td><a href="{{ route('stock.articles.show', $art) }}" class="table-primary" style="text-decoration:none">{{ $art->reference }}</a><div class="table-muted">{{ $art->name }}</div></td>
                        <td class="table-primary">{{ $art->available_quantity }} {{ $art->unit }}</td>
                        <td>{{ $art->min_threshold }}</td>
                        <td><span class="badge {{ $art->available_quantity <= 0 ? 'badge-red' : 'badge-orange' }}">{{ $art->available_quantity <= 0 ? 'Rupture' : 'Stock faible' }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty-state">Aucun article en alerte de réapprovisionnement.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>

        <div class="panel">
            <div class="panel-head"><div class="panel-title">Articles les plus utilisés (période)</div><a href="{{ route('stock.reports.index') }}" class="dashboard-more">Rapports →</a></div>
            <div class="table-wrap"><table class="data-table">
                <thead><tr><th>Article</th><th>Quantité sortie</th><th>Opérations</th></tr></thead>
                <tbody>
                @forelse($mostUsed as $row)
                    <tr>
                        <td><span class="table-primary">{{ $row->article?->reference }}</span><div class="table-muted">{{ $row->article?->name }}</div></td>
                        <td class="table-primary">{{ number_format((int) $row->total_qty, 0, ',', ' ') }} {{ $row->article?->unit }}</td>
                        <td>{{ $row->ops_count }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty-state">Aucune sortie sur cette période.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head"><div class="panel-title">Derniers mouvements</div><a href="{{ route('stock.history.index') }}" class="dashboard-more">Historique complet →</a></div>
        <div class="table-wrap"><table class="data-table">
            <thead><tr><th>Date</th><th>Document</th><th>Type</th><th>Article</th><th>Variation</th><th>Stock après</th><th>Par</th></tr></thead>
            <tbody>
            @forelse($latestMovements as $m)
                <tr>
                    <td>{{ $m->movement_date->format('d/m/Y H:i') }}</td>
                    <td class="table-primary">{{ $m->document_number }}</td>
                    <td><span class="badge {{ $m->quantity_change >= 0 ? 'badge-green' : 'badge-red' }}">{{ \App\Models\Stock\StockMovement::TYPE_LABELS[$m->type] ?? $m->type }}</span></td>
                    <td>{{ $m->article?->reference }} — {{ $m->article?->name }}</td>
                    <td class="table-primary" style="color:{{ $m->quantity_change >= 0 ? '#278151' : '#bb4b45' }}">{{ $m->quantity_change >= 0 ? '+'.$m->quantity_change : $m->quantity_change }}</td>
                    <td class="table-primary">{{ $m->quantity_after }}</td>
                    <td>{{ $m->performer?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty-state">Aucun mouvement sur cette période.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
@endsection
