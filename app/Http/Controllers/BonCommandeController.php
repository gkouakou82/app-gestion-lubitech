<?php

namespace App\Http\Controllers;

use App\Models\BonCommande;
use App\Models\Client;
use App\Models\Devis;
use App\Models\SiteSetting;
use App\Models\Stock\StockSupplier;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BonCommandeController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $q = trim((string) $request->query('q', ''));

        $orders = BonCommande::with(['client', 'devis', 'createdBy'])
            ->when(in_array($status, array_keys(BonCommande::STATUS_LABELS), true), fn ($query) => $query->where('status', $status))
            ->when($q !== '', function ($query) use ($q) {
                $term = '%'.$q.'%';
                $query->where(function ($sub) use ($term) {
                    $sub->where('number', 'like', $term)
                        ->orWhere('reference_client', 'like', $term)
                        ->orWhereHas('client', fn ($cq) => $cq->where('name', 'like', $term)->orWhere('company', 'like', $term));
                });
            })
            ->latest('order_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('bons-commande.index', [
            'orders' => $orders,
            'statusFilter' => $status,
            'search' => $q,
        ]);
    }

    public function create(Request $request): View
    {
        $sourceDevis = null;
        if ($request->filled('devis_id')) {
            $sourceDevis = Devis::with('items')->find($request->integer('devis_id'));
        }

        return view('bons-commande.form', [
            'sourceDevis' => $sourceDevis,
            'clients' => Client::query()->orderBy('name')->get(),
            'suppliers' => StockSupplier::query()->orderBy('name')->pluck('name'),
            'proformas' => Devis::with('client')->latest('devis_date')->latest('id')->take(50)->get(),
            'defaultTaxRate' => SiteSetting::current()->default_tax_rate,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'devis_id' => ['nullable', 'exists:devis,id'],
            'client_id' => ['required', 'exists:clients,id'],
            'supplier_name' => ['nullable', 'string', 'max:150'],
            'order_date' => ['required', 'date'],
            'reference_client' => ['nullable', 'string', 'max:255'],
            'delai_livraison' => ['nullable', 'string', 'max:160'],
            'mode_paiement' => ['nullable', 'string', 'max:80'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.stock_article_id' => ['nullable', 'exists:stock_articles,id'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'items.*.unit' => ['nullable', 'string', 'max:30'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
        ]);

        $order = DB::transaction(function () use ($data): BonCommande {
            $items = collect(array_values($data['items']))->map(function (array $row, int $idx): array {
                $qty = round((float) $row['quantity'], 2);
                $pu = round((float) $row['unit_price'], 2);

                return [
                    'stock_article_id' => ! empty($row['stock_article_id']) ? (int) $row['stock_article_id'] : null,
                    'position' => $idx + 1,
                    'description' => $row['description'],
                    'quantity' => $qty,
                    'unit' => ! empty($row['unit']) ? strtoupper(trim((string) $row['unit'])) : 'PCE',
                    'unit_price' => $pu,
                    'line_total' => round($qty * $pu, 2),
                ];
            });

            $subtotal = round($items->sum('line_total'), 2);
            $discount = min(round((float) ($data['discount'] ?? 0), 2), $subtotal);
            $taxRate = round((float) $data['tax_rate'], 2);
            $taxAmount = round(($subtotal - $discount) * $taxRate / 100, 2);
            $total = round($subtotal - $discount + $taxAmount, 2);

            $order = BonCommande::create([
                'number' => BonCommande::generateNumber($data['order_date']),
                'devis_id' => $data['devis_id'] ?? null,
                'client_id' => $data['client_id'],
                'supplier_name' => filled($data['supplier_name'] ?? null) ? trim((string) $data['supplier_name']) : null,
                'order_date' => $data['order_date'],
                'reference_client' => $data['reference_client'] ?? null,
                'delai_livraison' => $data['delai_livraison'] ?? null,
                'mode_paiement' => $data['mode_paiement'] ?? null,
                'status' => 'confirme',
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'total' => $total,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $order->items()->createMany($items->all());

            return $order;
        });

        return redirect()->route('bons-commande.show', $order)
            ->with('success', "Bon de commande {$order->number} créé avec succès.");
    }

    public function fromDevis(Devis $devis): RedirectResponse
    {
        $devis->load('items');

        $order = DB::transaction(function () use ($devis): BonCommande {
            $today = now()->toDateString();
            $order = BonCommande::create([
                'number' => BonCommande::generateNumber($today),
                'devis_id' => $devis->id,
                'client_id' => $devis->client_id,
                'order_date' => $today,
                'reference_client' => $devis->reference_client,
                'delai_livraison' => $devis->delai_livraison,
                'mode_paiement' => $devis->mode_paiement,
                'status' => 'confirme',
                'subtotal' => $devis->subtotal,
                'discount' => $devis->discount,
                'tax_rate' => $devis->tax_rate,
                'tax_amount' => $devis->tax_amount,
                'total' => $devis->total,
                'notes' => $devis->notes,
                'created_by' => auth()->id(),
            ]);

            $order->items()->createMany(
                $devis->items->map(fn ($item, int $idx) => [
                    'stock_article_id' => $item->stock_article_id,
                    'position' => $item->position ?: ($idx + 1),
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'unit' => $item->unit ?: 'PCE',
                    'unit_price' => $item->unit_price,
                    'line_total' => $item->line_total,
                ])->all(),
            );

            return $order;
        });

        return redirect()->route('bons-commande.show', $order)
            ->with('success', "Bon de commande {$order->number} généré depuis la proforma {$devis->number}.");
    }

    public function show(BonCommande $bonCommande): View
    {
        $bonCommande->load(['client', 'devis', 'items', 'bonsLivraison', 'createdBy']);

        return view('bons-commande.show', ['order' => $bonCommande]);
    }

    public function status(Request $request, BonCommande $bonCommande): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(BonCommande::STATUS_LABELS))],
        ]);

        $bonCommande->update(['status' => $data['status']]);

        return back()->with('success', 'Statut du bon de commande mis à jour.');
    }

    public function pdf(BonCommande $bonCommande)
    {
        $bonCommande->load(['client', 'devis', 'items', 'createdBy']);

        return Pdf::loadView('bons-commande.pdf', ['order' => $bonCommande])
            ->setPaper('a4', 'portrait')
            ->download($bonCommande->number.'.pdf');
    }

    public function destroy(BonCommande $bonCommande): RedirectResponse
    {
        if ($bonCommande->bonsLivraison()->exists()) {
            return back()->with('error', 'Impossible de supprimer un bon de commande ayant déjà un bon de livraison lié.');
        }

        $bonCommande->delete();

        return redirect()->route('bons-commande.index')->with('success', 'Bon de commande supprimé.');
    }
}
