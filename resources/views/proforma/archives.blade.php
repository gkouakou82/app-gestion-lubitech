@extends('proforma.layout')
@section('title', 'Archives & Recherche (Devis, BC, BL)')
@section('proforma_content')
    <div class="stock-header">
        <div>
            <h1>Archives &amp; Recherche — Devis, Bons de commande &amp; Bons de livraison</h1>
            <p>Retrouvez instantanément tout document déjà établi par numéro, client, fournisseur, référence, article ou période pour consultation et archivage PDF.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('proforma.archives') }}" class="panel" style="margin-bottom:18px">
        <div class="panel-body" style="display:flex;align-items:end;gap:12px;flex-wrap:wrap">
            <div class="field" style="flex:1;min-width:230px">
                <label for="archive-q">Recherche globale</label>
                <input id="archive-q" name="q" class="input" value="{{ $filters['q'] }}" placeholder="N° FP / BC / BL, client, fournisseur, référence, article…">
            </div>
            <div class="field" style="min-width:190px">
                <label for="archive-type">Type de document</label>
                <select id="archive-type" name="type" class="input">
                    <option value="">Tous (Devis, BC, BL)</option>
                    <option value="proforma" @selected($filters['type'] === 'proforma')>Factures Proforma (FP)</option>
                    <option value="commande" @selected($filters['type'] === 'commande')>Bons de commande (BC)</option>
                    <option value="livraison" @selected($filters['type'] === 'livraison')>Bons de livraison (BL)</option>
                </select>
            </div>
            <div class="field" style="min-width:190px">
                <label for="archive-client">Client</label>
                <select id="archive-client" name="client_id" class="input">
                    <option value="">Tous les clients</option>
                    @foreach($clients as $client)
                        <option value="{{ $client->id }}" @selected($filters['client_id'] === $client->id)>{{ $client->name }}{{ $client->company ? ' — '.$client->company : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="archive-from">Du</label>
                <input id="archive-from" name="from" type="date" class="input" value="{{ $filters['from'] }}">
            </div>
            <div class="field">
                <label for="archive-to">Au</label>
                <input id="archive-to" name="to" type="date" class="input" value="{{ $filters['to'] }}">
            </div>
            <div style="display:flex;gap:8px">
                <button class="btn btn-primary">Rechercher</button>
                @if($filters['q'] !== '' || $filters['type'] !== '' || $filters['client_id'] || $filters['from'] !== '' || $filters['to'] !== '')
                    <a href="{{ route('proforma.archives') }}" class="btn btn-secondary">Réinitialiser</a>
                @endif
            </div>
        </div>
    </form>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;margin-bottom:18px">
        <div class="stat-card">
            <div class="stat-label">Documents trouvés</div>
            <div class="stat-value">{{ $counts['total'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Factures Proforma (FP)</div>
            <div class="stat-value">{{ $counts['proforma'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Bons de commande (BC)</div>
            <div class="stat-value">{{ $counts['commande'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Bons de livraison (BL)</div>
            <div class="stat-value">{{ $counts['livraison'] }}</div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div class="panel-title">Documents archivés</div>
            <span class="badge badge-gray">{{ $counts['total'] }} document(s)</span>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Numéro</th>
                        <th>Date</th>
                        <th>Client / Référence / Fournisseur</th>
                        <th style="text-align:right">Montant TTC</th>
                        <th>Statut</th>
                        <th>Suivi / Par</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($documents as $doc)
                        <tr>
                            <td><span class="badge {{ $doc['badge_class'] }}">{{ $doc['type_label'] }}</span></td>
                            <td><a href="{{ $doc['show_url'] }}" class="table-primary" style="text-decoration:none">{{ $doc['number'] }}</a></td>
                            <td style="white-space:nowrap">{{ $doc['date']->format('d/m/Y') }}</td>
                            <td>
                                <div class="table-primary">{{ $doc['client'] }}</div>
                                @if($doc['sub_info'])<div class="table-muted">{{ $doc['sub_info'] }}</div>@endif
                            </td>
                            <td class="table-primary" style="text-align:right;white-space:nowrap">
                                {{ $doc['amount'] !== null ? number_format($doc['amount'], 0, ',', ' ').' FCFA' : '—' }}
                            </td>
                            <td><span class="badge {{ $doc['status_class'] }}">{{ $doc['status_label'] }}</span></td>
                            <td>{{ $doc['author'] }}</td>
                            <td>
                                <div class="row-actions">
                                    <a href="{{ $doc['show_url'] }}" class="btn btn-secondary btn-small">Voir</a>
                                    <a href="{{ $doc['pdf_url'] }}" class="btn btn-primary btn-small">↓ PDF</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-state">Aucun document trouvé pour cette recherche.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
