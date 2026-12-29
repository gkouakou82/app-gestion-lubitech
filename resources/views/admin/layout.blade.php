<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Administration') — {{ $siteSettings->app_name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="admin-shell">
    <aside class="admin-sidebar" id="admin-sidebar">
        <div class="sidebar-header-row">
            <a href="{{ route('admin.dashboard') }}" class="admin-brand">
                @if($companyLogoUrl)
                    <img src="{{ $companyLogoUrl }}" alt="Logo {{ $siteSettings->app_name }}" class="brand-logo-img">
                @else
                    <span class="brand-mark">{{ mb_substr($siteSettings->app_name, 0, 1) }}</span>
                @endif
                <div class="admin-brand-text">
                    <span>{{ $siteSettings->app_name }}</span>
                    <small>Administration</small>
                </div>
            </a>
            <button type="button" class="mobile-nav-toggle" aria-label="Ouvrir le menu administration" aria-expanded="false" onclick="const s = document.getElementById('admin-sidebar'); const open = s.classList.toggle('is-open'); this.setAttribute('aria-expanded', open ? 'true' : 'false'); this.textContent = open ? '✕' : '☰';">☰</button>
        </div>

        <div class="admin-nav-caption">Gestion du site</div>
        <nav class="admin-nav" aria-label="Navigation administration">
            <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <span class="nav-icon">⌂</span><span>Dashboard</span>
            </a>
            <a href="{{ route('admin.settings') }}" class="nav-link {{ request()->routeIs('admin.settings*') ? 'active' : '' }}">
                <span class="nav-icon">⚙</span><span>Paramètres</span>
            </a>
            <a href="{{ route('admin.modules.index') }}" class="nav-link {{ request()->routeIs('admin.modules.*') ? 'active' : '' }}">
                <span class="nav-icon">◫</span><span>Gestion des modules</span>
            </a>
            <a href="{{ route('admin.users') }}" class="nav-link {{ request()->routeIs('admin.users') ? 'active' : '' }}">
                <span class="nav-icon">♧</span><span>Utilisateurs</span>
            </a>
            <a href="{{ route('admin.permissions.index') }}" class="nav-link {{ request()->routeIs('admin.permissions.*') ? 'active' : '' }}">
                <span class="nav-icon">⛨</span><span>Autorisations / Droits</span>
            </a>
            <a href="{{ route('admin.ips.index') }}" class="nav-link {{ request()->routeIs('admin.ips.*') ? 'active' : '' }}">
                <span class="nav-icon">🛡</span><span>Sécurité IPS</span>
            </a>
            <a href="{{ route('admin.imports.index') }}" class="nav-link {{ request()->routeIs('admin.imports.*') ? 'active' : '' }}">
                <span class="nav-icon">📥</span><span>Import Clients / Fournisseurs</span>
            </a>
            <a href="{{ route('dashboard') }}" class="nav-link">
                <span class="nav-icon">↗</span><span>Voir le site</span>
            </a>
        </nav>

        <div class="admin-sidebar-footer">
            <div class="admin-sidebar-user">
                <div class="table-primary" style="color:#fff">{{ auth()->user()->name }}</div>
                <small>{{ auth()->user()->email }}</small>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="logout-form">
                @csrf
                <button class="nav-link logout-link" style="width:100%" aria-label="Déconnexion">
                    <span class="nav-icon">↪</span><span>Déconnexion</span>
                </button>
            </form>
        </div>
    </aside>

    <main class="admin-main">
        <header class="topbar">
            <div style="display:flex;align-items:center;gap:10px">
                <span style="font-size:12px;font-weight:700;color:#055283">@yield('eyebrow', 'Espace administration')</span>
            </div>
            <div style="display:flex;align-items:center;gap:14px">
                <span class="topbar-date" style="font-size:12px;color:#8995a8">{{ now()->translatedFormat('l d F Y') }}</span>
                <span class="badge badge-role-admin">Admin</span>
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
