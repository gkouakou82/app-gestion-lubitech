@extends('admin.layout')
@section('title', 'Autorisations / Droits d’accès')
@section('eyebrow', 'Paramètres · Utilisateurs · Autorisations')
@section('content')
    <div class="stock-header" style="background:#0A2A5E;color:#fff;padding:18px 22px;border-radius:12px;margin-bottom:18px;display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap">
        <div>
            <h1 style="margin:0;color:#fff;font-size:20px">Autorisations / Droits d’accès (5 niveaux)</h1>
            <p style="margin:4px 0 0;color:#cbd5e1;font-size:12.5px">Définissez pour chaque utilisateur et sous-menu les droits <strong>Voir</strong>, <strong>Créer</strong>, <strong>Modifier</strong>, <strong>Supprimer</strong> et <strong>Valider</strong>.</p>
        </div>
        <div class="row-actions">
            <a href="{{ route('admin.users') }}" class="btn btn-secondary btn-small">← Liste des utilisateurs</a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.permissions.index') }}" class="panel" style="margin-bottom:16px">
        <div class="panel-body" style="display:flex;align-items:end;gap:12px;flex-wrap:wrap">
            <div class="field" style="min-width:260px">
                <label for="filter-user">Filtrer par utilisateur</label>
                <select id="filter-user" name="user_id" class="input">
                    <option value="">Tous les utilisateurs ({{ $allUsers->count() }})</option>
                    @foreach($allUsers as $u)
                        <option value="{{ $u->id }}" @selected($selectedUserId === $u->id)>{{ $u->name }} ({{ $u->email }})</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-secondary">Filtrer</button>
            @if($selectedUserId)
                <a href="{{ route('admin.permissions.index') }}" class="btn btn-secondary">Voir tous les utilisateurs</a>
            @endif
        </div>
    </form>

    <form method="POST" action="{{ route('admin.permissions.save') }}">
        @csrf
        <div class="panel">
            <div class="panel-head" style="background:#0A2A5E;color:#fff;border-bottom:0">
                <div class="panel-title" style="color:#fff">Matrice des autorisations ({{ $users->count() }} utilisateur(s))</div>
                <button type="submit" class="btn btn-primary btn-small">Enregistrer</button>
            </div>

            <div class="panel-body" style="display:grid;gap:16px">
                @forelse($users as $u)
                    @php
                        $dbPerms = $u->permissions->keyBy('sous_menu');
                        $isAdmin = $u->canManageUsers();
                    @endphp
                    <div class="user-account-card" data-user-block="{{ $u->id }}" style="padding:16px">
                        <input type="hidden" name="user_ids[]" value="{{ $u->id }}">

                        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;padding-bottom:12px;margin-bottom:12px;border-bottom:1px solid #e8edf4">
                            <div>
                                <div class="row-actions">
                                    <strong style="font-size:14px;color:#0A2A5E">{{ $u->name }}</strong>
                                    <span class="badge {{ $isAdmin ? 'badge-role-admin' : 'badge-gray' }}">{{ $roles[$u->role] ?? ucfirst($u->role) }}</span>
                                    @if(! $u->is_active)
                                        <span class="badge badge-red">Désactivé</span>
                                    @endif
                                </div>
                                <div class="table-muted" style="margin-top:2px">{{ $u->email }}</div>
                            </div>

                            @if($isAdmin)
                                <span class="badge badge-green">Accès complet automatique (Admin)</span>
                            @else
                                <div class="row-actions" style="flex-wrap:wrap;gap:6px">
                                    <button type="button" class="btn btn-secondary btn-small" onclick="permToggleAction(this, 'voir')">Tout Voir</button>
                                    <button type="button" class="btn btn-secondary btn-small" onclick="permToggleAction(this, 'creer')">Tout Créer</button>
                                    <button type="button" class="btn btn-secondary btn-small" onclick="permReadOnly(this)">Lecture seule</button>
                                    <button type="button" class="btn btn-primary btn-small" onclick="permFullAccess(this)">Accès complet</button>
                                    <button type="button" class="btn btn-secondary btn-small" onclick="permClearAll(this)">Tout décocher</button>
                                </div>
                            @endif
                        </div>

                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,310px),1fr));gap:14px">
                            @foreach($matrixModules as $moduleKey => $module)
                                <div style="border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;background:#fff">
                                    <div style="padding:8px 12px;background:#0A2A5E;color:#fff;font-size:11.5px;font-weight:750;letter-spacing:.03em;text-transform:uppercase">
                                        {{ $module['label'] }}
                                    </div>
                                    <div style="padding:8px 10px;display:grid;gap:6px">
                                        @foreach($module['submenus'] as $subKey => $subLabel)
                                            @php
                                                $row = $dbPerms->get($subKey);
                                                $canVoir = $isAdmin ? true : ($row ? (bool) $row->peut_voir : $u->canSubmenuAction($subKey, 'voir'));
                                                $canCreer = $isAdmin ? true : ($row ? (bool) $row->peut_creer : $u->canSubmenuAction($subKey, 'creer'));
                                                $canModifier = $isAdmin ? true : ($row ? (bool) $row->peut_modifier : $u->canSubmenuAction($subKey, 'modifier'));
                                                $canSupprimer = $isAdmin ? true : ($row ? (bool) $row->peut_supprimer : $u->canSubmenuAction($subKey, 'supprimer'));
                                                $canValider = $isAdmin ? true : ($row ? (bool) $row->peut_valider : $u->canSubmenuAction($subKey, 'valider'));
                                            @endphp
                                            <div data-submenu-row style="display:flex;justify-content:space-between;align-items:center;gap:8px;padding:6px 8px;border-radius:7px;background:#f8fafc;border:1px solid #edf2f7;flex-wrap:wrap">
                                                <span style="font-size:12px;font-weight:650;color:#14213a;min-width:125px">{{ $subLabel }}</span>
                                                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                                                    @foreach(['voir' => ['Voir', $canVoir], 'creer' => ['Créer', $canCreer], 'modifier' => ['Modifier', $canModifier], 'supprimer' => ['Supprimer', $canSupprimer], 'valider' => ['Valider', $canValider]] as $action => [$actionLabel, $isChecked])
                                                        <label style="display:inline-flex;align-items:center;gap:4px;font-size:11px;color:{{ $action === 'supprimer' ? '#b91c1c' : ($action === 'valider' ? '#15803d' : '#334155') }};cursor:{{ $isAdmin ? 'default' : 'pointer' }}">
                                                            <input
                                                                type="checkbox"
                                                                data-action="{{ $action }}"
                                                                name="permissions[{{ $u->id }}][{{ $subKey }}][{{ $action }}]"
                                                                value="1"
                                                                @checked($isChecked)
                                                                @disabled($isAdmin)
                                                                onchange="handlePermCheckboxChange(this)"
                                                            >
                                                            <span>{{ $actionLabel }}</span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="empty-state">Aucun utilisateur trouvé.</div>
                @endforelse
            </div>

            @if($users->isNotEmpty())
                <div class="panel-head" style="justify-content:flex-end;border-top:1px solid #edf0f5">
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </div>
            @endif
        </div>
    </form>

    <script>
        function handlePermCheckboxChange(checkbox) {
            const row = checkbox.closest('[data-submenu-row]');
            if (!row) return;
            const action = checkbox.dataset.action;
            const voir = row.querySelector('input[data-action="voir"]');

            if (action === 'voir' && !checkbox.checked) {
                row.querySelectorAll('input[type="checkbox"]:not(:disabled)').forEach(box => {
                    box.checked = false;
                });
            } else if (action !== 'voir' && checkbox.checked && voir && !voir.disabled) {
                voir.checked = true;
            }
        }

        function permToggleAction(button, action) {
            const block = button.closest('[data-user-block]');
            if (!block) return;
            const boxes = [...block.querySelectorAll(`input[data-action="${action}"]:not(:disabled)`)];
            const allChecked = boxes.length > 0 && boxes.every(b => b.checked);
            boxes.forEach(box => {
                box.checked = !allChecked;
                handlePermCheckboxChange(box);
            });
        }

        function permReadOnly(button) {
            const block = button.closest('[data-user-block]');
            if (!block) return;
            block.querySelectorAll('input[type="checkbox"]:not(:disabled)').forEach(box => {
                box.checked = box.dataset.action === 'voir';
            });
        }

        function permFullAccess(button) {
            const block = button.closest('[data-user-block]');
            if (!block) return;
            block.querySelectorAll('input[type="checkbox"]:not(:disabled)').forEach(box => {
                box.checked = true;
            });
        }

        function permClearAll(button) {
            const block = button.closest('[data-user-block]');
            if (!block) return;
            block.querySelectorAll('input[type="checkbox"]:not(:disabled)').forEach(box => {
                box.checked = false;
            });
        }
    </script>
@endsection
