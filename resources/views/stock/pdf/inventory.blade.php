<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Fiche d’inventaire {{ $inventory->number }}</title>
    <style>
        @page { margin: 22px 28px 36px; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 9.5px; color: #000; }
        .head { width: 100%; border-collapse: collapse; border-bottom: 2px solid #0A2A5E; margin-bottom: 12px; }
        h1 { margin: 0; color: #0A2A5E; font-size: 15px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.data th { background: #0A2A5E; color: #fff; padding: 5px; border: 1px solid #000; text-align: left; }
        table.data td { padding: 4.5px 5px; border: 1px solid #000; }
        .right { text-align: right; }
        .footer { position: fixed; bottom: -18px; left: 0; right: 0; text-align: center; font-size: 8px; color: #555; }
    </style>
</head>
<body>
    <table class="head"><tr>
        <td>@if($companyLogoDataUri)<img src="{{ $companyLogoDataUri }}" style="max-height:36px;display:block;margin-bottom:4px">@endif<h1>{{ $siteSettings->app_name }} — Fiche d’inventaire {{ $inventory->number }}</h1></td>
        <td class="right">Date : {{ $inventory->inventory_date->format('d/m/Y') }}<br>Responsable : {{ $inventory->responsible_name }}<br>Statut : {{ \App\Models\Stock\StockInventory::STATUS_LABELS[$inventory->status] ?? $inventory->status }}</td>
    </tr></table>
    <table class="data">
        <thead><tr><th>Réf.</th><th>Désignation</th><th>Stock théorique</th><th>Stock physique</th><th>Écart</th>@if($canViewFinancials)<th class="right">Valeur écart</th>@endif<th>Motif</th></tr></thead>
        <tbody>
        @foreach($inventory->items as $item)
            <tr>
                <td><strong>{{ $item->article?->reference }}</strong></td>
                <td>{{ $item->article?->name }}</td>
                <td>{{ $item->theoretical_quantity }}</td>
                <td><strong>{{ $item->physical_quantity }}</strong></td>
                <td><strong>{{ $item->variance > 0 ? '+'.$item->variance : $item->variance }}</strong></td>
                @if($canViewFinancials)<td class="right">{{ number_format((float) $item->variance_value, 0, ',', ' ') }} FCFA</td>@endif
                <td>{{ $item->reason ?: '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <div class="footer">{{ $siteSettings->app_name }} · Inventaire {{ $inventory->number }} · Édité le {{ now()->format('d/m/Y') }} · Page 1</div>
</body>
</html>
