<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\Stock\StockArticle;
use App\Models\Stock\StockEntry;
use App\Models\Stock\StockLocation;
use App\Models\Stock\StockSetting;
use App\Models\Stock\StockSupplier;
use App\Services\Stock\StockService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockEntryController extends Controller
{
    public function __construct(private readonly StockService $stockService) {}

    public function index(Request $request): View
    {
        $status = $request->query('status');
        $entries = StockEntry::with(['supplier', 'location', 'createdBy', 'validatedBy'])
            ->withCount('items')
            ->when(in_array($status, array_keys(StockEntry::STATUS_LABELS), true), fn ($q) => $q->where('status', $status))
            ->latest('entry_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('stock.entries.index', [
            'entries' => $entries,
            'status' => $status,
            'canViewFinancials' => auth()->user()->hasStockPermission('view_financials'),
        ]);
    }

    public function create(): View
    {
        $settings = StockSetting::current();

        return view('stock.entries.form', [
            'articles' => StockArticle::where('status', 'actif')->orderBy('reference')->get(),
            'suppliers' => StockSupplier::where('is_active', true)->orderBy('name')->get(),
            'locations' => StockLocation::where('is_active', true)->orderBy('name')->get(),
            'motifs' => $settings->entryMotifs(),
            'settings' => $settings,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'entry_date' => ['required', 'date'],
            'supplier_id' => ['nullable', 'exists:stock_suppliers,id'],
            'location_id' => ['nullable', 'exists:stock_locations,id'],
            'po_reference' => ['nullable', 'string', 'max:120'],
            'invoice_reference' => ['nullable', 'string', 'max:120'],
            'delivery_note_reference' => ['nullable', 'string', 'max:120'],
            'motif' => ['required', 'string', 'max:80'],
            'received_by' => ['nullable', 'string', 'max:120'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg,webp', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'action' => ['nullable', Rule::in(['brouillon', 'en_attente', 'valide'])],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.article_id' => ['required', Rule::exists('stock_articles', 'id')->where('status', 'actif')],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000000'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
        ]);

        $settings = StockSetting::current();
        $requestedStatus = $data['action'] ?? ($settings->require_validation_entree ? 'en_attente' : 'valide');
        if ($requestedStatus === 'valide' && ! auth()->user()->hasStockPermission('validate')) {
            $requestedStatus = 'en_attente';
        }

        $entry = DB::transaction(function () use ($request, $data, $settings, $requestedStatus): StockEntry {
            $attachmentPath = $request->hasFile('attachment')
                ? $request->file('attachment')->store('stock/attachments', 'public')
                : null;

            $items = collect($data['items'])->map(function (array $row): array {
                $qty = (int) $row['quantity'];
                $price = round((float) $row['unit_price'], 2);

                return [
                    'article_id' => (int) $row['article_id'],
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'line_total' => round($qty * $price, 2),
                ];
            });

            $entry = StockEntry::create([
                'number' => $this->stockService->nextDocumentNumber('stock_entries', $settings->prefix_entree ?: 'BE', $data['entry_date']),
                'entry_date' => $data['entry_date'],
                'supplier_id' => $data['supplier_id'] ?? null,
                'location_id' => $data['location_id'] ?? null,
                'po_reference' => $data['po_reference'] ?? null,
                'invoice_reference' => $data['invoice_reference'] ?? null,
                'delivery_note_reference' => $data['delivery_note_reference'] ?? null,
                'motif' => $data['motif'],
                'received_by' => $data['received_by'] ?? auth()->user()->name,
                'attachment_path' => $attachmentPath,
                'notes' => $data['notes'] ?? null,
                'status' => $requestedStatus === 'brouillon' ? 'brouillon' : 'en_attente',
                'total_amount' => round($items->sum('line_total'), 2),
                'created_by' => auth()->id(),
            ]);

            $entry->items()->createMany($items->all());

            return $entry;
        });

        if ($requestedStatus === 'valide') {
            $this->stockService->validateEntry($entry, auth()->user());

            return redirect()->route('stock.entries.show', $entry)->with('success', 'Bon d’entrée '.$entry->number.' enregistré et validé. Stock mis à jour.');
        }

        return redirect()->route('stock.entries.show', $entry)->with('success', 'Bon d’entrée '.$entry->number.' enregistré.');
    }

    public function show(StockEntry $entry): View
    {
        $entry->load(['items.article', 'supplier', 'location', 'createdBy', 'validatedBy']);

        return view('stock.entries.show', [
            'entry' => $entry,
            'canViewFinancials' => auth()->user()->hasStockPermission('view_financials'),
        ]);
    }

    public function attachment(StockEntry $entry): StreamedResponse
    {
        abort_unless($entry->attachment_path && Storage::disk('public')->exists($entry->attachment_path), 404);

        return Storage::disk('public')->download($entry->attachment_path);
    }

    public function validateEntry(StockEntry $entry): RedirectResponse
    {
        $this->stockService->validateEntry($entry, auth()->user());

        return redirect()->route('stock.entries.show', $entry)->with('success', 'Bon d’entrée validé et quantités ajoutées au stock.');
    }

    public function cancel(StockEntry $entry): RedirectResponse
    {
        $this->stockService->cancelEntry($entry, auth()->user());

        return redirect()->route('stock.entries.show', $entry)->with('success', 'Bon d’entrée annulé (mouvement inverse enregistré si nécessaire).');
    }

    public function pdf(StockEntry $entry)
    {
        $entry->load(['items.article', 'supplier', 'location', 'createdBy', 'validatedBy']);

        return Pdf::loadView('stock.pdf.entry', [
            'entry' => $entry,
            'canViewFinancials' => auth()->user()->hasStockPermission('view_financials'),
        ])->setPaper('a4')->download($entry->number.'.pdf');
    }
}
