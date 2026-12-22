<?php

namespace App\Http\Controllers;

use App\Models\MouvementStock;
use App\Models\Produit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProduitController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $produits = Produit::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('code', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();

        return view('produits.index', [
            'produits' => $produits,
            'search' => $search,
            'totalProduits' => Produit::count(),
            'alertCount' => Produit::whereColumn('stock_actuel', '<=', 'stock_minimum')->count(),
        ]);
    }

    public function create(): View
    {
        return view('produits.form', [
            'produit' => new Produit([
                'unite' => 'Pcs',
                'stock_actuel' => 0,
                'stock_minimum' => 5,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:60', 'unique:produits,code'],
            'description' => ['required', 'string', 'max:255'],
            'unite' => ['required', Rule::in(Produit::UNITES)],
            'prix_ht' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'stock_actuel' => ['required', 'integer', 'min:0', 'max:100000000'],
            'stock_minimum' => ['required', 'integer', 'min:0', 'max:100000000'],
        ]);

        DB::transaction(function () use ($data): void {
            $initialStock = (int) $data['stock_actuel'];

            $produit = Produit::create([
                'code' => strtoupper(trim($data['code'])),
                'description' => trim($data['description']),
                'unite' => $data['unite'],
                'prix_ht' => $data['prix_ht'],
                'stock_actuel' => 0,
                'stock_minimum' => (int) $data['stock_minimum'],
            ]);

            if ($initialStock > 0) {
                MouvementStock::record(
                    $produit,
                    'entree',
                    $initialStock,
                    'Stock initial',
                    auth()->id(),
                );
            }
        });

        return redirect()->route('produits.index')->with('success', 'Produit ajouté au stock.');
    }

    public function edit(Produit $produit): View
    {
        return view('produits.form', [
            'produit' => $produit,
        ]);
    }

    public function update(Request $request, Produit $produit): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:60', Rule::unique('produits', 'code')->ignore($produit->id)],
            'description' => ['required', 'string', 'max:255'],
            'unite' => ['required', Rule::in(Produit::UNITES)],
            'prix_ht' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'stock_minimum' => ['required', 'integer', 'min:0', 'max:100000000'],
        ]);

        $produit->update([
            'code' => strtoupper(trim($data['code'])),
            'description' => trim($data['description']),
            'unite' => $data['unite'],
            'prix_ht' => $data['prix_ht'],
            'stock_minimum' => (int) $data['stock_minimum'],
        ]);

        return redirect()->route('produits.index')->with('success', 'Produit mis à jour.');
    }
}
