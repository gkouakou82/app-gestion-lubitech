@extends('admin.layout')
@section('title', 'Import Clients & Fournisseurs')
@section('eyebrow', 'Importation Excel / CSV')
@section('content')
    <div class="page-heading">
        <div>
            <h1>Importer Clients &amp; Fournisseurs (Excel / CSV)</h1>
            <p>Importez vos listes de clients et de fournisseurs depuis tout fichier tableur : <strong>.xlsx</strong>, <strong>.ods</strong>, <strong>.csv</strong>, <strong>.txt</strong>, <strong>.xml</strong> ou <strong>.xls</strong> (HTML/XML), avec détection automatique des colonnes et cellules fusionnées.</p>
        </div>
        <div class="row-actions">
            <a href="{{ route('admin.imports.template', 'clients') }}" class="btn btn-secondary">↓ Modèle Clients</a>
            <a href="{{ route('admin.imports.template', 'suppliers') }}" class="btn btn-secondary">↓ Modèle Fournisseurs</a>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,360px),1fr));gap:18px;margin-bottom:20px">
        <form method="POST" action="{{ route('admin.imports.preview') }}" enctype="multipart/form-data" class="panel">
            @csrf
            <input type="hidden" name="target" value="clients">
            <div class="panel-head">
                <div class="panel-title">📥 Importer une liste de Clients</div>
                <span class="badge badge-gray">{{ $clientsCount }} client(s) en base</span>
            </div>
            <div class="panel-body" style="display:grid;gap:12px">
                <div class="field">
                    <label for="file-clients">Fichier Excel ou CSV *</label>
                    <input id="file-clients" type="file" name="file" class="input" accept=".xlsx,.xls,.ods,.csv,.txt,.tsv,.xml" required>
                </div>
                <label style="display:inline-flex;align-items:center;gap:8px;font-size:12px;font-weight:700;color:#0f172a;cursor:pointer">
                    <input type="checkbox" name="update_existing" value="1" checked>
                    <span>Mettre à jour les clients existants (évite les doublons)</span>
                </label>
                <div class="table-muted">Colonnes reconnues automatiquement : <em>Nom / Client, Entreprise, Pays, Téléphone, E-mail, Adresse</em>.</div>
                <button class="btn btn-primary">Analyser &amp; Prévisualiser les Clients</button>
            </div>
        </form>

        <form method="POST" action="{{ route('admin.imports.preview') }}" enctype="multipart/form-data" class="panel">
            @csrf
            <input type="hidden" name="target" value="suppliers">
            <div class="panel-head">
                <div class="panel-title">📥 Importer une liste de Fournisseurs</div>
                <span class="badge badge-gray">{{ $suppliersCount }} fournisseur(s) en base</span>
            </div>
            <div class="panel-body" style="display:grid;gap:12px">
                <div class="field">
                    <label for="file-suppliers">Fichier Excel ou CSV *</label>
                    <input id="file-suppliers" type="file" name="file" class="input" accept=".xlsx,.xls,.ods,.csv,.txt,.tsv,.xml" required>
                </div>
                <label style="display:inline-flex;align-items:center;gap:8px;font-size:12px;font-weight:700;color:#0f172a;cursor:pointer">
                    <input type="checkbox" name="update_existing" value="1" checked>
                    <span>Mettre à jour les fournisseurs existants (fusion intelligente)</span>
                </label>
                <div class="table-muted">Colonnes reconnues : <em>Domaine d’activité, Fournisseur, Contact, Téléphone, WhatsApp, E-mail, Adresse, Produits fournis, Observations</em>.</div>
                <button class="btn btn-primary">Analyser &amp; Prévisualiser les Fournisseurs</button>
            </div>
        </form>
    </div>

    @if($preview)
        <div class="panel">
            <div class="panel-head" style="background:#0A2A5E;color:#fff">
                <div>
                    <div class="panel-title" style="color:#fff">
                        Prévisualisation — {{ $preview['target'] === 'clients' ? 'Clients' : 'Fournisseurs' }} ({{ $preview['filename'] }})
                    </div>
                    <div style="font-size:11.5px;color:#cbd9ea;margin-top:2px">
                        {{ $preview['valid_count'] }} ligne(s) prête(s) · {{ $preview['existing_count'] }} déjà existante(s)
                    </div>
                </div>
                <form method="POST" action="{{ route('admin.imports.confirm') }}">
                    @csrf
                    <button class="btn btn-primary">✓ Confirmer et importer ({{ $preview['valid_count'] }})</button>
                </form>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        @if($preview['target'] === 'clients')
                            <tr><th>Ligne</th><th>Nom</th><th>Entreprise</th><th>Pays</th><th>Téléphone</th><th>E-mail</th><th>Statut</th></tr>
                        @else
                            <tr><th>Ligne</th><th>Fournisseur</th><th>Domaine d’activité</th><th>Téléphones</th><th>E-mails</th><th>Produits / Obs.</th><th>Statut</th></tr>
                        @endif
                    </thead>
                    <tbody>
                        @forelse($preview['rows'] as $row)
                            @if($preview['target'] === 'clients')
                                <tr>
                                    <td>{{ $row['line'] }}</td>
                                    <td class="table-primary">{{ $row['name'] }}</td>
                                    <td>{{ $row['company'] ?: '—' }}</td>
                                    <td>{{ $row['country'] ?: '—' }}</td>
                                    <td>{{ $row['phone'] ?: '—' }}</td>
                                    <td>{{ $row['email'] ?: '—' }}</td>
                                    <td><span class="badge {{ $row['exists'] ? 'badge-orange' : 'badge-green' }}">{{ $row['exists'] ? 'Mise à jour' : 'Nouveau' }}</span></td>
                                </tr>
                            @else
                                <tr>
                                    <td>{{ $row['line'] }}</td>
                                    <td class="table-primary">{{ $row['name'] }}</td>
                                    <td>{{ $row['activity_domain'] ?: '—' }}</td>
                                    <td>{{ collect([$row['phone'], $row['secondary_phone']])->filter()->implode(' / ') ?: '—' }}</td>
                                    <td>{{ collect([$row['email'], $row['secondary_email']])->filter()->implode(' / ') ?: '—' }}</td>
                                    <td>{{ $row['products_supplied'] ?: ($row['notes'] ?: '—') }}</td>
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
