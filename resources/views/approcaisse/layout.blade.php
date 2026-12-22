@extends('layouts.app')
@section('eyebrow', 'Gestion Approcaisse')
@section('content')
    @php
        $user = auth()->user();
        $approcaisseMenus = [
            ['approcaisse.dashboard', 'caisses.index', ['caisses.index'], 'Tableau de bord Caisse', [], ''],
            ['approcaisse.supply', 'approvisionnements.index', ['approvisionnements.*'], 'Approvisionnement Caisse', [], ''],
            ['approcaisse.exits', 'caisses.index', [], 'Sorties de caisse', ['type' => 'sortie'], '#operation-form'],
            ['approcaisse.journal', 'rapports.index', ['rapports.*'], 'Historique / Journal de caisse', [], ''],
            ['approcaisse.balance', 'caisses.index', [], 'Solde de caisse', [], '#soldes-caisses'],
        ];
        $currentType = request()->query('type');
    @endphp
    <div class="stock-subnav no-print" role="navigation" aria-label="Sous-menus Gestion Approcaisse">
        @foreach($approcaisseMenus as [$permKey, $routeName, $patterns, $label, $params, $anchor])
            @if($user->canAccessSubmenu($permKey))
                @php
                    $isActive = ! empty($params)
                        ? (request()->routeIs('caisses.index') && $currentType === $params['type'])
                        : (! empty($patterns) && request()->routeIs(...$patterns) && ! ($routeName === 'caisses.index' && $currentType === 'sortie'));
                    $href = route($routeName, $params).$anchor;
                @endphp
                <a href="{{ $href }}" class="stock-subnav-link {{ $isActive ? 'active' : '' }}">
                    {{ $label }}
                </a>
            @endif
        @endforeach
        @if($user->canManageUsers())
            <a href="{{ route('module-permissions.index', 'approcaisse') }}" class="stock-subnav-link {{ request()->routeIs('module-permissions.*') && request()->route('module') === 'approcaisse' ? 'active' : '' }}">
                Droits d’accès
            </a>
        @endif
        <a href="{{ route('guides.show', 'approcaisse') }}" class="stock-subnav-link" title="Ouvrir le guide utilisateur Approcaisse">
            ? Guide
        </a>
    </div>

    @yield('approcaisse_content')
@endsection
