<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Stock\StockArticle;
use App\Models\Stock\StockExit;
use App\Models\Stock\StockLocation;
use App\Models\Stock\StockSetting;
use App\Services\Stock\StockService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockExitController extends Controller
{
    public function __construct(private readonly StockService $stockService) {}

    public function index(Request $request): View
    {
        $status = $request->query('status');
        $exits = StockExit::with(['client', 'location', 'createdBy', 'validatedBy'])
            ->withCount('items')
            ->when(in_array($status, array_keys(StockExit::STATUS_LABELS), true), fn ($q) => $q->where('status', $status))
            ->when(! auth()->user()->hasStockPermission('create') && ! auth()->user()->hasStockPermission('validate'), fn ($q) => $q->where('created_by', auth()->id()))
            ->latest('exit_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('stock.exits.index', [
            'exits' => $exits,
            'status' => $status,
            'canViewFinancials' => auth()->user()->hasStockPermission('view_financials'),
        ]);
    }

    public function create(): View
    {
        $settings = StockSetting::current();

        return view('stock.exits.form', [
            'articles' => StockArticle::where('status', 'actif')->orderBy('reference')->get(),
            'clients' => Client::orderBy('name')->get(),
            'locations' => StockLocation::where('is_active', true)->orderBy('name')->get(),
            'motifs' => $settings->exitMotifs(),
            'settings' => $settings,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'exit_date' => ['required', 'date'],
            'client_id' => ['nullable', 'exists:clients,id'],
            'beneficiary' => ['nullable', 'string', 'max:160'],
            'project_name' => ['nullable', 'string', 'max:160'],
            'po_reference' => ['nullable', 'string', 'max:120'],
            'location_id' => ['nullable', 'exists:stock_locations,id'],
            'motif' => ['required', 'string', 'max:80'],
            'requested_by' => ['nullable', 'string', 'max:120'],
            'authorized_by' => ['nullable', 'string', 'max:120'],
            'received_by' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'action' => ['nullable', Rule::in(['brouillon', 'en_attente', 'valide'])],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.article_id' => ['required', Rule::exists('stock_articles', 'id')->where('status', 'actif')],
            'items.*.quantity_requested' => ['required', 'integer', 'min:1', 'max:100000000'],
            'items.*.quantity_issued' => ['nullable', 'integer', 'min:1', 'max:100000000'],
        ]);

        $settings = StockSetting::current();
        $requestedStatus = $data['action'] ?? ($settings->require_validation_sortie ? 'en_attente' : 'valide');
        if ($requestedStatus === 'valide' && ! auth()->user()->hasStockPermission('validate')) {
            $requestedStatus = 'en_attente';
        }

        $exit = DB::transaction(function () use ($data, $settings, $requestedStatus): StockExit {
            $articleIds = collect($data['items'])->pluck('article_id')->unique();
            $articles = StockArticle::whereIn('id', $articleIds)->get()->keyBy('id');

            $items = collect($data['items'])->map(function (array $row) use ($articles): array {
                $article = $articles->get((int) $row['article_id']);
                $requested = (int) $row['quantity_requested'];
                $issued = (int) ($row['quantity_issued'] ?? $requested);

                if (! $article || $issued > $article->available_quantity) {
                    throw ValidationException::withMessages([
                        'items' => 'Stock insuffisant pour '.($article?->name ?? 'cet article').' (disponible : '.($article?->available_quantity ?? 0).').',
                    ]);
                }

                $unitCost = (float) $article->average_cost;

                return [
                    'article_id' => $article->id,
                    'available_before' => $article->available_quantity,
                    'quantity_requested' => $requested,
                    'quantity_issued' => $issued,
                    'available_after' => max(0, $article->available_quantity - $issued),
                    'unit_cost' => $unitCost,
                    'line_total' => round($issued * $unitCost, 2),
                ];
            });

            $exit = StockExit::create([
                'number' => $this->stockService->nextDocumentNumber('stock_exits', $settings->prefix_sortie ?: 'BS', $data['exit_date']),
                'exit_date' => $data['exit_date'],
                'client_id' => $data['client_id'] ?? null,
                'beneficiary' => $data['beneficiary'] ?? null,
                'project_name' => $data['project_name'] ?? null,
                'po_reference' => $data['po_reference'] ?? null,
                'location_id' => $data['location_id'] ?? null,
                'motif' => $data['motif'],
                'requested_by' => $data['requested_by'] ?? auth()->user()->name,
                'authorized_by' => auth()->user()->hasStockPermission('validate') ? ($data['authorized_by'] ?? null) : null,
                'received_by' => $data['received_by'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => $requestedStatus === 'brouillon' ? 'brouillon' : 'en_attente',
                'total_amount' => round($items->sum('line_total'), 2),
                'created_by' => auth()->id(),
            ]);

            $exit->items()->createMany($items->all());

            return $exit;
        });

        if ($requestedStatus === 'valide') {
            $this->stockService->validateExit($exit, auth()->user());

            return redirect()->route('stock.exits.show', $exit)->with('success', 'Bon de sortie '.$exit->number.' validé et déduit du stock.');
        }

        return redirect()->route('stock.exits.show', $exit)->with('success', 'Bon de sortie '.$exit->number.' enregistré.');
    }

    public function show(StockExit $exit): View
    {
        $this->authorizeExitView($exit);
        $exit->load(['items.article', 'client', 'location', 'createdBy', 'validatedBy']);

        return view('stock.exits.show', [
            'exit' => $exit,
            'canViewFinancials' => auth()->user()->hasStockPermission('view_financials'),
        ]);
    }

    public function validateExit(StockExit $exit): RedirectResponse
    {
        $this->stockService->validateExit($exit, auth()->user());

        return redirect()->route('stock.exits.show', $exit)->with('success', 'Bon de sortie validé et quantités déduites du stock.');
    }

    public function refuse(StockExit $exit): RedirectResponse
    {
        if ($exit->status === 'valide') {
            return back()->with('error', 'Un bon de sortie déjà validé doit être annulé par mouvement inverse.');
        }
        $exit->update(['status' => 'refuse']);

        return redirect()->route('stock.exits.show', $exit)->with('success', 'Demande de sortie refusée.');
    }

    public function cancel(StockExit $exit): RedirectResponse
    {
        $this->stockService->cancelExit($exit, auth()->user());

        return redirect()->route('stock.exits.show', $exit)->with('success', 'Bon de sortie annulé (mouvement inverse enregistré si nécessaire).');
    }

    public function pdf(StockExit $exit)
    {
        $this->authorizeExitView($exit);
        $exit->load(['items.article', 'client', 'location', 'createdBy', 'validatedBy']);

        return Pdf::loadView('stock.pdf.exit', [
            'exit' => $exit,
            'canViewFinancials' => auth()->user()->hasStockPermission('view_financials'),
        ])->setPaper('a4')->download($exit->number.'.pdf');
    }

    private function authorizeExitView(StockExit $exit): void
    {
        $user = auth()->user();

        abort_unless(
            $user->hasStockPermission('create')
            || $user->hasStockPermission('validate')
            || $exit->created_by === $user->id,
            403,
        );
    }
}
