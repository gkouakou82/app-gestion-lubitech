<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\Stock\StockArticle;
use App\Models\Stock\StockMovement;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockHistoryController extends Controller
{
    public function __invoke(Request $request): View
    {
        $articleId = $request->query('article_id');
        $type = $request->query('type');
        $from = $request->query('from');
        $to = $request->query('to');

        $movements = StockMovement::with(['article', 'location', 'performer', 'validator'])
            ->when($articleId, fn ($q) => $q->where('article_id', $articleId))
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($from, fn ($q) => $q->whereDate('movement_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('movement_date', '<=', $to))
            ->latest('movement_date')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('stock.history.index', [
            'movements' => $movements,
            'articles' => StockArticle::orderBy('reference')->get(),
            'filters' => compact('articleId', 'type', 'from', 'to'),
        ]);
    }
}
