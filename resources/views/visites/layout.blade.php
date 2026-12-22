@extends('layouts.app')
@section('eyebrow', 'Gestion des Visites Clients')
@section('content')
    @php
        $user = auth()->user();
    @endphp
    <div class="stock-subnav no-print" role="navigation" aria-label="Sous-menus Gestion des Visites Clients">
        @if($user->canAccessSubmenu('visites.dashboard') || $user->canAccessSubmenu('visites.list'))
            <a href="{{ route('visites.index') }}" class="stock-subnav-link {{ request()->routeIs('visites.index', 'visites.show', 'visites.edit', 'visites.client') ? 'active' : '' }}">
                Tableau de bord &amp; Liste des visites
            </a>
        @endif
        @if($user->canSubmenuAction('visites.create', 'creer') || $user->canSubmenuAction('visites.list', 'creer'))
            <a href="{{ route('visites.create') }}" class="stock-subnav-link {{ request()->routeIs('visites.create') ? 'active' : '' }}">
                + Nouvelle Visite
            </a>
        @endif
        @if($user->canManageUsers())
            <a href="{{ route('admin.permissions.index') }}" class="stock-subnav-link">
                Droits d’accès
            </a>
        @endif
    </div>

    @yield('visites_content')
@endsection
