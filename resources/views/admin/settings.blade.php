@extends('admin.layout')
@section('title', 'Paramètres du site')
@section('eyebrow', 'Configuration générale')
@section('content')
    <div class="page-heading">
        <div>
            <h1>Paramètres du site</h1>
            <p>Personnalisez l’identité de l’entreprise, les coordonnées affichées sur les devis/PDF et la TVA par défaut.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary">← Retour au dashboard</a>
    </div>

    <div class="dashboard-panels" style="align-items:start">
        <form method="POST" action="{{ route('admin.settings.update') }}" class="panel">
            @csrf
            <div class="panel-head">
                <div class="panel-title">Informations de l’entreprise</div>
                <span class="table-muted">Appliquées sur tout le site et les PDF</span>
            </div>
            <div class="panel-body">
                <div class="form-grid">
                    <div class="field">
                        <label for="app_name">Nom du site / entreprise *</label>
                        <input id="app_name" class="input" name="app_name" value="{{ old('app_name', $settings->app_name) }}" maxlength="100" required>
                    </div>
                    <div class="field">
                        <label for="default_tax_rate">TVA par défaut (%) *</label>
                        <input id="default_tax_rate" class="input" type="number" min="0" max="100" step="0.01" name="default_tax_rate" value="{{ old('default_tax_rate', $settings->default_tax_rate) }}" required>
                    </div>
                    <div class="field wide">
                        <label for="company_tagline">Sous-titre / slogan</label>
                        <input id="company_tagline" class="input" name="company_tagline" value="{{ old('company_tagline', $settings->company_tagline) }}" maxlength="160" placeholder="Ex. Gestion commerciale">
                    </div>
                    <div class="field">
                        <label for="company_email">E-mail de l’entreprise</label>
                        <input id="company_email" class="input" type="email" name="company_email" value="{{ old('company_email', $settings->company_email) }}" placeholder="sales@lubitech-ci.com">
                    </div>
                    <div class="field">
                        <label for="company_fixe">Fixe</label>
                        <input id="company_fixe" class="input" name="company_fixe" value="{{ old('company_fixe', $settings->company_fixe) }}" maxlength="60" placeholder="27xxxxxxxx">
                    </div>
                    <div class="field">
                        <label for="company_phone">Cel (Téléphone mobile)</label>
                        <input id="company_phone" class="input" name="company_phone" value="{{ old('company_phone', $settings->company_phone) }}" maxlength="60" placeholder="0707326624">
                    </div>
                    <div class="field">
                        <label for="company_address">Sis (Adresse)</label>
                        <input id="company_address" class="input" name="company_address" value="{{ old('company_address', $settings->company_address) }}" maxlength="255" placeholder="PLATEAU DOKUI CITE FOREST">
                    </div>
                    <div class="field wide">
                        <label for="login_title">Titre de la page de connexion</label>
                        <input id="login_title" class="input" name="login_title" value="{{ old('login_title', $settings->login_title ?? 'Bon retour parmi nous') }}" maxlength="160" placeholder="Bon retour parmi nous">
                    </div>
                    <div class="field wide">
                        <label for="login_subtitle">Message d’accueil de la page de connexion</label>
                        <input id="login_subtitle" class="input" name="login_subtitle" value="{{ old('login_subtitle', $settings->login_subtitle ?? 'Connectez-vous pour accéder à votre espace de gestion.') }}" maxlength="255" placeholder="Connectez-vous pour accéder à votre espace de gestion.">
                    </div>
                </div>
            </div>
            <div class="panel-head" style="justify-content:flex-end">
                <button class="btn btn-primary">Enregistrer les paramètres</button>
            </div>
        </form>

        <div class="panel">
            <div class="panel-head">
                <div class="panel-title">Logo de l’entreprise</div>
                <span class="table-muted">Connexion, navigation et PDF</span>
            </div>
            <div class="panel-body company-logo-panel">
                <div class="auth-logo-box {{ $companyLogoUrl ? 'auth-logo-box-filled' : '' }}">
                    @if($companyLogoUrl)
                        <img src="{{ $companyLogoUrl }}" alt="Logo {{ $settings->app_name }}" class="auth-logo-img">
                    @else
                        <div class="auth-logo-placeholder">
                            <span class="auth-logo-icon" aria-hidden="true">🖼</span>
                            <span>Aucun logo</span>
                        </div>
                    @endif
                </div>
                <form method="POST" action="{{ route('company.logo.update') }}" enctype="multipart/form-data" class="company-logo-form">
                    @csrf
                    <div class="field" style="flex:1 1 200px">
                        <label for="admin-logo-input">Ajouter ou remplacer le logo (PNG, JPG, WEBP · 2 Mo max.)</label>
                        <input id="admin-logo-input" class="input" type="file" name="logo" accept="image/png,image/jpeg,image/webp" required>
                    </div>
                    <button class="btn btn-primary">Enregistrer le logo</button>
                </form>
                @if($companyLogoUrl)
                    <form method="POST" action="{{ route('company.logo.destroy') }}" onsubmit="return confirm('Supprimer le logo de l’entreprise ?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger btn-small">Supprimer</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection
