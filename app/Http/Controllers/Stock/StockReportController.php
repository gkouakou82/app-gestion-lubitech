<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\Stock\StockArticle;
use App\Models\Stock\StockEntry;
use App\Models\Stock\StockExit;
use App\Models\Stock\StockInventory;
use App\Models\Stock\StockMovement;
use App\Models\Stock\StockReturn;
use App\Services\Stock\StockService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockReportController extends Controller
{
    public const REPORT_TYPES = [
        'general' => 'État général du stock',
        'valorisation' => 'Valorisation du stock',
        'entrees' => 'Rapport des entrées',
        'sorties' => 'Rapport des sorties',
        'retours' => 'Rapport des retours',
        'mouvements' => 'Rapport des mouvements',
        'fournisseurs' => 'Achats par fournisseur',
        'consommations' => 'Consommations par client / service / projet',
        'inventaires' => 'Rapport d’inventaire',
        'ruptures' => 'Articles en rupture',
        'stock_faible' => 'Articles en stock faible',
    ];

    public function __construct(private readonly StockService $stockService) {}

    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $data = $this->buildReport($filters);

        return view('stock.reports.index', [
            'filters' => $filters,
            'reportTypes' => self::REPORT_TYPES,
            'report' => $data,
        ]);
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $data = $this->buildReport($filters);

        return $this->stockService->exportCsv(
            'rapport-stock-'.$filters['type'].'-'.$filters['from'].'-'.$filters['to'].'.csv',
            $data['headers'],
            $data['rows'],
        );
    }

    public function exportPdf(Request $request)
    {
        $filters = $this->filters($request);
        $data = $this->buildReport($filters);

        return Pdf::loadView('stock.pdf.report', [
            'title' => self::REPORT_TYPES[$filters['type']] ?? 'Rapport de stock',
            'filters' => $filters,
            'headers' => $data['headers'],
            'rows' => $data['rows'],
            'summary' => $data['summary'],
        ])->setPaper('a4', 'landscape')->download('rapport-stock-'.$filters['type'].'.pdf');
    }

    private function filters(Request $request): array
    {
        $type = $request->query('type', 'general');
        if (! array_key_exists($type, self::REPORT_TYPES)) {
            $type = 'general';
        }
        $period = $request->query('period', 'mois');
        [$from, $to] = match ($period) {
            'jour' => [now()->toDateString(), now()->toDateString()],
            'semaine' => [now()->startOfWeek()->toDateString(), now()->toDateString()],
            'annee' => [now()->startOfYear()->toDateString(), now()->toDateString()],
            'personnalise' => [
                $request->query('from') ?: now()->startOfMonth()->toDateString(),
                $request->query('to') ?: now()->toDateString(),
            ],
            default => [now()->startOfMonth()->toDateString(), now()->toDateString()],
        };

        return compact('type', 'period', 'from', 'to');
    }

    private function buildReport(array $filters): array
    {
        $from = $filters['from'];
        $to = $filters['to'];

        return match ($filters['type']) {
            'entrees' => (function () use ($from, $to): array {
                $items = StockEntry::with('supplier')->whereBetween('entry_date', [$from, $to])->latest('entry_date')->get();

                return [
                    'headers' => ['N° Bon', 'Date', 'Fournisseur', 'Motif', 'Statut', 'Montant (FCFA)'],
                    'rows' => $items->map(fn ($e) => [$e->number, $e->entry_date->format('d/m/Y'), $e->supplier?->name ?? '—', $e->motif, StockEntry::STATUS_LABELS[$e->status] ?? $e->status, number_format((float) $e->total_amount, 0, ',', ' ')])->all(),
                    'summary' => 'Total entrées : '.number_format((float) $items->sum('total_amount'), 0, ',', ' ').' FCFA ('.$items->count().' bon(s))',
                ];
            })(),
            'sorties' => (function () use ($from, $to): array {
                $items = StockExit::with('client')->whereBetween('exit_date', [$from, $to])->latest('exit_date')->get();

                return [
                    'headers' => ['N° Bon', 'Date', 'Client / Bénéficiaire', 'Projet', 'Motif', 'Statut', 'Valorisation (FCFA)'],
                    'rows' => $items->map(fn ($e) => [$e->number, $e->exit_date->format('d/m/Y'), $e->client?->name ?? $e->beneficiary ?? '—', $e->project_name ?: '—', $e->motif, StockExit::STATUS_LABELS[$e->status] ?? $e->status, number_format((float) $e->total_amount, 0, ',', ' ')])->all(),
                    'summary' => 'Total sorties : '.number_format((float) $items->sum('total_amount'), 0, ',', ' ').' FCFA ('.$items->count().' bon(s))',
                ];
            })(),
            'retours' => (function () use ($from, $to): array {
                $items = StockReturn::with('article')->whereBetween('return_date', [$from, $to])->latest('return_date')->get();

                return [
                    'headers' => ['N° Retour', 'Date', 'Type', 'Article', 'Qté', 'État', 'Statut'],
                    'rows' => $items->map(fn ($r) => [$r->number, $r->return_date->format('d/m/Y'), StockReturn::TYPE_LABELS[$r->return_type] ?? $r->return_type, ($r->article?->reference ?? '').' '.$r->article?->name, $r->quantity, StockReturn::CONDITION_LABELS[$r->condition] ?? $r->condition, StockReturn::STATUS_LABELS[$r->status] ?? $r->status])->all(),
                    'summary' => $items->count().' retour(s) enregistré(s) sur la période.',
                ];
            })(),
            'mouvements' => (function () use ($from, $to): array {
                $items = StockMovement::with(['article', 'performer'])->whereBetween('movement_date', [$from.' 00:00:00', $to.' 23:59:59'])->latest('movement_date')->get();

                return [
                    'headers' => ['Date', 'Type', 'Document', 'Article', 'Avant', 'Variation', 'Après', 'Par'],
                    'rows' => $items->map(fn ($m) => [$m->movement_date->format('d/m/Y H:i'), StockMovement::TYPE_LABELS[$m->type] ?? $m->type, $m->document_number, ($m->article?->reference ?? '').' '.$m->article?->name, $m->quantity_before, $m->quantity_change, $m->quantity_after, $m->performer?->name ?? '—'])->all(),
                    'summary' => $items->count().' mouvement(s) sur la période.',
                ];
            })(),
            'fournisseurs' => (function () use ($from, $to): array {
                $grouped = StockEntry::with('supplier')->where('status', 'valide')->whereBetween('entry_date', [$from, $to])->get()->groupBy(fn ($e) => $e->supplier?->name ?? 'Fournisseur non précisé');

                return [
                    'headers' => ['Fournisseur', 'Nombre d’entrées', 'Total achats (FCFA)'],
                    'rows' => $grouped->map(fn ($list, $name) => [$name, $list->count(), number_format((float) $list->sum('total_amount'), 0, ',', ' ')])->values()->all(),
                    'summary' => 'Total achats validés : '.number_format((float) $grouped->flatten()->sum('total_amount'), 0, ',', ' ').' FCFA',
                ];
            })(),
            'consommations' => (function () use ($from, $to): array {
                $grouped = StockExit::with('client')->where('status', 'valide')->whereBetween('exit_date', [$from, $to])->get()->groupBy(fn ($e) => trim(($e->client?->name ?? $e->beneficiary ?? 'Interne').($e->project_name ? ' · '.$e->project_name : '')));

                return [
                    'headers' => ['Client / Service / Projet', 'Sorties validées', 'Valeur consommée (FCFA)'],
                    'rows' => $grouped->map(fn ($list, $label) => [$label, $list->count(), number_format((float) $list->sum('total_amount'), 0, ',', ' ')])->values()->all(),
                    'summary' => 'Total consommations : '.number_format((float) $grouped->flatten()->sum('total_amount'), 0, ',', ' ').' FCFA',
                ];
            })(),
            'inventaires' => (function () use ($from, $to): array {
                $items = StockInventory::with('location')->whereBetween('inventory_date', [$from, $to])->latest('inventory_date')->get();

                return [
                    'headers' => ['N° Inventaire', 'Date', 'Responsable', 'Emplacement', 'Statut', 'Valeur écart (FCFA)'],
                    'rows' => $items->map(fn ($i) => [$i->number, $i->inventory_date->format('d/m/Y'), $i->responsible_name, $i->location?->name ?? 'Tous', StockInventory::STATUS_LABELS[$i->status] ?? $i->status, number_format((float) $i->total_variance_value, 0, ',', ' ')])->all(),
                    'summary' => $items->count().' inventaire(s) · Écart cumulé : '.number_format((float) $items->sum('total_variance_value'), 0, ',', ' ').' FCFA',
                ];
            })(),
            'ruptures' => (function (): array {
                $items = StockArticle::with(['category', 'supplier'])->where('status', 'actif')->where('available_quantity', '<=', 0)->orderBy('reference')->get();

                return [
                    'headers' => ['Référence', 'Désignation', 'Catégorie', 'Fournisseur', 'Disponible', 'Seuil'],
                    'rows' => $items->map(fn ($a) => [$a->reference, $a->name, $a->category?->name ?? '—', $a->supplier?->name ?? '—', $a->available_quantity, $a->min_threshold])->all(),
                    'summary' => $items->count().' article(s) en rupture.',
                ];
            })(),
            'stock_faible' => (function (): array {
                $items = StockArticle::with(['category', 'supplier'])->where('status', 'actif')->where('available_quantity', '>', 0)->whereColumn('available_quantity', '<=', 'min_threshold')->orderBy('available_quantity')->get();

                return [
                    'headers' => ['Référence', 'Désignation', 'Catégorie', 'Fournisseur', 'Disponible', 'Seuil'],
                    'rows' => $items->map(fn ($a) => [$a->reference, $a->name, $a->category?->name ?? '—', $a->supplier?->name ?? '—', $a->available_quantity, $a->min_threshold])->all(),
                    'summary' => $items->count().' article(s) en stock faible.',
                ];
            })(),
            default => (function (): array {
                $items = StockArticle::with(['category', 'location'])->where('status', 'actif')->orderBy('reference')->get();

                return [
                    'headers' => ['Référence', 'Désignation', 'Catégorie', 'Unité', 'Disponible', 'CMP (FCFA)', 'Valeur (FCFA)', 'Emplacement'],
                    'rows' => $items->map(fn ($a) => [$a->reference, $a->name, $a->category?->name ?? '—', $a->unit, $a->available_quantity, number_format((float) $a->average_cost, 0, ',', ' '), number_format($a->stockValue(), 0, ',', ' '), $a->location?->name ?? '—'])->all(),
                    'summary' => $items->count().' article(s) actif(s) · Valorisation totale : '.number_format($items->sum(fn ($a) => $a->stockValue()), 0, ',', ' ').' FCFA',
                ];
            })(),
        };
    }
}
