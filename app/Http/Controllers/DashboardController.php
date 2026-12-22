<?php

namespace App\Http\Controllers;

use App\Models\BonCommande;
use App\Models\BonLivraison;
use App\Models\Client;
use App\Models\Devis;
use App\Models\Product;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = auth()->user();
        $canManageQuotes = $user->canManageQuotes();

        $recentQuotes = $canManageQuotes
            ? Devis::with(['client', 'createdBy'])->latest()->take(5)->get()
            : collect();

        $recentOrders = $canManageQuotes
            ? BonCommande::with(['client', 'createdBy'])->latest('order_date')->latest('id')->take(5)->get()
            : collect();

        return view('dashboard', [
            'canManageQuotes' => $canManageQuotes,
            'totalClients' => $canManageQuotes ? Client::count() : null,
            'totalProducts' => $canManageQuotes ? Product::count() : null,
            'totalQuotes' => $canManageQuotes ? Devis::count() : null,
            'totalOrders' => $canManageQuotes ? BonCommande::count() : null,
            'totalDeliveries' => $canManageQuotes ? BonLivraison::count() : null,
            'recentQuotes' => $recentQuotes,
            'recentOrders' => $recentOrders,
        ]);
    }
}
