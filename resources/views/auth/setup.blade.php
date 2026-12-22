<!DOCTYPE html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Configuration initiale — {{ $siteSettings->app_name }}</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="auth-page">
    <div class="auth-bg" aria-hidden="true">
        <span class="auth-orb auth-orb-1"></span>
        <span class="auth-orb auth-orb-2"></span>
        <span class="auth-orb auth-orb-3"></span>
        <div class="auth-particles">
            <span></span><span></span><span></span><span></span>
            <span></span><span></span><span></span><span></span>
        </div>
    </div>
    <form method="POST" action="{{ route('setup.store') }}" enctype="multipart/form-data" class="auth-card">
        @csrf
        <div class="auth-brand">
            <label for="setup-logo" class="auth-logo-box auth-logo-box-interactive {{ $companyLogoUrl ? 'auth-logo-box-filled' : '' }}" title="Cliquer pour ajouter le logo de l’entreprise">
                <img id="setup-logo-preview" src="{{ $companyLogoUrl ?? '' }}" alt="Logo {{ $siteSettings->app_name }}" class="auth-logo-img" style="{{ $companyLogoUrl ? '' : 'display:none' }}">
                <div id="setup-logo-placeholder" class="auth-logo-placeholder" style="{{ $companyLogoUrl ? 'display:none' : '' }}">
                    <span class="auth-logo-icon" aria-hidden="true">＋</span>
                    <span>Ajouter le logo</span>
                </div>
                <input id="setup-logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="sr-only">
            </label>
            <div class="auth-brand-name">{{ $siteSettings->app_name }}</div>
        </div>
        <div class="auth-header">
            <h1>Créer le compte administrateur</h1>
            <p>Cette étape ne sera disponible qu’une seule fois, lors de la première ouverture.</p>
        </div>
        @if($errors->any())<div class="flash flash-error">{{ $errors->first() }}</div>@endif
        <div class="field" style="margin-bottom:14px"><label for="name">Nom complet</label><input id="name" name="name" class="input" value="{{ old('name') }}" required autofocus></div>
        <div class="field" style="margin-bottom:14px"><label for="email">Adresse e-mail</label><input id="email" name="email" type="email" class="input" value="{{ old('email') }}" required></div>
        <div class="field" style="margin-bottom:14px"><label for="password">Mot de passe (5 caractères minimum)</label><input id="password" name="password" type="password" class="input" minlength="5" required autocomplete="new-password"></div>
        <div class="field" style="margin-bottom:20px"><label for="password_confirmation">Confirmer le mot de passe</label><input id="password_confirmation" name="password_confirmation" type="password" class="input" minlength="5" required autocomplete="new-password"></div>
        <button class="btn btn-primary" style="width:100%;min-height:44px">Créer mon compte</button>
    </form>
    <script>
        (() => {
            const input = document.getElementById('setup-logo');
            const preview = document.getElementById('setup-logo-preview');
            const placeholder = document.getElementById('setup-logo-placeholder');
            input.addEventListener('change', () => {
                const file = input.files?.[0];
                if (!file) return;
                preview.src = URL.createObjectURL(file);
                preview.style.display = 'block';
                placeholder.style.display = 'none';
            });
        })();
    </script>
</body>
</html>
