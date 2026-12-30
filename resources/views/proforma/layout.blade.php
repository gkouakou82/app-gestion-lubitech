@extends('layouts.app')
@section('eyebrow', 'Gestion de Proforma')
@section('content')
    @php
        $user = auth()->user();
        $proformaMenus = [
            ['proforma.dashboard', 'proforma.dashboard', ['proforma.dashboard'], 'Tableau de bord Proforma'],
            ['proforma.create', 'devis.create', ['devis.create'], 'Nouvelle Proforma'],
            ['proforma.list', 'devis.index', ['devis.index', 'devis.show', 'devis.edit'], 'Liste des Proformas'],
            ['proforma.orders', 'bons-commande.index', ['bons-commande.*'], 'Bons de commande'],
            ['proforma.deliveries', 'bons-livraison.index', ['bons-livraison.*'], 'Bons de livraison'],
            ['proforma.list', 'proforma.archives', ['proforma.archives'], 'Archives & Recherche'],
            ['proforma.clients', 'clients.index', ['clients.*'], 'Clients'],
            ['proforma.products', 'products.index', ['products.*'], 'Produits / Articles'],
        ];
    @endphp
    @if($user->canAccessModule('proforma'))
        <div class="stock-subnav no-print" role="navigation" aria-label="Sous-menus Gestion de Proforma">
            @foreach($proformaMenus as [$permKey, $routeName, $patterns, $label])
                @if($user->canAccessSubmenu($permKey))
                    <a href="{{ route($routeName) }}" class="stock-subnav-link {{ request()->routeIs(...$patterns) ? 'active' : '' }}">
                        {{ $label }}
                    </a>
                @endif
            @endforeach
            @if($user->canAccessSubmenu('stock.suppliers'))
                <a href="{{ route('stock.suppliers.index') }}" class="stock-subnav-link {{ request()->routeIs('stock.suppliers.*') ? 'active' : '' }}">
                    Fournisseurs
                </a>
            @endif
            @if($user->canManageUsers())
                <a href="{{ route('module-permissions.index', 'proforma') }}" class="stock-subnav-link {{ request()->routeIs('module-permissions.*') && request()->route('module') === 'proforma' ? 'active' : '' }}">
                    Droits d’accès
                </a>
            @endif
            <a href="{{ route('guides.show', 'proforma') }}" class="stock-subnav-link" title="Ouvrir le guide utilisateur Proforma">
                ? Guide
            </a>
        </div>
    @endif

    @yield('proforma_content')
@endsection
