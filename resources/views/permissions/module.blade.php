@extends($moduleConfig['layout'])
@section('title', 'Droits d’accès — '.$moduleConfig['label'])
@section($moduleConfig['section'])
    <div class="stock-header">
        <div>
            <h1>Droits d’accès — {{ $moduleConfig['label'] }}</h1>
            <p>{{ $moduleConfig['description'] }}</p>
        </div>
        <div class="row-actions">
            @foreach($allModules as $key => $cfg)
                <a href="{{ route('module-permissions.index', $key) }}"
                   class="btn {{ $key === $moduleKey ? 'btn-primary' : 'btn-secondary' }} btn-small">
                    {{ $cfg['label'] }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div class="panel-title">Attribution des sous-menus par utilisateur</div>
            <span class="badge badge-gray">{{ count($moduleConfig['submenus']) }} sous-menu(s)</span>
        </div>
        <div class="panel-body" style="display:grid;gap:14px">
            @foreach($users as $u)
                @php($effective = $u->effectiveSubmenuPermissions($moduleKey))
                @php($hasCustom = is_array($u->submenu_permissions) && count(array_intersect(array_keys($u->submenu_permissions), array_keys($moduleConfig['submenus']))) > 0)
                <div class="user-account-card" style="padding:16px">
                    <div class="user-account-heading" style="margin-bottom:10px">
                        <div class="row-actions">
                            <strong>{{ $u->name }}</strong>
                            <span class="badge {{ $u->canManageUsers() ? 'badge-role-admin' : 'badge-gray' }}">{{ $roles[$u->role] ?? $u->roleLabel() }}</span>
                            @if($hasCustom && ! $u->canManageUsers())
                                <span class="badge badge-orange">Droits personnalisés</span>
                            @endif
                        </div>
                        <span class="table-muted">{{ $u->email }}</span>
                    </div>

                    @if($u->canManageUsers())
                        <div class="table-muted" style="font-size:12px">
                            Accès complet automatique à tous les sous-menus de <strong>{{ $moduleConfig['label'] }}</strong> (Administrateur).
                        </div>
                    @else
                        <form method="POST" action="{{ route('module-permissions.update', [$moduleKey, $u]) }}" data-perm-form>
                            @csrf
                            @method('PUT')
                            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:8px;margin-bottom:12px">
                                @foreach($moduleConfig['submenus'] as $subKey => $meta)
                                    <label style="display:flex;align-items:center;gap:8px;padding:8px 10px;border:1px solid #e2e8f0;border-radius:8px;background:#f8fafc;cursor:pointer;font-size:12.5px;color:#14213a">
                                        <input type="checkbox" name="permissions[]" value="{{ $subKey }}" @checked($effective[$subKey] ?? false)>
                                        <span>{{ $meta['label'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <div class="row-actions" style="justify-content:space-between;flex-wrap:wrap;gap:8px">
                                <div class="row-actions">
                                    <button type="button" class="btn btn-secondary btn-small" onclick="this.closest('[data-perm-form]').querySelectorAll('input[type=checkbox]').forEach(c => c.checked = true)">Tout cocher</button>
                                    <button type="button" class="btn btn-secondary btn-small" onclick="this.closest('[data-perm-form]').querySelectorAll('input[type=checkbox]').forEach(c => c.checked = false)">Tout décocher</button>
                                </div>
                                <div class="row-actions">
                                    <button type="submit" class="btn btn-primary btn-small">Enregistrer les droits</button>
                                </div>
                            </div>
                        </form>
                        @if($hasCustom)
                            <form method="POST" action="{{ route('module-permissions.reset', [$moduleKey, $u]) }}" style="margin-top:8px;text-align:right">
                                @csrf
                                <button type="submit" class="btn btn-secondary btn-small">Réinitialiser selon le rôle</button>
                            </form>
                        @endif
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@endsection
