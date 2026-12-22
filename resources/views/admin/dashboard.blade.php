@extends('admin.layout')
@section('title', 'Dashboard Admin')
@section('eyebrow', 'Vue d’ensemble administration')
@section('content')
    <div class="page-heading">
        <div>
            <h1>Tableau de bord administrateur</h1>
            <p>Supervisez les comptes, les paramètres généraux et l’activité de {{ $settings->app_name }}.</p>
        </div>
        <div class="row-actions">
            <a href="{{ route('admin.modules.index') }}" class="btn btn-primary">Gestion des modules</a>
            <a href="{{ route('admin.settings') }}" class="btn btn-secondary">Paramètres du site</a>
            <a href="{{ route('admin.users') }}" class="btn btn-secondary">Liste des utilisateurs</a>
        </div>
    </div>

    <div class="dashboard-stats" style="grid-template-columns:repeat(auto-fit,minmax(210px,1fr))">
        <div class="stat-card">
            <div class="stat-label">Utilisateurs</div>
            <div class="stat-value">{{ number_format($usersCount, 0, ',', ' ') }}</div>
            <div class="stat-note">{{ $adminsCount }} administrateur(s) · <a href="{{ route('admin.users') }}" class="dashboard-more">Voir →</a></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Paramètres du site</div>
            <div class="stat-value" style="font-size:20px">{{ $settings->app_name }}</div>
            <div class="stat-note">TVA par défaut : {{ number_format((float) $settings->default_tax_rate, 2, ',', ' ') }} % · <a href="{{ route('admin.settings') }}" class="dashboard-more">Modifier →</a></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Activité commerciale</div>
            <div class="stat-value">{{ number_format($devisCount, 0, ',', ' ') }} <span style="font-size:12px;color:#8190a4">devis</span></div>
            <div class="stat-note">{{ number_format($clientsCount, 0, ',', ' ') }} client(s) · {{ number_format($productsCount, 0, ',', ' ') }} produit(s)</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Trésorerie active</div>
            <div class="stat-value">{{ number_format($globalCashBalance, 0, ',', ' ') }} <span style="font-size:12px">FCFA</span></div>
            <div class="stat-note">{{ $activeCaissesCount }}/{{ $totalCaissesCount }} caisse(s) · {{ $transactionsCount }} opération(s)</div>
        </div>
    </div>

    <div class="dashboard-panels" style="margin-bottom:18px">
        <div class="panel">
            <div class="panel-head">
                <div class="panel-title">Accès rapides</div>
                <a href="{{ route('dashboard') }}" class="dashboard-more">Ouvrir l’espace métier →</a>
            </div>
            <div class="panel-body" style="display:grid;gap:14px">
                <div class="row-actions">
                    <a href="{{ route('admin.modules.index') }}" class="btn btn-primary btn-small">Gestion des modules</a>
                    <a href="{{ route('admin.permissions.index') }}" class="btn btn-secondary btn-small">Autorisations / Droits</a>
                    <a href="{{ route('admin.settings') }}" class="btn btn-secondary btn-small">Paramètres &amp; logo</a>
                    <a href="{{ route('admin.users') }}" class="btn btn-secondary btn-small">Utilisateurs</a>
                    <a href="{{ route('users.index') }}" class="btn btn-secondary btn-small">Gérer rôles &amp; mots de passe</a>
                    <a href="{{ route('caisses.index') }}" class="btn btn-secondary btn-small">Caisses</a>
                    <a href="{{ route('rapports.index') }}" class="btn btn-secondary btn-small">Rapports</a>
                </div>
                <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px">
                    @foreach($usersByRole as $role => $info)
                        @php($roleBadgeClass = match($role) { 'admin' => 'badge-role-admin', 'devis' => 'badge-role-quotes', 'caisse' => 'badge-role-cash', 'devis_caisse' => 'badge-role-combined', default => 'badge-gray' })
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:10px 12px;border:1px solid #edf0f5;border-radius:10px">
                            <span class="badge {{ $roleBadgeClass }}">{{ $info['label'] }}</span>
                            <strong style="font-size:14px;color:#17243b">{{ $info['count'] }}</strong>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div class="panel-title">Informations système</div>
                <span class="badge badge-gray">{{ strtoupper($system['environment']) }}</span>
            </div>
            <div class="panel-body">
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:14px">
                    <div><div class="table-muted">Framework</div><div class="table-primary" style="margin-top:4px">Laravel {{ $system['laravel'] }}</div></div>
                    <div><div class="table-muted">PHP</div><div class="table-primary" style="margin-top:4px">{{ $system['php'] }}</div></div>
                    <div><div class="table-muted">Base de données</div><div class="table-primary" style="margin-top:4px">{{ strtoupper($system['dbDriver']) }} · {{ $system['dbName'] }}</div></div>
                    <div><div class="table-muted">Fuseau horaire</div><div class="table-primary" style="margin-top:4px">{{ $system['timezone'] }}</div></div>
                    <div><div class="table-muted">Langue</div><div class="table-primary" style="margin-top:4px">{{ strtoupper($system['locale']) }}</div></div>
                    <div><div class="table-muted">Approvisionnements</div><div class="table-primary" style="margin-top:4px">{{ $approvisionnementsCount }} mouvement(s)</div></div>
                </div>
            </div>
        </div>
    </div>

    <div class="dashboard-panels">
        <div class="panel">
            <div class="panel-head">
                <div class="panel-title">Derniers devis créés</div>
                <a href="{{ route('devis.index') }}" class="dashboard-more">Tous les devis →</a>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Référence / Client</th><th>Montant</th><th>Statut</th><th>Auteur</th></tr></thead>
                    <tbody>
                    @forelse($recentQuotes as $quote)
                        <tr>
                            <td><a class="table-primary" href="{{ route('devis.show', $quote) }}" style="text-decoration:none">{{ $quote->number }}</a><div class="table-muted">{{ $quote->client->name }}</div></td>
                            <td class="table-primary">{{ number_format($quote->total, 0, ',', ' ') }} FCFA</td>
                            <td><span class="badge {{ $quote->status === 'accepte' ? 'badge-green' : ($quote->status === 'refuse' ? 'badge-red' : ($quote->status === 'envoye' ? 'badge-orange' : 'badge-gray')) }}">{{ \App\Models\Devis::STATUS_LABELS[$quote->status] ?? ucfirst($quote->status) }}</span></td>
                            <td>{{ $quote->createdBy?->name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-state">Aucun devis enregistré.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div class="panel-title">Dernières opérations de caisse</div>
                <a href="{{ route('caisses.index') }}" class="dashboard-more">Voir les caisses →</a>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Date / Catégorie</th><th>Caisse</th><th>Montant</th><th>Auteur</th></tr></thead>
                    <tbody>
                    @forelse($recentTransactions as $transaction)
                        <tr>
                            <td><span class="table-primary">{{ $transaction->categorie?->name ?? ucfirst($transaction->type) }}</span><div class="table-muted">{{ $transaction->transaction_date->format('d/m/Y') }}</div></td>
                            <td>{{ $transaction->caisse->name }}</td>
                            <td class="table-primary" style="color:{{ $transaction->type === 'entree' ? '#278151' : '#bb4b45' }}">{{ $transaction->type === 'entree' ? '+' : '−' }}{{ number_format($transaction->amount, 0, ',', ' ') }} FCFA</td>
                            <td>{{ $transaction->createdBy?->name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-state">Aucune opération enregistrée.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
