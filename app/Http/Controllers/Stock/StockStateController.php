<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\Stock\StockArticle;
use App\Models\Stock\StockCategory;
use App\Models\Stock\StockLocation;
use App\Services\Stock\StockService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockStateController extends Controller
{
    public function __construct(private readonly StockService $stockService) {}

    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $articles = $this->query($filters)->paginate(15)->withQueryString();

        return view('stock.state.index', [
            'articles' => $articles,
            'categories' => StockCategory::where('is_archived', false)->orderBy('name')->get(),
            'locations' => StockLocation::where('is_active', true)->orderBy('name')->get(),
            'filters' => $filters,
            'canViewFinancials' => auth()->user()->hasStockPermission('view_financials'),
        ]);
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $articles = $this->query($filters)->get();
        $canViewFinancials = auth()->user()->hasStockPermission('view_financials');

        $headers = [
            'Référence', 'Désignation', 'Catégorie', 'Unité', 'Stock initial',
            'Total entrées', 'Total sorties', 'Ajustements inventaire', 'Stock disponible', 'Stock minimum',
            ...($canViewFinancials ? ['Coût moyen (FCFA)', 'Valeur totale (FCFA)'] : []),
            'Emplacement', 'État',
        ];

        $rows = $articles->map(function (StockArticle $a) use ($canViewFinancials): array {
            $state = match ($a->stockState()) {
                'archive' => 'Archivé',
                'rupture' => 'Rupture',
                'faible' => 'Stock faible',
                default => 'Normal',
            };

            return [
                $a->reference,
                $a->name,
                $a->category?->name ?? '—',
                $a->unit,
                $a->initial_quantity,
                (int) ($a->total_entries ?? 0),
                (int) abs((int) ($a->total_exits ?? 0)),
                (int) ($a->total_adjustments ?? 0),
                $a->available_quantity,
                $a->min_threshold,
                ...($canViewFinancials ? [number_format((float) $a->average_cost, 2, '.', ''), number_format($a->stockValue(), 2, '.', '')] : []),
                $a->location?->name ?? '—',
                $state,
            ];
        });

        return $this->stockService->exportCsv('etat-du-stock-'.now()->format('Ymd').'.csv', $headers, $rows);
    }

    public function exportPdf(Request $request)
    {
        $filters = $this->filters($request);
        $articles = $this->query($filters)->get();
        $canViewFinancials = auth()->user()->hasStockPermission('view_financials');

        return Pdf::loadView('stock.pdf.state', [
            'articles' => $articles,
            'canViewFinancials' => $canViewFinancials,
            'totalValue' => $articles->sum(fn (StockArticle $a) => $a->stockValue()),
        ])->setPaper('a4', 'landscape')->download('etat-du-stock-'.now()->format('Ymd').'.pdf');
    }

    private function filters(Request $request): array
    {
        return [
            'q' => trim((string) $request->query('q', '')),
            'category_id' => $request->query('category_id'),
            'location_id' => $request->query('location_id'),
            'state' => $request->query('state'),
            'sort' => $request->query('sort', 'reference'),
            'dir' => $request->query('dir', 'asc') === 'desc' ? 'desc' : 'asc',
        ];
    }

    private function query(array $filters)
    {
        $allowedSorts = ['reference', 'name', 'available_quantity', 'min_threshold', 'average_cost'];
        $sort = in_array($filters['sort'], $allowedSorts, true) ? $filters['sort'] : 'reference';

        return StockArticle::with(['category', 'location'])
            ->withSum(['movements as total_entries' => fn ($q) => $q->whereIn('type', ['entree', 'retour_client', 'retour_materiel'])], 'quantity_change')
            ->withSum(['movements as total_exits' => fn ($q) => $q->whereIn('type', ['sortie', 'retour_fournisseur'])], 'quantity_change')
            ->withSum(['movements as total_adjustments' => fn ($q) => $q->whereIn('type', ['inventaire', 'annulation'])], 'quantity_change')
            ->when($filters['q'] !== '', function ($q) use ($filters): void {
                $q->where(fn ($s) => $s->where('reference', 'like', '%'.$filters['q'].'%')->orWhere('name', 'like', '%'.$filters['q'].'%'));
            })
            ->when($filters['category_id'], fn ($q) => $q->where('category_id', $filters['category_id']))
            ->when($filters['location_id'], fn ($q) => $q->where('location_id', $filters['location_id']))
            ->when($filters['state'], function ($q) use ($filters): void {
                match ($filters['state']) {
                    'archive' => $q->where('status', 'archive'),
                    'rupture' => $q->where('status', 'actif')->where('available_quantity', '<=', 0),
                    'faible' => $q->where('status', 'actif')->where('available_quantity', '>', 0)->whereColumn('available_quantity', '<=', 'min_threshold'),
                    'normal' => $q->where('status', 'actif')->whereColumn('available_quantity', '>', 'min_threshold'),
                    default => null,
                };
            })
            ->orderBy($sort, $filters['dir']);
    }
}
