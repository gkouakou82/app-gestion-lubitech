@extends('visites.layout')
@section('title', $visit->exists ? 'Modifier la visite' : 'Nouvelle Visite Client')
@section('visites_content')
    <div class="stock-header">
        <div>
            <h1>{{ $visit->exists ? 'Modifier la visite client' : 'Nouvelle Visite Client' }}</h1>
            <p>Vendeur : <strong>{{ $visit->exists ? ($visit->vendeur?->name ?? auth()->user()->name) : auth()->user()->name }}</strong></p>
        </div>
        <a href="{{ route('visites.index') }}" class="btn btn-secondary">← Liste des visites</a>
    </div>

    <form method="POST" action="{{ $visit->exists ? route('visites.update', $visit) : route('visites.store') }}" class="panel">
        @csrf
        @if($visit->exists) @method('PUT') @endif

        <div class="panel-body" style="display:grid;gap:18px">
            <div class="form-grid">
                <div class="field">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px">
                        <label for="client_id">Client visité *</label>
                        @if(! $visit->exists)
                            <button type="button" class="btn btn-secondary btn-small" id="toggle-new-client">+ Nouveau client</button>
                        @endif
                    </div>
                    <input type="hidden" name="create_new_client" id="create_new_client" value="{{ old('create_new_client', '0') }}">
                    <select id="client_id" name="client_id" class="input">
                        <option value="">Sélectionner un client existant</option>
                        @foreach($clients as $c)
                            <option value="{{ $c->id }}" @selected(old('client_id', $visit->client_id) == $c->id)>
                                {{ $c->name }}{{ $c->company ? ' — '.$c->company : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="visit_date">Date de visite *</label>
                    <input id="visit_date" name="visit_date" type="date" class="input" value="{{ old('visit_date', optional($visit->visit_date)->format('Y-m-d') ?? now()->toDateString()) }}" required>
                    @include('components.date-backdate-tools', ['targetId' => 'visit_date'])
                </div>
            </div>

            @if(! $visit->exists)
                <div id="new-client-box" style="display:{{ old('create_new_client') ? 'grid' : 'none' }};gap:12px;padding:15px;border:1px dashed #055283;border-radius:10px;background:#f4f9fd">
                    <div class="table-primary" style="color:#0A2A5E">Créer un nouveau client à la volée</div>
                    <div class="form-grid">
                        <div class="field"><label for="new_client_name">Nom du client *</label><input id="new_client_name" name="new_client_name" class="input" value="{{ old('new_client_name') }}" placeholder="Ex. Kouassi Jean"></div>
                        <div class="field"><label for="new_client_company">Entreprise / Société</label><input id="new_client_company" name="new_client_company" class="input" value="{{ old('new_client_company') }}" placeholder="Ex. IVOIRE TRANSIT"></div>
                        <div class="field"><label for="new_client_phone">Téléphone</label><input id="new_client_phone" name="new_client_phone" class="input" value="{{ old('new_client_phone') }}" placeholder="+225 07 ..."></div>
                        <div class="field"><label for="new_client_email">E-mail</label><input id="new_client_email" name="new_client_email" type="email" class="input" value="{{ old('new_client_email') }}" placeholder="contact@client.ci"></div>
                    </div>
                </div>
            @endif

            <div class="form-grid">
                <div class="field">
                    <label>Type de client *</label>
                    <div style="display:flex;gap:12px;flex-wrap:wrap;padding-top:4px">
                        <label style="display:inline-flex;align-items:center;gap:8px;padding:9px 14px;border:1px solid #cbd5e1;border-radius:9px;background:#f8fafc;cursor:pointer;font-weight:700;font-size:12.5px">
                            <input type="radio" name="client_type" value="prospect" @checked(old('client_type', $visit->client_type ?? 'prospect') === 'prospect') required>
                            <span>🔵 Prospect</span>
                        </label>
                        <label style="display:inline-flex;align-items:center;gap:8px;padding:9px 14px;border:1px solid #cbd5e1;border-radius:9px;background:#f8fafc;cursor:pointer;font-weight:700;font-size:12.5px">
                            <input type="radio" name="client_type" value="recurrent" @checked(old('client_type', $visit->client_type) === 'recurrent') required>
                            <span>🟢 Client récurrent</span>
                        </label>
                    </div>
                </div>

                <div class="field">
                    <label for="location_type">Lieu / Canal *</label>
                    <select id="location_type" name="location_type" class="input" required>
                        @foreach(\App\Models\ClientVisit::LOCATIONS as $key => $label)
                            <option value="{{ $key }}" @selected(old('location_type', $visit->location_type ?? 'sur_place') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div style="padding:15px;border:1px solid #edf0f5;border-radius:10px;background:#fafbfd">
                <div class="panel-title" style="margin-bottom:10px">Interlocuteur rencontré</div>
                <div class="form-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr))">
                    <div class="field"><label for="interlocutor_name">Nom *</label><input id="interlocutor_name" name="interlocutor_name" class="input" value="{{ old('interlocutor_name', $visit->interlocutor_name) }}" placeholder="Ex. M. Touré" required></div>
                    <div class="field"><label for="interlocutor_phone">Téléphone</label><input id="interlocutor_phone" name="interlocutor_phone" class="input" value="{{ old('interlocutor_phone', $visit->interlocutor_phone) }}" placeholder="07 00 00 00 00"></div>
                    <div class="field"><label for="interlocutor_role">Fonction</label><input id="interlocutor_role" name="interlocutor_role" class="input" value="{{ old('interlocutor_role', $visit->interlocutor_role) }}" placeholder="Ex. Gérant, Chef d’atelier"></div>
                </div>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="motif">Motif de la visite *</label>
                    <select id="motif" name="motif" class="input" required>
                        @foreach(\App\Models\ClientVisit::MOTIFS as $key => $label)
                            <option value="{{ $key }}" @selected(old('motif', $visit->motif ?? 'prospection') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="offer_status">Statut des offres en cours *</label>
                    <select id="offer_status" name="offer_status" class="input" required>
                        @foreach(\App\Models\ClientVisit::OFFER_STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected(old('offer_status', $visit->offer_status ?? 'pas_offre') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="field wide" id="motif-other-box" style="display:{{ old('motif', $visit->motif) === 'autre' ? 'grid' : 'none' }}">
                    <label for="motif_other">Préciser le motif *</label>
                    <input id="motif_other" name="motif_other" class="input" value="{{ old('motif_other', $visit->motif_other) }}" placeholder="Saisissez le motif personnalisé">
                </div>
            </div>

            <div class="field">
                <label for="report">Compte rendu de l’échange *</label>
                <textarea id="report" name="report" class="input" rows="5" required placeholder="Ce qui a été dit, besoins exprimés, produits demandés, remarques…">{{ old('report', $visit->report) }}</textarea>
            </div>

            <div style="padding:15px;border:1px solid #edf0f5;border-radius:10px;background:#fafbfd">
                <div class="panel-title" style="margin-bottom:10px">Prochaine action / Relance</div>
                <div class="form-grid">
                    <div class="field">
                        <label for="next_action_date">Rappeler le (Date de relance)</label>
                        <input id="next_action_date" name="next_action_date" type="date" class="input" value="{{ old('next_action_date', optional($visit->next_action_date)->format('Y-m-d')) }}">
                    </div>
                    <div class="field">
                        <label for="next_action_note">Que faire ?</label>
                        <input id="next_action_note" name="next_action_note" class="input" value="{{ old('next_action_note', $visit->next_action_note) }}" placeholder="Ex. Envoyer la proforma, relancer le règlement, livrer échantillon…">
                    </div>
                </div>
            </div>
        </div>

        <div class="panel-head" style="justify-content:flex-end">
            <button type="submit" class="btn btn-primary">{{ $visit->exists ? 'Enregistrer les modifications' : 'Enregistrer la visite' }}</button>
        </div>
    </form>

    <script>
        (() => {
            const motif = document.getElementById('motif');
            const otherBox = document.getElementById('motif-other-box');
            const otherInput = document.getElementById('motif_other');
            const toggleMotif = () => {
                const isOther = motif.value === 'autre';
                otherBox.style.display = isOther ? 'grid' : 'none';
                otherInput.required = isOther;
            };
            motif.addEventListener('change', toggleMotif);
            toggleMotif();

            const btn = document.getElementById('toggle-new-client');
            const box = document.getElementById('new-client-box');
            const flag = document.getElementById('create_new_client');
            const select = document.getElementById('client_id');
            const newName = document.getElementById('new_client_name');

            if (btn && box) {
                const syncNewClient = (creating) => {
                    flag.value = creating ? '1' : '0';
                    box.style.display = creating ? 'grid' : 'none';
                    select.disabled = creating;
                    select.required = !creating;
                    newName.required = creating;
                    btn.textContent = creating ? '← Choisir un client existant' : '+ Nouveau client';
                };
                btn.addEventListener('click', () => syncNewClient(flag.value !== '1'));
                syncNewClient(flag.value === '1');
            }
        })();
    </script>
@endsection
