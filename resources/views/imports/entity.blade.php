@extends($config['layout'])
@section('title', $config['title'])
@section($config['section'])
    <div class="stock-header">
        <div>
            <h1>{{ $config['title'] }}</h1>
            <p>{{ $config['subtitle'] }}</p>
        </div>
        <div class="row-actions">
            <a href="{{ route('excel-import.template', $target) }}" class="btn btn-secondary">↓ Télécharger le modèle</a>
            <a href="{{ route($config['back_route']) }}" class="btn btn-secondary">{{ $config['back_label'] }}</a>
        </div>
    </div>

    <form method="POST" action="{{ route('excel-import.preview', $target) }}" enctype="multipart/form-data" class="panel" style="margin-bottom:18px">
        @csrf
        <div class="panel-head"><div class="panel-title">1. Sélectionner le fichier Excel ou CSV (.xlsx, .ods, .csv, .txt, .xml, .xls)</div></div>
        <div class="panel-body" style="display:grid;gap:12px">
            <div class="table-muted">Colonnes reconnues automatiquement : <strong>{{ $config['columns_hint'] }}</strong></div>
            <div style="display:flex;gap:12px;align-items:end;flex-wrap:wrap">
                <div class="field" style="flex:1 1 280px">
                    <label for="excel-file">Fichier Excel / CSV *</label>
                    <input id="excel-file" type="file" name="file" accept=".xlsx,.xls,.ods,.csv,.txt,.tsv,.xml" class="input" required>
                </div>
                <button class="btn btn-primary">Analyser &amp; Prévisualiser</button>
            </div>
            <label style="display:inline-flex;align-items:center;gap:8px;font-size:12px;font-weight:700;color:#0f172a;cursor:pointer">
                <input type="checkbox" name="update_existing" value="1" checked>
                <span>Mettre à jour les éléments déjà existants (évite les doublons)</span>
            </label>
        </div>
    </form>

    @if($preview)
        <div class="panel">
            <div class="panel-head" style="background:#0A2A5E;color:#fff">
                <div>
                    <div class="panel-title" style="color:#fff">2. Prévisualisation — {{ $preview['filename'] }}</div>
                    <div style="font-size:11.5px;color:#cbd9ea;margin-top:2px">
                        {{ $preview['valid_count'] }} ligne(s) prête(s) · {{ $preview['existing_count'] }} mise(s) à jour
                    </div>
                </div>
                <form method="POST" action="{{ route('excel-import.confirm', $target) }}">
                    @csrf
                    <button class="btn btn-primary">✓ Confirmer et importer ({{ $preview['valid_count'] }})</button>
                </form>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        @if($target === 'clients')
                            <tr><th>Ligne</th><th>Entreprise</th><th>Référent</th><th>Pays</th><th>Situation géographique</th><th>Téléphone</th><th>E-mail</th><th>Statut</th></tr>
                        @elseif($target === 'fournisseurs')
                            <tr><th>Ligne</th><th>Fournisseur</th><th>Domaine d’activité</th><th>Téléphones</th><th>E-mails</th><th>Produits / Obs.</th><th>Statut</th></tr>
                        @else
                            <tr><th>Ligne</th><th>Nom / Désignation</th><th>Description</th><th style="text-align:right">Prix unitaire HT</th><th>Statut</th></tr>
                        @endif
                    </thead>
                    <tbody>
                        @forelse($preview['rows'] as $row)
                            @if($target === 'clients')
                                <tr>
                                    <td>{{ $row['line'] }}</td>
                                    <td class="table-primary">{{ $row['company'] ?: $row['name'] }}</td>
                                    <td>{{ $row['referent'] ?: '—' }}</td>
                                    <td>{{ $row['country'] ?: '—' }}</td>
                                    <td>{{ $row['address'] ?: '—' }}</td>
                                    <td>{{ $row['phone'] ?: '—' }}</td>
                                    <td>{{ $row['email'] ?: '—' }}</td>
                                    <td><span class="badge {{ $row['exists'] ? 'badge-orange' : 'badge-green' }}">{{ $row['exists'] ? 'Mise à jour' : 'Nouveau' }}</span></td>
                                </tr>
                            @elseif($target === 'fournisseurs')
                                <tr>
                                    <td>{{ $row['line'] }}</td>
                                    <td class="table-primary">{{ $row['name'] }}</td>
                                    <td>{{ $row['activity_domain'] ?: '—' }}</td>
                                    <td>{{ collect([$row['phone'], $row['secondary_phone']])->filter()->implode(' / ') ?: '—' }}</td>
                                    <td>{{ collect([$row['email'], $row['secondary_email']])->filter()->implode(' / ') ?: '—' }}</td>
                                    <td>{{ $row['products_supplied'] ?: ($row['notes'] ?: '—') }}</td>
                                    <td><span class="badge {{ $row['exists'] ? 'badge-orange' : 'badge-green' }}">{{ $row['exists'] ? 'Mise à jour' : 'Nouveau' }}</span></td>
                                </tr>
                            @else
                                <tr>
                                    <td>{{ $row['line'] }}</td>
                                    <td class="table-primary">{{ $row['name'] }}</td>
                                    <td>{{ $row['description'] ?: '—' }}</td>
                                    <td class="table-primary" style="text-align:right">{{ number_format((float) $row['price'], 0, ',', ' ') }} FCFA</td>
                                    <td><span class="badge {{ $row['exists'] ? 'badge-orange' : 'badge-green' }}">{{ $row['exists'] ? 'Mise à jour' : 'Nouveau' }}</span></td>
                                </tr>
                            @endif
                        @empty
                            <tr><td colspan="7" class="empty-state">Aucune ligne valide détectée.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
