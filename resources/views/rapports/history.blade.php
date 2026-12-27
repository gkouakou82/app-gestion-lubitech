@extends('approcaisse.layout')
@section('title', 'Historique de caisse')
@section('approcaisse_content')
    <div class="stock-header">
        <div>
            <h1>Historique de caisse</h1>
            <p>Consultez, recherchez et filtrez tous les mouvements d’entrées, de sorties et d’approvisionnements de caisse.</p>
        </div>
        <a href="{{ route('rapports.index', ['from' => $filters['from'], 'to' => $filters['to'], 'caisse_id' => $filters['caisse_id']]) }}" class="btn btn-primary">Journal de caisse &amp; PDF →</a>
    </div>

    <form method="GET" action="{{ route('rapports.history') }}" class="panel" style="margin-bottom:18px">
        <div class="panel-body" style="display:flex;align-items:end;gap:12px;flex-wrap:wrap">
            <div class="field"><label for="from">Du</label><input class="input" id="from" type="date" name="from" value="{{ $filters['from'] }}"></div>
            <div class="field"><label for="to">Au</label><input class="input" id="to" type="date" name="to" value="{{ $filters['to'] }}"></div>
            @if($caisses->count() > 1)
                <div class="field">
                    <label for="caisse_id">Caisse</label>
                    <select class="input" id="caisse_id" name="caisse_id">
                        <option value="">Toutes les caisses</option>
                        @foreach($caisses as $caisse)
                            <option value="{{ $caisse->id }}" @selected($filters['caisse_id'] == $caisse->id)>{{ $caisse->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="field">
                <label for="direction">Type</label>
                <select class="input" id="direction" name="direction">
                    <option value="">Entrées &amp; Sorties</option>
                    <option value="entree" @selected($filters['direction'] === 'entree')>Entrées uniquement</option>
                    <option value="sortie" @selected($filters['direction'] === 'sortie')>Sorties uniquement</option>
                </select>
            </div>
            <div class="field" style="flex:1;min-width:190px">
                <label for="q">Recherche</label>
                <input class="input" id="q" type="text" name="q" value="{{ $filters['q'] }}" placeholder="Motif, client, banque, chèque…">
            </div>
            <div style="display:flex;gap:8px">
                <button class="btn btn-primary">Filtrer</button>
                @if($filters['direction'] !== '' || $filters['q'] !== '' || $filters['caisse_id'])
                    <a href="{{ route('rapports.history') }}" class="btn btn-secondary">Réinitialiser</a>
                @endif
            </div>
        </div>
    </form>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px;margin-bottom:18px">
        <div class="stat-card">
            <div class="stat-label">Opérations affichées</div>
            <div class="stat-value" style="font-size:21px">{{ $journal->count() }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Total Entrées (filtré)</div>
            <div class="stat-value" style="font-size:21px;color:#278151">+{{ number_format($journal->where('direction', 'entree')->sum('amount'), 0, ',', ' ') }} <span style="font-size:11px">FCFA</span></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Total Sorties (filtré)</div>
            <div class="stat-value" style="font-size:21px;color:#bb4b45">−{{ number_format($journal->where('direction', 'sortie')->sum('amount'), 0, ',', ' ') }} <span style="font-size:11px">FCFA</span></div>
        </div>
    </div>

    <div class="panel" style="margin-bottom:18px">
        <div class="panel-head">
            <div class="panel-title">Historique des opérations de caisse</div>
            <span class="badge badge-gray">{{ $journal->count() }} mouvement(s)</span>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Source</th>
                        <th>Caisse</th>
                        <th>Motif / Client / Banque</th>
                        <th>Remis à / Reçu par</th>
                        <th>Saisi par</th>
                        <th style="text-align:right">Montant</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($journal as $row)
                        <tr>
                            <td>{{ $row['date']->format('d/m/Y') }}</td>
                            <td><span class="badge {{ $row['direction'] === 'entree' ? 'badge-green' : 'badge-red' }}">{{ $row['direction'] === 'entree' ? 'Entrée' : 'Sortie' }}</span></td>
                            <td><span class="table-primary">{{ $row['source'] }}</span></td>
                            <td>{{ $row['caisse'] }}</td>
                            <td>{{ $row['detail'] }}</td>
                            <td class="table-primary">{{ $row['recipient'] }}</td>
                            <td>{{ $row['user'] }}</td>
                            <td class="table-primary" style="text-align:right;color:{{ $row['direction'] === 'entree' ? '#278151' : '#bb4b45' }}">{{ $row['direction'] === 'entree' ? '+' : '−' }}{{ number_format($row['amount'], 0, ',', ' ') }} FCFA</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-state">Aucun mouvement trouvé pour ces critères.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div class="panel-title">Historique des approvisionnements &amp; transferts</div>
            <span class="badge badge-gray">{{ $approvisionnements->count() }} mouvement(s)</span>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Source</th>
                        <th>Destination</th>
                        <th>Mode</th>
                        <th>Banque / N° Chèque</th>
                        <th>Reçu par</th>
                        <th style="text-align:right">Montant</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($approvisionnements as $movement)
                        <tr>
                            <td>{{ $movement->movement_date->format('d/m/Y') }}</td>
                            <td>{{ $movement->sourceLabel() }}</td>
                            <td>{{ $movement->destination->name }}</td>
                            <td>{{ $movement->modeLabel() }}</td>
                            <td>{{ $movement->bankChequeSummary() ?? '—' }}</td>
                            <td>{{ $movement->received_by ?: ($movement->createdBy?->name ?? '—') }}</td>
                            <td class="table-primary" style="text-align:right;color:#278151">+{{ number_format($movement->amount, 0, ',', ' ') }} FCFA</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">Aucun approvisionnement pour cette période.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
