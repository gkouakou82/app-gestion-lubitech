<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\Stock\StockCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockCategoryController extends Controller
{
    public function index(): View
    {
        $categories = StockCategory::with(['parent', 'children'])
            ->withCount(['articles', 'subcategoryArticles'])
            ->orderBy('parent_id')
            ->orderBy('name')
            ->get();

        return view('stock.categories.index', [
            'categories' => $categories,
            'parents' => StockCategory::whereNull('parent_id')->where('is_archived', false)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'exists:stock_categories,id'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        StockCategory::create($data);

        return redirect()->route('stock.categories.index')->with('success', 'Catégorie créée.');
    }

    public function update(Request $request, StockCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'exists:stock_categories,id'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        if ((int) ($data['parent_id'] ?? 0) === $category->id) {
            return back()->with('error', 'Une catégorie ne peut pas être son propre parent.');
        }

        $category->update($data);

        return redirect()->route('stock.categories.index')->with('success', 'Catégorie mise à jour.');
    }

    public function toggleArchive(StockCategory $category): RedirectResponse
    {
        if (! $category->is_archived && ($category->articles()->exists() || $category->subcategoryArticles()->exists())) {
            return back()->with('error', 'Seules les catégories inutilisées peuvent être archivées.');
        }

        $category->update(['is_archived' => ! $category->is_archived]);

        return redirect()->route('stock.categories.index')->with('success', $category->is_archived ? 'Catégorie archivée.' : 'Catégorie réactivée.');
    }
}
