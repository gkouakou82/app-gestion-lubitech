<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Rapport de Visite Client — {{ $visit->client->name }}</title>
    <style>
        @page { margin: 22px 26px; }
        body { font-family: DejaVu Sans, Arial, Helvetica, sans-serif; color: #17243b; font-size: 10px; line-height: 1.45; }
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; border-bottom: 3px solid #E3D908; padding-bottom: 10px; }
        .title-band { background: #0A2A5E; color: #ffffff; padding: 10px 14px; text-align: center; margin-bottom: 14px; }
        .title-band h1 { margin: 0; font-size: 15px; letter-spacing: 1px; text-transform: uppercase; }
        .title-band small { display: block; margin-top: 3px; color: #dbeafe; font-size: 9px; }
        .section-title { background: #0A2A5E; color: #ffffff; padding: 6px 10px; font-size: 10px; font-weight: bold; text-transform: uppercase; letter-spacing: .5px; margin-top: 12px; }
        .box { border: 1px solid #cbd5e1; border-top: 0; padding: 10px; background: #ffffff; }
        .info-table { width: 100%; border-collapse: collapse; }
        .info-table td { padding: 4px 6px; border-bottom: 1px solid #edf2f7; vertical-align: top; }
        .info-label { width: 28%; font-weight: bold; color: #334155; }
        .report-text { padding: 10px; background: #f8fafc; border: 1px solid #e2e8f0; white-space: pre-line; min-height: 60px; }
        .action-box { padding: 9px 11px; background: #fefce8; border: 1px solid #eab308; margin-top: 8px; }
        .data-table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        .data-table th { background: #eef3f9; color: #0A2A5E; padding: 6px 7px; border: 1px solid #cbd5e1; text-align: left; font-size: 9px; text-transform: uppercase; }
        .data-table td { padding: 6px 7px; border: 1px solid #cbd5e1; font-size: 9.5px; }
        .badge { display: inline-block; padding: 2px 7px; border-radius: 3px; font-weight: bold; font-size: 8.5px; }
        .badge-blue { background: #dbeafe; color: #0A2A5E; }
        .badge-green { background: #dcfce7; color: #166534; }
        .badge-orange { background: #fef9c3; color: #854d0e; }
        .badge-red { background: #fee2e2; color: #991b1b; }
        .badge-gray { background: #f1f5f9; color: #475569; }
        .signatures { width: 100%; border-collapse: collapse; margin-top: 24px; }
        .signatures td { width: 50%; text-align: center; vertical-align: top; padding: 8px 16px; }
        .sig-line { margin-top: 38px; border-top: 1px solid #94a3b8; padding-top: 4px; font-size: 9px; color: #475569; }
        .footer { margin-top: 14px; text-align: right; font-size: 8px; color: #64748b; }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td style="width:55%;vertical-align:top;padding-bottom:8px">
                @if(! empty($companyLogoDataUri))
                    <img src="{{ $companyLogoDataUri }}" alt="Logo {{ $siteSettings->app_name }}" style="max-height:42px;max-width:140px;display:block;margin-bottom:5px">
                @else
                    <div style="font-size:16px;font-weight:bold;color:#0A2A5E">{{ $siteSettings->app_name }}</div>
                @endif
                @if($siteSettings->company_tagline)
                    <div style="color:#0A2A5E;font-style:italic;font-weight:bold;font-size:9px">{{ $siteSettings->company_tagline }}</div>
                @endif
                @if($siteSettings->company_address)<div style="font-size:8.5px;color:#475569">Sis : {{ $siteSettings->company_address }}</div>@endif
                @if($siteSettings->company_phone || $siteSettings->company_email)
                    <div style="font-size:8.5px;color:#475569">
                        @if($siteSettings->company_phone)Tél : {{ $siteSettings->company_phone }}@endif
                        @if($siteSettings->company_phone && $siteSettings->company_email) · @endif
                        @if($siteSettings->company_email)Email : {{ $siteSettings->company_email }}@endif
                    </div>
                @endif
            </td>
            <td style="width:45%;text-align:right;vertical-align:top;padding-bottom:8px;font-size:9px;color:#334155">
                <div><strong>Réf. Visite :</strong> VIS-{{ str_pad((string) $visit->id, 5, '0', STR_PAD_LEFT) }}</div>
                <div><strong>Date de visite :</strong> {{ $visit->visit_date->format('d/m/Y') }}</div>
                <div><strong>Vendeur :</strong> {{ $visit->vendeur?->name ?? '—' }}</div>
                <div><strong>Édité le :</strong> {{ now()->format('d/m/Y à H:i') }}</div>
            </td>
        </tr>
    </table>

    <div class="title-band">
        <h1>Rapport de Visite Client</h1>
        <small>{{ $visit->client->name }}{{ $visit->client->company ? ' — '.$visit->client->company : '' }}</small>
    </div>

    <div class="section-title">1. Informations Client &amp; Visite</div>
    <div class="box">
        <table class="info-table">
            <tr>
                <td class="info-label">Client visité</td>
                <td><strong>{{ $visit->client->name }}</strong>{{ $visit->client->company ? ' ('.$visit->client->company.')' : '' }}</td>
                <td class="info-label">Type de client</td>
                <td>
                    <span class="badge {{ $visit->client_type === 'prospect' ? 'badge-blue' : 'badge-green' }}">
                        {{ $visit->client_type === 'prospect' ? 'Prospect' : 'Client récurrent' }}
                    </span>
                </td>
            </tr>
            <tr>
                <td class="info-label">Coordonnées client</td>
                <td>{{ $visit->client->phone ?: '—' }}{{ $visit->client->email ? ' · '.$visit->client->email : '' }}</td>
                <td class="info-label">Lieu / Canal</td>
                <td>{{ $visit->locationLabel() }}</td>
            </tr>
            <tr>
                <td class="info-label">Interlocuteur rencontré</td>
                <td><strong>{{ $visit->interlocutor_name }}</strong>{{ $visit->interlocutor_role ? ' — '.$visit->interlocutor_role : '' }}</td>
                <td class="info-label">Tél. interlocuteur</td>
                <td>{{ $visit->interlocutor_phone ?: '—' }}</td>
            </tr>
            <tr>
                <td class="info-label">Motif de la visite</td>
                <td>{{ $visit->motifLabel() }}</td>
                <td class="info-label">Validation</td>
                <td>
                    @if($visit->is_validated)
                        <span class="badge badge-green">Validée ({{ $visit->validatedBy?->name ?? 'Admin' }})</span>
                    @else
                        <span class="badge badge-gray">En attente</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="info-label">Statut de l’offre</td>
                <td colspan="3">
                    @php
                        $offerBadgeClass = match($visit->offer_status) {
                            'offre_acceptee' => 'badge-green',
                            'offre_refusee' => 'badge-red',
                            'en_negociation', 'offre_envoyee', 'en_attente' => 'badge-orange',
                            default => 'badge-gray',
                        };
                    @endphp
                    <span class="badge {{ $offerBadgeClass }}">{{ $visit->offerStatusLabel() }}</span>
                </td>
            </tr>
        </table>
    </div>

    <div class="section-title">2. Compte rendu de l’échange &amp; Prochaine action</div>
    <div class="box">
        <div class="report-text">{{ $visit->report }}</div>
        <div class="action-box">
            <strong>Prochaine action / Relance :</strong>
            {{ $visit->next_action_date ? 'Le '.$visit->next_action_date->format('d/m/Y') : 'Date non définie' }}
            — {{ $visit->next_action_note ?: 'Aucune action précisée' }}
        </div>
    </div>

    <div class="section-title">3. Statut des offres en cours &amp; Proformas liées ({{ $clientProformas->count() }})</div>
    <div class="box">
        @if($clientProformas->isNotEmpty())
            <table class="data-table">
                <thead>
                    <tr>
                        <th>N° Proforma</th>
                        <th>Date</th>
                        <th>Réf. client</th>
                        <th style="text-align:right">Montant HT</th>
                        <th style="text-align:right">Total TTC</th>
                        <th>Statut offre</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($clientProformas as $proforma)
                        @php
                            $pPaid = $proforma->transaction !== null;
                            $pLabel = $pPaid ? 'Payée / Encaissée' : (\App\Models\Devis::STATUS_LABELS[$proforma->status] ?? ucfirst($proforma->status));
                            $pClass = $pPaid ? 'badge-green' : ($proforma->status === 'accepte' ? 'badge-green' : ($proforma->status === 'refuse' ? 'badge-red' : 'badge-orange'));
                        @endphp
                        <tr>
                            <td><strong>{{ $proforma->number }}</strong></td>
                            <td>{{ $proforma->devis_date->format('d/m/Y') }}</td>
                            <td>{{ $proforma->reference_client ?: '—' }}</td>
                            <td style="text-align:right">{{ number_format($proforma->subtotal, 0, ',', ' ') }} FCFA</td>
                            <td style="text-align:right"><strong>{{ number_format($proforma->total, 0, ',', ' ') }} FCFA</strong></td>
                            <td><span class="badge {{ $pClass }}">{{ $pLabel }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div style="color:#64748b;font-style:italic">Aucune facture proforma enregistrée pour ce client à ce jour.</div>
        @endif

        @if($ongoingOffers->isNotEmpty())
            <div style="margin-top:10px;font-weight:bold;color:#0A2A5E;font-size:9.5px">Suivi des offres issues des visites ({{ $ongoingOffers->count() }}) :</div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date visite</th>
                        <th>Motif</th>
                        <th>Statut de l’offre</th>
                        <th>Relance prévue</th>
                        <th>Vendeur</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($ongoingOffers as $offerVisit)
                        <tr>
                            <td>{{ $offerVisit->visit_date->format('d/m/Y') }}</td>
                            <td>{{ $offerVisit->motifLabel() }}</td>
                            <td><strong>{{ $offerVisit->offerStatusLabel() }}</strong></td>
                            <td>{{ $offerVisit->next_action_date ? $offerVisit->next_action_date->format('d/m/Y') : '—' }}</td>
                            <td>{{ $offerVisit->vendeur?->name ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <table class="signatures">
        <tr>
            <td>
                <strong>Le Vendeur</strong>
                <div class="sig-line">{{ $visit->vendeur?->name ?? 'Signature' }}</div>
            </td>
            <td>
                <strong>Direction / Superviseur Commercial</strong>
                <div class="sig-line">{{ $visit->validatedBy?->name ?? 'Visa & Signature' }}</div>
            </td>
        </tr>
    </table>

    @php($pdfFooterNote = \App\Models\ModuleSetting::forModule('visites')->configValue('pdf_footer_note'))
    <div class="footer">
        @if($pdfFooterNote){{ $pdfFooterNote }} · @endif
        {{ $siteSettings->app_name }} — Rapport généré automatiquement le {{ now()->format('d/m/Y à H:i') }}
    </div>
</body>
</html>
