<!DOCTYPE html>
<html lang="fr"><head><meta charset="utf-8"><style>
    @page { margin: 30px 35px; }
    body { font-family: DejaVu Sans, sans-serif; color: #17243b; font-size: 9px; }
    h1 { margin: 0 0 5px; padding-bottom: 8px; border-bottom: 3px solid #E3D908; color: #055283; font-size: 18px; }
    .muted { color: #75839a; }
    table { width: 100%; margin-top: 16px; border-collapse: collapse; }
    th { padding: 8px; background: #f2f5f9; color: #59677d; text-align: left; }
    td { padding: 7px 8px; border-bottom: 1px solid #e8edf4; }
    .summary { width: 60%; }
    .summary td { font-weight: bold; }
</style></head><body>
    @if($companyLogoDataUri)<img src="{{ $companyLogoDataUri }}" alt="Logo {{ $siteSettings->app_name }}" style="max-height:40px;max-width:110px;margin-bottom:6px;display:block">@endif
    <h1>{{ $siteSettings->app_name }} — Rapport de caisse</h1>
    <div class="muted">Période du {{ \Carbon\Carbon::parse($filters['from'])->format('d/m/Y') }} au {{ \Carbon\Carbon::parse($filters['to'])->format('d/m/Y') }}</div>
    <div class="muted">Total Approcaisse (Entrées) : {{ number_format($totalEntries, 0, ',', ' ') }} FCFA · Sorties : {{ number_format($totalExits, 0, ',', ' ') }} FCFA · Solde : {{ number_format($periodBalance, 0, ',', ' ') }} FCFA</div>
    <h3>Journal de caisse (Entrées & Sorties)</h3>
    <table><thead><tr><th>Date</th><th>Type</th><th>Source</th><th>Caisse</th><th>Motif / Client</th><th>Remis à / Reçu par</th><th>Saisi par</th><th>Montant</th></tr></thead><tbody>
        @foreach($journal as $row)<tr><td>{{ $row['date']->format('d/m/Y') }}</td><td>{{ $row['direction'] === 'entree' ? 'Entrée' : 'Sortie' }}</td><td>{{ $row['source'] }}</td><td>{{ $row['caisse'] }}</td><td>{{ $row['detail'] }}</td><td>{{ $row['recipient'] }}</td><td>{{ $row['user'] }}</td><td>{{ number_format($row['amount'], 0, ',', ' ') }} FCFA</td></tr>@endforeach
    </tbody></table>
    <h3>Approvisionnements et transferts</h3>
    <table><thead><tr><th>Date</th><th>Source</th><th>Destination</th><th>Mode</th><th>Banque / N° Chèque</th><th>Montant</th><th>Motif</th><th>Reçu par</th></tr></thead><tbody>
        @foreach($approvisionnements as $movement)<tr><td>{{ $movement->movement_date->format('d/m/Y') }}</td><td>{{ $movement->sourceLabel() }}</td><td>{{ $movement->destination->name }}</td><td>{{ $movement->modeLabel() }}</td><td>{{ $movement->bankChequeSummary() ?? '—' }}</td><td>{{ number_format($movement->amount, 0, ',', ' ') }} FCFA</td><td>{{ $movement->note ?? '—' }}</td><td>{{ $movement->received_by ?: ($movement->createdBy?->name ?? '—') }}</td></tr>@endforeach
    </tbody></table>
</body></html>
