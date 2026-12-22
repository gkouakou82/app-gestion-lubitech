<?php

namespace App\Http\Controllers;

use App\Models\BonCommande;
use App\Models\BonLivraison;
use App\Models\Client;
use App\Models\Devis;
use App\Models\Stock\StockSupplier;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BonLivraisonController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $q = trim((string) $request->query('q', ''));

        $deliveries = BonLivraison::with(['client', 'devis', 'bonCommande', 'createdBy'])
            ->when(in_array($status, array_keys(BonLivraison::STATUS_LABELS), true), fn ($query) => $query->where('status', $status))
            ->when($q !== '', function ($query) use ($q) {
                $term = '%'.$q.'%';
                $query->where(function ($sub) use ($term) {
                    $sub->where('number', 'like', $term)
                        ->orWhere('delivered_by', 'like', $term)
                        ->orWhere('received_by', 'like', $term)
                        ->orWhereHas('client', fn ($cq) => $cq->where('name', 'like', $term)->orWhere('company', 'like', $term));
                });
            })
            ->latest('delivery_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('bons-livraison.index', [
            'deliveries' => $deliveries,
            'statusFilter' => $status,
            'search' => $q,
        ]);
    }

    public function create(Request $request): View
    {
        $sourceDevis = $request->filled('devis_id')
            ? Devis::with('items')->find($request->integer('devis_id'))
            : null;

        $sourceOrder = $request->filled('bon_commande_id')
            ? BonCommande::with('items')->find($request->integer('bon_commande_id'))
            : null;

        return view('bons-livraison.form', [
            'sourceDevis' => $sourceDevis,
            'sourceOrder' => $sourceOrder,
            'clients' => Client::query()->orderBy('name')->get(),
            'suppliers' => StockSupplier::query()->orderBy('name')->pluck('name'),
            'proformas' => Devis::with('client')->latest('devis_date')->latest('id')->take(50)->get(),
            'orders' => BonCommande::with('client')->latest('order_date')->latest('id')->take(50)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'devis_id' => ['nullable', 'exists:devis,id'],
            'bon_commande_id' => ['nullable', 'exists:bons_commande,id'],
            'client_id' => ['required', 'exists:clients,id'],
            'supplier_name' => ['nullable', 'string', 'max:150'],
            'delivery_date' => ['required', 'date'],
            'delivery_address' => ['nullable', 'string', 'max:255'],
            'delivered_by' => ['nullable', 'string', 'max:120'],
            'received_by' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.stock_article_id' => ['nullable', 'exists:stock_articles,id'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity_ordered' => ['required', 'numeric', 'min:0', 'max:999999'],
            'items.*.quantity_delivered' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'items.*.unit' => ['nullable', 'string', 'max:30'],
            'items.*.observation' => ['nullable', 'string', 'max:255'],
        ]);

        $delivery = DB::transaction(function () use ($data): BonLivraison {
            $items = collect(array_values($data['items']))->map(fn (array $row, int $idx): array => [
                'stock_article_id' => ! empty($row['stock_article_id']) ? (int) $row['stock_article_id'] : null,
                'position' => $idx + 1,
                'description' => $row['description'],
                'quantity_ordered' => round((float) $row['quantity_ordered'], 2),
                'quantity_delivered' => round((float) $row['quantity_delivered'], 2),
                'unit' => ! empty($row['unit']) ? strtoupper(trim((string) $row['unit'])) : 'PCE',
                'observation' => $row['observation'] ?? null,
            ]);

            $isPartial = $items->contains(fn (array $row) => $row['quantity_delivered'] < $row['quantity_ordered']);

            $delivery = BonLivraison::create([
                'number' => BonLivraison::generateNumber($data['delivery_date']),
                'devis_id' => $data['devis_id'] ?? null,
                'bon_commande_id' => $data['bon_commande_id'] ?? null,
                'client_id' => $data['client_id'],
                'supplier_name' => filled($data['supplier_name'] ?? null) ? trim((string) $data['supplier_name']) : null,
                'delivery_date' => $data['delivery_date'],
                'delivery_address' => $data['delivery_address'] ?? null,
                'delivered_by' => filled($data['delivered_by'] ?? null) ? trim((string) $data['delivered_by']) : auth()->user()?->name,
                'received_by' => $data['received_by'] ?? null,
                'status' => $isPartial ? 'partiel' : 'livre',
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $delivery->items()->createMany($items->all());

            if (! empty($data['bon_commande_id']) && ! $isPartial) {
                BonCommande::whereKey($data['bon_commande_id'])->update(['status' => 'livre']);
            }

            return $delivery;
        });

        return redirect()->route('bons-livraison.show', $delivery)
            ->with('success', "Bon de livraison {$delivery->number} créé avec succès.");
    }

    public function fromDevis(Devis $devis): RedirectResponse
    {
        $devis->load('items');

        $delivery = DB::transaction(function () use ($devis): BonLivraison {
            $today = now()->toDateString();
            $delivery = BonLivraison::create([
                'number' => BonLivraison::generateNumber($today),
                'devis_id' => $devis->id,
                'client_id' => $devis->client_id,
                'delivery_date' => $today,
                'delivered_by' => auth()->user()?->name,
                'status' => 'livre',
                'notes' => 'Livraison liée à la Facture Proforma '.$devis->number,
                'created_by' => auth()->id(),
            ]);

            $delivery->items()->createMany(
                $devis->items->map(fn ($item, int $idx) => [
                    'stock_article_id' => $item->stock_article_id,
                    'position' => $item->position ?: ($idx + 1),
                    'description' => $item->description,
                    'quantity_ordered' => $item->quantity,
                    'quantity_delivered' => $item->quantity,
                    'unit' => $item->unit ?: 'PCE',
                ])->all(),
            );

            return $delivery;
        });

        return redirect()->route('bons-livraison.show', $delivery)
            ->with('success', "Bon de livraison {$delivery->number} généré depuis la proforma {$devis->number}.");
    }

    public function fromOrder(BonCommande $bonCommande): RedirectResponse
    {
        $bonCommande->load('items');

        $delivery = DB::transaction(function () use ($bonCommande): BonLivraison {
            $today = now()->toDateString();
            $delivery = BonLivraison::create([
                'number' => BonLivraison::generateNumber($today),
                'devis_id' => $bonCommande->devis_id,
                'bon_commande_id' => $bonCommande->id,
                'client_id' => $bonCommande->client_id,
                'supplier_name' => $bonCommande->supplier_name,
                'delivery_date' => $today,
                'delivered_by' => auth()->user()?->name,
                'status' => 'livre',
                'notes' => 'Livraison du Bon de Commande '.$bonCommande->number,
                'created_by' => auth()->id(),
            ]);

            $delivery->items()->createMany(
                $bonCommande->items->map(fn ($item, int $idx) => [
                    'stock_article_id' => $item->stock_article_id,
                    'position' => $item->position ?: ($idx + 1),
                    'description' => $item->description,
                    'quantity_ordered' => $item->quantity,
                    'quantity_delivered' => $item->quantity,
                    'unit' => $item->unit ?: 'PCE',
                ])->all(),
            );

            $bonCommande->update(['status' => 'livre']);

            return $delivery;
        });

        return redirect()->route('bons-livraison.show', $delivery)
            ->with('success', "Bon de livraison {$delivery->number} généré depuis le bon de commande {$bonCommande->number}.");
    }

    public function show(BonLivraison $bonLivraison): View
    {
        $bonLivraison->load(['client', 'devis', 'bonCommande', 'items', 'createdBy']);

        return view('bons-livraison.show', ['delivery' => $bonLivraison]);
    }

    public function status(Request $request, BonLivraison $bonLivraison): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(BonLivraison::STATUS_LABELS))],
        ]);

        $bonLivraison->update(['status' => $data['status']]);

        return back()->with('success', 'Statut du bon de livraison mis à jour.');
    }

    public function pdf(BonLivraison $bonLivraison)
    {
        $bonLivraison->load(['client', 'devis', 'bonCommande', 'items', 'createdBy']);

        return Pdf::loadView('bons-livraison.pdf', ['delivery' => $bonLivraison])
            ->setPaper('a4', 'portrait')
            ->download($bonLivraison->number.'.pdf');
    }

    public function destroy(BonLivraison $bonLivraison): RedirectResponse
    {
        $bonLivraison->delete();

        return redirect()->route('bons-livraison.index')->with('success', 'Bon de livraison supprimé.');
    }
}
