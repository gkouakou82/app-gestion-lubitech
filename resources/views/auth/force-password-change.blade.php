<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Changement de mot de passe — {{ $siteSettings->app_name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <div class="auth-bg" aria-hidden="true">
        <span class="auth-orb auth-orb-1"></span>
        <span class="auth-orb auth-orb-2"></span>
        <span class="auth-orb auth-orb-3"></span>
    </div>
    <div class="auth-card">
        <div class="auth-brand">
            <div class="auth-logo-box {{ $companyLogoUrl ? 'auth-logo-box-filled' : '' }}">
                @if($companyLogoUrl)
                    <img src="{{ $companyLogoUrl }}" alt="Logo {{ $siteSettings->app_name }}" class="auth-logo-img">
                @else
                    <div class="auth-logo-placeholder"><span>{{ $siteSettings->app_name }}</span></div>
                @endif
            </div>
            <div class="auth-brand-name">{{ $siteSettings->app_name }}</div>
        </div>
        <div class="auth-header">
            <h1>Nouveau mot de passe requis</h1>
            <p>Première connexion pour <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->email }}). Définissez votre mot de passe personnel pour continuer.</p>
        </div>
        @if(session('error'))<div class="flash flash-error">{{ session('error') }}</div>@endif
        @if($errors->any())<div class="flash flash-error">{{ $errors->first() }}</div>@endif

        <form method="POST" action="{{ route('password.change.update') }}">
            @csrf
            <div class="field" style="margin-bottom:14px">
                <label for="password">Nouveau mot de passe (6 caractères minimum) *</label>
                <input id="password" name="password" type="password" class="input" minlength="6" required autofocus autocomplete="new-password">
            </div>
            <div class="field" style="margin-bottom:18px">
                <label for="password_confirmation">Confirmer le nouveau mot de passe *</label>
                <input id="password_confirmation" name="password_confirmation" type="password" class="input" minlength="6" required autocomplete="new-password">
            </div>
            <button class="btn btn-primary" style="width:100%;min-height:44px">Enregistrer mon nouveau mot de passe</button>
        </form>

        <form method="POST" action="{{ route('logout') }}" style="margin-top:12px;text-align:center">
            @csrf
            <button type="submit" style="background:none;border:0;color:#68758a;font-size:12px;cursor:pointer">Se déconnecter</button>
        </form>
    </div>
</body>
</html>
