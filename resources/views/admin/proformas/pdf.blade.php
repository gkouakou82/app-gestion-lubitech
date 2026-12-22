<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>FACTURE PROFORMA {{ ($proforma ?? $devis)->number }}</title>
    <style>
        @page { margin: 24px 30px 38px; }
        body { margin: 0; padding: 0; font-family: Arial, Helvetica, sans-serif; color: #000000; }
        .pdf-footer { position: fixed; bottom: -20px; left: 0; right: 0; text-align: center; font-family: Arial, Helvetica, sans-serif; font-size: 8.5px; color: #444444; border-top: 1px solid #000000; padding-top: 4px; }
    </style>
</head>
<body>
    @include('admin.proformas._document', [
        'proforma' => $proforma ?? $devis,
        'logoSrc' => $companyLogoDataUri ?? null,
    ])
    <div class="pdf-footer">
        {{ $siteSettings->app_name }} · Tous les montants sont exprimés en FCFA
    </div>
</body>
</html>
