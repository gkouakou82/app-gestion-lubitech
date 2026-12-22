<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Bon de commande {{ $order->number }}</title>
    <style>
        @page { margin: 22px 26px; }
        body { font-family: DejaVu Sans, Arial, Helvetica, sans-serif; color: #17243b; font-size: 10px; line-height: 1.4; }
        .top-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; border-bottom: 3px solid #E3D908; }
        .band { background: #0A2A5E; color: #fff; text-align: center; padding: 9px; margin-bottom: 14px; }
        .band h1 { margin: 0; font-size: 15px; letter-spacing: 1px; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .meta-table td { vertical-align: top; border: 1px solid #cbd5e1; padding: 8px; width: 50%; }
        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .items-table th { background: #0A2A5E; color: #fff; padding: 7px; border: 1px solid #0A2A5E; font-size: 9px; text-transform: uppercase; }
        .items-table td { padding: 7px; border: 1px solid #cbd5e1; }
        .totals { width: 42%; margin-left: auto; border-collapse: collapse; }
        .totals td { padding: 6px 8px; border: 1px solid #cbd5e1; }
        .ttc { background: #fbf8c7; color: #0A2A5E; font-weight: bold; font-size: 11px; }
        .sig-table { width: 100%; border-collapse: collapse; margin-top: 28px; }
        .sig-table td { width: 50%; text-align: center; padding: 8px 18px; }
        .sig-line { margin-top: 40px; border-top: 1px solid #94a3b8; padding-top: 4px; font-size: 9px; color: #475569; }
    </style>
</head>
<body>
    <table class="top-table">
        <tr>
            <td style="width:55%;padding-bottom:8px">
                @if(! empty($companyLogoDataUri))
                    <img src="{{ $companyLogoDataUri }}" alt="Logo" style="max-height:42px;max-width:140px;display:block;margin-bottom:4px">
                @else
                    <div style="font-size:16px;font-weight:bold;color:#0A2A5E">{{ $siteSettings->app_name }}</div>
                @endif
                @if($siteSettings->company_tagline)<div style="color:#0A2A5E;font-style:italic;font-weight:bold;font-size:9px">{{ $siteSettings->company_tagline }}</div>@endif
                @if($siteSettings->company_address)<div style="font-size:8.5px;color:#475569">Sis : {{ $siteSettings->company_address }}</div>@endif
                @if($siteSettings->company_phone || $siteSettings->company_email)
                    <div style="font-size:8.5px;color:#475569">{{ $siteSettings->company_phone ? 'Tél : '.$siteSettings->company_phone : '' }}{{ $siteSettings->company_phone && $siteSettings->company_email ? ' · ' : '' }}{{ $siteSettings->company_email ? 'Email : '.$siteSettings->company_email : '' }}</div>
                @endif
            </td>
            <td style="width:45%;text-align:right;vertical-align:top;font-size:9.5px">
                <div><strong>N° Bon de commande :</strong> {{ $order->number }}</div>
                <div><strong>Date :</strong> {{ $order->order_date->format('d/m/Y') }}</div>
                @if($order->devis)<div><strong>Réf. Proforma :</strong> {{ $order->devis->number }}</div>@endif
                <div><strong>Statut :</strong> {{ \App\Models\BonCommande::STATUS_LABELS[$order->status] ?? ucfirst($order->status) }}</div>
            </td>
        </tr>
    </table>

    <div class="band"><h1>BON DE COMMANDE</h1></div>

    <table class="meta-table">
        <tr>
            <td>
                <div style="font-weight:bold;color:#0A2A5E;margin-bottom:4px">CLIENT</div>
                <div><strong>{{ $order->client->name }}</strong></div>
                @if($order->client->company)<div>{{ $order->client->company }}</div>@endif
                @if($order->client->phone)<div>Tél : {{ $order->client->phone }}</div>@endif
                @if($order->client->email)<div>Email : {{ $order->client->email }}</div>@endif
            </td>
            <td>
                <div style="font-weight:bold;color:#0A2A5E;margin-bottom:4px">CONDITIONS</div>
                @if($order->supplier_name)<div><strong>Fournisseur :</strong> {{ $order->supplier_name }}</div>@endif
                <div><strong>Réf. client :</strong> {{ $order->reference_client ?: '—' }}</div>
                <div><strong>Délai livraison :</strong> {{ $order->delai_livraison ?: '—' }}</div>
                <div><strong>Mode de paiement :</strong> {{ $order->mode_paiement ?: '—' }}</div>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width:8%">Pos.</th>
                <th style="width:44%">Description</th>
                <th style="width:10%">Qté</th>
                <th style="width:10%">Unité</th>
                <th style="width:14%">P.U HT</th>
                <th style="width:14%">Total HT</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td style="text-align:center">{{ $item->position }}</td>
                    <td>{{ $item->description }}</td>
                    <td style="text-align:center">{{ rtrim(rtrim(number_format((float) $item->quantity, 2, ',', ' '), '0'), ',') }}</td>
                    <td style="text-align:center">{{ $item->unit }}</td>
                    <td style="text-align:right">{{ number_format($item->unit_price, 0, ',', ' ') }}</td>
                    <td style="text-align:right"><strong>{{ number_format($item->line_total, 0, ',', ' ') }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>TOTAL HT</td><td style="text-align:right">{{ number_format($order->subtotal, 0, ',', ' ') }} FCFA</td></tr>
        @if((float) $order->discount > 0)
            <tr><td>Remise</td><td style="text-align:right">-{{ number_format($order->discount, 0, ',', ' ') }} FCFA</td></tr>
        @endif
        <tr><td>TVA ({{ $order->tax_rate }}%)</td><td style="text-align:right">{{ number_format($order->tax_amount, 0, ',', ' ') }} FCFA</td></tr>
        <tr class="ttc"><td>TOTAL TTC</td><td style="text-align:right">{{ number_format($order->total, 0, ',', ' ') }} FCFA</td></tr>
    </table>

    @if($order->notes)
        <div style="margin-top:14px;padding:8px;border:1px solid #cbd5e1;background:#f8fafc"><strong>Observations :</strong> {{ $order->notes }}</div>
    @endif

    <table class="sig-table">
        <tr>
            <td><strong>Cachet &amp; Signature {{ $siteSettings->app_name }}</strong><div class="sig-line">{{ $order->createdBy?->name ?? 'Direction' }}</div></td>
            <td><strong>Bon pour accord Client</strong><div class="sig-line">Nom, date &amp; signature</div></td>
        </tr>
    </table>
</body>
</html>
