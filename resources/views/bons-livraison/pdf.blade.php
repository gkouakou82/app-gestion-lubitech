<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Bon de livraison {{ $delivery->number }}</title>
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
        .sig-table { width: 100%; border-collapse: collapse; margin-top: 32px; }
        .sig-table td { width: 50%; text-align: center; padding: 8px 18px; }
        .sig-line { margin-top: 44px; border-top: 1px solid #94a3b8; padding-top: 4px; font-size: 9px; color: #475569; }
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
                <div><strong>N° Bon de livraison :</strong> {{ $delivery->number }}</div>
                <div><strong>Date de livraison :</strong> {{ $delivery->delivery_date->format('d/m/Y') }}</div>
                @if($delivery->devis)<div><strong>Réf. Proforma :</strong> {{ $delivery->devis->number }}</div>@endif
                @if($delivery->bonCommande)<div><strong>Réf. Bon de commande :</strong> {{ $delivery->bonCommande->number }}</div>@endif
            </td>
        </tr>
    </table>

    <div class="band"><h1>BON DE LIVRAISON</h1></div>

    <table class="meta-table">
        <tr>
            <td>
                <div style="font-weight:bold;color:#0A2A5E;margin-bottom:4px">CLIENT / DESTINATAIRE</div>
                <div><strong>{{ $delivery->client->name }}</strong></div>
                @if($delivery->client->company)<div>{{ $delivery->client->company }}</div>@endif
                @if($delivery->client->phone)<div>Tél : {{ $delivery->client->phone }}</div>@endif
                @if($delivery->delivery_address)<div>Adresse livraison : {{ $delivery->delivery_address }}</div>@endif
            </td>
            <td>
                <div style="font-weight:bold;color:#0A2A5E;margin-bottom:4px">EXPÉDITION &amp; RÉCEPTION</div>
                @if($delivery->supplier_name)<div><strong>Fournisseur :</strong> {{ $delivery->supplier_name }}</div>@endif
                <div><strong>Livré par :</strong> {{ $delivery->delivered_by ?: '—' }}</div>
                <div><strong>Réceptionné par :</strong> {{ $delivery->received_by ?: '—' }}</div>
                <div><strong>Statut :</strong> {{ \App\Models\BonLivraison::STATUS_LABELS[$delivery->status] ?? ucfirst($delivery->status) }}</div>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width:7%">Pos.</th>
                <th style="width:43%">Désignation</th>
                <th style="width:12%">Qté cmd.</th>
                <th style="width:12%">Qté livrée</th>
                <th style="width:10%">Unité</th>
                <th style="width:16%">Observation</th>
            </tr>
        </thead>
        <tbody>
            @foreach($delivery->items as $item)
                <tr>
                    <td style="text-align:center">{{ $item->position }}</td>
                    <td>{{ $item->description }}</td>
                    <td style="text-align:center">{{ rtrim(rtrim(number_format((float) $item->quantity_ordered, 2, ',', ' '), '0'), ',') }}</td>
                    <td style="text-align:center"><strong>{{ rtrim(rtrim(number_format((float) $item->quantity_delivered, 2, ',', ' '), '0'), ',') }}</strong></td>
                    <td style="text-align:center">{{ $item->unit }}</td>
                    <td>{{ $item->observation ?: '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if($delivery->notes)
        <div style="margin-top:10px;padding:8px;border:1px solid #cbd5e1;background:#f8fafc"><strong>Observations :</strong> {{ $delivery->notes }}</div>
    @endif

    <table class="sig-table">
        <tr>
            <td><strong>Livreur {{ $siteSettings->app_name }}</strong><div class="sig-line">{{ $delivery->delivered_by ?: 'Nom & Signature' }}</div></td>
            <td><strong>Accusé de réception Client</strong><div class="sig-line">{{ $delivery->received_by ?: 'Nom, cachet & signature' }}</div></td>
        </tr>
    </table>
</body>
</html>
