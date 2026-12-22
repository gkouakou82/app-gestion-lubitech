<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>{{ $title }} — {{ $siteSettings->app_name }}</title>
    <style>
        @page { margin: 22px 26px 36px; }
        body { font-family: Arial, Helvetica, sans-serif; color: #000; font-size: 9px; }
        .head { width: 100%; border-collapse: collapse; border-bottom: 2px solid #0A2A5E; margin-bottom: 10px; }
        h1 { margin: 0; color: #0A2A5E; font-size: 15px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.data th { background: #0A2A5E; color: #fff; padding: 5px; border: 1px solid #000; text-align: left; }
        table.data td { padding: 4.5px 5px; border: 1px solid #cbd5e1; }
        .right { text-align: right; }
        .footer { position: fixed; bottom: -18px; left: 0; right: 0; text-align: center; font-size: 8px; color: #555; }
    </style>
</head>
<body>
    <table class="head"><tr>
        <td>@if($companyLogoDataUri)<img src="{{ $companyLogoDataUri }}" style="max-height:36px;display:block;margin-bottom:4px">@endif<h1>{{ $siteSettings->app_name }} — {{ $title }}</h1></td>
        <td class="right">Période : {{ \Carbon\Carbon::parse($filters['from'])->format('d/m/Y') }} au {{ \Carbon\Carbon::parse($filters['to'])->format('d/m/Y') }}<br>Édité le {{ now()->format('d/m/Y à H:i') }}<br><strong>{{ $summary }}</strong></td>
    </tr></table>
    <table class="data">
        <thead><tr>@foreach($headers as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
        <tbody>
        @foreach($rows as $row)
            <tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
        @endforeach
        </tbody>
    </table>
    <div class="footer">{{ $siteSettings->app_name }} · {{ $title }} · Page 1</div>
</body>
</html>
