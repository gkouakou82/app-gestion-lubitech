@extends('layouts.app')
@section('eyebrow', 'Gestion de stock')
@section('content')
    @php
        $user = auth()->user();
        $subMenus = [
            ['stock.dashboard', 'stock.dashboard', ['stock.dashboard'], 'Tableau de bord', true, null],
            ['stock.articles', 'stock.articles.index', ['stock.articles.*'], 'Articles', true, null],
            ['stock.categories', 'stock.categories.index', ['stock.categories.*'], 'Catégories', true, null],
            ['stock.state', 'stock.state.index', ['stock.state.*'], 'État du stock', true, null],
            ['stock.entries', 'stock.entries.index', ['stock.entries.*'], 'Entrées', true, null],
            ['stock.exits', 'stock.exits.index', ['stock.exits.*'], 'Sorties', true, null],
            ['stock.returns', 'stock.returns.index', ['stock.returns.*'], 'Retours', true, null],
            ['stock.suppliers', 'stock.suppliers.index', ['stock.suppliers.*'], 'Fournisseurs', true, null],
            ['stock.inventories', 'stock.inventories.index', ['stock.inventories.*'], 'Inventaires', true, null],
            ['stock.alerts', 'stock.alerts.index', ['stock.alerts.*'], 'Alertes', true, $stockAlertCount ?? 0],
            ['stock.history', 'stock.history.index', ['stock.history.*'], 'Historique', true, null],
            ['stock.reports', 'stock.reports.index', ['stock.reports.*'], 'Rapports', true, null],
            ['stock.settings', 'stock.settings.index', ['stock.settings.*'], 'Paramètres', $user->hasStockPermission('manage_settings'), null],
        ];
    @endphp
    <div class="stock-subnav" role="navigation" aria-label="Sous-menus Gestion de stock">
        @foreach($subMenus as [$permKey, $routeName, $patterns, $label, $allowed, $badgeCount])
            @if($allowed && $user->canAccessSubmenu($permKey))
                <a href="{{ route($routeName) }}" class="stock-subnav-link {{ request()->routeIs(...$patterns) ? 'active' : '' }}">
                    <span>{{ $label }}</span>
                    @if($badgeCount !== null && $badgeCount > 0)
                        <span class="stock-subnav-badge">{{ $badgeCount }}</span>
                    @endif
                </a>
            @endif
        @endforeach
        @if($user->canManageUsers())
            <a href="{{ route('module-permissions.index', 'stock') }}" class="stock-subnav-link {{ request()->routeIs('module-permissions.*') && request()->route('module') === 'stock' ? 'active' : '' }}">
                Droits d’accès
            </a>
        @endif
    </div>

    @yield('stock_content')
@endsection
