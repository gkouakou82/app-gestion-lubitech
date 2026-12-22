@extends('approcaisse.layout')
@section('title', 'Factures Proforma à encaisser')
@section('approcaisse_content')
    <div class="stock-header">
        <div><h1>Factures Proforma acceptées à encaisser</h1><p>Consultez les factures proforma acceptées dont le paiement n’a pas encore été enregistré en caisse.</p></div>
        @if(auth()->user()->canManageQuotes())<a href="{{ route('devis.index') }}" class="btn btn-secondary">← Toutes les proformas</a>@endif
    </div>
    <div class="panel">
        <div class="panel-head"><div class="panel-title">En attente d’encaissement</div><span class="badge badge-gray">{{ $devis->total() }} proforma(s)</span></div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Référence</th><th>Client</th><th>Accepté le</th><th>Montant</th><th>Créé par</th><th>Action</th></tr></thead>
                <tbody>
                @forelse($devis as $quote)
                    <tr>
                        <td class="table-primary">{{ $quote->number }}</td>
                        <td>{{ $quote->client->name }}</td>
                        <td>{{ $quote->updated_at->format('d/m/Y') }}</td>
                        <td class="table-primary">{{ number_format($quote->total, 0, ',', ' ') }} FCFA</td>
                        <td>{{ $quote->createdBy?->name ?? '—' }}</td>
                        <td><a href="{{ route('devis.show', $quote) }}" class="btn btn-primary btn-small">Consulter / encaisser</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-state">Aucun devis en attente d’encaissement.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $devis->links() }}</div>
    </div>
@endsection
