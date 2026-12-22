@extends('layouts.app')
@section('title', 'Mouvements de stock')
@section('eyebrow', 'Gestion de stock')
@section('content')
    <div class="stock-header">
        <div>
            <h1>Mouvements de stock</h1>
            <p>Historique complet des entrées et sorties manuelles avec suivi du stock après chaque opération.</p>
        </div>
        <a href="{{ route('produits.index') }}" class="btn btn-primary">← Retour aux produits</a>
    </div>

    <form method="GET" action="{{ route('mouvements-stock.index') }}" class="panel" style="margin-bottom:18px">
        <div class="panel-body" style="display:flex;align-items:end;gap:12px;flex-wrap:wrap">
            <div class="field" style="flex:1 1 240px">
                <label for="produit_id">Produit</label>
                <select id="produit_id" name="produit_id" class="input">
                    <option value="">Tous les produits</option>
                    @foreach($produits as $produit)
                        <option value="{{ $produit->id }}" @selected((string) $selectedProduitId === (string) $produit->id)>{{ $produit->code }} — {{ $produit->description }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" style="min-width:170px">
                <label for="type">Type</label>
                <select id="type" name="type" class="input">
                    <option value="">Tous les types</option>
                    <option value="entree" @selected($selectedType === 'entree')>Entrée</option>
                    <option value="sortie" @selected($selectedType === 'sortie')>Sortie</option>
                </select>
            </div>
            <button class="btn btn-primary">Filtrer</button>
            @if($selectedProduitId || $selectedType)
                <a href="{{ route('mouvements-stock.index') }}" class="btn btn-secondary">Réinitialiser</a>
            @endif
        </div>
    </form>

    <div class="panel">
        <div class="panel-head" style="background:#0A2A5E;color:#fff;border-bottom:0">
            <div class="panel-title" style="color:#fff">Journal des mouvements</div>
            <span class="badge" style="background:#e3d908;color:#0A2A5E">{{ $mouvements->total() }} mouvement(s)</span>
        </div>
        <div class="table-wrap">
            <table class="data-table stock-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Produit</th>
                        <th style="text-align:center">Type</th>
                        <th style="text-align:center">Quantité</th>
                        <th style="text-align:center">Stock après</th>
                        <th>Motif</th>
                        <th>Par</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($mouvements as $mouvement)
                    <tr>
                        <td style="white-space:nowrap">{{ $mouvement->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td>
                            <span class="table-primary">{{ $mouvement->produit->code }}</span>
                            <div class="table-muted">{{ $mouvement->produit->description }}</div>
                        </td>
                        <td style="text-align:center">
                            @if($mouvement->type === 'entree')
                                <span class="badge badge-green">Entrée</span>
                            @else
                                <span class="badge badge-red">Sortie</span>
                            @endif
                        </td>
                        <td class="table-primary" style="text-align:center;color:{{ $mouvement->type === 'entree' ? '#278151' : '#bb4b45' }}">
                            {{ $mouvement->type === 'entree' ? '+' : '−' }}{{ $mouvement->quantite }} {{ $mouvement->produit->unite }}
                        </td>
                        <td class="table-primary" style="text-align:center">{{ $mouvement->stock_apres }} {{ $mouvement->produit->unite }}</td>
                        <td>{{ $mouvement->motif ?: '—' }}</td>
                        <td>{{ $mouvement->user?->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-state">Aucun mouvement de stock enregistré.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $mouvements->links() }}</div>
    </div>
@endsection
