<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Bon de sortie {{ $exit->number }}</title>
    <style>
        @page { margin: 26px 32px 40px; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 10px; color: #000; }
        .head { width: 100%; border-collapse: collapse; margin-bottom: 14px; border-bottom: 2px solid #0A2A5E; }
        .title { background: #0A2A5E; color: #fff; padding: 6px 10px; font-size: 14px; font-weight: bold; text-align: center; }
        table.meta { width: 100%; border-collapse: collapse; margin: 10px 0 14px; }
        table.meta td { padding: 4px 6px; border: 1px solid #000; }
        table.items { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.items th { background: #0A2A5E; color: #fff; padding: 6px; border: 1px solid #000; text-align: left; }
        table.items td { padding: 5px 6px; border: 1px solid #000; }
        .right { text-align: right; }
        .sigs { width: 100%; border-collapse: collapse; margin-top: 28px; }
        .sigs td { width: 33%; border: 1px solid #000; height: 68px; vertical-align: top; padding: 6px; font-weight: bold; text-align: center; }
        .footer { position: fixed; bottom: -20px; left: 0; right: 0; text-align: center; font-size: 8px; color: #555; }
    </style>
</head>
<body>
    <table class="head"><tr>
        <td style="padding-bottom:8px">
            @if($companyLogoDataUri)<img src="{{ $companyLogoDataUri }}" style="max-height:42px;display:block;margin-bottom:4px">@endif
            <strong>{{ $siteSettings->app_name }}</strong><br>
            <span style="font-size:8.5px">{{ collect([$siteSettings->company_address, $siteSettings->company_phone, $siteSettings->company_email])->filter()->implode(' · ') }}</span>
        </td>
        <td style="width:42%;vertical-align:top;padding-bottom:8px">
            <div class="title">BON DE SORTIE DE STOCK</div>
            <div style="border:1px solid #000;border-top:0;padding:5px 8px">
                <strong>N° :</strong> {{ $exit->number }}<br>
                <strong>Date :</strong> {{ $exit->exit_date->format('d/m/Y') }}<br>
                <strong>Statut :</strong> {{ \App\Models\Stock\StockExit::STATUS_LABELS[$exit->status] ?? $exit->status }}
            </div>
        </td>
    </tr></table>

    <table class="meta">
        <tr><td><strong>Client / Bénéficiaire :</strong> {{ $exit->client?->name ?? $exit->beneficiary ?? '—' }}</td><td><strong>Projet :</strong> {{ $exit->project_name ?: '—' }}</td></tr>
        <tr><td><strong>Motif :</strong> {{ $exit->motif }}</td><td><strong>Réf. BC :</strong> {{ $exit->po_reference ?: '—' }}</td></tr>
        <tr><td><strong>Demandeur :</strong> {{ $exit->requested_by ?: '—' }}</td><td><strong>Autorisé par :</strong> {{ $exit->authorized_by ?: ($exit->validatedBy?->name ?? '—') }}</td></tr>
    </table>

    <table class="items">
        <thead><tr><th>Réf.</th><th>Désignation</th><th>Dispo avant</th><th>Demandée</th><th>Sortie</th><th>Restant</th></tr></thead>
        <tbody>
        @foreach($exit->items as $item)
            <tr>
                <td><strong>{{ $item->article?->reference }}</strong></td>
                <td>{{ $item->article?->name }}</td>
                <td>{{ $item->available_before }}</td>
                <td>{{ $item->quantity_requested }}</td>
                <td><strong>{{ $item->quantity_issued }} {{ $item->article?->unit }}</strong></td>
                <td>{{ $item->available_after }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @if($exit->notes)<p><strong>Observations :</strong> {{ $exit->notes }}</p>@endif

    <table class="sigs">
        <tr><td>Demandeur<br><span style="font-weight:normal;font-size:8.5px">{{ $exit->requested_by }}</span></td><td>Autorisation / Magasinier<br><span style="font-weight:normal;font-size:8.5px">{{ $exit->authorized_by ?: $exit->validatedBy?->name }}</span></td><td>Réceptionnaire<br><span style="font-weight:normal;font-size:8.5px">{{ $exit->received_by }}</span></td></tr>
    </table>
    <div class="footer">{{ $siteSettings->app_name }} · Bon de sortie {{ $exit->number }} · Édité le {{ now()->format('d/m/Y') }} · Page 1</div>
</body>
</html>
