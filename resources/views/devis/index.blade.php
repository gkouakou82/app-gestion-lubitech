@extends('proforma.layout')
@section('title', 'Liste des Proformas')
@section('proforma_content')
    <div class="page-heading" style="flex-direction:column;align-items:flex-start;gap:12px">
        <div><h1>Facture Proforma</h1><p>Créez vos factures proforma, suivez leur statut, dupliquez-les et exportez-les en PDF.</p></div>
        @if(auth()->user()->canSubmenuAction('proforma.create', 'creer'))
            <a href="{{ route('devis.create') }}" class="btn btn-primary">＋ Nouvelle facture proforma</a>
        @endif
    </div>
    <div class="panel">
        <div class="panel-head"><div class="panel-title">Toutes les factures proforma</div><span class="badge badge-gray">{{ $devis->total() }} proforma(s)</span></div>
        <div class="table-wrap"><table class="data-table">
            <thead><tr><th>Notre référence</th><th>Client / Réf. client</th><th>Date</th><th>Suivi par</th><th>Total TTC</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
            @forelse($devis as $quote)
                <tr>
                    <td><a href="{{ route('devis.show', $quote) }}" class="table-primary" style="text-decoration:none">{{ $quote->number }}</a></td>
                    <td>
                        <span class="table-primary">{{ $quote->client->name }}</span>
                        @if($quote->reference_client)<div class="table-muted">Réf : {{ \Illuminate\Support\Str::limit($quote->reference_client, 48) }}</div>@elseif($quote->client->company)<div class="table-muted">{{ $quote->client->company }}</div>@endif
                    </td>
                    <td>{{ $quote->devis_date->format('d/m/Y') }}</td>
                    <td>{{ $quote->affaire_suivi_par ?: ($quote->createdBy?->name ?? '—') }}</td>
                    <td class="table-primary">{{ number_format($quote->total, 0, ',', ' ') }} FCFA</td>
                    <td><span class="badge {{ $quote->status === 'accepte' ? 'badge-green' : ($quote->status === 'refuse' ? 'badge-red' : ($quote->status === 'envoye' ? 'badge-orange' : 'badge-gray')) }}">{{ \App\Models\Devis::STATUS_LABELS[$quote->status] ?? ucfirst($quote->status) }}</span></td>
                    <td><div class="row-actions">
                        <a class="btn btn-secondary btn-small" href="{{ route('devis.show', $quote) }}">Voir</a>
                        <a class="btn btn-secondary btn-small" href="{{ route('devis.pdf', $quote) }}">PDF</a>
                        @if(auth()->user()->canSubmenuAction('proforma.list', 'creer') || auth()->user()->canSubmenuAction('proforma.create', 'creer'))
                            <form method="POST" action="{{ route('devis.duplicate', $quote) }}">@csrf<button class="btn btn-secondary btn-small">Dupliquer</button></form>
                        @endif
                    </div></td>
                </tr>
            @empty<tr><td colspan="7" class="empty-state">Aucune facture proforma. Créez votre première offre commerciale.</td></tr>@endforelse
            </tbody>
        </table></div>
        <div class="pagination">{{ $devis->links() }}</div>
    </div>
@endsection
