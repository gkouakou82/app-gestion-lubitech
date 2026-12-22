<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion — {{ $siteSettings->app_name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="split-auth-body">
    @php
        $isAddingAccount = ! empty($addingAccount);
        $oldEmailPrefix = old('email') ? preg_replace('/@lubitech-ci\.com$/i', '', old('email')) : '';
        $loginBgFile = file_exists(public_path('images/login-office-lubitech.jpg'))
            ? 'images/login-office-lubitech.jpg'
            : (file_exists(public_path('images/login-industry-bg.jpg')) ? 'images/login-industry-bg.jpg' : null);
    @endphp

    <div class="split-auth-shell">
        {{-- Colonne gauche : Photo de bureau moderne à l'effigie LUBITECH --}}
        <div class="split-auth-left split-auth-left-industry" id="industry-stage">
            @if($loginBgFile)
                <img
                    src="{{ asset($loginBgFile) }}?v={{ filemtime(public_path($loginBgFile)) }}"
                    alt=""
                    class="office-stage-img"
                    aria-hidden="true"
                >
            @endif
        </div>

        <style>
            .split-auth-shell {
                min-height: 100vh;
                height: 100vh;
                overflow: hidden;
            }
            @media (min-width: 960px) {
                .split-auth-shell {
                    display: grid;
                    grid-template-columns: minmax(0, 1fr) 420px;
                }
            }
            .split-auth-left-industry {
                overflow: hidden;
                position: relative;
                min-height: 100vh;
                background: #e9e4dc;
            }
            .split-auth-right {
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 32px 28px;
                background: #ffffff;
            }
            .split-auth-right-inner {
                width: 100%;
                max-width: 400px;
                margin: 0 auto;
            }
            .split-auth-card {
                width: 100%;
                padding: 34px 30px;
                border-radius: 16px;
                box-shadow: 0 14px 36px rgba(10, 42, 94, 0.08);
            }
            .split-auth-header {
                margin-bottom: 22px;
            }
            .office-stage-img {
                position: absolute;
                inset: 0;
                width: 100%;
                height: 100%;
                display: block;
                object-fit: cover;
                object-position: right center;
            }
        </style>

        {{-- Colonne droite : Fond blanc + Carte formulaire centrée --}}
        <div class="split-auth-right">
            <div class="split-auth-right-inner">
                <form method="POST" action="{{ $isAddingAccount ? route('accounts.store') : route('login.store') }}" class="split-auth-card">
                    @csrf
                    <div class="split-auth-header">
                        @if($isAddingAccount)
                            <h1>Ouvrir un autre compte</h1>
                            <p>Compte actif conservé : <strong>{{ auth()->user()->name }}</strong></p>
                        @else
                            <h1>{{ $siteSettings->login_title ?: $siteSettings->app_name }}</h1>
                            <p>{{ $siteSettings->login_subtitle ?: 'Connectez-vous à votre espace @lubitech-ci.com' }}</p>
                        @endif
                    </div>

                    @if(session('success'))<div class="flash">{{ session('success') }}</div>@endif
                    @if(session('error'))<div class="flash flash-error">{{ session('error') }}</div>@endif
                    @if($errors->any())<div class="flash flash-error">{{ $errors->first() }}</div>@endif

                    <div class="split-auth-field">
                        <div class="email-domain-group split-auth-input-group">
                            <input
                                id="email"
                                name="email"
                                type="text"
                                class="input"
                                value="{{ $oldEmailPrefix }}"
                                placeholder="Adresse e-mail"
                                aria-label="Adresse e-mail"
                                required
                                autofocus
                                autocomplete="username"
                                oninput="this.nextElementSibling.style.display = this.value.includes('@') ? 'none' : 'inline-flex'"
                            >
                            <span class="email-domain-suffix" style="{{ str_contains($oldEmailPrefix, '@') ? 'display:none' : '' }}">@lubitech-ci.com</span>
                        </div>
                    </div>

                    <div class="split-auth-field split-auth-password-wrap">
                        <input
                            id="password"
                            name="password"
                            type="password"
                            class="input split-auth-input"
                            placeholder="Mot de passe"
                            aria-label="Mot de passe"
                            required
                            autocomplete="current-password"
                        >
                        <button
                            type="button"
                            class="split-auth-eye-btn"
                            aria-label="Afficher ou masquer le mot de passe"
                            onclick="const p = document.getElementById('password'); const show = p.type === 'password'; p.type = show ? 'text' : 'password'; this.setAttribute('aria-pressed', show ? 'true' : 'false');"
                        >
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>

                    <div class="split-auth-field">
                        <select class="input split-auth-input" aria-label="Langue">
                            <option value="fr" selected>French (Français)</option>
                        </select>
                    </div>

                    <label class="split-auth-remember">
                        <input type="checkbox" name="remember" value="1">
                        <span>Se souvenir de moi</span>
                    </label>

                    <button type="submit" class="split-auth-submit">
                        {{ $isAddingAccount ? 'Ouvrir ce compte' : 'Connexion' }}
                    </button>

                    <div class="split-auth-footer-link">
                        @if($isAddingAccount)
                            <a href="{{ route('dashboard') }}">← Retour à l’espace actif</a>
                        @else
                            <a href="mailto:{{ $siteSettings->company_email ?: 'admin@lubitech-ci.com' }}?subject=Mot%20de%20passe%20perdu%20-%20{{ urlencode($siteSettings->app_name) }}">Mot de passe perdu</a>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
