<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\Stock\StockArticle;
use App\Models\Stock\StockCategory;
use App\Models\Stock\StockLocation;
use App\Models\Stock\StockMovement;
use App\Models\Stock\StockSetting;
use App\Models\Stock\StockSupplier;
use App\Support\SpreadsheetReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockArticleController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->query('category_id');
        $status = $request->query('status', 'actif');

        $articles = StockArticle::with(['category', 'subcategory', 'supplier', 'location'])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('reference', 'like', '%'.$search.'%')
                        ->orWhere('barcode', 'like', '%'.$search.'%')
                        ->orWhere('name', 'like', '%'.$search.'%')
                        ->orWhere('brand', 'like', '%'.$search.'%');
                });
            })
            ->when($categoryId, fn ($q) => $q->where(fn ($s) => $s->where('category_id', $categoryId)->orWhere('subcategory_id', $categoryId)))
            ->when(in_array($status, ['actif', 'archive'], true), fn ($q) => $q->where('status', $status))
            ->orderBy('reference')
            ->paginate(15)
            ->withQueryString();

        return view('stock.articles.index', [
            'articles' => $articles,
            'categories' => StockCategory::where('is_archived', false)->orderBy('name')->get(),
            'search' => $search,
            'categoryId' => $categoryId,
            'status' => $status,
            'canViewFinancials' => auth()->user()->hasStockPermission('view_financials'),
        ]);
    }

    public function create(): View
    {
        $settings = StockSetting::current();

        return view('stock.articles.form', [
            'article' => new StockArticle([
                'unit' => $settings->units()[0] ?? 'Pièce',
                'initial_quantity' => 0,
                'min_threshold' => $settings->default_min_threshold,
                'recorded_at' => now()->toDateString(),
                'status' => 'actif',
            ]),
            'categories' => StockCategory::whereNull('parent_id')->where('is_archived', false)->orderBy('name')->get(),
            'subcategories' => StockCategory::whereNotNull('parent_id')->where('is_archived', false)->orderBy('name')->get(),
            'suppliers' => StockSupplier::where('is_active', true)->orderBy('name')->get(),
            'locations' => StockLocation::where('is_active', true)->orderBy('name')->get(),
            'units' => $settings->units(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $article = DB::transaction(function () use ($request, $data): StockArticle {
            $photoPath = $request->hasFile('photo')
                ? $request->file('photo')->store('stock/articles', 'public')
                : null;

            $initialQty = (int) ($data['initial_quantity'] ?? 0);
            $purchasePrice = (float) ($data['purchase_price'] ?? 0);

            $article = StockArticle::create([
                'reference' => StockArticle::generateReference(),
                'barcode' => $data['barcode'] ?? null,
                'name' => $data['name'],
                'photo_path' => $photoPath,
                'category_id' => $data['category_id'] ?? null,
                'subcategory_id' => $data['subcategory_id'] ?? null,
                'brand' => $data['brand'] ?? null,
                'description' => $data['description'] ?? null,
                'packaging' => $data['packaging'] ?? null,
                'unit' => $data['unit'],
                'initial_quantity' => $initialQty,
                'available_quantity' => $initialQty,
                'min_threshold' => (int) $data['min_threshold'],
                'purchase_price' => $purchasePrice,
                'average_cost' => $purchasePrice,
                'sale_price' => $data['sale_price'] ?? null,
                'supplier_id' => $data['supplier_id'] ?? null,
                'location_id' => $data['location_id'] ?? null,
                'recorded_at' => $data['recorded_at'] ?? now()->toDateString(),
                'notes' => $data['notes'] ?? null,
                'status' => $data['status'] ?? 'actif',
                'created_by' => auth()->id(),
            ]);

            if ($initialQty > 0) {
                StockMovement::create([
                    'movement_date' => now(),
                    'type' => 'stock_initial',
                    'document_number' => $article->reference,
                    'article_id' => $article->id,
                    'location_id' => $article->location_id,
                    'quantity_before' => 0,
                    'quantity_change' => $initialQty,
                    'quantity_after' => $initialQty,
                    'unit_cost' => $purchasePrice,
                    'performed_by' => auth()->id(),
                    'validated_by' => auth()->id(),
                    'motif' => 'Stock initial à la création',
                    'status' => 'valide',
                    'reference_type' => 'stock_article',
                    'reference_id' => $article->id,
                    'created_at' => now(),
                ]);
            }

            return $article;
        });

        return redirect()->route('stock.articles.show', $article)->with('success', 'Article '.$article->reference.' créé avec succès.');
    }

    public function show(StockArticle $article): View
    {
        $article->load(['category', 'subcategory', 'supplier', 'location', 'createdBy']);
        $movements = $article->movements()
            ->with(['performer', 'validator', 'location'])
            ->latest('movement_date')
            ->latest('id')
            ->paginate(15);

        return view('stock.articles.show', [
            'article' => $article,
            'movements' => $movements,
            'canViewFinancials' => auth()->user()->hasStockPermission('view_financials'),
        ]);
    }

    public function photo(StockArticle $article): StreamedResponse
    {
        abort_unless($article->photo_path && Storage::disk('public')->exists($article->photo_path), 404);

        return Storage::disk('public')->response($article->photo_path, null, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function edit(StockArticle $article): View
    {
        $settings = StockSetting::current();

        return view('stock.articles.form', [
            'article' => $article,
            'categories' => StockCategory::whereNull('parent_id')->where('is_archived', false)->orderBy('name')->get(),
            'subcategories' => StockCategory::whereNotNull('parent_id')->where('is_archived', false)->orderBy('name')->get(),
            'suppliers' => StockSupplier::where('is_active', true)->orderBy('name')->get(),
            'locations' => StockLocation::where('is_active', true)->orderBy('name')->get(),
            'units' => $settings->units(),
        ]);
    }

    public function update(Request $request, StockArticle $article): RedirectResponse
    {
        $data = $this->validated($request, $article);

        if ($request->hasFile('photo')) {
            if ($article->photo_path && Storage::disk('public')->exists($article->photo_path)) {
                Storage::disk('public')->delete($article->photo_path);
            }
            $data['photo_path'] = $request->file('photo')->store('stock/articles', 'public');
        }

        unset($data['initial_quantity']);
        $article->update($data);

        return redirect()->route('stock.articles.show', $article)->with('success', 'Fiche article mise à jour.');
    }

    public function toggleArchive(StockArticle $article): RedirectResponse
    {
        $newStatus = $article->status === 'archive' ? 'actif' : 'archive';
        $article->update(['status' => $newStatus]);

        return back()->with('success', $newStatus === 'archive' ? 'Article archivé.' : 'Article réactivé.');
    }

    public function importForm(): View
    {
        return view('stock.articles.import', [
            'preview' => session('stock_import_preview'),
        ]);
    }

    public function importPreview(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
        ]);

        $file = $request->file('file');
        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (! in_array($ext, ['xlsx', 'xls', 'ods', 'csv', 'txt', 'tsv', 'xml'], true)) {
            return back()->with('error', 'Format non supporté. Utilisez un fichier Excel (.xlsx, .xls, .ods, .xml) ou CSV/TXT.');
        }

        try {
            $rawRows = SpreadsheetReader::read($file->getRealPath(), $ext);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        if (count($rawRows) < 2) {
            return back()->with('error', 'Le fichier doit contenir une ligne d’en-tête et au moins un article.');
        }

        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $rawRows[0]);

        $existingNames = StockArticle::pluck('name')->map(fn ($n) => mb_strtolower(trim($n)))->all();
        $existingBarcodes = StockArticle::whereNotNull('barcode')->pluck('barcode')->all();
        $seenInFile = [];
        $rows = [];

        foreach (array_slice($rawRows, 1) as $idx => $values) {
            $mapped = [];
            foreach ($headers as $i => $key) {
                $mapped[$key] = isset($values[$i]) ? trim((string) $values[$i]) : '';
            }

            $name = $mapped['designation'] ?? $mapped['name'] ?? $mapped['nom'] ?? '';
            $barcode = $mapped['code_barres'] ?? $mapped['barcode'] ?? '';
            $unit = $mapped['unite'] ?? $mapped['unit'] ?? 'Pièce';
            $qty = max(0, (int) ($mapped['quantite_initiale'] ?? $mapped['quantite'] ?? 0));
            $min = max(0, (int) ($mapped['seuil_minimum'] ?? $mapped['stock_min'] ?? 5));
            $price = max(0, (float) str_replace([' ', ','], ['', '.'], (string) ($mapped['prix_achat'] ?? $mapped['prix_ht'] ?? 0)));
            $salePrice = ($mapped['prix_vente'] ?? '') !== '' ? max(0, (float) str_replace([' ', ','], ['', '.'], (string) $mapped['prix_vente'])) : null;
            $categoryName = $mapped['categorie'] ?? '';
            $brand = $mapped['marque'] ?? '';

            $errors = [];
            if ($name === '') {
                $errors[] = 'Désignation manquante';
            }
            $lowerName = mb_strtolower($name);
            if ($name !== '' && (in_array($lowerName, $existingNames, true) || in_array($lowerName, $seenInFile, true))) {
                $errors[] = 'Doublon détecté (désignation)';
            }
            if ($barcode !== '' && in_array($barcode, $existingBarcodes, true)) {
                $errors[] = 'Doublon détecté (code-barres)';
            }
            if ($name !== '') {
                $seenInFile[] = $lowerName;
            }

            $rows[] = [
                'line' => $idx + 2,
                'name' => $name,
                'barcode' => $barcode ?: null,
                'category' => $categoryName ?: null,
                'brand' => $brand ?: null,
                'unit' => $unit ?: 'Pièce',
                'initial_quantity' => $qty,
                'min_threshold' => $min,
                'purchase_price' => $price,
                'sale_price' => $salePrice,
                'errors' => $errors,
                'valid' => empty($errors),
            ];
        }

        $request->session()->put('stock_import_preview', $rows);

        return redirect()->route('stock.articles.import')->with('success', count($rows).' ligne(s) analysée(s). Vérifiez le rapport avant validation.');
    }

    public function importConfirm(Request $request): RedirectResponse
    {
        $rows = $request->session()->pull('stock_import_preview', []);
        $validRows = array_filter($rows, fn (array $r) => $r['valid']);

        if (empty($validRows)) {
            return redirect()->route('stock.articles.import')->with('error', 'Aucune ligne valide à importer.');
        }

        $defaultLocation = StockLocation::where('is_active', true)->first();
        $imported = 0;

        DB::transaction(function () use ($validRows, $defaultLocation, &$imported): void {
            foreach ($validRows as $row) {
                $categoryId = null;
                if (! empty($row['category'])) {
                    $category = StockCategory::firstOrCreate(
                        ['name' => $row['category'], 'parent_id' => null],
                        ['is_archived' => false],
                    );
                    $categoryId = $category->id;
                }

                $article = StockArticle::create([
                    'reference' => StockArticle::generateReference(),
                    'barcode' => $row['barcode'],
                    'name' => $row['name'],
                    'category_id' => $categoryId,
                    'brand' => $row['brand'],
                    'unit' => $row['unit'],
                    'initial_quantity' => $row['initial_quantity'],
                    'available_quantity' => $row['initial_quantity'],
                    'min_threshold' => $row['min_threshold'],
                    'purchase_price' => $row['purchase_price'],
                    'average_cost' => $row['purchase_price'],
                    'sale_price' => $row['sale_price'],
                    'location_id' => $defaultLocation?->id,
                    'recorded_at' => now()->toDateString(),
                    'status' => 'actif',
                    'created_by' => auth()->id(),
                ]);

                if ($row['initial_quantity'] > 0) {
                    StockMovement::create([
                        'movement_date' => now(),
                        'type' => 'stock_initial',
                        'document_number' => $article->reference,
                        'article_id' => $article->id,
                        'location_id' => $defaultLocation?->id,
                        'quantity_before' => 0,
                        'quantity_change' => $row['initial_quantity'],
                        'quantity_after' => $row['initial_quantity'],
                        'unit_cost' => $row['purchase_price'],
                        'performed_by' => auth()->id(),
                        'validated_by' => auth()->id(),
                        'motif' => 'Importation en masse',
                        'status' => 'valide',
                        'reference_type' => 'stock_article',
                        'reference_id' => $article->id,
                        'created_at' => now(),
                    ]);
                }

                $imported++;
            }
        });

        return redirect()->route('stock.articles.index')->with('success', $imported.' article(s) importé(s) avec succès.');
    }

    private function validated(Request $request, ?StockArticle $article = null): array
    {
        return $request->validate([
            'barcode' => ['nullable', 'string', 'max:100', Rule::unique('stock_articles', 'barcode')->ignore($article?->id)],
            'name' => ['required', 'string', 'max:200'],
            'photo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'category_id' => ['nullable', 'exists:stock_categories,id'],
            'subcategory_id' => ['nullable', 'exists:stock_categories,id'],
            'brand' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'packaging' => ['nullable', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:40'],
            'initial_quantity' => [$article ? 'nullable' : 'required', 'integer', 'min:0', 'max:100000000'],
            'min_threshold' => ['required', 'integer', 'min:0', 'max:100000000'],
            'purchase_price' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'supplier_id' => ['nullable', 'exists:stock_suppliers,id'],
            'location_id' => ['nullable', 'exists:stock_locations,id'],
            'recorded_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'status' => ['nullable', Rule::in(['actif', 'archive'])],
        ]);
    }
}
