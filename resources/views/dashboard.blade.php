@extends('layouts.app')
@section('title', 'Dashboard')
@section('eyebrow', 'Vue d’ensemble — Module Devis')
@section('content')
    <div class="page-heading" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap">
        <div>
            @if($canManageQuotes)
                <a href="{{ route('devis.create') }}" class="btn btn-primary">＋ Nouvelle facture proforma</a>
            @endif
        </div>
        <div style="text-align:right;margin-left:auto">
            <h1>Bonjour {{ explode(' ', auth()->user()->name)[0] }} 👋</h1>
            <p>Voici la situation de votre activité Devis / Proforma aujourd’hui.</p>
        </div>
    </div>

    <div class="dashboard-stats">
        <div class="stat-card {{ $canManageQuotes ? '' : 'stat-card-disabled' }}" @unless($canManageQuotes) aria-disabled="true" @endunless>
            <div class="stat-label">Total Clients</div>
            <div class="stat-value">{{ $totalClients === null ? '—' : number_format($totalClients, 0, ',', ' ') }}</div>
            @unless($canManageQuotes)<div class="stat-note">Accès devis requis</div>@endunless
        </div>
        <div class="stat-card {{ $canManageQuotes ? '' : 'stat-card-disabled' }}" @unless($canManageQuotes) aria-disabled="true" @endunless>
            <div class="stat-label">Total Produits</div>
            <div class="stat-value">{{ $totalProducts === null ? '—' : number_format($totalProducts, 0, ',', ' ') }}</div>
            @unless($canManageQuotes)<div class="stat-note">Accès devis requis</div>@endunless
        </div>
        <div class="stat-card {{ $canManageQuotes ? '' : 'stat-card-disabled' }}" @unless($canManageQuotes) aria-disabled="true" @endunless>
            <div class="stat-label">Factures Proforma</div>
            <div class="stat-value">{{ $totalQuotes === null ? '—' : number_format($totalQuotes, 0, ',', ' ') }}</div>
            @unless($canManageQuotes)<div class="stat-note">Accès devis requis</div>@endunless
        </div>
        <div class="stat-card {{ $canManageQuotes ? '' : 'stat-card-disabled' }}" @unless($canManageQuotes) aria-disabled="true" @endunless>
            <div class="stat-label">Bons de commande</div>
            <div class="stat-value">{{ $totalOrders === null ? '—' : number_format($totalOrders, 0, ',', ' ') }}</div>
            @unless($canManageQuotes)<div class="stat-note">Accès devis requis</div>@endunless
        </div>
        <div class="stat-card {{ $canManageQuotes ? '' : 'stat-card-disabled' }}" @unless($canManageQuotes) aria-disabled="true" @endunless>
            <div class="stat-label">Bons de livraison</div>
            <div class="stat-value">{{ $totalDeliveries === null ? '—' : number_format($totalDeliveries, 0, ',', ' ') }}</div>
            @unless($canManageQuotes)<div class="stat-note">Accès devis requis</div>@endunless
        </div>
    </div>

    <div class="dashboard-panels">
        <div class="panel {{ $canManageQuotes ? '' : 'panel-disabled' }}">
            <div class="panel-head">
                <div class="panel-title">Les 5 dernières factures proforma</div>
                @if($canManageQuotes)
                    <a href="{{ route('devis.index') }}" class="dashboard-more">Tout voir →</a>
                @else
                    <span class="dashboard-more-disabled">Accès devis requis</span>
                @endif
            </div>
            @if($canManageQuotes)
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Référence / Client</th><th>Montant</th><th>Statut</th><th>Créé par</th></tr></thead>
                        <tbody>
                        @forelse($recentQuotes as $quote)
                            <tr>
                                <td><a class="table-primary" href="{{ route('devis.show', $quote) }}" style="text-decoration:none">{{ $quote->number }}</a><div class="table-muted">{{ $quote->client->name }}</div></td>
                                <td class="table-primary">{{ number_format($quote->total, 0, ',', ' ') }} FCFA</td>
                                <td><span class="badge {{ $quote->status === 'accepte' ? 'badge-green' : ($quote->status === 'refuse' ? 'badge-red' : ($quote->status === 'envoye' ? 'badge-orange' : 'badge-gray')) }}">{{ \App\Models\Devis::STATUS_LABELS[$quote->status] ?? ucfirst($quote->status) }}</span></td>
                                <td>{{ $quote->createdBy?->name ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty-state">Aucune facture proforma pour le moment.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <div class="empty-state">Cette section est grisée car votre rôle ne permet pas de gérer les devis.</div>
            @endif
        </div>

        <div class="panel {{ $canManageQuotes ? '' : 'panel-disabled' }}">
            <div class="panel-head">
                <div class="panel-title">Les 5 derniers bons de commande</div>
                @if($canManageQuotes)
                    <a href="{{ route('bons-commande.index') }}" class="dashboard-more">Tout voir →</a>
                @else
                    <span class="dashboard-more-disabled">Accès devis requis</span>
                @endif
            </div>
            @if($canManageQuotes)
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Référence / Client</th><th>Fournisseur</th><th>Montant TTC</th><th>Statut</th></tr></thead>
                        <tbody>
                        @forelse($recentOrders as $order)
                            <tr>
                                <td><a class="table-primary" href="{{ route('bons-commande.show', $order) }}" style="text-decoration:none">{{ $order->number }}</a><div class="table-muted">{{ $order->client?->name ?? '—' }}</div></td>
                                <td>{{ $order->supplier_name ?: '—' }}</td>
                                <td class="table-primary">{{ number_format($order->total, 0, ',', ' ') }} FCFA</td>
                                <td><span class="badge {{ $order->status === 'livre' ? 'badge-green' : ($order->status === 'annule' ? 'badge-red' : 'badge-orange') }}">{{ \App\Models\BonCommande::STATUS_LABELS[$order->status] ?? ucfirst($order->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty-state">Aucun bon de commande pour le moment.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <div class="empty-state">Cette section est grisée car votre rôle ne permet pas de gérer les devis.</div>
            @endif
        </div>
    </div>
@endsection
