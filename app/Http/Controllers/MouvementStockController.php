<?php

namespace App\Http\Controllers;

use App\Models\MouvementStock;
use App\Models\Produit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MouvementStockController extends Controller
{
    public function index(Request $request): View
    {
        $produitId = $request->query('produit_id');
        $type = $request->query('type');

        $mouvements = MouvementStock::with(['produit', 'user'])
            ->when($produitId, fn ($q) => $q->where('produit_id', $produitId))
            ->when(in_array($type, ['entree', 'sortie'], true), fn ($q) => $q->where('type', $type))
            ->latest('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('mouvements-stock.index', [
            'mouvements' => $mouvements,
            'produits' => Produit::orderBy('code')->get(),
            'selectedProduitId' => $produitId,
            'selectedType' => $type,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'produit_id' => ['required', 'exists:produits,id'],
            'type' => ['required', Rule::in(['entree', 'sortie'])],
            'quantite' => ['required', 'integer', 'min:1', 'max:100000000'],
            'motif' => ['nullable', 'string', 'max:255'],
        ]);

        $produit = Produit::findOrFail($data['produit_id']);

        MouvementStock::record(
            $produit,
            $data['type'],
            (int) $data['quantite'],
            $data['motif'] ?? null,
            auth()->id(),
        );

        return back()->with(
            'success',
            $data['type'] === 'entree'
                ? 'Entrée de stock enregistrée.'
                : 'Sortie de stock enregistrée.',
        );
    }
}
