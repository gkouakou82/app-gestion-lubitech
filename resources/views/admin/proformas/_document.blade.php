@php
    $proforma = $proforma ?? $devis;
    $taxRateFormatted = rtrim(rtrim(number_format((float) $proforma->tax_rate, 2, ',', ' '), '0'), ',');
    $logoSrc = $logoSrc ?? ($companyLogoDataUri ?? ($companyLogoUrl ?? null));
@endphp

<div style="font-family: Arial, Helvetica, sans-serif; color: #000000; font-size: 11px; line-height: 1.35;">
    {{-- En-tête société au-dessus : Logo LUBITECH + coordonnées --}}
    <div style="margin-bottom: 12px; text-align: left;">
        <div style="margin-bottom: 6px;">
            @if($logoSrc)
                <img src="{{ $logoSrc }}" alt="Logo {{ $siteSettings->app_name }}" style="max-width: 225px; max-height: 78px; display: block;">
            @else
                <div style="font-size: 20px; font-weight: bold; color: #0A2A5E; letter-spacing: 1.5px;">{{ $siteSettings->app_name }}</div>
                <div style="font-size: 11px; font-weight: bold; font-style: italic; color: #0A2A5E; margin-top: 4px;">
                    {{ $siteSettings->company_tagline ?: 'Votre Avantage, Notre Savoir-Faire' }}
                </div>
            @endif
        </div>
        <div style="font-size: 10px; color: #000000; line-height: 1.35;">
            <div><strong>Sis :</strong> {{ $siteSettings->company_address ?: 'PLATEAU DOKUI CITE FOREST' }}</div>
            <div><strong>Fixe :</strong> {{ $siteSettings->company_fixe ?: '27xxxxxxxx' }}</div>
            <div><strong>Cel :</strong> {{ $siteSettings->company_phone ?: '0707326624' }}</div>
            <div><strong>Email :</strong> {{ $siteSettings->company_email ?: 'sales@lubitech-ci.com' }}</div>
        </div>
    </div>

    {{-- En-tête 2 colonnes : Bloc officiel FACTURE PROFORMA à gauche (54%), CLIENT à droite (46%) --}}
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 14px;">
        <tr>
            {{-- COLONNE GAUCHE : 1. Bandeau bleu #0A2A5E -> 2. Tableau 3 cols -> 3. Bloc Affaire suivi par --}}
            <td style="width: 54%; vertical-align: top; padding-right: 12px;">
                {{-- 1. BANDEAU BLEU #0A2A5E --}}
                <div style="background-color: #0A2A5E; color: #FFFFFF; text-align: center; padding: 5px 8px; border: 1.5px solid #000000; line-height: 1.15;">
                    <div style="font-size: 16px; font-weight: bold; letter-spacing: 0.5px; color: #FFFFFF;">
                        FACTURE PROFORMA
                    </div>
                </div>

                {{-- 2. TABLEAU 3 COLONNES FOND BLANC --}}
                <table style="width: 100%; border-collapse: collapse; background-color: #FFFFFF; border-left: 1.5px solid #000000; border-right: 1.5px solid #000000; border-bottom: 1.5px solid #000000; line-height: 1.15;">
                    <tr>
                        <td style="width: 44%; text-align: center; font-size: 9.5px; padding: 2px 4px; border-right: 1px solid #000000; border-bottom: 1px solid #000000; color: #000000;">
                            Notre référence
                        </td>
                        <td style="width: 34%; text-align: center; font-size: 9.5px; padding: 2px 4px; border-right: 1px solid #000000; border-bottom: 1px solid #000000; color: #000000;">
                            Date
                        </td>
                        <td style="width: 22%; text-align: center; font-size: 9.5px; padding: 2px 4px; border-bottom: 1px solid #000000; color: #000000;">
                            Page
                        </td>
                    </tr>
                    <tr>
                        <td style="text-align: center; font-size: 10px; font-weight: bold; padding: 2.5px 4px; border-right: 1px solid #000000; color: #000000; white-space: nowrap;">
                            {{ $proforma->number }}
                        </td>
                        <td style="text-align: center; font-size: 10px; font-weight: bold; padding: 2.5px 4px; border-right: 1px solid #000000; color: #000000; white-space: nowrap;">
                            {{ $proforma->devis_date->format('d/m/Y') }}
                        </td>
                        <td style="text-align: center; font-size: 10px; font-weight: bold; padding: 2.5px 4px; color: #000000; white-space: nowrap;">
                            1/1
                        </td>
                    </tr>
                </table>

                {{-- 3. BLOC INFÉRIEUR COMPACT ALIGNÉ À GAUCHE --}}
                <div style="background-color: #FFFFFF; border-left: 1.5px solid #000000; border-right: 1.5px solid #000000; border-bottom: 1.5px solid #000000; padding: 2px 5px; margin: 0; text-align: left; font-size: 9.5px; line-height: 1.1; color: #000000;">
                    <div style="margin: 0; padding: 1px 0;">Affaire suivi par :&nbsp;&nbsp;<strong>{{ $proforma->affaire_suivi_par }}</strong></div>
                    <div style="margin: 0; padding: 1px 0;">Tél : {{ $proforma->telephone_suivi }}</div>
                    @if(filled($proforma->fax_suivi))
                        <div style="margin: 0; padding: 1px 0;">Fax : {{ $proforma->fax_suivi }}</div>
                    @endif
                    <div style="margin: 0; padding: 1px 0; word-break: break-all;">Email : {{ $proforma->email_suivi }}</div>
                    <div style="margin: 0; padding: 1px 0;">N° de compte : {{ $proforma->numero_compte }}</div>
                    <div style="margin: 0; padding: 1px 0;">Réf. DDP : {{ $proforma->ref_ddp }}</div>
                </div>
            </td>

            {{-- COLONNE DROITE : Bloc CLIENT (46%) --}}
            <td style="width: 46%; vertical-align: top;">
                <div style="border: 1.5px solid #000000; background-color: #FFFFFF;">
                    <div style="background-color: #0A2A5E; color: #FFFFFF; font-size: 10.5px; font-weight: bold; text-align: left; padding: 5px; border-bottom: 1.5px solid #000000; letter-spacing: 0.4px;">
                        CLIENT
                    </div>
                    <div style="background-color: #FFFFFF; padding: 6px 8px; text-align: left;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 9.5px; line-height: 1.2; color: #000000;">
                            <tr>
                                <td style="width: 130px; font-weight: bold; padding: 2px; white-space: nowrap; vertical-align: top;">ENTREPRISE :</td>
                                <td style="padding: 2px; vertical-align: top;">{{ $proforma->client->company }}</td>
                            </tr>
                            <tr>
                                <td style="width: 130px; font-weight: bold; padding: 2px; white-space: nowrap; vertical-align: top;">NOM ET PRENOM :</td>
                                <td style="padding: 2px; vertical-align: top;">{{ $proforma->client->name }}</td>
                            </tr>
                            <tr>
                                <td style="width: 130px; font-weight: bold; padding: 2px; white-space: nowrap; vertical-align: top;">Tel :</td>
                                <td style="padding: 2px; vertical-align: top;">{{ $proforma->client->phone }}</td>
                            </tr>
                            <tr>
                                <td style="width: 130px; font-weight: bold; padding: 2px; white-space: nowrap; vertical-align: top;">Email :</td>
                                <td style="padding: 2px; vertical-align: top; word-break: break-all;">{{ $proforma->client->email }}</td>
                            </tr>
                            <tr>
                                <td style="width: 130px; font-weight: bold; padding: 2px; white-space: nowrap; vertical-align: top;">Reference :</td>
                                <td style="padding: 2px; vertical-align: top;">{{ $proforma->reference_client }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </td>
        </tr>
    </table>

    {{-- Phrase d’introduction --}}
    <p style="margin: 12px 0 10px; font-size: 10.5px; color: #000000;">
        Nous vous remercions vivement de votre demande de prix et avons le plaisir de vous soumettre notre meilleure offre ci-dessous :
    </p>

    {{-- Tableau des lignes --}}
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 12px; border: 1.5px solid #000000; line-height: 1.15;">
        <thead>
            <tr style="background-color: #0A2A5E; color: #FFFFFF;">
                <th style="width: 8%; text-align: center; padding: 4px 5px; font-size: 10px; font-weight: bold; color: #FFFFFF; border: 1px solid #000000;">Position</th>
                <th style="width: 42%; text-align: center; padding: 4px 6px; font-size: 10px; font-weight: bold; color: #FFFFFF; border: 1px solid #000000;">Description</th>
                <th style="width: 8%; text-align: center; padding: 4px 5px; font-size: 10px; font-weight: bold; color: #FFFFFF; border: 1px solid #000000;">Qté</th>
                <th style="width: 10%; text-align: center; padding: 4px 5px; font-size: 10px; font-weight: bold; color: #FFFFFF; border: 1px solid #000000;">Unité</th>
                <th style="width: 16%; text-align: center; padding: 4px 6px; font-size: 10px; font-weight: bold; color: #FFFFFF; border: 1px solid #000000;">P.U HT</th>
                <th style="width: 16%; text-align: center; padding: 4px 6px; font-size: 10px; font-weight: bold; color: #FFFFFF; border: 1px solid #000000;">Total HT</th>
            </tr>
        </thead>
        <tbody>
            @foreach($proforma->items as $item)
                <tr>
                    <td style="text-align: center; padding: 3.5px 5px; border: 1px solid #000000; font-weight: bold;">{{ $item->position ?: $loop->iteration }}</td>
                    <td style="text-align: left; padding: 3.5px 6px; border: 1px solid #000000;">{{ $item->description }}</td>
                    <td style="text-align: center; padding: 3.5px 5px; border: 1px solid #000000;">{{ rtrim(rtrim(number_format($item->quantity, 2, ',', ' '), '0'), ',') }}</td>
                    <td style="text-align: center; padding: 3.5px 5px; border: 1px solid #000000;">{{ $item->unit ?: 'PCE' }}</td>
                    <td style="text-align: right; padding: 3.5px 6px; border: 1px solid #000000;">{{ number_format($item->unit_price, 0, ',', ' ') }}</td>
                    <td style="text-align: right; padding: 3.5px 6px; border: 1px solid #000000; font-weight: bold;">{{ number_format($item->line_total, 0, ',', ' ') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Bas de tableau : Conditions à gauche, Totaux à droite --}}
    <table style="width: 100%; border-collapse: collapse; margin-top: 6px;">
        <tr>
            <td style="width: 55%; vertical-align: top; padding-right: 16px;">
                <div style="border: 1.5px solid #000000; padding: 8px 10px; background-color: #FFFFFF;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 10.5px;">
                        <tr>
                            <td style="width: 44%; padding: 2px 0;">Délai de livraison :</td>
                            <td style="padding: 2px 0; font-weight: bold;">{{ $proforma->delai_livraison ?: 'Disponible sauf vente' }}</td>
                        </tr>
                        <tr>
                            <td style="padding: 2px 0;">Validité de l’offre :</td>
                            <td style="padding: 2px 0; font-weight: bold;">{{ $proforma->validite_offre ?: '1 mois' }}</td>
                        </tr>
                        <tr>
                            <td style="padding: 2px 0;">Mode de paiement :</td>
                            <td style="padding: 2px 0; font-weight: bold;">{{ $proforma->mode_paiement ?: 'Virement' }}</td>
                        </tr>
                    </table>
                    @if(filled($proforma->notes))
                        <div style="border-top: 1px dashed #000000; margin-top: 6px; padding-top: 5px; font-size: 9.5px; white-space: pre-line;">{{ $proforma->notes }}</div>
                    @endif
                </div>
            </td>
            <td style="width: 45%; vertical-align: top;">
                <table style="width: 100%; border-collapse: collapse; border: 1.5px solid #000000;">
                    <tr>
                        <td style="padding: 6px 9px; border: 1px solid #000000; font-weight: bold;">TOTAL HT</td>
                        <td style="padding: 6px 9px; border: 1px solid #000000; text-align: right; font-weight: bold;">{{ number_format($proforma->subtotal, 0, ',', ' ') }} FCFA</td>
                    </tr>
                    @if((float) $proforma->discount > 0)
                        <tr>
                            <td style="padding: 6px 9px; border: 1px solid #000000;">REMISE</td>
                            <td style="padding: 6px 9px; border: 1px solid #000000; text-align: right;">− {{ number_format($proforma->discount, 0, ',', ' ') }} FCFA</td>
                        </tr>
                    @endif
                    <tr>
                        <td style="padding: 6px 9px; border: 1px solid #000000; font-weight: bold;">TVA {{ $taxRateFormatted }}%</td>
                        <td style="padding: 6px 9px; border: 1px solid #000000; text-align: right; font-weight: bold;">{{ number_format($proforma->tax_amount, 0, ',', ' ') }} FCFA</td>
                    </tr>
                    <tr style="background-color: #FFFFFF;">
                        <td style="padding: 7px 9px; border: 1.5px solid #000000; font-size: 12px; font-weight: bold; color: #0A2A5E;">TOTAL TTC</td>
                        <td style="padding: 7px 9px; border: 1.5px solid #000000; text-align: right; font-size: 12px; font-weight: bold; color: #0A2A5E;">{{ number_format($proforma->total, 0, ',', ' ') }} FCFA</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- Salutation & Signature --}}
    <div style="margin-top: 22px; font-size: 10.5px; color: #000000;">
        <p style="margin: 0 0 20px;">
            Dans l’attente de votre commande, nous vous prions d’agréer, Madame, Monsieur, l’expression de nos salutations distinguées.
        </p>
        <div style="text-align: right; font-weight: bold; color: #0A2A5E;">
            <div>{{ $proforma->affaire_suivi_par ?: 'Le Service Commercial' }}</div>
            <div style="font-size: 9.5px; font-weight: normal; color: #333333;">{{ $siteSettings->app_name }}</div>
        </div>
    </div>
</div>
