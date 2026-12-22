<?php

namespace App\Http\Controllers;

use App\Models\Caisse;
use App\Models\CaisseTransaction;
use App\Models\CategorieCaisse;
use App\Models\Client;
use App\Models\Devis;
use App\Models\ModuleSetting;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\Stock\StockArticle;
use App\Models\Stock\StockExit;
use App\Models\Stock\StockExitItem;
use App\Services\Stock\StockService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DevisController extends Controller
{
    private const MAX_DECIMAL_AMOUNT = 9999999999999.99;

    public function index(): View
    {
        return view('devis.index', [
            'devis' => Devis::with(['client', 'createdBy'])->latest()->paginate(12),
        ]);
    }

    public function toCollect(): View
    {
        return view('devis.to-collect', [
            'devis' => Devis::with(['client', 'createdBy'])
                ->where('status', 'accepte')
                ->whereDoesntHave('transaction')
                ->latest()->paginate(12),
        ]);
    }

    public function create(): View
    {
        $proformaConfig = ModuleSetting::forModule('proforma');

        return view('devis.form', [
            'devis' => new Devis([
                'devis_date' => now(),
                'tax_rate' => SiteSetting::current()->default_tax_rate,
                'affaire_suivi_par' => auth()->user()?->name,
                'email_suivi' => auth()->user()?->email,
                'delai_livraison' => $proformaConfig->configValue('default_delivery_delay', 'Disponible sauf vente'),
                'validite_offre' => $proformaConfig->configValue('default_validity', '1 mois'),
                'mode_paiement' => $proformaConfig->configValue('default_payment_mode', 'Virement'),
            ]),
            'clients' => Client::orderBy('name')->get(),
            'products' => Product::orderBy('name')->get(),
            'stockArticles' => StockArticle::where('status', 'actif')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $totals = $this->calculateTotals($data);
        $items = $totals['items'];
        unset($totals['items']);

        $devis = DB::transaction(function () use ($data, $totals, $items) {
            $this->assertStockAvailable($items);

            $devis = Devis::create([
                'number' => Devis::generateProformaNumber($data['devis_date']),
                'client_id' => $data['client_id'],
                'affaire_suivi_par' => $data['affaire_suivi_par'] ?? null,
                'telephone_suivi' => $data['telephone_suivi'] ?? null,
                'fax_suivi' => $data['fax_suivi'] ?? null,
                'email_suivi' => $data['email_suivi'] ?? null,
                'numero_compte' => $data['numero_compte'] ?? null,
                'ref_ddp' => $data['ref_ddp'] ?? null,
                'reference_client' => $data['reference_client'] ?? null,
                'created_by' => auth()->id(),
                'devis_date' => $data['devis_date'],
                'valid_until' => $data['valid_until'] ?? null,
                'delai_livraison' => $data['delai_livraison'] ?? 'Disponible sauf vente',
                'validite_offre' => $data['validite_offre'] ?? '1 mois',
                'mode_paiement' => $data['mode_paiement'] ?? 'Virement',
                'status' => 'brouillon',
                ...$totals,
                'notes' => $data['notes'] ?? null,
            ]);

            $devis->items()->createMany($items);

            return $devis;
        });

        return redirect()->route('devis.show', $devis)->with('success', 'Facture proforma créée.');
    }

    public function show(Devis $devis): View
    {
        abort_unless(auth()->user()->canManageQuotes() || $devis->status === 'accepte', 403);
        $relations = ['client', 'items.product', 'items.stockArticle', 'stockExit', 'bonsCommande', 'bonsLivraison', 'createdBy'];

        if (auth()->user()->canAccessCash()) {
            $relations[] = 'transaction.caisse';
            $relations[] = 'transaction.createdBy';
        }

        $devis->load($relations);
        $isCollected = $devis->transaction()->exists();
        $stockIssues = $isCollected ? [] : $this->findStockIssues($devis->items->all());

        return view('devis.show', [
            'devis' => $devis,
            'caisses' => auth()->user()->canAccessCash()
                ? Caisse::where('is_active', true)->orderBy('name')->get()
                : collect(),
            'isCollected' => $isCollected,
            'stockIssues' => $stockIssues,
            'canManageQuotes' => auth()->user()->canManageQuotes(),
            'canAccessCash' => auth()->user()->canAccessCash(),
        ]);
    }

    public function edit(Devis $devis): View
    {
        abort_unless($devis->status === 'brouillon' && ! $devis->transaction()->exists(), 403);
        $devis->load('items.stockArticle');

        return view('devis.form', [
            'devis' => $devis,
            'clients' => Client::orderBy('name')->get(),
            'products' => Product::orderBy('name')->get(),
            'stockArticles' => StockArticle::where('status', 'actif')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Devis $devis): RedirectResponse
    {
        abort_unless($devis->status === 'brouillon' && ! $devis->transaction()->exists(), 403);

        $data = $this->validated($request);
        $totals = $this->calculateTotals($data);
        $items = $totals['items'];
        unset($totals['items']);

        DB::transaction(function () use ($devis, $data, $totals, $items) {
            $this->assertStockAvailable($items);

            $devis->update([
                'client_id' => $data['client_id'],
                'affaire_suivi_par' => $data['affaire_suivi_par'] ?? null,
                'telephone_suivi' => $data['telephone_suivi'] ?? null,
                'fax_suivi' => $data['fax_suivi'] ?? null,
                'email_suivi' => $data['email_suivi'] ?? null,
                'numero_compte' => $data['numero_compte'] ?? null,
                'ref_ddp' => $data['ref_ddp'] ?? null,
                'reference_client' => $data['reference_client'] ?? null,
                'devis_date' => $data['devis_date'],
                'valid_until' => $data['valid_until'] ?? null,
                'delai_livraison' => $data['delai_livraison'] ?? 'Disponible sauf vente',
                'validite_offre' => $data['validite_offre'] ?? '1 mois',
                'mode_paiement' => $data['mode_paiement'] ?? 'Virement',
                ...$totals,
                'notes' => $data['notes'] ?? null,
            ]);
            $devis->items()->delete();
            $devis->items()->createMany($items);
        });

        return redirect()->route('devis.show', $devis)->with('success', 'Facture proforma modifiée.');
    }

    public function duplicate(Devis $devis): RedirectResponse
    {
        $devis->load('items');

        $copy = DB::transaction(function () use ($devis) {
            $today = now()->toDateString();
            $copy = Devis::create([
                'number' => Devis::generateProformaNumber($today),
                'client_id' => $devis->client_id,
                'affaire_suivi_par' => $devis->affaire_suivi_par,
                'telephone_suivi' => $devis->telephone_suivi,
                'fax_suivi' => $devis->fax_suivi,
                'email_suivi' => $devis->email_suivi,
                'numero_compte' => $devis->numero_compte,
                'ref_ddp' => $devis->ref_ddp,
                'reference_client' => $devis->reference_client,
                'created_by' => auth()->id(),
                'devis_date' => $today,
                'valid_until' => null,
                'delai_livraison' => $devis->delai_livraison,
                'validite_offre' => $devis->validite_offre,
                'mode_paiement' => $devis->mode_paiement,
                'status' => 'brouillon',
                'subtotal' => $devis->subtotal,
                'discount' => $devis->discount,
                'tax_rate' => $devis->tax_rate,
                'tax_amount' => $devis->tax_amount,
                'total' => $devis->total,
                'notes' => $devis->notes,
            ]);

            $copy->items()->createMany(
                $devis->items->map(fn ($item, int $index) => [
                    'product_id' => $item->product_id,
                    'stock_article_id' => $item->stock_article_id,
                    'position' => $item->position ?: ($index + 1),
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'unit' => $item->unit ?: 'PCE',
                    'unit_price' => $item->unit_price,
                    'line_total' => $item->line_total,
                ])->all(),
            );

            return $copy;
        });

        return redirect()->route('devis.edit', $copy)
            ->with('success', 'Facture proforma dupliquée ('.$copy->number.'). Modifiez le client ou les lignes puis enregistrez.');
    }

    public function destroy(Devis $devis): RedirectResponse
    {
        if ($devis->status !== 'brouillon' || $devis->transaction()->exists()) {
            return back()->with('error', 'Seuls les devis brouillons non encaissés peuvent être supprimés.');
        }

        $devis->delete();

        return redirect()->route('devis.index')->with('success', 'Devis supprimé.');
    }

    public function status(Request $request, Devis $devis): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['brouillon', 'envoye', 'accepte', 'refuse'])],
        ]);

        if ($devis->transaction()->exists() && $data['status'] !== 'accepte') {
            return back()->with('error', 'Un devis encaissé ne peut plus changer de statut.');
        }

        if ($data['status'] === 'accepte') {
            $devis->load('items');
            $issues = $this->findStockIssues($devis->items->all());
            if ($issues !== []) {
                return back()->with('error', $issues[0]);
            }
        }

        $devis->update(['status' => $data['status']]);

        return redirect()->route('devis.show', $devis)
            ->with('success', 'Statut du devis mis à jour.');
    }

    public function preview(Devis $devis): View
    {
        abort_unless(auth()->user()->canManageQuotes() || $devis->status === 'accepte', 403);
        $devis->load(['client', 'items', 'createdBy']);

        return view('admin.proformas.show', [
            'devis' => $devis,
            'proforma' => $devis,
        ]);
    }

    public function pdf(Devis $devis)
    {
        abort_unless(auth()->user()->canManageQuotes() || $devis->status === 'accepte', 403);
        $devis->load(['client', 'items', 'createdBy']);

        return Pdf::loadView('admin.proformas.pdf', [
            'devis' => $devis,
            'proforma' => $devis,
        ])
            ->setPaper('a4')
            ->download($devis->number.'.pdf');
    }

    public function collect(Request $request, Devis $devis): RedirectResponse
    {
        $data = $request->validate([
            'caisse_id' => ['required', 'exists:caisses,id'],
            'mode' => ['required', Rule::in(['especes', 'orange_money', 'wave', 'banque', 'autre'])],
            'transaction_date' => ['nullable', 'date'],
        ]);

        $collectDate = $data['transaction_date'] ?? now()->toDateString();

        if ($devis->status !== 'accepte') {
            return back()->with('error', 'Seul un devis accepté peut être ajouté en entrée de caisse.');
        }

        $collected = DB::transaction(function () use ($devis, $data, $collectDate) {
            $devis = Devis::with(['client', 'items'])->whereKey($devis->id)->lockForUpdate()->firstOrFail();

            if ($devis->status !== 'accepte') {
                throw ValidationException::withMessages([
                    'status' => 'Seul un devis accepté peut être ajouté en entrée de caisse.',
                ]);
            }

            if ($devis->transaction()->exists()) {
                return false;
            }

            $stockItems = $devis->items->whereNotNull('stock_article_id')->values();
            if ($stockItems->isNotEmpty() && ! $devis->stockExit()->exists()) {
                $this->assertStockAvailable($stockItems->all());
            }

            $caisse = Caisse::whereKey($data['caisse_id'])->lockForUpdate()->firstOrFail();

            if (! $caisse->is_active) {
                throw ValidationException::withMessages([
                    'caisse_id' => 'Cette caisse est inactive.',
                ]);
            }

            $category = CategorieCaisse::firstOrCreate(['name' => 'Devis', 'type' => 'entree']);

            CaisseTransaction::create([
                'caisse_id' => $data['caisse_id'],
                'categorie_caisse_id' => $category->id,
                'client_id' => $devis->client_id,
                'created_by' => auth()->id(),
                'devis_id' => $devis->id,
                'type' => 'entree',
                'amount' => $devis->total,
                'mode' => $data['mode'],
                'transaction_date' => $collectDate,
                'note' => 'Encaissement du devis '.$devis->number,
            ]);

            if ($stockItems->isNotEmpty() && ! $devis->stockExit()->exists()) {
                $stockService = app(StockService::class);
                $exit = StockExit::create([
                    'number' => $stockService->nextDocumentNumber('stock_exits', 'BS', $collectDate),
                    'exit_date' => $collectDate,
                    'client_id' => $devis->client_id,
                    'devis_id' => $devis->id,
                    'beneficiary' => $devis->client?->name,
                    'po_reference' => $devis->number,
                    'motif' => 'vente',
                    'requested_by' => $devis->affaire_suivi_par ?: auth()->user()->name,
                    'authorized_by' => auth()->user()->name,
                    'notes' => 'Sortie automatique liée à la Facture Proforma '.$devis->number,
                    'status' => 'en_attente',
                    'created_by' => auth()->id(),
                ]);

                foreach ($stockItems as $line) {
                    $qty = (float) $line->quantity;
                    StockExitItem::create([
                        'stock_exit_id' => $exit->id,
                        'article_id' => $line->stock_article_id,
                        'quantity_requested' => $qty,
                        'quantity_issued' => $qty,
                    ]);
                }

                $stockService->validateExit($exit, auth()->user());
            }

            return true;
        });

        if (! $collected) {
            return back()->with('error', 'Ce devis a déjà été enregistré en caisse.');
        }

        return redirect()->route('devis.show', $devis)->with('success', 'Le montant du devis a été ajouté en entrée de caisse.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'affaire_suivi_par' => ['nullable', 'string', 'max:120'],
            'telephone_suivi' => ['nullable', 'string', 'max:60'],
            'fax_suivi' => ['nullable', 'string', 'max:60'],
            'email_suivi' => ['nullable', 'email', 'max:255'],
            'numero_compte' => ['nullable', 'string', 'max:120'],
            'ref_ddp' => ['nullable', 'string', 'max:160'],
            'reference_client' => ['nullable', 'string', 'max:255'],
            'devis_date' => ['required', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:devis_date'],
            'delai_livraison' => ['nullable', 'string', 'max:160'],
            'validite_offre' => ['nullable', 'string', 'max:120'],
            'mode_paiement' => ['nullable', Rule::in(Devis::PAYMENT_MODES)],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['nullable', 'exists:products,id'],
            'items.*.stock_article_id' => ['nullable', 'exists:stock_articles,id'],
            'items.*.position' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'items.*.unit' => ['nullable', 'string', 'max:30'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
        ]);
    }

    private function calculateTotals(array $data): array
    {
        $items = collect(array_values($data['items']))->map(function (array $item, int $index) {
            $quantity = round((float) $item['quantity'], 2);
            $unitPrice = round((float) $item['unit_price'], 2);
            $lineTotal = round($quantity * $unitPrice, 2);

            if ($lineTotal > self::MAX_DECIMAL_AMOUNT) {
                throw ValidationException::withMessages([
                    'items' => 'Le montant d’une ligne dépasse la limite autorisée.',
                ]);
            }

            return [
                'product_id' => $item['product_id'] ?? null,
                'stock_article_id' => ! empty($item['stock_article_id']) ? (int) $item['stock_article_id'] : null,
                'position' => ! empty($item['position']) ? (int) $item['position'] : ($index + 1),
                'description' => $item['description'],
                'quantity' => $quantity,
                'unit' => ! empty($item['unit']) ? strtoupper(trim((string) $item['unit'])) : 'PCE',
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
            ];
        });
        $subtotal = round($items->sum('line_total'), 2);

        if ($subtotal > self::MAX_DECIMAL_AMOUNT) {
            throw ValidationException::withMessages([
                'items' => 'Le sous-total du devis dépasse la limite autorisée.',
            ]);
        }

        $discount = round((float) ($data['discount'] ?? 0), 2);

        if ($discount > $subtotal) {
            throw ValidationException::withMessages([
                'discount' => 'La remise ne peut pas dépasser le sous-total.',
            ]);
        }

        $taxRate = round((float) $data['tax_rate'], 2);
        $taxAmount = round(($subtotal - $discount) * $taxRate / 100, 2);
        $total = round($subtotal - $discount + $taxAmount, 2);

        if ($taxAmount > self::MAX_DECIMAL_AMOUNT || $total > self::MAX_DECIMAL_AMOUNT) {
            throw ValidationException::withMessages([
                'items' => 'Le total du devis dépasse la limite autorisée.',
            ]);
        }

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax_rate' => $taxRate,
            'tax_amount' => $taxAmount,
            'total' => $total,
            'items' => $items->all(),
        ];
    }

    /**
     * Vérifie que les articles de stock liés ont suffisamment de stock disponible.
     *
     * @param  array<int, mixed>  $items
     * @return array<int, string>
     */
    private function findStockIssues(array $items, bool $lock = false): array
    {
        $needed = [];
        foreach ($items as $item) {
            $articleId = is_array($item) ? ($item['stock_article_id'] ?? null) : ($item->stock_article_id ?? null);
            if (! $articleId) {
                continue;
            }
            $qty = (float) (is_array($item) ? ($item['quantity'] ?? 0) : ($item->quantity ?? 0));
            $needed[(int) $articleId] = ($needed[(int) $articleId] ?? 0.0) + $qty;
        }

        if ($needed === []) {
            return [];
        }

        $ids = array_keys($needed);
        sort($ids);

        $query = StockArticle::query()->whereIn('id', $ids)->orderBy('id');
        if ($lock) {
            $query->lockForUpdate();
        }
        $articles = $query->get()->keyBy('id');

        $issues = [];
        foreach ($needed as $articleId => $requestedQty) {
            $article = $articles->get($articleId);
            if (! $article || $article->status === 'archive') {
                $issues[] = 'Un article de stock sélectionné est introuvable ou archivé : impossible de facturer.';

                continue;
            }

            $available = (float) $article->available_quantity;
            if ($available <= 0) {
                $issues[] = "Stock vide pour « {$article->name} » ({$article->reference}) : impossible de facturer cette proforma.";
            } elseif ($available < $requestedQty) {
                $issues[] = "Stock insuffisant pour « {$article->name} » ({$article->reference}) : demandé {$requestedQty}, disponible {$available}.";
            }
        }

        return $issues;
    }

    /**
     * @param  array<int, mixed>  $items
     */
    private function assertStockAvailable(array $items): void
    {
        $issues = $this->findStockIssues($items, true);
        if ($issues !== []) {
            throw ValidationException::withMessages([
                'items' => $issues[0],
            ]);
        }
    }
}
