@extends('admin.layout')
@section('title', 'Utilisateurs')
@section('eyebrow', 'Paramètres · Utilisateurs')
@section('content')
    <div class="page-heading">
        <div>
            <h1>Utilisateurs inscrits</h1>
            <p>Consultez la liste des comptes, leur statut et désactivez ou réactivez un utilisateur en un clic.</p>
        </div>
        <div class="row-actions">
            <a href="{{ route('admin.permissions.index') }}" class="btn btn-secondary">Autorisations / Droits d’accès</a>
            <a href="{{ route('users.index') }}" class="btn btn-primary">Créer / modifier les comptes</a>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div class="panel-title">Comptes utilisateurs</div>
            <span class="badge badge-gray">{{ $users->total() }} utilisateur(s)</span>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>E-mail</th>
                        <th>Rôle</th>
                        <th>Statut</th>
                        <th>Mot de passe</th>
                        <th>Date d’inscription</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($users as $user)
                    @php($roleBadgeClass = match($user->role) { 'admin' => 'badge-role-admin', 'devis' => 'badge-role-quotes', 'caisse' => 'badge-role-cash', 'devis_caisse' => 'badge-role-combined', 'stock' => 'badge-green', 'vendeur' => 'badge-orange', default => 'badge-gray' })
                    <tr style="{{ $user->is_active ? '' : 'opacity:.65' }}">
                        <td>
                            <span class="table-primary">{{ $user->name }}</span>
                            @if($user->id === auth()->id())
                                <span class="table-muted" style="margin-left:6px">(Vous)</span>
                            @endif
                        </td>
                        <td>{{ $user->email }}</td>
                        <td><span class="badge {{ $roleBadgeClass }}">{{ $roles[$user->role] ?? ucfirst($user->role) }}</span></td>
                        <td>
                            @if($user->is_active)
                                <span class="badge badge-green">Actif</span>
                            @else
                                <span class="badge badge-red">Désactivé</span>
                            @endif
                        </td>
                        <td>
                            @if($user->must_change_password)
                                <span class="badge badge-orange">À changer</span>
                            @else
                                <span class="table-muted">Défini</span>
                            @endif
                        </td>
                        <td>{{ $user->created_at?->format('d/m/Y') ?? '—' }}</td>
                        <td>
                            <div class="row-actions" style="flex-wrap:wrap;gap:6px">
                                <a href="{{ route('admin.permissions.index', ['user_id' => $user->id]) }}" class="btn btn-primary btn-small">Gérer les droits</a>
                                <details style="display:inline-block">
                                    <summary class="btn btn-secondary btn-small" style="list-style:none;cursor:pointer">Mot de passe</summary>
                                    <div style="margin-top:8px;padding:10px;border:1px solid #dfe6f0;border-radius:8px;background:#f8fafc;min-width:240px;display:grid;gap:8px">
                                        <form method="POST" action="{{ route('admin.users.password', $user) }}" style="display:grid;gap:6px">
                                            @csrf
                                            <input type="password" name="password" class="input" minlength="5" placeholder="Nouveau mot de passe" required autocomplete="new-password">
                                            <input type="password" name="password_confirmation" class="input" minlength="5" placeholder="Confirmer" required autocomplete="new-password">
                                            @if($user->id !== auth()->id())
                                                <label style="display:flex;align-items:center;gap:6px;font-size:11px;color:#475569">
                                                    <input type="checkbox" name="must_change_password" value="1">
                                                    Forcer changement à la connexion
                                                </label>
                                            @endif
                                            <button type="submit" class="btn btn-primary btn-small">Changer le mot de passe</button>
                                        </form>
                                        @if($user->id !== auth()->id())
                                            <form method="POST" action="{{ route('admin.users.password', $user) }}" onsubmit="return confirm('Réinitialiser le mot de passe de {{ $user->name }} à lubitech2025 ?')">
                                                @csrf
                                                <input type="hidden" name="reset_default" value="1">
                                                <button type="submit" class="btn btn-secondary btn-small" style="width:100%">Réinitialiser (lubitech2025)</button>
                                            </form>
                                        @endif
                                    </div>
                                </details>
                                @if($user->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.users.toggle', $user) }}" onsubmit="return confirm('{{ $user->is_active ? 'Désactiver ce compte utilisateur ?' : 'Réactiver ce compte utilisateur ?' }}')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn {{ $user->is_active ? 'btn-danger' : 'btn-secondary' }} btn-small">
                                            {{ $user->is_active ? 'Désactiver' : 'Réactiver' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-state">Aucun utilisateur enregistré.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $users->links() }}</div>
    </div>
@endsection
