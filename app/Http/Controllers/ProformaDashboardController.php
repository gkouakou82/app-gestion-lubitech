<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Devis;
use App\Models\Product;
use Illuminate\View\View;

class ProformaDashboardController extends Controller
{
    public function __invoke(): View
    {
        $totalProformas = Devis::count();
        $totalAmountHt = (float) Devis::sum('subtotal');
        $totalAmountTtc = (float) Devis::sum('total');

        $draftCount = Devis::where('status', 'brouillon')->count();
        $validatedCount = Devis::where('status', 'accepte')->whereDoesntHave('transaction')->count();
        $paidCount = Devis::whereHas('transaction')->count();
        $sentCount = Devis::where('status', 'envoye')->count();

        $latestProformas = Devis::with(['client', 'createdBy', 'transaction'])
            ->latest()
            ->take(5)
            ->get();

        return view('proforma.dashboard', [
            'totalProformas' => $totalProformas,
            'totalAmountHt' => $totalAmountHt,
            'totalAmountTtc' => $totalAmountTtc,
            'draftCount' => $draftCount,
            'validatedCount' => $validatedCount,
            'paidCount' => $paidCount,
            'sentCount' => $sentCount,
            'clientsCount' => Client::count(),
            'productsCount' => Product::count(),
            'latestProformas' => $latestProformas,
        ]);
    }
}
