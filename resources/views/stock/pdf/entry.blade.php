<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Bon d’entrée {{ $entry->number }}</title>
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
            <div class="title">BON D’ENTRÉE EN STOCK</div>
            <div style="border:1px solid #000;border-top:0;padding:5px 8px">
                <strong>N° :</strong> {{ $entry->number }}<br>
                <strong>Date :</strong> {{ $entry->entry_date->format('d/m/Y') }}<br>
                <strong>Statut :</strong> {{ \App\Models\Stock\StockEntry::STATUS_LABELS[$entry->status] ?? $entry->status }}
            </div>
        </td>
    </tr></table>

    <table class="meta">
        <tr><td><strong>Fournisseur :</strong> {{ $entry->supplier?->name ?? '—' }}</td><td><strong>Emplacement :</strong> {{ $entry->location?->name ?? '—' }}</td></tr>
        <tr><td><strong>Motif :</strong> {{ $entry->motif }}</td><td><strong>Réceptionné par :</strong> {{ $entry->received_by ?: '—' }}</td></tr>
        <tr><td><strong>Réf. BC / Facture :</strong> {{ collect([$entry->po_reference, $entry->invoice_reference])->filter()->implode(' / ') ?: '—' }}</td><td><strong>Réf. BL :</strong> {{ $entry->delivery_note_reference ?: '—' }}</td></tr>
    </table>

    <table class="items">
        <thead><tr><th>Réf.</th><th>Désignation</th><th>Qté reçue</th>@if($canViewFinancials)<th class="right">P.U Achat</th><th class="right">Total</th>@endif</tr></thead>
        <tbody>
        @foreach($entry->items as $item)
            <tr>
                <td><strong>{{ $item->article?->reference }}</strong></td>
                <td>{{ $item->article?->name }}</td>
                <td>{{ $item->quantity }} {{ $item->article?->unit }}</td>
                @if($canViewFinancials)
                    <td class="right">{{ number_format((float) $item->unit_price, 0, ',', ' ') }} FCFA</td>
                    <td class="right"><strong>{{ number_format((float) $item->line_total, 0, ',', ' ') }} FCFA</strong></td>
                @endif
            </tr>
        @endforeach
        </tbody>
    </table>
    @if($canViewFinancials)
        <div class="right" style="font-size:12px"><strong>MONTANT TOTAL : {{ number_format((float) $entry->total_amount, 0, ',', ' ') }} FCFA</strong></div>
    @endif
    @if($entry->notes)<p><strong>Observations :</strong> {{ $entry->notes }}</p>@endif

    <table class="sigs">
        <tr><td>Magasinier / Réceptionnaire<br><span style="font-weight:normal;font-size:8.5px">{{ $entry->received_by }}</span></td><td>Contrôle / Validation<br><span style="font-weight:normal;font-size:8.5px">{{ $entry->validatedBy?->name ?? '' }}</span></td><td>Direction / Visa</td></tr>
    </table>
    <div class="footer">{{ $siteSettings->app_name }} · Bon d’entrée {{ $entry->number }} · Édité le {{ now()->format('d/m/Y') }} · Page 1</div>
</body>
</html>
