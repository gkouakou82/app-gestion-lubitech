@php
    $activeUser = auth()->user();
    $accounts = $connectedAccounts ?? collect([$activeUser]);
    $accountCount = $accounts->count();
@endphp

<details class="account-switcher">
    <summary class="account-switcher-trigger" aria-label="Changer de compte">
        <span class="brand-mark" style="width:30px;height:30px;border-radius:50%;font-size:12px">{{ mb_substr($activeUser->name, 0, 1) }}</span>
        <span class="account-switcher-current">
            <strong>{{ $activeUser->name }}</strong>
            @if($accountCount > 1)
                <small>{{ $accountCount }} comptes ouverts</small>
            @else
                <small>{{ $activeUser->roleLabel() }}</small>
            @endif
        </span>
        <span class="account-switcher-caret" aria-hidden="true">▾</span>
    </summary>

    <div class="account-switcher-menu" role="menu">
        <div class="account-switcher-header">
            Comptes ouverts sur cet ordinateur ({{ $accountCount }})
        </div>

        <div class="account-switcher-list">
            @foreach($accounts as $account)
                @if($account->id === $activeUser->id)
                    <div class="account-switcher-item is-active" role="menuitem">
                        <span class="account-switcher-avatar">{{ mb_substr($account->name, 0, 1) }}</span>
                        <span class="account-switcher-meta">
                            <strong>{{ $account->name }}</strong>
                            <small>{{ $account->email }} · {{ $account->roleLabel() }}</small>
                        </span>
                        <span class="account-switcher-pill">Actif</span>
                    </div>
                @else
                    <form method="POST" action="{{ route('accounts.switch', $account) }}" class="account-switcher-form">
                        @csrf
                        <button type="submit" class="account-switcher-item" role="menuitem">
                            <span class="account-switcher-avatar">{{ mb_substr($account->name, 0, 1) }}</span>
                            <span class="account-switcher-meta">
                                <strong>{{ $account->name }}</strong>
                                <small>{{ $account->email }} · {{ $account->roleLabel() }}</small>
                            </span>
                            <span class="account-switcher-switch">Basculer</span>
                        </button>
                    </form>
                @endif
            @endforeach
        </div>

        <div class="account-switcher-actions">
            <a href="{{ route('login') }}" target="_blank" rel="noopener" class="account-switcher-action-link" role="menuitem">
                <span>+</span> Ouvrir un autre compte (nouvel onglet)
            </a>

            @if($accountCount > 1)
                <form method="POST" action="{{ route('logout.all') }}" class="account-switcher-form">
                    @csrf
                    <button type="submit" class="account-switcher-action-danger" role="menuitem">
                        Déconnecter tous les comptes
                    </button>
                </form>
            @endif
        </div>
    </div>
</details>
