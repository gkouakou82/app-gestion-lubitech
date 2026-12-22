@extends('layouts.app')
@section('title', 'Utilisateurs')
@section('content')
    <div class="page-heading">
        <div><h1>Utilisateurs et permissions</h1><p>Attribuez à chaque compte uniquement les modules et sous-menus nécessaires à son travail.</p></div>
        <div class="row-actions">
            <a href="{{ route('module-permissions.index', 'proforma') }}" class="btn btn-secondary btn-small">Droits Proforma</a>
            <a href="{{ route('module-permissions.index', 'approcaisse') }}" class="btn btn-secondary btn-small">Droits Approcaisse</a>
            <a href="{{ route('module-permissions.index', 'stock') }}" class="btn btn-secondary btn-small">Droits Stock</a>
        </div>
    </div>
    <div class="panel" style="margin-bottom:18px">
        <div class="panel-head"><div class="panel-title">Logo de l’entreprise</div><span class="table-muted">Affiché sur la page de connexion, la navigation et les PDF</span></div>
        <div class="panel-body company-logo-panel">
            <div class="auth-logo-box {{ $companyLogoUrl ? 'auth-logo-box-filled' : '' }}">
                @if($companyLogoUrl)
                    <img src="{{ $companyLogoUrl }}" alt="Logo IMPRODEV" class="auth-logo-img">
                @else
                    <div class="auth-logo-placeholder">
                        <span class="auth-logo-icon" aria-hidden="true">🖼</span>
                        <span>Aucun logo</span>
                    </div>
                @endif
            </div>
            <form method="POST" action="{{ route('company.logo.update') }}" enctype="multipart/form-data" class="company-logo-form">
                @csrf
                <div class="field" style="flex:1 1 220px">
                    <label for="company-logo-input">Ajouter ou remplacer le logo (PNG, JPG, WEBP · 2 Mo max.)</label>
                    <input id="company-logo-input" class="input" type="file" name="logo" accept="image/png,image/jpeg,image/webp" required>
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
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:13px;margin-bottom:18px">
        @foreach($roles as $role => $label)
            <div class="panel"><div class="panel-body"><div class="table-primary">{{ $label }}</div><div class="table-muted" style="line-height:1.6;margin-top:8px">
                @switch($role)
                    @case('admin') Accès complet et gestion des comptes. @break
                    @case('devis') Clients, produits et devis; aucun accès à la caisse. @break
                    @case('caisse') Caisse, approvisionnements, rapports et encaissement des devis acceptés. @break
                    @case('stock') Gestion du stock (articles, entrées, sorties, retours, inventaires et rapports). @break
                    @case('devis_caisse') Accès aux 3 modules (Devis, Caisse et Stock); pas de gestion des comptes. @break
                    @case('vendeur') Accès Proforma, Stock et Approcaisse; sans suppression ni rapports complets. @break
                @endswitch
            </div></div></div>
        @endforeach
    </div>
    <div class="panel" style="margin-bottom:18px">
        <div class="panel-head"><div class="panel-title">Ajouter un utilisateur</div></div>
        <form method="POST" action="{{ route('users.store') }}">
            @csrf
            <div class="panel-body"><div class="form-grid">
                @php($oldNewEmail = old('email') ? preg_replace('/@lubitech-ci\.com$/i', '', old('email')) : '')
                <div class="field"><label for="new-name">Nom complet *</label><input id="new-name" class="input" name="name" value="{{ old('name') }}" required></div>
                <div class="field">
                    <label for="new-email">Identifiant / E-mail *</label>
                    <div class="email-domain-group">
                        <input id="new-email" class="input" type="text" name="email" value="{{ $oldNewEmail }}" placeholder="Ex. support" required oninput="this.nextElementSibling.style.display = this.value.includes('@') ? 'none' : 'inline-flex'">
                        <span class="email-domain-suffix" style="{{ str_contains($oldNewEmail, '@') ? 'display:none' : '' }}">@lubitech-ci.com</span>
                    </div>
                </div>
                <div class="field"><label for="new-role">Rôle *</label><select id="new-role" class="input" name="role" required>@foreach($roles as $role => $label)<option value="{{ $role }}" @selected(old('role', 'devis') === $role)>{{ $label }}</option>@endforeach</select></div>
                <div class="field"><label for="new-password">Mot de passe temporaire (5 caractères minimum) *</label><input id="new-password" class="input" type="password" name="password" minlength="5" required autocomplete="new-password"></div>
                <div class="field"><label for="new-password-confirmation">Confirmer le mot de passe *</label><input id="new-password-confirmation" class="input" type="password" name="password_confirmation" minlength="5" required autocomplete="new-password"></div>
            </div></div>
            <div class="panel-head" style="justify-content:flex-end"><button class="btn btn-primary">Créer le compte</button></div>
        </form>
    </div>
    <div class="panel">
        <div class="panel-head"><div class="panel-title">Comptes existants</div><span class="badge badge-gray">{{ $users->count() }} utilisateur(s)</span></div>
        <div class="panel-body" style="display:grid;gap:14px">
            @foreach($users as $user)
                @php($hasHistory = $user->created_quotes_count + $user->created_cash_transactions_count + $user->created_approvisionnements_count > 0)
                @php($roleBadgeClass = match($user->role) { 'admin' => 'badge-role-admin', 'devis' => 'badge-role-quotes', 'caisse' => 'badge-role-cash', 'devis_caisse' => 'badge-role-combined', 'stock' => 'badge-green', 'vendeur' => 'badge-orange', default => 'badge-gray' })
                <div class="user-account-card" style="{{ $user->is_active ? '' : 'opacity:.72' }}">
                    <div class="user-account-heading">
                        <div class="row-actions"><strong>{{ $user->name }}</strong><span class="badge {{ $roleBadgeClass }}">{{ $roles[$user->role] ?? 'Rôle inconnu' }}</span><span class="badge {{ $user->is_active ? 'badge-green' : 'badge-red' }}">{{ $user->is_active ? 'Actif' : 'Désactivé' }}</span>@if($user->must_change_password)<span class="badge badge-orange">Changement MDP requis</span>@endif @if($user->id === auth()->id())<span class="table-muted">Compte actuel</span>@endif</div>
                        <span class="table-muted">{{ $user->email }}</span>
                    </div>
                    <form method="POST" action="{{ route('users.update', $user) }}" class="user-profile-form">
                        @csrf @method('PUT')
                        <div class="field"><label for="name-{{ $user->id }}">Nom</label><input id="name-{{ $user->id }}" class="input" name="name" value="{{ $user->name }}" required></div>
                        <div class="field"><label for="email-{{ $user->id }}">E-mail</label><input id="email-{{ $user->id }}" class="input" type="email" name="email" value="{{ $user->email }}" required></div>
                        <div class="field"><label for="role-{{ $user->id }}">Rôle</label><select id="role-{{ $user->id }}" class="input" name="role" required>@foreach($roles as $role => $label)<option value="{{ $role }}" @selected($user->role === $role)>{{ $label }}</option>@endforeach</select></div>
                        <button class="btn btn-secondary">Enregistrer le profil</button>
                    </form>
                    <div class="user-account-actions">
                        <form method="POST" action="{{ route('users.password', $user) }}" class="user-password-form">
                            @csrf
                            <div class="field"><label for="password-{{ $user->id }}">Changer le mot de passe (5 caractères minimum)</label><input id="password-{{ $user->id }}" class="input" type="password" name="password" minlength="5" required autocomplete="new-password"></div>
                            <div class="field"><label for="password-confirmation-{{ $user->id }}">Confirmation</label><input id="password-confirmation-{{ $user->id }}" class="input" type="password" name="password_confirmation" minlength="5" required autocomplete="new-password"></div>
                            @if($user->id !== auth()->id())
                                <label style="display:flex;align-items:center;gap:6px;font-size:11.5px;color:#475569;align-self:end;padding-bottom:8px">
                                    <input type="checkbox" name="must_change_password" value="1">
                                    Forcer changement à la connexion
                                </label>
                            @endif
                            <button class="btn btn-secondary">Changer</button>
                        </form>
                        <div class="user-account-footer">
                            <span class="table-muted">Devis : {{ $user->created_quotes_count }} · Opérations de caisse : {{ $user->created_cash_transactions_count }} · Approvisionnements : {{ $user->created_approvisionnements_count }}</span>
                            <div class="row-actions">
                                <a href="{{ route('admin.permissions.index', ['user_id' => $user->id]) }}" class="btn btn-primary btn-small">Gérer les droits</a>
                                @if($user->id !== auth()->id())
                                    <form method="POST" action="{{ route('users.password.default', $user) }}" onsubmit="return confirm('Réinitialiser le mot de passe de {{ $user->name }} à lubitech2025 ?')">@csrf<button class="btn btn-secondary btn-small">Réinitialiser (lubitech2025)</button></form>
                                    <form method="POST" action="{{ route('users.toggle', $user) }}">@csrf @method('PATCH')<button class="btn {{ $user->is_active ? 'btn-danger' : 'btn-secondary' }} btn-small">{{ $user->is_active ? 'Désactiver' : 'Réactiver' }}</button></form>
                                    <form method="POST" action="{{ route('users.disconnect', $user) }}" onsubmit="return confirm('Déconnecter cet utilisateur de toutes ses sessions ?')">@csrf<button class="btn btn-secondary btn-small">Déconnecter</button></form>
                                @endif
                                @if($user->id !== auth()->id() && ! $hasHistory && ! ($user->role === 'admin' && $users->where('role', 'admin')->count() <= 1))
                                    <form method="POST" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm('Supprimer ce compte ?')">@csrf @method('DELETE')<button class="btn btn-danger btn-small">Supprimer</button></form>
                                @elseif($hasHistory)
                                    <span class="table-muted">Compte conservé pour l’historique</span>
                                @elseif($user->role === 'admin' && $users->where('role', 'admin')->count() <= 1)
                                    <span class="table-muted">Dernier administrateur</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection
