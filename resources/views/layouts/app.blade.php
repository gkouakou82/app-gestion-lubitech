<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0A2A5E">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/icons/icon-192.png') }}">
    <title>@yield('title', 'Accueil') — {{ $siteSettings->app_name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" id="main-sidebar">
        <div class="sidebar-header-row">
            <a href="{{ route('dashboard') }}" class="brand" title="{{ $siteSettings->app_name }}" aria-label="{{ $siteSettings->app_name }}">@if($companyLogoUrl)<img src="{{ $companyLogoUrl }}" alt="Logo {{ $siteSettings->app_name }}" class="brand-logo-img">@else<span class="brand-mark">{{ mb_substr($siteSettings->app_name, 0, 1) }}</span>@endif</a>
            <button type="button" class="mobile-nav-toggle" aria-label="Ouvrir le menu" aria-expanded="false" onclick="const s = document.getElementById('main-sidebar'); const open = s.classList.toggle('is-open'); this.setAttribute('aria-expanded', open ? 'true' : 'false'); this.textContent = open ? '✕' : '☰';">☰</button>
        </div>
        <div class="nav-caption">Espace de travail</div>
        @php
            $user = auth()->user();
            $modules = $moduleSettings ?? \App\Models\ModuleSetting::allModules();
            $proformaMod = $modules->get('proforma');
            $approcaisseMod = $modules->get('approcaisse');
            $stockMod = $modules->get('stock');
            $visitesMod = $modules->get('visites');
            $canAccessProforma = ($proformaMod?->is_enabled ?? true) && $user->canAccessModule('proforma');
            $canAccessApprocaisse = ($approcaisseMod?->is_enabled ?? true) && $user->canAccessModule('approcaisse');
            $canAccessStock = ($stockMod?->is_enabled ?? true) && $user->hasStockPermission('view') && $user->canAccessModule('stock');
            $canAccessVisites = ($visitesMod?->is_enabled ?? true) && $user->canAccessModule('visites');
            $orderedModuleKeys = $modules->keys()->all();
            $adminNavigation = [];
            if ($user->canManageUsers()) {
                $adminNavigation[] = ['admin.dashboard', ['admin.*'], '⚙', 'Admin', true];
                $adminNavigation[] = ['users.index', ['users.*'], '♧', 'Utilisateurs', true];
            }
        @endphp
        <nav class="sidebar-nav" aria-label="Navigation principale">
            <a
                href="{{ route('dashboard') }}"
                class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
                aria-label="Dashboard"
                title="Dashboard"
            >
                <span class="nav-icon">⌂</span><span class="nav-label">Dashboard</span>
            </a>

            @foreach($orderedModuleKeys as $modKey)
                @if($modKey === 'proforma')
                    @if($canAccessProforma)
                        <div class="nav-dropdown">
                            <a
                                href="{{ $user->firstAccessibleRouteForModule('proforma') ?? route('proforma.dashboard') }}"
                                class="nav-link {{ request()->routeIs('proforma.*', 'devis.index', 'devis.create', 'devis.show', 'devis.edit', 'bons-commande.*', 'bons-livraison.*', 'clients.*', 'products.*') || (request()->routeIs('module-permissions.*') && request()->route('module') === 'proforma') ? 'active' : '' }}"
                                aria-haspopup="true"
                            >
                                <span class="nav-icon">▤</span><span class="nav-label">{{ $proformaMod?->label ?? 'Gestion de Proforma' }}</span>
                            </a>
                            <div class="nav-dropdown-menu" role="menu">
                                @if($user->canAccessSubmenu('proforma.dashboard'))<a href="{{ route('proforma.dashboard') }}" class="nav-dropdown-item {{ request()->routeIs('proforma.dashboard') ? 'active' : '' }}" role="menuitem">Tableau de bord Proforma</a>@endif
                                @if($user->canAccessSubmenu('proforma.create'))<a href="{{ route('devis.create') }}" class="nav-dropdown-item {{ request()->routeIs('devis.create') ? 'active' : '' }}" role="menuitem">Nouvelle Proforma</a>@endif
                                @if($user->canAccessSubmenu('proforma.list'))<a href="{{ route('devis.index') }}" class="nav-dropdown-item {{ request()->routeIs('devis.index', 'devis.show', 'devis.edit') ? 'active' : '' }}" role="menuitem">Liste des Proformas</a>@endif
                                @if($user->canAccessSubmenu('proforma.orders'))<a href="{{ route('bons-commande.index') }}" class="nav-dropdown-item {{ request()->routeIs('bons-commande.*') ? 'active' : '' }}" role="menuitem">Bons de commande</a>@endif
                                @if($user->canAccessSubmenu('proforma.deliveries'))<a href="{{ route('bons-livraison.index') }}" class="nav-dropdown-item {{ request()->routeIs('bons-livraison.*') ? 'active' : '' }}" role="menuitem">Bons de livraison</a>@endif
                                @if($user->canAccessSubmenu('proforma.list'))<a href="{{ route('proforma.archives') }}" class="nav-dropdown-item {{ request()->routeIs('proforma.archives') ? 'active' : '' }}" role="menuitem">Archives &amp; Recherche</a>@endif
                                @if($user->canAccessSubmenu('proforma.clients'))<a href="{{ route('clients.index') }}" class="nav-dropdown-item {{ request()->routeIs('clients.*') ? 'active' : '' }}" role="menuitem">Clients</a>@endif
                                @if($user->canAccessSubmenu('proforma.products'))<a href="{{ route('products.index') }}" class="nav-dropdown-item {{ request()->routeIs('products.*') ? 'active' : '' }}" role="menuitem">Produits / Articles</a>@endif
                                @if($user->canManageUsers())
                                    <div style="border-top:1px solid #edf0f5;margin:4px 0"></div>
                                    <a href="{{ route('module-permissions.index', 'proforma') }}" class="nav-dropdown-item {{ request()->routeIs('module-permissions.*') && request()->route('module') === 'proforma' ? 'active' : '' }}" role="menuitem">Droits d’accès Proforma</a>
                                @endif
                            </div>
                        </div>
                    @elseif($proformaMod?->is_enabled ?? true)
                        <a aria-disabled="true" tabindex="-1" class="nav-link nav-link-disabled" aria-label="{{ $proformaMod?->label ?? 'Gestion de Proforma' }}" title="Accès non autorisé">
                            <span class="nav-icon">▤</span><span class="nav-label">{{ $proformaMod?->label ?? 'Gestion de Proforma' }}</span>
                        </a>
                    @endif
                @elseif($modKey === 'approcaisse')
                    @if($canAccessApprocaisse)
                        <div class="nav-dropdown">
                            <a
                                href="{{ $user->firstAccessibleRouteForModule('approcaisse') ?? route('caisses.index') }}"
                                class="nav-link {{ request()->routeIs('caisses.*', 'caisse-transactions.*', 'categories-caisse.*', 'approvisionnements.*', 'devis.to-collect', 'rapports.*') || (request()->routeIs('module-permissions.*') && request()->route('module') === 'approcaisse') ? 'active' : '' }}"
                                aria-haspopup="true"
                            >
                                <span class="nav-icon">◉</span><span class="nav-label">{{ $approcaisseMod?->label ?? 'Gestion Approcaisse' }}</span>
                            </a>
                            <div class="nav-dropdown-menu" role="menu">
                                @if($user->canAccessSubmenu('approcaisse.dashboard'))<a href="{{ route('caisses.index') }}" class="nav-dropdown-item {{ request()->routeIs('caisses.index') && ! request()->query('type') && request()->query('view') !== 'solde' ? 'active' : '' }}" role="menuitem">Tableau de bord Caisse</a>@endif
                                @if($user->canAccessSubmenu('approcaisse.supply'))<a href="{{ route('approvisionnements.index') }}" class="nav-dropdown-item {{ request()->routeIs('approvisionnements.*') ? 'active' : '' }}" role="menuitem">Approvisionnement Caisse</a>@endif
                                @if($user->canAccessSubmenu('approcaisse.exits'))<a href="{{ route('caisses.index', ['type' => 'sortie']) }}#operation-form" class="nav-dropdown-item {{ request()->routeIs('caisses.index') && request()->query('type') === 'sortie' ? 'active' : '' }}" role="menuitem">Sorties de caisse</a>@endif
                                @if($user->canAccessSubmenu('approcaisse.journal'))<a href="{{ route('rapports.history') }}" class="nav-dropdown-item {{ request()->routeIs('rapports.history') ? 'active' : '' }}" role="menuitem">Historique de caisse</a>@endif
                                @if($user->canAccessSubmenu('approcaisse.journal'))<a href="{{ route('rapports.index') }}" class="nav-dropdown-item {{ request()->routeIs('rapports.index', 'rapports.pdf') ? 'active' : '' }}" role="menuitem">Journal de caisse</a>@endif
                                @if($user->canAccessSubmenu('approcaisse.balance'))<a href="{{ route('caisses.index', ['view' => 'solde']) }}#soldes-caisses" class="nav-dropdown-item {{ request()->routeIs('caisses.index') && request()->query('view') === 'solde' ? 'active' : '' }}" role="menuitem">Solde de caisse</a>@endif
                                @if($user->canManageUsers())
                                    <div style="border-top:1px solid #edf0f5;margin:4px 0"></div>
                                    <a href="{{ route('module-permissions.index', 'approcaisse') }}" class="nav-dropdown-item {{ request()->routeIs('module-permissions.*') && request()->route('module') === 'approcaisse' ? 'active' : '' }}" role="menuitem">Droits d’accès Approcaisse</a>
                                @endif
                            </div>
                        </div>
                    @elseif($approcaisseMod?->is_enabled ?? true)
                        <a aria-disabled="true" tabindex="-1" class="nav-link nav-link-disabled" aria-label="{{ $approcaisseMod?->label ?? 'Gestion Approcaisse' }}" title="Accès non autorisé">
                            <span class="nav-icon">◉</span><span class="nav-label">{{ $approcaisseMod?->label ?? 'Gestion Approcaisse' }}</span>
                        </a>
                    @endif
                @elseif($modKey === 'stock')
                    @if($canAccessStock)
                        <div class="nav-dropdown">
                            <a
                                href="{{ $user->firstAccessibleRouteForModule('stock') ?? route('stock.dashboard') }}"
                                class="nav-link {{ request()->routeIs('stock.*', 'produits.*', 'mouvements-stock.*') || (request()->routeIs('module-permissions.*') && request()->route('module') === 'stock') ? 'active' : '' }}"
                                aria-haspopup="true"
                            >
                                <span class="nav-icon">◫</span><span class="nav-label">{{ $stockMod?->label ?? 'Gestion de stock' }}</span>
                            </a>
                            <div class="nav-dropdown-menu" role="menu">
                                @if($user->canAccessSubmenu('stock.dashboard'))<a href="{{ route('stock.dashboard') }}" class="nav-dropdown-item {{ request()->routeIs('stock.dashboard') ? 'active' : '' }}" role="menuitem">Tableau de bord du stock</a>@endif
                                @if($user->canAccessSubmenu('stock.articles'))<a href="{{ route('stock.articles.index') }}" class="nav-dropdown-item {{ request()->routeIs('stock.articles.*') ? 'active' : '' }}" role="menuitem">Articles et produits</a>@endif
                                @if($user->canAccessSubmenu('stock.state'))<a href="{{ route('stock.state.index') }}" class="nav-dropdown-item {{ request()->routeIs('stock.state.*') ? 'active' : '' }}" role="menuitem">État du stock</a>@endif
                                @if($user->canAccessSubmenu('stock.entries'))<a href="{{ route('stock.entries.index') }}" class="nav-dropdown-item {{ request()->routeIs('stock.entries.*') ? 'active' : '' }}" role="menuitem">Entrées de stock</a>@endif
                                @if($user->canAccessSubmenu('stock.exits'))<a href="{{ route('stock.exits.index') }}" class="nav-dropdown-item {{ request()->routeIs('stock.exits.*') ? 'active' : '' }}" role="menuitem">Sorties de stock</a>@endif
                                @if($user->canAccessSubmenu('stock.alerts'))<a href="{{ route('stock.alerts.index') }}" class="nav-dropdown-item {{ request()->routeIs('stock.alerts.*') ? 'active' : '' }}" role="menuitem">Alertes de stock</a>@endif
                                @if($user->canAccessSubmenu('stock.reports'))<a href="{{ route('stock.reports.index') }}" class="nav-dropdown-item {{ request()->routeIs('stock.reports.*') ? 'active' : '' }}" role="menuitem">Rapports &amp; statistiques</a>@endif
                                @if($user->canManageQuotes() && ($user->canAccessSubmenu('stock.articles') || $user->canAccessSubmenu('stock.history')))
                                    <div style="border-top:1px solid #edf0f5;margin:4px 0"></div>
                                    @if($user->canAccessSubmenu('stock.articles'))<a href="{{ route('produits.index') }}" class="nav-dropdown-item {{ request()->routeIs('produits.*') ? 'active' : '' }}" role="menuitem">Produits (rapide)</a>@endif
                                    @if($user->canAccessSubmenu('stock.history'))<a href="{{ route('mouvements-stock.index') }}" class="nav-dropdown-item {{ request()->routeIs('mouvements-stock.*') ? 'active' : '' }}" role="menuitem">Mouvements (rapide)</a>@endif
                                @endif
                                @if($user->canManageUsers())
                                    <div style="border-top:1px solid #edf0f5;margin:4px 0"></div>
                                    <a href="{{ route('module-permissions.index', 'stock') }}" class="nav-dropdown-item {{ request()->routeIs('module-permissions.*') && request()->route('module') === 'stock' ? 'active' : '' }}" role="menuitem">Droits d’accès Stock</a>
                                @endif
                            </div>
                        </div>
                    @elseif($stockMod?->is_enabled ?? true)
                        <a aria-disabled="true" tabindex="-1" class="nav-link nav-link-disabled" aria-label="{{ $stockMod?->label ?? 'Gestion de stock' }}" title="Accès non autorisé">
                            <span class="nav-icon">◫</span><span class="nav-label">{{ $stockMod?->label ?? 'Gestion de stock' }}</span>
                        </a>
                    @endif
                @elseif($modKey === 'visites')
                    @if($canAccessVisites)
                        <div class="nav-dropdown">
                            <a
                                href="{{ route('visites.index') }}"
                                class="nav-link {{ request()->routeIs('visites.*') || (request()->routeIs('module-permissions.*') && request()->route('module') === 'visites') ? 'active' : '' }}"
                                aria-haspopup="true"
                            >
                                <span class="nav-icon">◎</span><span class="nav-label">{{ $visitesMod?->label ?? 'Gestion des Visites Clients' }}</span>
                            </a>
                            <div class="nav-dropdown-menu" role="menu">
                                @if($user->canAccessSubmenu('visites.dashboard') || $user->canAccessSubmenu('visites.list'))<a href="{{ route('visites.index') }}" class="nav-dropdown-item {{ request()->routeIs('visites.index') ? 'active' : '' }}" role="menuitem">Tableau de bord &amp; Liste des visites</a>@endif
                                @if($user->canSubmenuAction('visites.create', 'creer') || $user->canSubmenuAction('visites.list', 'creer'))<a href="{{ route('visites.create') }}" class="nav-dropdown-item {{ request()->routeIs('visites.create') ? 'active' : '' }}" role="menuitem">+ Nouvelle Visite</a>@endif
                                @if($user->canManageUsers())
                                    <div style="border-top:1px solid #edf0f5;margin:4px 0"></div>
                                    <a href="{{ route('admin.permissions.index') }}" class="nav-dropdown-item" role="menuitem">Droits d’accès Visites</a>
                                @endif
                            </div>
                        </div>
                    @elseif($visitesMod?->is_enabled ?? true)
                        <a aria-disabled="true" tabindex="-1" class="nav-link nav-link-disabled" aria-label="{{ $visitesMod?->label ?? 'Gestion des Visites Clients' }}" title="Accès non autorisé">
                            <span class="nav-icon">◎</span><span class="nav-label">{{ $visitesMod?->label ?? 'Gestion des Visites Clients' }}</span>
                        </a>
                    @endif
                @endif
            @endforeach

            @foreach($adminNavigation as [$route, $activeRoutes, $icon, $label, $enabled])
                <a
                    href="{{ route($route) }}"
                    class="nav-link {{ request()->routeIs(...$activeRoutes) ? 'active' : '' }}"
                    aria-label="{{ $label }}"
                    title="{{ $label }}"
                >
                    <span class="nav-icon">{{ $icon }}</span><span class="nav-label">{{ $label }}</span>
                </a>
            @endforeach
        </nav>
        <div class="sidebar-footer">
            <div class="sidebar-user">
                <div class="table-primary" style="color:#fff">{{ auth()->user()->name }}</div>
                <small>{{ auth()->user()->email }}</small>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="logout-form">
                @csrf
                <button class="nav-link logout-link" aria-label="Déconnexion" title="Déconnexion">
                    <span class="nav-icon">↪</span><span class="nav-label">Déconnexion</span>
                </button>
            </form>
        </div>
    </aside>
    <main class="main-area">
        <header class="topbar">
            <div style="font-size:12px;font-weight:650;color:#68758a">@yield('eyebrow', $siteSettings->company_tagline ?: 'Gestion commerciale')</div>
            <div style="display:flex;align-items:center;gap:14px">
                @php
                    $isOnCaisseRoute = request()->routeIs('caisses.*', 'caisse-transactions.*', 'categories-caisse.*', 'approvisionnements.*', 'rapports.*');
                    $contextualGuideModule = null;
                    if ($isOnCaisseRoute && $canAccessApprocaisse) {
                        $contextualGuideModule = 'approcaisse';
                    } elseif ($canAccessProforma) {
                        $contextualGuideModule = 'proforma';
                    } elseif ($canAccessApprocaisse) {
                        $contextualGuideModule = 'approcaisse';
                    }
                @endphp
                @if($contextualGuideModule)
                    <a
                        href="{{ route('guides.show', $contextualGuideModule) }}"
                        class="btn btn-secondary btn-small no-print {{ request()->routeIs('guides.*') ? 'active' : '' }}"
                        style="display:inline-flex;align-items:center;gap:6px;padding:6px 11px;font-size:12px;font-weight:700;border-color:#cbd5e1;color:#0A2A5E"
                        title="Ouvrir le guide utilisateur"
                    >
                        <span style="display:inline-flex;align-items:center;justify-content:center;width:16px;height:16px;border-radius:999px;background:#0A2A5E;color:#fff;font-size:11px;font-weight:800">?</span>
                        <span>Aide</span>
                    </a>
                @endif
                <span class="topbar-date" style="font-size:12px;color:#8995a8">{{ now()->translatedFormat('l d F Y') }}</span>
                @include('components.account-switcher')
            </div>
        </header>
        <section class="content">
            @if(session('success')) <div class="flash">{{ session('success') }}</div> @endif
            @if(session('error')) <div class="flash flash-error">{{ session('error') }}</div> @endif
            @if($errors->any())
                <div class="flash flash-error">
                    <strong>Vérifiez les informations saisies.</strong>
                    <ul style="margin:7px 0 0;padding-left:18px">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
        </section>
    </main>
</div>
</body>
</html>
