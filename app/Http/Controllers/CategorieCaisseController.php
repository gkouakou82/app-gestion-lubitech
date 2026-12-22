<?php

namespace App\Http\Controllers;

use App\Models\CategorieCaisse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategorieCaisseController extends Controller
{
    public function index(): View
    {
        return view('categories-caisse.index', [
            'categories' => CategorieCaisse::withCount('transactions')
                ->orderBy('type')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        CategorieCaisse::create($this->validated($request));

        return redirect()->route('categories-caisse.index')->with('success', 'Catégorie créée.');
    }

    public function update(Request $request, CategorieCaisse $categorieCaisse): RedirectResponse
    {
        $data = $this->validated($request, $categorieCaisse);

        if ($categorieCaisse->transactions()->exists() && $data['type'] !== $categorieCaisse->type) {
            return back()->with('error', 'Le type d’une catégorie déjà utilisée ne peut pas être modifié.');
        }

        $categorieCaisse->update($data);

        return redirect()->route('categories-caisse.index')->with('success', 'Catégorie mise à jour.');
    }

    public function destroy(CategorieCaisse $categorieCaisse): RedirectResponse
    {
        if ($categorieCaisse->transactions()->exists()) {
            return back()->with('error', 'Cette catégorie est utilisée dans l’historique et ne peut pas être supprimée.');
        }

        $categorieCaisse->delete();

        return redirect()->route('categories-caisse.index')->with('success', 'Catégorie supprimée.');
    }

    private function validated(Request $request, ?CategorieCaisse $categorieCaisse = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('categories_caisse', 'name')
                    ->where('type', $request->input('type'))
                    ->ignore($categorieCaisse?->id),
            ],
            'type' => ['required', Rule::in(['entree', 'sortie'])],
        ]);
    }
}
