<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\Stock\StockArticle;
use App\Models\Stock\StockEntry;
use App\Models\Stock\StockExit;
use App\Models\Stock\StockInventoryItem;
use App\Models\Stock\StockReturn;
use Illuminate\View\View;

class StockAlertController extends Controller
{
    public function __invoke(): View
    {
        $outOfStock = StockArticle::with(['category', 'supplier'])
            ->where('status', 'actif')
            ->where('available_quantity', '<=', 0)
            ->orderBy('reference')
            ->get();

        $lowStock = StockArticle::with(['category', 'supplier'])
            ->where('status', 'actif')
            ->where('available_quantity', '>', 0)
            ->whereColumn('available_quantity', '<=', 'min_threshold')
            ->orderBy('available_quantity')
            ->get();

        $damagedArticles = StockArticle::where('quarantine_quantity', '>', 0)
            ->orderByDesc('quarantine_quantity')
            ->get();

        $pendingEntries = StockEntry::with('supplier')->where('status', 'en_attente')->latest()->get();
        $pendingExits = StockExit::with('client')->where('status', 'en_attente')->latest()->get();
        $pendingReturns = StockReturn::with('article')->where('status', 'en_attente')->latest()->get();

        $inventoryVariances = StockInventoryItem::with(['inventory', 'article'])
            ->where('variance', '!=', 0)
            ->latest()
            ->take(20)
            ->get();

        return view('stock.alerts.index', [
            'outOfStock' => $outOfStock,
            'lowStock' => $lowStock,
            'damagedArticles' => $damagedArticles,
            'pendingEntries' => $pendingEntries,
            'pendingExits' => $pendingExits,
            'pendingReturns' => $pendingReturns,
            'inventoryVariances' => $inventoryVariances,
        ]);
    }
}
