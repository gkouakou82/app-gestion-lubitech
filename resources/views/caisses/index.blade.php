@extends('approcaisse.layout')
@section('title', 'Gestion Approcaisse — Soldes & Opérations')
@section('approcaisse_content')
    <div class="stock-header"><div><h1>Gestion Approcaisse</h1><p>Suivez les approvisionnements (entrées), les sorties et le solde de chaque caisse en temps réel.</p></div><a href="{{ route('approvisionnements.index') }}" class="btn btn-primary">＋ Approvisionnement Caisse (Entrée)</a></div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px;margin-bottom:19px">
        <div class="stat-card"><div class="stat-label">Total Approcaisse (Entrées)</div><div class="stat-value">{{ number_format($totalEntries, 0, ',', ' ') }} <span style="font-size:12px">FCFA</span></div></div>
        <div class="stat-card"><div class="stat-label">Total des sorties</div><div class="stat-value">{{ number_format($totalExits, 0, ',', ' ') }} <span style="font-size:12px">FCFA</span></div></div>
        <div class="stat-card"><div class="stat-label">Solde global</div><div class="stat-value">{{ number_format($totalBalance, 0, ',', ' ') }} <span style="font-size:12px">FCFA</span></div></div>
    </div>
    @php
        $activeCaisses = $caisses->where('is_active', true)->values();
        $singleCaisse = $activeCaisses->count() === 1 ? $activeCaisses->first() : null;
        $isSoldeFocus = request()->query('view') === 'solde';
    @endphp
    <style>
        .solde-boom-stage {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 225px;
            padding: 36px 0;
            overflow: hidden;
            perspective: 900px;
            background: radial-gradient(circle at center, rgba(220, 38, 38, 0.12) 0%, rgba(255, 255, 255, 0) 70%);
            border-radius: 12px;
        }
        .solde-boom-ring {
            position: absolute;
            width: 110px;
            height: 110px;
            border-radius: 999px;
            border: 4px solid rgba(220, 38, 38, 0.6);
            opacity: 0;
            pointer-events: none;
            animation: soldeShockwave 1.05s cubic-bezier(0.16, 1, 0.3, 1) 0.2s forwards;
        }
        .solde-marquee-wrap {
            position: relative;
            z-index: 2;
            width: 100%;
            overflow: hidden;
            animation: soldeBoomIn 0.85s cubic-bezier(0.22, 1.35, 0.36, 1) both;
        }
        .solde-marquee-track {
            display: inline-flex;
            align-items: center;
            white-space: nowrap;
            min-width: 100%;
            will-change: transform;
            animation: soldeMarqueeScroll 24s linear 0.85s infinite;
        }
        .solde-boom-amount {
            display: inline-flex;
            align-items: baseline;
            gap: 10px;
            padding: 0 42px;
            color: #dc2626;
            font-size: clamp(32px, 4.6vw, 52px);
            font-weight: 900;
            letter-spacing: 0.02em;
            line-height: 1.1;
            text-transform: uppercase;
            text-shadow: 0 0 14px rgba(239, 68, 68, 0.45), 0 6px 20px rgba(185, 28, 28, 0.32);
        }
        .solde-boom-label {
            font-size: 0.55em;
            font-weight: 900;
            color: #b91c1c;
            letter-spacing: 0.08em;
        }
        .solde-boom-currency {
            font-size: 0.46em;
            font-weight: 900;
            letter-spacing: 0.06em;
        }
        .solde-sparks-layer {
            position: absolute;
            inset: 0;
            z-index: 3;
            pointer-events: none;
            overflow: hidden;
        }
        .solde-spark {
            position: absolute;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: radial-gradient(circle, #fecaca 0%, #ef4444 45%, #dc2626 100%);
            box-shadow: 0 0 8px 3px rgba(239, 68, 68, 0.85), 0 0 16px 5px rgba(220, 38, 38, 0.55);
            opacity: 0;
            animation: sparkBurst var(--dur, 1.8s) ease-out var(--delay, 0s) infinite;
        }
        .solde-spark::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 16px;
            height: 2.5px;
            border-radius: 99px;
            background: linear-gradient(90deg, rgba(239, 68, 68, 0.95), transparent);
            transform: translate(-100%, -50%) rotate(var(--ang, 0deg));
            transform-origin: right center;
        }
        @keyframes soldeBoomIn {
            0% {
                opacity: 0;
                transform: translateZ(-500px) scale(0.08);
                filter: blur(10px);
            }
            55% {
                opacity: 1;
                transform: translateZ(40px) scale(1.22);
                filter: blur(0px);
            }
            75% {
                transform: translateZ(0px) scale(0.94);
            }
            100% {
                opacity: 1;
                transform: translateZ(0px) scale(1);
            }
        }
        @keyframes soldeMarqueeScroll {
            0%    { transform: translate(100%, 32px) rotate(-2deg); }
            12.5% { transform: translate(75%, -34px) rotate(2deg); }
            25%   { transform: translate(50%, 32px) rotate(-2deg); }
            37.5% { transform: translate(25%, -34px) rotate(2deg); }
            50%   { transform: translate(0%, 32px) rotate(-2deg); }
            62.5% { transform: translate(-25%, -34px) rotate(2deg); }
            75%   { transform: translate(-50%, 32px) rotate(-2deg); }
            87.5% { transform: translate(-75%, -34px) rotate(2deg); }
            100%  { transform: translate(-100%, 32px) rotate(-2deg); }
        }
        @keyframes soldeShockwave {
            0%   { opacity: 0.9; transform: scale(0.4); }
            100% { opacity: 0; transform: scale(4.5); }
        }
        @keyframes sparkBurst {
            0% {
                opacity: 0;
                transform: translate(0, 0) scale(0.3);
            }
            15% {
                opacity: 1;
                transform: translate(calc(var(--tx) * 0.25), calc(var(--ty) * 0.25)) scale(1.25);
            }
            75% {
                opacity: 0.9;
            }
            100% {
                opacity: 0;
                transform: translate(var(--tx), var(--ty)) scale(0.2);
            }
        }
    </style>
    <div class="panel" id="soldes-caisses" style="margin-bottom:18px;{{ $isSoldeFocus ? 'border:2px solid #dc2626;box-shadow:0 10px 28px rgba(220,38,38,.16)' : '' }}">
        <div class="panel-head">
            <div class="panel-title">{{ $isSoldeFocus ? 'Solde de caisse' : ($caisses->count() <= 1 ? 'Caisse unique — Solde actuel' : 'Solde de caisse — Mes caisses') }}</div>
            @unless($isSoldeFocus)
                <a href="{{ route('categories-caisse.index') }}" class="btn btn-secondary btn-small">Gérer les catégories</a>
            @endunless
        </div>
        @if($isSoldeFocus)
            <div style="padding:18px">
                <div class="solde-boom-stage" id="solde-boom-stage">
                    <span class="solde-boom-ring" aria-hidden="true"></span>
                    <div class="solde-sparks-layer" aria-hidden="true">
                        <span class="solde-spark" style="left:12%;top:55%;--tx:-48px;--ty:-54px;--ang:45deg;--dur:1.5s;--delay:0s"></span>
                        <span class="solde-spark" style="left:18%;top:42%;--tx:52px;--ty:-60px;--ang:-45deg;--dur:1.9s;--delay:0.25s"></span>
                        <span class="solde-spark" style="left:28%;top:62%;--tx:-36px;--ty:48px;--ang:130deg;--dur:1.6s;--delay:0.5s"></span>
                        <span class="solde-spark" style="left:36%;top:48%;--tx:64px;--ty:-44px;--ang:-35deg;--dur:1.7s;--delay:0.15s"></span>
                        <span class="solde-spark" style="left:46%;top:52%;--tx:-60px;--ty:-58px;--ang:42deg;--dur:1.4s;--delay:0.35s"></span>
                        <span class="solde-spark" style="left:52%;top:44%;--tx:58px;--ty:52px;--ang:40deg;--dur:1.8s;--delay:0.1s"></span>
                        <span class="solde-spark" style="left:60%;top:58%;--tx:-52px;--ty:-48px;--ang:48deg;--dur:1.65s;--delay:0.6s"></span>
                        <span class="solde-spark" style="left:68%;top:45%;--tx:62px;--ty:-55px;--ang:-40deg;--dur:1.55s;--delay:0.3s"></span>
                        <span class="solde-spark" style="left:76%;top:60%;--tx:-44px;--ty:50px;--ang:135deg;--dur:1.95s;--delay:0.45s"></span>
                        <span class="solde-spark" style="left:84%;top:48%;--tx:54px;--ty:-62px;--ang:-50deg;--dur:1.5s;--delay:0.2s"></span>
                        <span class="solde-spark" style="left:90%;top:56%;--tx:-58px;--ty:-42px;--ang:36deg;--dur:1.75s;--delay:0.7s"></span>
                        <span class="solde-spark" style="left:42%;top:36%;--tx:22px;--ty:-66px;--ang:-70deg;--dur:1.35s;--delay:0.55s"></span>
                    </div>
                    <div class="solde-marquee-wrap">
                        <div class="solde-marquee-track">
                            <div class="solde-boom-amount">
                                <span class="solde-boom-label">SOLDE DE CAISSE :</span>
                                <strong>{{ number_format($totalBalance, 0, ',', ' ') }}</strong>
                                <span class="solde-boom-currency">FCFA</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <script>
                (function () {
                    const stage = document.getElementById('solde-boom-stage');
                    if (!stage) return;
                    const replayBoom = () => {
                        const ring = stage.querySelector('.solde-boom-ring');
                        const wrap = stage.querySelector('.solde-marquee-wrap');
                        if (ring) {
                            ring.style.animation = 'none';
                            void ring.offsetWidth;
                            ring.style.animation = '';
                        }
                        if (wrap) {
                            wrap.style.animation = 'none';
                            void wrap.offsetWidth;
                            wrap.style.animation = '';
                        }
                    };
                    setInterval(replayBoom, 15000);
                })();
            </script>
        @else
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;padding:18px">
                @forelse($caisses as $caisse)
                    <div style="padding:15px;border:1px solid #e8edf4;border-radius:12px;{{ $caisse->is_active ? '' : 'opacity:.6' }}">
                        <div style="display:flex;justify-content:space-between;gap:8px"><strong style="font-size:12px;color:#24324a">{{ $caisse->name }}</strong>@if(!$caisse->is_active)<span class="badge badge-gray">Inactive</span>@endif</div>
                        <div style="margin:10px 0 12px;color:#dc2626;font-size:21px;font-weight:900">{{ number_format($caisse->balance(), 0, ',', ' ') }} <span style="font-size:11px">FCFA</span></div>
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
                        </div>
                    </div>
                @empty<div class="empty-state">Créez votre caisse unique pour suivre vos mouvements.</div>@endforelse
                @if($caisses->isEmpty() && (auth()->user()->canSubmenuAction('approcaisse.dashboard', 'creer') || auth()->user()->canSubmenuAction('approcaisse.balance', 'creer')))
                    <form method="POST" action="{{ route('caisses.store') }}" style="padding:15px;border:1px dashed #d9e0e9;border-radius:12px;display:grid;gap:9px;align-content:start">
                        @csrf
                        <div class="table-primary">＋ Créer la caisse unique</div>
                        <input class="input" name="name" placeholder="Ex. Caisse Principale" required>
                        <input class="input" type="number" min="0" step="1" name="opening_balance" value="0" placeholder="Solde initial (FCFA)" required>
                        <button class="btn btn-primary btn-small">Créer la caisse</button>
                    </form>
                @endif
            </div>
        @endif
    </div>
    <div style="display:grid;grid-template-columns:1fr;gap:18px;{{ $isSoldeFocus ? 'opacity:.35;filter:grayscale(100%);pointer-events:none;user-select:none' : '' }}" @if($isSoldeFocus) aria-disabled="true" @endif>
        <form method="POST" action="{{ route('caisse-transactions.store') }}" class="panel" id="operation-form">
            @csrf
            <input type="hidden" name="type" value="sortie">
            <div class="panel-head">
                <div class="panel-title">Nouvelle sortie de caisse @if($isSoldeFocus)<span class="badge badge-gray" style="margin-left:8px">Grisé — vue Solde de caisse</span>@endif</div>
                <a href="{{ route('approvisionnements.index') }}" style="font-size:11px;color:#055283;text-decoration:none">Entrée ? Approvisionnement →</a>
            </div>
            <div class="panel-body" style="display:grid;gap:13px">
                <div class="form-grid" style="align-items:start">
                    @if($singleCaisse)
                        <input type="hidden" name="caisse_id" value="{{ $singleCaisse->id }}">
                        <div class="field"><label>Caisse</label><input class="input" type="text" value="{{ $singleCaisse->name }}" readonly style="background:#f8fafc;color:#0A2A5E;font-weight:700"></div>
                    @else
                        <div class="field"><label for="caisse_id">Caisse *</label><select class="input" name="caisse_id" id="caisse_id" required>@foreach($activeCaisses as $caisse)<option value="{{ $caisse->id }}" @selected(old('caisse_id') == $caisse->id)>{{ $caisse->name }}</option>@endforeach</select></div>
                    @endif
                    <div class="field">
                        <label for="categorie_caisse_id">Catégorie de sortie *</label>
                        <select class="input" name="categorie_caisse_id" id="categorie_caisse_id" required onchange="const w = document.getElementById('custom-category-wrap'); const i = document.getElementById('custom_category_name'); const show = this.value === '__other__'; w.style.display = show ? 'grid' : 'none'; i.required = show; if (show) i.focus();">
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('categorie_caisse_id') == $category->id)>{{ $category->name }}</option>
                            @endforeach
                            <option value="__other__" @selected(old('categorie_caisse_id') === '__other__')>＋ Autre (saisir un nouvel intitulé)…</option>
                        </select>
                    </div>
                    <div class="field wide" id="custom-category-wrap" style="display:{{ old('categorie_caisse_id') === '__other__' ? 'grid' : 'none' }}">
                        <label for="custom_category_name">Nouvel intitulé de catégorie *</label>
                        <input class="input" id="custom_category_name" name="custom_category_name" value="{{ old('custom_category_name') }}" placeholder="Ex. Maintenance, Sous-traitance, Divers…" @required(old('categorie_caisse_id') === '__other__')>
                    </div>
                    <div class="field"><label for="amount">Montant (FCFA) *</label><input class="input" id="amount" name="amount" type="number" min="1" step="0.01" value="{{ old('amount') }}" required></div>
                    <div class="field"><label for="mode">Mode de paiement</label><select class="input" id="mode" name="mode"><option value="">Non précisé</option><option value="especes" @selected(old('mode') === 'especes')>Espèces</option><option value="orange_money" @selected(old('mode') === 'orange_money')>Mobile Money</option><option value="banque" @selected(old('mode') === 'banque')>Virement</option><option value="autre" @selected(old('mode') === 'autre')>Chèque / Autre</option></select></div>
                    <div class="field" style="align-content:start"><label for="transaction_date">Date *</label><input class="input" type="date" id="transaction_date" name="transaction_date" value="{{ old('transaction_date', now()->toDateString()) }}" required>@include('components.date-backdate-tools', ['targetId' => 'transaction_date'])</div>
                    <div class="field" style="align-content:start"><label for="note">Motif</label><input class="input" id="note" name="note" value="{{ old('note') }}" placeholder="Détail de la sortie"></div>
                    <div class="field wide"><label for="recipient_name">Remis à (Bénéficiaire) *</label><input class="input" id="recipient_name" name="recipient_name" value="{{ old('recipient_name') }}" placeholder="Nom et prénom de la personne à qui l’argent est remis" required></div>
                </div>
                <button class="btn btn-primary">Enregistrer la sortie</button>
            </div>
        </form>
    </div>
@endsection
