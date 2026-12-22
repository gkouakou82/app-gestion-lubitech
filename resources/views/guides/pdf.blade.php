<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>{{ $guide['title'] }}</title>
    <style>
        @page { margin: 22px 26px; }
        body { font-family: DejaVu Sans, Arial, Helvetica, sans-serif; color: #1e293b; font-size: 10px; line-height: 1.5; }
        .top-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; border-bottom: 3px solid #E3D908; }
        .band { background: #0A2A5E; color: #fff; padding: 10px 14px; margin-bottom: 14px; }
        .band h1 { margin: 0 0 3px; font-size: 14px; }
        .band p { margin: 0; font-size: 9.5px; color: #dbeafe; }
        .guide-section { margin-bottom: 14px; page-break-inside: avoid; }
        .guide-section h2 { margin: 0 0 6px; font-size: 11.5px; color: #0A2A5E; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; }
        .guide-section p { margin: 0 0 6px; }
        .guide-section ul, .guide-section ol { margin: 4px 0 6px; padding-left: 16px; }
        .guide-section li { margin-bottom: 3px; }
        code { background: #f1f5f9; color: #0A2A5E; padding: 1px 4px; font-size: 9px; }
        .guide-table { width: 100%; border-collapse: collapse; margin-top: 6px; font-size: 9px; }
        .guide-table th { background: #0A2A5E; color: #fff; text-align: left; padding: 5px 7px; border: 1px solid #0A2A5E; }
        .guide-table td { padding: 5px 7px; border: 1px solid #cbd5e1; vertical-align: top; }
        .guide-table tr:nth-child(even) td { background: #f8fafc; }
        .guide-callout { margin-top: 7px; padding: 7px 10px; font-size: 9px; }
        .guide-callout-info { background: #eef5fc; border-left: 3px solid #0A2A5E; }
        .guide-callout-warn { background: #fefce8; border-left: 3px solid #E3D908; }
        .guide-figure { margin: 8px 0 10px; padding: 6px; background: #f8fafc; border: 1px solid #cbd5e1; page-break-inside: avoid; }
        .guide-figure img { width: 100%; height: auto; display: block; border: 1px solid #cbd5e1; }
        .guide-figure figcaption { margin-top: 4px; font-size: 8.5px; color: #475569; font-style: italic; text-align: center; }
        .footer { margin-top: 16px; padding-top: 6px; border-top: 1px solid #cbd5e1; font-size: 8.5px; color: #64748b; text-align: right; }
    </style>
</head>
<body>
    <table class="top-table">
        <tr>
            <td style="width:65%;padding-bottom:8px;vertical-align:bottom">
                @if(! empty($companyLogoDataUri))
                    <img src="{{ $companyLogoDataUri }}" alt="Logo" style="max-height:38px;max-width:130px;display:block;margin-bottom:4px">
                @else
                    <div style="font-size:15px;font-weight:bold;color:#0A2A5E">{{ $siteSettings->app_name }}</div>
                @endif
                @if($siteSettings->company_tagline)
                    <div style="color:#0A2A5E;font-style:italic;font-weight:bold;font-size:8.5px">{{ $siteSettings->company_tagline }}</div>
                @endif
            </td>
            <td style="width:35%;text-align:right;padding-bottom:8px;vertical-align:bottom;font-size:8.5px;color:#475569">
                <div><strong>Documentation Utilisateur</strong></div>
                <div>Édité le {{ now()->format('d/m/Y') }}</div>
            </td>
        </tr>
    </table>

    <div class="band">
        <h1>{{ $guide['title'] }}</h1>
        <p>{{ $guide['subtitle'] }}</p>
    </div>

    @include($guide['partial'])

    <div class="footer">
        {{ $siteSettings->app_name }} — Guide Utilisateur officiel ({{ $guide['label'] }})
    </div>
</body>
</html>
