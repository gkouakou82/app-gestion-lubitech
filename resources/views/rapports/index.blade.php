@extends('approcaisse.layout')
@section('title', 'Journal de caisse')
@section('approcaisse_content')
    <div class="stock-header">
        <div>
            <h1>Journal de caisse</h1>
            <p>Suivi comptable des entrées, sorties, solde progressif sur la période et export PDF officiel.</p>
        </div>
        <div class="row-actions">
            <a href="{{ route('rapports.history', request()->query()) }}" class="btn btn-secondary">Historique détaillé</a>
            <a href="{{ route('rapports.pdf', request()->query()) }}" class="btn btn-primary">↓ Exporter le journal PDF</a>
        </div>
    </div>
    <form method="GET" action="{{ route('rapports.index') }}" class="panel" style="margin-bottom:18px">
        <div class="panel-body" style="display:flex;align-items:end;gap:12px;flex-wrap:wrap">
            <div class="field"><label for="from">Du</label><input class="input" id="from" type="date" name="from" value="{{ $filters['from'] }}"></div>
            <div class="field"><label for="to">Au</label><input class="input" id="to" type="date" name="to" value="{{ $filters['to'] }}"></div>
            @if($caisses->count() > 1)
                <div class="field"><label for="caisse_id">Caisse</label><select class="input" id="caisse_id" name="caisse_id"><option value="">Toutes les caisses</option>@foreach($caisses as $caisse)<option value="{{ $caisse->id }}" @selected($filters['caisse_id'] == $caisse->id)>{{ $caisse->name }}</option>@endforeach</select></div>
            @endif
            <button class="btn btn-secondary">Filtrer</button>
        </div>
    </form>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;margin-bottom:18px">
        <div class="stat-card"><div class="stat-label">Total Approcaisse (Entrées)</div><div class="stat-value" style="font-size:21px">{{ number_format($totalEntries, 0, ',', ' ') }} <span style="font-size:11px">FCFA</span></div></div>
        <div class="stat-card"><div class="stat-label">Total des sorties</div><div class="stat-value" style="font-size:21px">{{ number_format($totalExits, 0, ',', ' ') }} <span style="font-size:11px">FCFA</span></div></div>
        <div class="stat-card"><div class="stat-label">Solde sur la période</div><div class="stat-value" style="font-size:21px">{{ number_format($periodBalance, 0, ',', ' ') }} <span style="font-size:11px">FCFA</span></div></div>
        <div class="stat-card"><div class="stat-label">Approvisionnements</div><div class="stat-value" style="font-size:21px">{{ number_format($approvisionnements->sum('amount'), 0, ',', ' ') }} <span style="font-size:11px">FCFA</span></div><div class="stat-note">Exclus des dépenses</div></div>
    </div>
    <div class="panel" style="margin-bottom:18px">
        <div class="panel-head"><div class="panel-title">Évolution mensuelle — 6 derniers mois</div></div>
        <div class="panel-body">
            @php($maxChartValue = max(1, $monthly->max(fn ($month) => max($month['entries'], $month['exits']))))
            <div style="display:grid;grid-template-columns:repeat(6,minmax(38px,1fr));gap:10px;align-items:end;height:190px">
                @foreach($monthly as $month)
                    <div style="height:100%;display:flex;flex-direction:column;justify-content:end;align-items:center;gap:6px">
                        <div style="height:145px;display:flex;align-items:end;gap:4px">
                            <span title="Entrées : {{ number_format($month['entries'], 0, ',', ' ') }} FCFA" style="width:13px;height:{{ max(3, $month['entries'] / $maxChartValue * 135) }}px;background:#58b989;border-radius:4px 4px 0 0"></span>
                            <span title="Sorties : {{ number_format($month['exits'], 0, ',', ' ') }} FCFA" style="width:13px;height:{{ max(3, $month['exits'] / $maxChartValue * 135) }}px;background:#E3D908;border-radius:4px 4px 0 0"></span>
                        </div><span class="table-muted">{{ $month['label'] }}</span>
                    </div>
                @endforeach
            </div>
            <div style="display:flex;justify-content:center;gap:18px;margin-top:12px;font-size:10px;color:#75839a"><span><span style="display:inline-block;width:8px;height:8px;margin-right:5px;border-radius:2px;background:#58b989"></span>Entrées</span><span><span style="display:inline-block;width:8px;height:8px;margin-right:5px;border-radius:2px;background:#E3D908"></span>Sorties</span></div>
        </div>
    </div>
    <div class="panel" style="margin-bottom:18px">
        <div class="panel-head"><div class="panel-title">Journal de caisse (Entrées, Sorties &amp; Solde progressif)</div><span class="badge badge-gray">{{ $journal->count() }} écriture(s)</span></div>
        <div class="table-wrap"><table class="data-table"><thead><tr><th>Date</th><th>Source</th><th>Caisse</th><th>Libellé / Motif</th><th>Remis à / Reçu par</th><th>Saisi par</th><th style="text-align:right">Entrée (+)</th><th style="text-align:right">Sortie (−)</th><th style="text-align:right">Solde cumulé</th></tr></thead><tbody>
            @forelse($journal as $row)
                <tr>
                    <td>{{ $row['date']->format('d/m/Y') }}</td>
                    <td><span class="table-primary">{{ $row['source'] }}</span></td>
                    <td>{{ $row['caisse'] }}</td>
                    <td>{{ $row['detail'] }}</td>
                    <td class="table-primary">{{ $row['recipient'] }}</td>
                    <td>{{ $row['user'] }}</td>
                    <td class="table-primary" style="text-align:right;color:#278151">{{ $row['direction'] === 'entree' ? number_format($row['amount'], 0, ',', ' ').' FCFA' : '—' }}</td>
                    <td class="table-primary" style="text-align:right;color:#bb4b45">{{ $row['direction'] === 'sortie' ? number_format($row['amount'], 0, ',', ' ').' FCFA' : '—' }}</td>
                    <td class="table-primary" style="text-align:right;color:{{ $row['running_balance'] >= 0 ? '#0A2A5E' : '#bb4b45' }}">{{ number_format($row['running_balance'], 0, ',', ' ') }} FCFA</td>
                </tr>
            @empty<tr><td colspan="9" class="empty-state">Aucune écriture pour cette période.</td></tr>@endforelse
        </tbody></table></div>
    </div>
    <div class="panel">
        <div class="panel-head"><div class="panel-title">Approvisionnements et transferts</div><span class="badge badge-gray">{{ $approvisionnements->count() }} mouvement(s)</span></div>
        <div class="table-wrap"><table class="data-table"><thead><tr><th>Date</th><th>Source</th><th>Destination</th><th>Mode</th><th>Banque / N° Chèque</th><th>Reçu par</th><th>Montant</th></tr></thead><tbody>
            @forelse($approvisionnements as $movement)
                <tr><td>{{ $movement->movement_date->format('d/m/Y') }}</td><td>{{ $movement->sourceLabel() }}</td><td>{{ $movement->destination->name }}</td><td>{{ $movement->modeLabel() }}</td><td>{{ $movement->bankChequeSummary() ?? '—' }}</td><td>{{ $movement->received_by ?: ($movement->createdBy?->name ?? '—') }}</td><td class="table-primary">{{ number_format($movement->amount, 0, ',', ' ') }} FCFA</td></tr>
            @empty<tr><td colspan="7" class="empty-state">Aucun approvisionnement pour cette période.</td></tr>@endforelse
        </tbody></table></div>
    </div>
@endsection
