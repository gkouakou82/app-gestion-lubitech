@extends('approcaisse.layout')
@section('title', 'Gestion Approcaisse — Soldes & Opérations')
@section('approcaisse_content')
    <div class="stock-header"><div><h1>Gestion Approcaisse</h1><p>Suivez les approvisionnements (entrées), les sorties et le solde de chaque caisse en temps réel.</p></div><a href="{{ route('approvisionnements.index') }}" class="btn btn-primary">＋ Approvisionnement Caisse (Entrée)</a></div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px;margin-bottom:19px">
        <div class="stat-card"><div class="stat-label">Total Approcaisse (Entrées)</div><div class="stat-value">{{ number_format($totalEntries, 0, ',', ' ') }} <span style="font-size:12px">FCFA</span></div></div>
        <div class="stat-card"><div class="stat-label">Total des sorties</div><div class="stat-value">{{ number_format($totalExits, 0, ',', ' ') }} <span style="font-size:12px">FCFA</span></div></div>
        <div class="stat-card"><div class="stat-label">Solde global</div><div class="stat-value">{{ number_format($totalBalance, 0, ',', ' ') }} <span style="font-size:12px">FCFA</span></div></div>
    </div>
    <div class="panel" id="soldes-caisses" style="margin-bottom:18px">
        <div class="panel-head"><div class="panel-title">Solde de caisse — Mes caisses</div><a href="{{ route('categories-caisse.index') }}" class="btn btn-secondary btn-small">Gérer les catégories</a></div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;padding:18px">
            @forelse($caisses as $caisse)
                <div style="padding:15px;border:1px solid #e8edf4;border-radius:12px;{{ $caisse->is_active ? '' : 'opacity:.6' }}">
                    <div style="display:flex;justify-content:space-between;gap:8px"><strong style="font-size:12px;color:#24324a">{{ $caisse->name }}</strong>@if(!$caisse->is_active)<span class="badge badge-gray">Inactive</span>@endif</div>
                    <div style="margin:10px 0 12px;color:#055283;font-size:19px;font-weight:800">{{ number_format($caisse->balance(), 0, ',', ' ') }} <span style="font-size:10px">FCFA</span></div>
                    @if(auth()->user()->canSubmenuAction('approcaisse.dashboard', 'modifier') || auth()->user()->canSubmenuAction('approcaisse.balance', 'modifier'))
                        <form method="POST" action="{{ route('caisses.update', $caisse) }}" class="row-actions">
                            @csrf @method('PUT')
                            <input class="input" style="min-height:32px;max-width:145px;font-size:11px" name="name" value="{{ $caisse->name }}" required>
                            <input type="hidden" name="is_active" value="{{ $caisse->is_active ? 1 : 0 }}">
                            <button class="btn btn-secondary btn-small">Renommer</button>
                        </form>
                    @endif
                    <div class="row-actions" style="margin-top:8px">
                        @if(auth()->user()->canSubmenuAction('approcaisse.dashboard', 'modifier') || auth()->user()->canSubmenuAction('approcaisse.balance', 'modifier'))
                            <form method="POST" action="{{ route('caisses.update', $caisse) }}">
                                @csrf @method('PUT')
                                <input type="hidden" name="name" value="{{ $caisse->name }}">
                                <input type="hidden" name="is_active" value="{{ $caisse->is_active ? 0 : 1 }}">
                                <button class="btn btn-secondary btn-small">{{ $caisse->is_active ? 'Désactiver' : 'Activer' }}</button>
                            </form>
                        @endif
                        @if(auth()->user()->canSubmenuAction('approcaisse.dashboard', 'supprimer') || auth()->user()->canSubmenuAction('approcaisse.balance', 'supprimer'))
                            <form method="POST" action="{{ route('caisses.destroy', $caisse) }}" onsubmit="return confirm('Supprimer cette caisse ?')">@csrf @method('DELETE')<button class="btn btn-danger btn-small">Supprimer</button></form>
                        @endif
                    </div>
                </div>
            @empty<div class="empty-state">Créez une caisse pour suivre vos mouvements.</div>@endforelse
            @if(auth()->user()->canSubmenuAction('approcaisse.dashboard', 'creer') || auth()->user()->canSubmenuAction('approcaisse.balance', 'creer'))
                <form method="POST" action="{{ route('caisses.store') }}" style="padding:15px;border:1px dashed #d9e0e9;border-radius:12px;display:grid;gap:9px;align-content:start">
                    @csrf
                    <div class="table-primary">＋ Nouvelle caisse</div>
                    <input class="input" name="name" placeholder="Ex. Caisse Espèces" required>
                    <input class="input" type="number" min="0" step="1" name="opening_balance" value="0" placeholder="Solde initial (FCFA)" required>
                    <button class="btn btn-primary btn-small">Créer la caisse</button>
                </form>
            @endif
        </div>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,360px),1fr));gap:18px">
        <form method="POST" action="{{ route('caisse-transactions.store') }}" class="panel" id="operation-form">
            @csrf
            <input type="hidden" name="type" value="sortie">
            <div class="panel-head">
                <div class="panel-title">Nouvelle sortie de caisse</div>
                <a href="{{ route('approvisionnements.index') }}" style="font-size:11px;color:#055283;text-decoration:none">Entrée ? Approvisionnement →</a>
            </div>
            <div class="panel-body" style="display:grid;gap:13px">
                <div class="form-grid">
                    <div class="field"><label for="caisse_id">Caisse *</label><select class="input" name="caisse_id" id="caisse_id" required>@foreach($caisses->where('is_active', true) as $caisse)<option value="{{ $caisse->id }}" @selected(old('caisse_id') == $caisse->id)>{{ $caisse->name }}</option>@endforeach</select></div>
                    <div class="field"><label for="categorie_caisse_id">Catégorie de sortie *</label><select class="input" name="categorie_caisse_id" id="categorie_caisse_id" required>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('categorie_caisse_id') == $category->id)>{{ $category->name }}</option>@endforeach</select></div>
                    <div class="field"><label for="amount">Montant (FCFA) *</label><input class="input" id="amount" name="amount" type="number" min="1" step="0.01" value="{{ old('amount') }}" required></div>
                    <div class="field"><label for="mode">Mode de paiement</label><select class="input" id="mode" name="mode"><option value="">Non précisé</option><option value="especes" @selected(old('mode') === 'especes')>Espèces</option><option value="orange_money" @selected(old('mode') === 'orange_money')>Mobile Money</option><option value="banque" @selected(old('mode') === 'banque')>Virement</option><option value="autre" @selected(old('mode') === 'autre')>Chèque / Autre</option></select></div>
                    <div class="field"><label for="transaction_date">Date *</label><input class="input" type="date" id="transaction_date" name="transaction_date" value="{{ old('transaction_date', now()->toDateString()) }}" required>@include('components.date-backdate-tools', ['targetId' => 'transaction_date'])</div>
                    <div class="field"><label for="note">Motif</label><input class="input" id="note" name="note" value="{{ old('note') }}" placeholder="Détail de la sortie"></div>
                </div>
                <button class="btn btn-primary">Enregistrer la sortie</button>
            </div>
        </form>
        <div class="panel">
            <div class="panel-head"><div class="panel-title">Historique récent</div><a href="{{ route('rapports.index') }}" style="font-size:11px;color:#055283;text-decoration:none">Voir le journal complet →</a></div>
            <div class="table-wrap"><table class="data-table"><thead><tr><th>Date</th><th>Source</th><th>Caisse</th><th>Montant</th><th>Par</th></tr></thead><tbody>
                @forelse($transactions as $transaction)
                    <tr><td>{{ $transaction->transaction_date->format('d/m/Y') }}</td><td><span class="table-primary">{{ $transaction->sourceLabel() }}</span></td><td>{{ $transaction->caisse->name }}</td><td style="font-weight:750;color:{{ $transaction->type === 'entree' ? '#278151' : '#bb4b45' }}">{{ $transaction->type === 'entree' ? '+' : '−' }}{{ number_format($transaction->amount, 0, ',', ' ') }} FCFA</td><td>{{ $transaction->createdBy?->name ?? '—' }}</td></tr>
                @empty<tr><td colspan="5" class="empty-state">Aucun mouvement enregistré.</td></tr>@endforelse
            </tbody></table></div><div class="pagination">{{ $transactions->links() }}</div>
        </div>
    </div>
@endsection
