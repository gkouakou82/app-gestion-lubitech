@extends('layouts.app')
@section('title', 'Stock — Produits')
@section('eyebrow', 'Gestion de stock')
@section('content')
    <div class="stock-header">
        <div>
            <h1>Gestion de stock — Produits</h1>
            <p>{{ $totalProduits }} produit(s) suivi(s) · {{ $alertCount }} en alerte de stock.</p>
        </div>
        <div class="row-actions">
            <a href="{{ route('mouvements-stock.index') }}" class="btn btn-secondary">Historique mouvements</a>
            <a href="{{ route('produits.create') }}" class="btn btn-primary">+ Nouveau Produit</a>
        </div>
    </div>

    <form method="GET" action="{{ route('produits.index') }}" class="panel" style="margin-bottom:18px">
        <div class="panel-body" style="display:flex;align-items:end;gap:12px;flex-wrap:wrap">
            <div class="field" style="flex:1 1 280px">
                <label for="q">Rechercher par code ou description</label>
                <input id="q" class="input" type="search" name="q" value="{{ $search }}" placeholder="Ex. LUB-001, huile moteur…">
            </div>
            <button class="btn btn-primary">Rechercher</button>
            @if($search !== '')
                <a href="{{ route('produits.index') }}" class="btn btn-secondary">Réinitialiser</a>
            @endif
        </div>
    </form>

    <div class="panel">
        <div class="panel-head" style="background:#0A2A5E;color:#fff;border-bottom:0">
            <div class="panel-title" style="color:#fff">Liste des produits en stock</div>
            <span class="badge" style="background:#e3d908;color:#0A2A5E">{{ $produits->total() }} produit(s)</span>
        </div>
        <div class="table-wrap">
            <table class="data-table stock-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Description</th>
                        <th>Unité</th>
                        <th style="text-align:right">P.U HT</th>
                        <th style="text-align:center">Stock actuel</th>
                        <th style="text-align:center">Stock min</th>
                        <th style="text-align:center">Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($produits as $produit)
                    @php($isAlert = $produit->isAlert())
                    <tr class="{{ $isAlert ? 'stock-row-alert' : '' }}">
                        <td class="table-primary" style="white-space:nowrap">{{ $produit->code }}</td>
                        <td>{{ $produit->description }}</td>
                        <td>{{ $produit->unite }}</td>
                        <td class="table-primary" style="text-align:right;white-space:nowrap">{{ number_format((float) $produit->prix_ht, 0, ',', ' ') }} FCFA</td>
                        <td class="table-primary" style="text-align:center;font-size:13px">{{ $produit->stock_actuel }}</td>
                        <td style="text-align:center">{{ $produit->stock_minimum }}</td>
                        <td style="text-align:center">
                            @if($isAlert)
                                <span class="badge badge-red">ALERTE</span>
                            @else
                                <span class="badge badge-green">OK</span>
                            @endif
                        </td>
                        <td>
                            <div class="row-actions">
                                <a class="btn btn-secondary btn-small" href="{{ route('produits.edit', $produit) }}">Modifier</a>
                                <button
                                    type="button"
                                    class="btn btn-primary btn-small open-movement-modal"
                                    data-type="entree"
                                    data-produit-id="{{ $produit->id }}"
                                    data-produit-label="{{ $produit->code }} — {{ $produit->description }} (Stock : {{ $produit->stock_actuel }} {{ $produit->unite }})"
                                >Entrée</button>
                                <button
                                    type="button"
                                    class="btn btn-danger btn-small open-movement-modal"
                                    data-type="sortie"
                                    data-produit-id="{{ $produit->id }}"
                                    data-produit-label="{{ $produit->code }} — {{ $produit->description }} (Stock : {{ $produit->stock_actuel }} {{ $produit->unite }})"
                                >Sortie</button>
                                <a class="btn btn-secondary btn-small" href="{{ route('mouvements-stock.index', ['produit_id' => $produit->id]) }}">Voir mouvements</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty-state">Aucun produit en stock. Cliquez sur « + Nouveau Produit » pour commencer.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $produits->links() }}</div>
    </div>

    <div id="stock-movement-modal" class="stock-modal-backdrop" hidden role="dialog" aria-modal="true" aria-labelledby="stock-modal-title">
        <form method="POST" action="{{ route('mouvements-stock.store') }}" class="stock-modal-card">
            @csrf
            <input type="hidden" name="produit_id" id="modal-produit-id">
            <input type="hidden" name="type" id="modal-type">
            <div class="stock-modal-head">
                <div id="stock-modal-title" style="font-size:15px;font-weight:800;color:#fff">Mouvement de stock</div>
                <button type="button" id="close-movement-modal" class="btn btn-secondary btn-small" aria-label="Fermer">×</button>
            </div>
            <div class="panel-body" style="display:grid;gap:14px">
                <div class="field">
                    <label for="modal-produit-label">Produit</label>
                    <input id="modal-produit-label" class="input" type="text" readonly style="background:#f8fafc;font-weight:700">
                </div>
                <div class="field">
                    <label for="modal-quantite">Quantité *</label>
                    <input id="modal-quantite" class="input" type="number" name="quantite" min="1" step="1" required>
                </div>
                <div class="field">
                    <label for="modal-motif">Motif</label>
                    <input id="modal-motif" class="input" type="text" name="motif" maxlength="255" placeholder="Ex. Achat fournisseur / Inventaire">
                </div>
            </div>
            <div class="panel-head" style="justify-content:flex-end;gap:10px">
                <button type="button" id="cancel-movement-modal" class="btn btn-secondary">Annuler</button>
                <button type="submit" class="btn btn-primary" id="modal-submit-btn">Valider</button>
            </div>
        </form>
    </div>

    <script>
        (() => {
            const modal = document.getElementById('stock-movement-modal');
            const title = document.getElementById('stock-modal-title');
            const produitIdInput = document.getElementById('modal-produit-id');
            const typeInput = document.getElementById('modal-type');
            const produitLabelInput = document.getElementById('modal-produit-label');
            const quantiteInput = document.getElementById('modal-quantite');
            const motifInput = document.getElementById('modal-motif');

            const closeModal = () => {
                modal.hidden = true;
            };

            document.querySelectorAll('.open-movement-modal').forEach(btn => {
                btn.addEventListener('click', () => {
                    const isEntry = btn.dataset.type === 'entree';
                    title.textContent = isEntry ? 'Entrée de stock' : 'Sortie de stock';
                    produitIdInput.value = btn.dataset.produitId;
                    typeInput.value = btn.dataset.type;
                    produitLabelInput.value = btn.dataset.produitLabel;
                    quantiteInput.value = '1';
                    motifInput.value = '';
                    modal.hidden = false;
                    quantiteInput.focus();
                    quantiteInput.select();
                });
            });

            document.getElementById('close-movement-modal').addEventListener('click', closeModal);
            document.getElementById('cancel-movement-modal').addEventListener('click', closeModal);
            modal.addEventListener('click', event => {
                if (event.target === modal) closeModal();
            });
            document.addEventListener('keydown', event => {
                if (event.key === 'Escape' && !modal.hidden) closeModal();
            });
        })();
    </script>
@endsection
