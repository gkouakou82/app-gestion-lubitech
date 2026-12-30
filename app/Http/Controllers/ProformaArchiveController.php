<?php

namespace App\Http\Controllers;

use App\Models\BonCommande;
use App\Models\BonLivraison;
use App\Models\Client;
use App\Models\Devis;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ProformaArchiveController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $type = in_array($request->query('type'), ['proforma', 'commande', 'livraison'], true)
            ? (string) $request->query('type')
            : '';
        $clientId = $request->query('client_id') ? (int) $request->query('client_id') : null;
        $from = trim((string) $request->query('from', ''));
        $to = trim((string) $request->query('to', ''));

        $documents = collect();

        if ($type === '' || $type === 'proforma') {
            $proformas = Devis::with(['client', 'createdBy'])
                ->when($clientId, fn ($query) => $query->where('client_id', $clientId))
                ->when($from !== '', fn ($query) => $query->whereDate('devis_date', '>=', $from))
                ->when($to !== '', fn ($query) => $query->whereDate('devis_date', '<=', $to))
                ->when($q !== '', function ($query) use ($q) {
                    $query->where(function ($sub) use ($q) {
                        $sub->where('number', 'like', "%{$q}%")
                            ->orWhere('reference_client', 'like', "%{$q}%")
                            ->orWhere('affaire_suivi_par', 'like', "%{$q}%")
                            ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$q}%")->orWhere('company', 'like', "%{$q}%"))
                            ->orWhereHas('items', fn ($i) => $i->where('description', 'like', "%{$q}%"));
                    });
                })
                ->latest('devis_date')
                ->latest('id')
                ->limit(200)
                ->get();

            foreach ($proformas as $devis) {
                $documents->push([
                    'type' => 'proforma',
                    'type_label' => 'Facture Proforma',
                    'badge_class' => 'badge-role-admin',
                    'number' => $devis->number,
                    'date' => $devis->devis_date,
                    'sort_key' => $devis->devis_date->format('Y-m-d').'-3-'.str_pad((string) $devis->id, 10, '0', STR_PAD_LEFT),
                    'client' => $devis->client?->name ?? '—',
                    'sub_info' => collect([$devis->client?->company, $devis->reference_client ? 'Réf : '.$devis->reference_client : null])->filter()->implode(' · '),
                    'amount' => (float) $devis->total,
                    'status_label' => Devis::STATUS_LABELS[$devis->status] ?? ucfirst((string) $devis->status),
                    'status_class' => $devis->status === 'accepte' ? 'badge-green' : ($devis->status === 'refuse' ? 'badge-red' : ($devis->status === 'envoye' ? 'badge-orange' : 'badge-gray')),
                    'author' => $devis->affaire_suivi_par ?: ($devis->createdBy?->name ?? '—'),
                    'show_url' => route('devis.show', $devis),
                    'pdf_url' => route('devis.pdf', $devis),
                ]);
            }
        }

        if ($type === '' || $type === 'commande') {
            $orders = BonCommande::with(['client', 'createdBy'])
                ->when($clientId, fn ($query) => $query->where('client_id', $clientId))
                ->when($from !== '', fn ($query) => $query->whereDate('order_date', '>=', $from))
                ->when($to !== '', fn ($query) => $query->whereDate('order_date', '<=', $to))
                ->when($q !== '', function ($query) use ($q) {
                    $query->where(function ($sub) use ($q) {
                        $sub->where('number', 'like', "%{$q}%")
                            ->orWhere('reference_client', 'like', "%{$q}%")
                            ->orWhere('supplier_name', 'like', "%{$q}%")
                            ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$q}%")->orWhere('company', 'like', "%{$q}%"))
                            ->orWhereHas('items', fn ($i) => $i->where('description', 'like', "%{$q}%"));
                    });
                })
                ->latest('order_date')
                ->latest('id')
                ->limit(200)
                ->get();

            foreach ($orders as $order) {
                $documents->push([
                    'type' => 'commande',
                    'type_label' => 'Bon de commande',
                    'badge_class' => 'badge-orange',
                    'number' => $order->number,
                    'date' => $order->order_date,
                    'sort_key' => $order->order_date->format('Y-m-d').'-2-'.str_pad((string) $order->id, 10, '0', STR_PAD_LEFT),
                    'client' => $order->client?->name ?? '—',
                    'sub_info' => collect([$order->supplier_name ? 'Fournisseur : '.$order->supplier_name : null, $order->reference_client ? 'Réf : '.$order->reference_client : null])->filter()->implode(' · '),
                    'amount' => (float) $order->total,
                    'status_label' => BonCommande::STATUS_LABELS[$order->status] ?? ucfirst((string) $order->status),
                    'status_class' => $order->status === 'livre' ? 'badge-green' : ($order->status === 'annule' ? 'badge-red' : 'badge-orange'),
                    'author' => $order->createdBy?->name ?? '—',
                    'show_url' => route('bons-commande.show', $order),
                    'pdf_url' => route('bons-commande.pdf', $order),
                ]);
            }
        }

        if ($type === '' || $type === 'livraison') {
            $deliveries = BonLivraison::with(['client', 'createdBy'])
                ->when($clientId, fn ($query) => $query->where('client_id', $clientId))
                ->when($from !== '', fn ($query) => $query->whereDate('delivery_date', '>=', $from))
                ->when($to !== '', fn ($query) => $query->whereDate('delivery_date', '<=', $to))
                ->when($q !== '', function ($query) use ($q) {
                    $query->where(function ($sub) use ($q) {
                        $sub->where('number', 'like', "%{$q}%")
                            ->orWhere('supplier_name', 'like', "%{$q}%")
                            ->orWhere('delivered_by', 'like', "%{$q}%")
                            ->orWhere('received_by', 'like', "%{$q}%")
                            ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$q}%")->orWhere('company', 'like', "%{$q}%"))
                            ->orWhereHas('items', fn ($i) => $i->where('description', 'like', "%{$q}%"));
                    });
                })
                ->latest('delivery_date')
                ->latest('id')
                ->limit(200)
                ->get();

            foreach ($deliveries as $delivery) {
                $documents->push([
                    'type' => 'livraison',
                    'type_label' => 'Bon de livraison',
                    'badge_class' => 'badge-green',
                    'number' => $delivery->number,
                    'date' => $delivery->delivery_date,
                    'sort_key' => $delivery->delivery_date->format('Y-m-d').'-1-'.str_pad((string) $delivery->id, 10, '0', STR_PAD_LEFT),
                    'client' => $delivery->client?->name ?? '—',
                    'sub_info' => collect([$delivery->supplier_name ? 'Fournisseur : '.$delivery->supplier_name : null, $delivery->received_by ? 'Reçu par : '.$delivery->received_by : null])->filter()->implode(' · '),
                    'amount' => null,
                    'status_label' => BonLivraison::STATUS_LABELS[$delivery->status] ?? ucfirst((string) $delivery->status),
                    'status_class' => $delivery->status === 'livre' ? 'badge-green' : ($delivery->status === 'annule' ? 'badge-red' : 'badge-orange'),
                    'author' => $delivery->delivered_by ?: ($delivery->createdBy?->name ?? '—'),
                    'show_url' => route('bons-livraison.show', $delivery),
                    'pdf_url' => route('bons-livraison.pdf', $delivery),
                ]);
            }
        }

        /** @var Collection<int, array<string, mixed>> $sorted */
        $sorted = $documents->sortByDesc('sort_key')->values();

        return view('proforma.archives', [
            'documents' => $sorted,
            'clients' => Client::orderBy('name')->get(['id', 'name', 'company']),
            'counts' => [
                'total' => $sorted->count(),
                'proforma' => $sorted->where('type', 'proforma')->count(),
                'commande' => $sorted->where('type', 'commande')->count(),
                'livraison' => $sorted->where('type', 'livraison')->count(),
            ],
            'filters' => [
                'q' => $q,
                'type' => $type,
                'client_id' => $clientId,
                'from' => $from,
                'to' => $to,
            ],
        ]);
    }
}
