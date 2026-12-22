<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>État du stock — {{ $siteSettings->app_name }}</title>
    <style>
        @page { margin: 22px 26px 36px; }
        body { font-family: Arial, Helvetica, sans-serif; color: #000; font-size: 9px; }
        .head { width: 100%; border-collapse: collapse; margin-bottom: 12px; border-bottom: 2px solid #0A2A5E; padding-bottom: 6px; }
        h1 { margin: 0; color: #0A2A5E; font-size: 15px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.data th { background: #0A2A5E; color: #fff; padding: 5px 4px; border: 1px solid #000; text-align: left; }
        table.data td { padding: 4px; border: 1px solid #cbd5e1; }
        .right { text-align: right; }
        .footer { position: fixed; bottom: -18px; left: 0; right: 0; text-align: center; font-size: 8px; color: #555; }
    </style>
</head>
<body>
    <table class="head"><tr>
        <td>@if($companyLogoDataUri)<img src="{{ $companyLogoDataUri }}" style="max-height:36px;display:block;margin-bottom:4px">@endif<h1>{{ $siteSettings->app_name }} — État du stock en temps réel</h1></td>
        <td class="right">Édité le {{ now()->format('d/m/Y à H:i') }}@if($canViewFinancials)<br><strong>Valeur totale : {{ number_format($totalValue, 0, ',', ' ') }} FCFA</strong>@endif</td>
    </tr></table>
    <table class="data">
        <thead><tr><th>Réf.</th><th>Désignation</th><th>Catégorie</th><th>Unité</th><th>Init.</th><th>Entrées</th><th>Sorties</th><th>Dispo.</th><th>Min.</th>@if($canViewFinancials)<th class="right">CMP</th><th class="right">Valeur</th>@endif<th>Emplacement</th><th>État</th></tr></thead>
        <tbody>
        @foreach($articles as $a)
            <tr>
                <td><strong>{{ $a->reference }}</strong></td>
                <td>{{ $a->name }}</td>
                <td>{{ $a->category?->name ?? '—' }}</td>
                <td>{{ $a->unit }}</td>
                <td>{{ $a->initial_quantity }}</td>
                <td>{{ (int) ($a->total_entries ?? 0) }}</td>
                <td>{{ (int) abs((int) ($a->total_exits ?? 0)) }}</td>
                <td><strong>{{ $a->available_quantity }}</strong></td>
                <td>{{ $a->min_threshold }}</td>
                @if($canViewFinancials)
                    <td class="right">{{ number_format((float) $a->average_cost, 0, ',', ' ') }} FCFA</td>
                    <td class="right"><strong>{{ number_format($a->stockValue(), 0, ',', ' ') }} FCFA</strong></td>
                @endif
                <td>{{ $a->location?->name ?? '—' }}</td>
                <td>{{ match($a->stockState()) { 'normal' => 'Normal', 'faible' => 'Faible', 'rupture' => 'Rupture', default => 'Archivé' } }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <div class="footer">{{ $siteSettings->app_name }} · État du stock · Page 1</div>
</body>
</html>
