@extends('stock.layout')
@section('title', $article->reference.' — '.$article->name)
@section('stock_content')
    <div class="stock-header">
        <div>
            <h1>{{ $article->reference }} — {{ $article->name }}</h1>
            <p>{{ $article->category?->name ?? 'Sans catégorie' }} · Emplacement : {{ $article->location?->name ?? 'Non défini' }} · Enregistré le {{ $article->recorded_at?->format('d/m/Y') ?? $article->created_at->format('d/m/Y') }}</p>
        </div>
        <div class="row-actions">
            <a href="{{ route('stock.articles.index') }}" class="btn btn-secondary">← Retour</a>
            @if(auth()->user()->hasStockPermission('edit'))
                <a href="{{ route('stock.articles.edit', $article) }}" class="btn btn-primary">Modifier</a>
            @endif
        </div>
    </div>

    <div class="dashboard-panels" style="margin-bottom:18px;align-items:start">
        <div class="panel">
            <div class="panel-head"><div class="panel-title">Fiche détaillée</div><span class="badge {{ $article->status === 'actif' ? 'badge-green' : 'badge-gray' }}">{{ ucfirst($article->status) }}</span></div>
            <div class="panel-body" style="display:grid;gap:10px">
                @if($article->photo_path)
                    <img src="{{ route('stock.articles.photo', $article) }}" alt="{{ $article->name }}" style="max-width:180px;max-height:140px;border-radius:10px;border:1px solid #e2e8f0;object-fit:contain">
                @endif
                <div class="summary-row"><span>Référence</span><strong>{{ $article->reference }}</strong></div>
                <div class="summary-row"><span>Code-barres / QR</span><strong>{{ $article->barcode ?: '—' }}</strong></div>
                <div class="summary-row"><span>Marque / Conditionnement</span><strong>{{ collect([$article->brand, $article->packaging])->filter()->implode(' · ') ?: '—' }}</strong></div>
                <div class="summary-row"><span>Fournisseur</span><strong>{{ $article->supplier?->name ?? '—' }}</strong></div>
                <div class="summary-row"><span>Description</span><strong>{{ $article->description ?: '—' }}</strong></div>
                <div class="summary-row"><span>Observations</span><strong>{{ $article->notes ?: '—' }}</strong></div>
            </div>
        </div>
        <div class="panel">
            <div class="panel-head"><div class="panel-title">Quantités & Valorisation</div></div>
            <div class="panel-body">
                <div class="summary-row"><span>Stock initial</span><strong>{{ $article->initial_quantity }} {{ $article->unit }}</strong></div>
                <div class="summary-row"><span>Stock disponible</span><strong style="font-size:16px;color:#0A2A5E">{{ $article->available_quantity }} {{ $article->unit }}</strong></div>
                <div class="summary-row"><span>Quarantaine (défectueux)</span><strong style="color:#bb4b45">{{ $article->quarantine_quantity }} {{ $article->unit }}</strong></div>
                <div class="summary-row"><span>Seuil minimum</span><strong>{{ $article->min_threshold }} {{ $article->unit }}</strong></div>
                @if($canViewFinancials)
                    <div class="summary-row"><span>Prix d’achat unitaire</span><strong>{{ number_format((float) $article->purchase_price, 0, ',', ' ') }} FCFA</strong></div>
                    <div class="summary-row"><span>Coût moyen pondéré (CMP)</span><strong>{{ number_format((float) $article->average_cost, 0, ',', ' ') }} FCFA</strong></div>
                    <div class="summary-row"><span>Prix de vente unitaire</span><strong>{{ $article->sale_price !== null ? number_format((float) $article->sale_price, 0, ',', ' ').' FCFA' : '—' }}</strong></div>
                    <div class="summary-row" style="border-top:2px solid #0A2A5E;padding-top:12px"><span>Valeur totale en stock</span><strong style="color:#0A2A5E">{{ number_format($article->stockValue(), 0, ',', ' ') }} FCFA</strong></div>
                @endif
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head"><div class="panel-title">Historique des mouvements de cet article</div></div>
        <div class="table-wrap"><table class="data-table">
            <thead><tr><th>Date</th><th>Type</th><th>Document</th><th>Avant</th><th>Variation</th><th>Après</th><th>Motif</th><th>Par / Validé par</th></tr></thead>
            <tbody>
            @forelse($movements as $m)
                <tr>
                    <td>{{ $m->movement_date->format('d/m/Y H:i') }}</td>
                    <td><span class="badge {{ $m->quantity_change >= 0 ? 'badge-green' : 'badge-red' }}">{{ \App\Models\Stock\StockMovement::TYPE_LABELS[$m->type] ?? $m->type }}</span></td>
                    <td class="table-primary">{{ $m->document_number }}</td>
                    <td>{{ $m->quantity_before }}</td>
                    <td class="table-primary" style="color:{{ $m->quantity_change >= 0 ? '#278151' : '#bb4b45' }}">{{ $m->quantity_change >= 0 ? '+'.$m->quantity_change : $m->quantity_change }}</td>
                    <td class="table-primary">{{ $m->quantity_after }}</td>
                    <td>{{ $m->motif ?: '—' }}</td>
                    <td>{{ $m->performer?->name ?? '—' }} / {{ $m->validator?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty-state">Aucun mouvement enregistré pour cet article.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="pagination">{{ $movements->links() }}</div>
    </div>
@endsection
