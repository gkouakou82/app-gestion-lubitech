<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\Stock\StockArticle;
use App\Models\Stock\StockInventory;
use App\Models\Stock\StockLocation;
use App\Models\Stock\StockSetting;
use App\Services\Stock\StockService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockInventoryController extends Controller
{
    public function __construct(private readonly StockService $stockService) {}

    public function index(): View
    {
        return view('stock.inventories.index', [
            'inventories' => StockInventory::with(['location', 'createdBy', 'validatedBy'])
                ->withCount('items')
                ->latest('inventory_date')
                ->latest('id')
                ->paginate(15),
            'canViewFinancials' => auth()->user()->hasStockPermission('view_financials'),
        ]);
    }

    public function create(Request $request): View
    {
        $locationId = $request->query('location_id');
        $articles = StockArticle::where('status', 'actif')
            ->when($locationId, fn ($q) => $q->where('location_id', $locationId))
            ->orderBy('reference')
            ->get();

        return view('stock.inventories.create', [
            'articles' => $articles,
            'locations' => StockLocation::where('is_active', true)->orderBy('name')->get(),
            'selectedLocationId' => $locationId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'inventory_date' => ['required', 'date'],
            'responsible_name' => ['required', 'string', 'max:120'],
            'location_id' => ['nullable', 'exists:stock_locations,id'],
            'scope' => ['required', Rule::in(['complet', 'partiel'])],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.article_id' => ['required', Rule::exists('stock_articles', 'id')->where('status', 'actif')],
            'items.*.physical_quantity' => ['required', 'integer', 'min:0', 'max:100000000'],
            'items.*.reason' => ['nullable', 'string', 'max:255'],
        ]);

        $settings = StockSetting::current();

        $inventory = DB::transaction(function () use ($data, $settings): StockInventory {
            $articleIds = collect($data['items'])->pluck('article_id')->unique();
            $articles = StockArticle::whereIn('id', $articleIds)->get()->keyBy('id');

            $items = collect($data['items'])->map(function (array $row) use ($articles): array {
                $article = $articles->get((int) $row['article_id']);
                $theoretical = $article?->available_quantity ?? 0;
                $physical = (int) $row['physical_quantity'];
                $variance = $physical - $theoretical;
                $unitCost = (float) ($article?->average_cost ?? 0);

                return [
                    'article_id' => (int) $row['article_id'],
                    'theoretical_quantity' => $theoretical,
                    'physical_quantity' => $physical,
                    'variance' => $variance,
                    'unit_cost' => $unitCost,
                    'variance_value' => round($variance * $unitCost, 2),
                    'reason' => $row['reason'] ?? null,
                ];
            });

            $inventory = StockInventory::create([
                'number' => $this->stockService->nextDocumentNumber('stock_inventories', $settings->prefix_inventaire ?: 'INV', $data['inventory_date']),
                'inventory_date' => $data['inventory_date'],
                'responsible_name' => $data['responsible_name'],
                'location_id' => $data['location_id'] ?? null,
                'scope' => $data['scope'],
                'notes' => $data['notes'] ?? null,
                'status' => 'en_attente',
                'total_variance_value' => round($items->sum('variance_value'), 2),
                'created_by' => auth()->id(),
            ]);

            $inventory->items()->createMany($items->all());

            return $inventory;
        });

        return redirect()->route('stock.inventories.show', $inventory)
            ->with('success', 'Inventaire '.$inventory->number.' enregistré. Validez-le pour appliquer les régularisations de stock.');
    }

    public function show(StockInventory $inventory): View
    {
        $inventory->load(['items.article', 'location', 'createdBy', 'validatedBy']);

        return view('stock.inventories.show', [
            'inventory' => $inventory,
            'canViewFinancials' => auth()->user()->hasStockPermission('view_financials'),
        ]);
    }

    public function validateInventory(StockInventory $inventory): RedirectResponse
    {
        $this->stockService->validateInventory($inventory, auth()->user());

        return redirect()->route('stock.inventories.show', $inventory)
            ->with('success', 'Inventaire validé et écarts régularisés dans le stock.');
    }

    public function exportExcel(StockInventory $inventory): StreamedResponse
    {
        $inventory->load('items.article');
        $headers = ['Référence', 'Désignation', 'Stock théorique', 'Stock physique', 'Écart', 'Valeur écart (FCFA)', 'Motif'];
        $rows = $inventory->items->map(fn ($i) => [
            $i->article?->reference ?? '—',
            $i->article?->name ?? '—',
            $i->theoretical_quantity,
            $i->physical_quantity,
            $i->variance,
            number_format((float) $i->variance_value, 2, '.', ''),
            $i->reason ?? '',
        ]);

        return $this->stockService->exportCsv($inventory->number.'.csv', $headers, $rows);
    }

    public function exportPdf(StockInventory $inventory)
    {
        $inventory->load(['items.article', 'location', 'createdBy', 'validatedBy']);

        return Pdf::loadView('stock.pdf.inventory', [
            'inventory' => $inventory,
            'canViewFinancials' => auth()->user()->hasStockPermission('view_financials'),
        ])->setPaper('a4', 'landscape')->download($inventory->number.'.pdf');
    }
}
