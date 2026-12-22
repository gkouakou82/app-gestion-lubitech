@extends('stock.layout')
@section('title', 'Bon d’entrée '.$entry->number)
@section('stock_content')
    <div class="stock-header">
        <div>
            <h1>Bon d’entrée {{ $entry->number }}</h1>
            <p>Date : {{ $entry->entry_date->format('d/m/Y') }} · Statut : {{ \App\Models\Stock\StockEntry::STATUS_LABELS[$entry->status] ?? $entry->status }}</p>
        </div>
        <div class="row-actions">
            <a href="{{ route('stock.entries.index') }}" class="btn btn-secondary">← Retour</a>
            @if($entry->attachment_path)
                <a href="{{ route('stock.entries.attachment', $entry) }}" class="btn btn-secondary">↓ Pièce jointe</a>
            @endif
            @if(auth()->user()->hasStockPermission('print'))
                <a href="{{ route('stock.entries.pdf', $entry) }}" class="btn btn-primary">↓ Bon d’entrée PDF</a>
            @endif
        </div>
    </div>

    <div class="panel" style="margin-bottom:18px">
        <div class="panel-body">
            <div class="form-grid">
                <div><strong>Fournisseur :</strong> {{ $entry->supplier?->name ?? '—' }}</div>
                <div><strong>Emplacement :</strong> {{ $entry->location?->name ?? 'Emplacement article' }}</div>
                <div><strong>Motif :</strong> {{ $entry->motif }}</div>
                <div><strong>Réceptionné par :</strong> {{ $entry->received_by ?: '—' }}</div>
                <div><strong>Réf. BC / Facture / BL :</strong> {{ collect([$entry->po_reference, $entry->invoice_reference, $entry->delivery_note_reference])->filter()->implode(' · ') ?: '—' }}</div>
                <div><strong>Créé / Validé par :</strong> {{ $entry->createdBy?->name ?? '—' }} / {{ $entry->validatedBy?->name ?? 'En attente' }}</div>
            </div>
            @if($entry->notes)<p class="table-muted" style="margin-top:10px">{{ $entry->notes }}</p>@endif
        </div>
        <div class="table-wrap"><table class="data-table stock-table">
            <thead><tr><th>Réf.</th><th>Article</th><th>Quantité</th>@if($canViewFinancials)<th style="text-align:right">P.U Achat</th><th style="text-align:right">Montant</th>@endif</tr></thead>
            <tbody>
            @foreach($entry->items as $item)
                <tr>
                    <td class="table-primary">{{ $item->article?->reference }}</td>
                    <td>{{ $item->article?->name }}</td>
                    <td class="table-primary">{{ $item->quantity }} {{ $item->article?->unit }}</td>
                    @if($canViewFinancials)
                        <td style="text-align:right">{{ number_format((float) $item->unit_price, 0, ',', ' ') }} FCFA</td>
                        <td class="table-primary" style="text-align:right">{{ number_format((float) $item->line_total, 0, ',', ' ') }} FCFA</td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table></div>
        @if($canViewFinancials)
            <div class="panel-head" style="justify-content:flex-end"><strong>Total : {{ number_format((float) $entry->total_amount, 0, ',', ' ') }} FCFA</strong></div>
        @endif
    </div>

    @if(auth()->user()->hasStockPermission('validate'))
        <div class="row-actions">
            @if(in_array($entry->status, ['brouillon', 'en_attente'], true))
                <form method="POST" action="{{ route('stock.entries.validate', $entry) }}" onsubmit="return confirm('Valider ce bon d’entrée et incrémenter le stock ?')">@csrf<button class="btn btn-primary">Valider le bon d’entrée</button></form>
            @endif
            @if($entry->status !== 'annule')
                <form method="POST" action="{{ route('stock.entries.cancel', $entry) }}" onsubmit="return confirm('Annuler ce bon d’entrée ? Si déjà validé, un mouvement inverse sera créé.')">@csrf<button class="btn btn-danger">Annuler</button></form>
            @endif
        </div>
    @endif
@endsection
