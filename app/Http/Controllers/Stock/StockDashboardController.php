<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\Stock\StockArticle;
use App\Models\Stock\StockCategory;
use App\Models\Stock\StockEntry;
use App\Models\Stock\StockExit;
use App\Models\Stock\StockInventory;
use App\Models\Stock\StockMovement;
use App\Models\Stock\StockReturn;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StockDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $period = $request->query('period', 'mois');
        [$from, $to] = $this->resolvePeriod($period, $request->query('from'), $request->query('to'));

        $activeArticles = StockArticle::where('status', 'actif')->get();

        $totalArticles = StockArticle::count();
        $availableArticles = $activeArticles->where('available_quantity', '>', 0)->count();
        $totalStockValue = $activeArticles->sum(fn (StockArticle $a) => $a->stockValue());
        $lowStockCount = $activeArticles->filter(fn (StockArticle $a) => $a->available_quantity > 0 && $a->available_quantity <= $a->min_threshold)->count();
        $outOfStockCount = $activeArticles->where('available_quantity', '<=', 0)->count();

        $periodEntriesCount = StockEntry::whereBetween('entry_date', [$from, $to])->where('status', 'valide')->count();
        $periodExitsCount = StockExit::whereBetween('exit_date', [$from, $to])->where('status', 'valide')->count();

        $pendingCount = StockEntry::where('status', 'en_attente')->count()
            + StockExit::where('status', 'en_attente')->count()
            + StockReturn::where('status', 'en_attente')->count()
            + StockInventory::where('status', 'en_attente')->count();

        // Monthly evolution (last 6 months up to $to)
        $evolution = collect(range(5, 0))->map(function (int $offset) use ($to): array {
            $month = Carbon::parse($to)->startOfMonth()->subMonths($offset);
            $start = $month->copy()->startOfMonth()->toDateString();
            $end = $month->copy()->endOfMonth()->toDateString();

            return [
                'label' => $month->locale('fr')->translatedFormat('M y'),
                'entries' => (int) StockMovement::where('type', 'entree')
                    ->whereBetween('movement_date', [$start.' 00:00:00', $end.' 23:59:59'])
                    ->sum('quantity_change'),
                'exits' => (int) abs((int) StockMovement::where('type', 'sortie')
                    ->whereBetween('movement_date', [$start.' 00:00:00', $end.' 23:59:59'])
                    ->sum('quantity_change')),
            ];
        });

        // Stock distribution by category
        $byCategory = StockCategory::whereNull('parent_id')
            ->where('is_archived', false)
            ->with(['articles' => fn ($q) => $q->where('status', 'actif')])
            ->get()
            ->map(function (StockCategory $cat): array {
                return [
                    'name' => $cat->name,
                    'quantity' => (int) $cat->articles->sum('available_quantity'),
                    'value' => round($cat->articles->sum(fn (StockArticle $a) => $a->stockValue()), 2),
                ];
            })
            ->filter(fn (array $row) => $row['quantity'] > 0 || $row['value'] > 0)
            ->values();

        $latestMovements = StockMovement::with(['article', 'performer', 'validator'])
            ->whereBetween('movement_date', [$from.' 00:00:00', $to.' 23:59:59'])
            ->latest('movement_date')
            ->latest('id')
            ->take(8)
            ->get();

        $mostUsed = StockMovement::query()
            ->select('article_id', DB::raw('SUM(ABS(quantity_change)) as total_qty'), DB::raw('COUNT(*) as ops_count'))
            ->where('type', 'sortie')
            ->whereBetween('movement_date', [$from.' 00:00:00', $to.' 23:59:59'])
            ->groupBy('article_id')
            ->orderByDesc('total_qty')
            ->take(6)
            ->with('article')
            ->get();

        $restockNeeded = StockArticle::with(['category', 'supplier'])
            ->where('status', 'actif')
            ->whereColumn('available_quantity', '<=', 'min_threshold')
            ->orderBy('available_quantity')
            ->take(8)
            ->get();

        return view('stock.dashboard', [
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'totalArticles' => $totalArticles,
            'availableArticles' => $availableArticles,
            'totalStockValue' => $totalStockValue,
            'periodEntriesCount' => $periodEntriesCount,
            'periodExitsCount' => $periodExitsCount,
            'lowStockCount' => $lowStockCount,
            'outOfStockCount' => $outOfStockCount,
            'pendingCount' => $pendingCount,
            'evolution' => $evolution,
            'byCategory' => $byCategory,
            'latestMovements' => $latestMovements,
            'mostUsed' => $mostUsed,
            'restockNeeded' => $restockNeeded,
            'canViewFinancials' => auth()->user()->hasStockPermission('view_financials'),
        ]);
    }

    private function resolvePeriod(string $period, ?string $customFrom, ?string $customTo): array
    {
        return match ($period) {
            'jour' => [now()->toDateString(), now()->toDateString()],
            'semaine' => [now()->startOfWeek()->toDateString(), now()->toDateString()],
            'annee' => [now()->startOfYear()->toDateString(), now()->toDateString()],
            'personnalise' => [
                $customFrom ?: now()->startOfMonth()->toDateString(),
                $customTo ?: now()->toDateString(),
            ],
            default => [now()->startOfMonth()->toDateString(), now()->toDateString()],
        };
    }
}
