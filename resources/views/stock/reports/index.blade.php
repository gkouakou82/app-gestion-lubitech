@extends('stock.layout')
@section('title', 'Rapports et statistiques du stock')
@section('stock_content')
    <div class="stock-header">
        <div>
            <h1>Rapports et statistiques du stock</h1>
            <p>{{ $reportTypes[$filters['type']] ?? 'Rapport' }} · Du {{ \Carbon\Carbon::parse($filters['from'])->format('d/m/Y') }} au {{ \Carbon\Carbon::parse($filters['to'])->format('d/m/Y') }}</p>
        </div>
        <div class="row-actions">
            @if(auth()->user()->hasStockPermission('export'))
                <a href="{{ route('stock.reports.excel', request()->query()) }}" class="btn btn-secondary">↓ Exporter Excel (CSV)</a>
            @endif
            @if(auth()->user()->hasStockPermission('print'))
                <a href="{{ route('stock.reports.pdf', request()->query()) }}" class="btn btn-primary">↓ Exporter PDF</a>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('stock.reports.index') }}" class="panel" style="margin-bottom:18px">
        <div class="panel-body" style="display:flex;align-items:end;gap:10px;flex-wrap:wrap">
            <div class="field" style="flex:1 1 240px">
                <label for="type">Type de rapport</label>
                <select id="type" name="type" class="input">
                    @foreach($reportTypes as $k => $l)
                        <option value="{{ $k }}" @selected($filters['type'] === $k)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="period">Période</label>
                <select id="period" name="period" class="input">
                    @foreach(['jour' => 'Journalier', 'semaine' => 'Hebdomadaire', 'mois' => 'Mensuel', 'annee' => 'Annuel', 'personnalise' => 'Personnalisée'] as $k => $l)
                        <option value="{{ $k }}" @selected($filters['period'] === $k)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field"><label for="from">Du</label><input id="from" type="date" name="from" class="input" value="{{ $filters['from'] }}"></div>
            <div class="field"><label for="to">Au</label><input id="to" type="date" name="to" class="input" value="{{ $filters['to'] }}"></div>
            <button class="btn btn-primary">Générer</button>
        </div>
    </form>

    <div class="panel">
        <div class="panel-head" style="background:#0A2A5E;color:#fff;border-bottom:0">
            <div class="panel-title" style="color:#fff">{{ $reportTypes[$filters['type']] ?? 'Rapport' }}</div>
            <span class="badge" style="background:#e3d908;color:#0A2A5E">{{ $report['summary'] }}</span>
        </div>
        <div class="table-wrap"><table class="data-table stock-table">
            <thead><tr>@foreach($report['headers'] as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse($report['rows'] as $row)
                <tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($report['headers']) }}" class="empty-state">Aucune donnée disponible pour cette période.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
@endsection
