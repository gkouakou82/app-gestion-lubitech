<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Aperçu exact — FACTURE PROFORMA {{ ($proforma ?? $devis)->number }}</title>
    <style>
        @page { size: A4; margin: 14mm; }
        body { margin: 0; padding: 24px 16px 40px; background: #e5e7eb; font-family: Arial, Helvetica, sans-serif; color: #000000; }
        .preview-toolbar { max-width: 210mm; margin: 0 auto 16px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding: 12px 16px; background: #0A2A5E; color: #ffffff; border-radius: 8px; font-family: Arial, Helvetica, sans-serif; }
        .preview-toolbar-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .preview-btn { display: inline-block; padding: 8px 14px; border-radius: 6px; font-size: 12px; font-weight: bold; text-decoration: none; cursor: pointer; border: 1px solid transparent; font-family: Arial, Helvetica, sans-serif; }
        .preview-btn-primary { background: #FFFFCC; color: #0A2A5E; border-color: #000000; }
        .preview-btn-secondary { background: #ffffff; color: #0A2A5E; }
        .a4-sheet { width: 210mm; max-width: 100%; min-height: 297mm; margin: 0 auto; padding: 16mm 14mm; box-sizing: border-box; background: #ffffff; box-shadow: 0 12px 35px rgba(0, 0, 0, 0.18); }
        @media print {
            body { background: #ffffff; padding: 0; }
            .no-print { display: none !important; }
            .a4-sheet { width: 100%; min-height: auto; margin: 0; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    @php($proforma = $proforma ?? $devis)
    <div class="preview-toolbar no-print">
        <div style="font-size: 13px; font-weight: bold;">
            Aperçu exact — FACTURE PROFORMA {{ $proforma->number }}
        </div>
        <div class="preview-toolbar-actions">
            <a href="{{ route('devis.show', $proforma) }}" class="preview-btn preview-btn-secondary">← Retour à la fiche</a>
            <button type="button" onclick="window.print()" class="preview-btn preview-btn-secondary">🖨 Imprimer</button>
            <a href="{{ route('devis.pdf', $proforma) }}" class="preview-btn preview-btn-primary">↓ Télécharger PDF</a>
        </div>
    </div>

    <div class="a4-sheet">
        @include('admin.proformas._document', [
            'proforma' => $proforma,
            'logoSrc' => $companyLogoDataUri ?? null,
        ])
    </div>
</body>
</html>
