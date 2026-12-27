@extends('approcaisse.layout')
@section('title', 'Approvisionnement Caisse')
@section('approcaisse_content')
    <div class="stock-header">
        <div>
            <h1>Approvisionnement Caisse</h1>
            <p>Enregistrez toutes les entrées d’argent en caisse : approvisionnement, paiement client (Proforma) ou autre entrée.</p>
        </div>
        <a href="{{ route('caisses.index') }}" class="btn btn-secondary">← Tableau de bord Caisse</a>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,360px),1fr));gap:18px;margin-bottom:20px">
        <form method="POST" action="{{ route('approvisionnements.store') }}" class="panel" id="supply-form">
            @csrf
            <div class="panel-head"><div class="panel-title">Nouvelle entrée / Approvisionnement Caisse</div></div>
            <div class="panel-body" style="display:grid;gap:13px">
                @php($singleCaisse = $caisses->count() === 1 ? $caisses->first() : null)
                <div class="field">
                    <label for="source_type">Source *</label>
                    <select class="input" name="source_type" id="source_type" required>
                        <option value="approvisionnement" @selected(old('source_type', 'approvisionnement') === 'approvisionnement')>Approvisionnement (Banque / Fonds propre)</option>
                        <option value="paiement_client" @selected(old('source_type') === 'paiement_client')>Paiement Client (Proforma)</option>
                        <option value="autre_entree" @selected(old('source_type') === 'autre_entree')>Autre Entrée</option>
                        @if(! $singleCaisse)
                            <option value="transfert" @selected(old('source_type') === 'transfert')>Transfert entre caisses</option>
                        @endif
                    </select>
                </div>

                <div class="field" id="proforma-field" style="display:none">
                    <label for="devis_id">Proforma liée *</label>
                    <select class="input" name="devis_id" id="devis_id">
                        <option value="">Sélectionner une proforma</option>
                        @foreach($proformas as $proforma)
                            <option value="{{ $proforma->id }}" data-total="{{ $proforma->total }}" @selected(old('devis_id') == $proforma->id)>
                                {{ $proforma->number }} — {{ $proforma->client?->name ?? 'Client' }} ({{ number_format($proforma->total, 0, ',', ' ') }} FCFA)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-grid" id="transfer-fields">
                    <div class="field" id="source-field" style="display:none">
                        <label for="caisse_source_id">Caisse source *</label>
                        <select class="input" name="caisse_source_id" id="caisse_source_id">
                            <option value="">Sélectionner</option>
                            @foreach($caisses as $caisse)
                                <option value="{{ $caisse->id }}" @selected(old('caisse_source_id') == $caisse->id)>{{ $caisse->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if($singleCaisse)
                        <input type="hidden" name="caisse_destination_id" id="caisse_destination_id" value="{{ $singleCaisse->id }}">
                        <div class="field">
                            <label>Caisse unique</label>
                            <input class="input" type="text" value="{{ $singleCaisse->name }}" readonly style="background:#f8fafc;color:#0A2A5E;font-weight:700">
                        </div>
                    @else
                        <div class="field">
                            <label for="caisse_destination_id">Caisse destination *</label>
                            <select class="input" name="caisse_destination_id" id="caisse_destination_id" required>
                                <option value="">Sélectionner</option>
                                @foreach($caisses as $caisse)
                                    <option value="{{ $caisse->id }}" @selected(old('caisse_destination_id') == $caisse->id)>{{ $caisse->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="field">
                        <label for="movement_date">Date *</label>
                        <input class="input" type="date" id="movement_date" name="movement_date" value="{{ old('movement_date', now()->toDateString()) }}" required>
                        @include('components.date-backdate-tools', ['targetId' => 'movement_date'])
                    </div>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label for="amount">Montant (FCFA) *</label>
                        <input class="input" id="amount" name="amount" type="number" min="1" step="0.01" value="{{ old('amount') }}" required>
                    </div>
                    <div class="field">
                        <label for="mode">Mode de paiement *</label>
                        <select class="input" name="mode" id="mode" required>
                            @foreach(\App\Models\Approvisionnement::PAYMENT_MODES as $modeKey => $modeLabel)
                                <option value="{{ $modeKey }}" @selected(old('mode', 'especes') === $modeKey)>{{ $modeLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label for="bank_name">Banque de retrait</label>
                        <input class="input" id="bank_name" name="bank_name" list="banques-list" value="{{ old('bank_name') }}" placeholder="Ex. SGBCI, BICICI, NSIA Banque…">
                        <datalist id="banques-list">
                            @foreach(\App\Models\Approvisionnement::DEFAULT_BANKS as $bankOption)
                                <option value="{{ $bankOption }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <div class="field">
                        <label for="cheque_number">Numéro de chèque</label>
                        <input class="input" id="cheque_number" name="cheque_number" value="{{ old('cheque_number') }}" placeholder="Ex. CHQ-0045892">
                    </div>
                </div>

                <div class="field">
                    <label for="note">Motif</label>
                    <input class="input" id="note" name="note" value="{{ old('note') }}" placeholder="Ex. Approvisionnement banque, règlement proforma, remboursement...">
                </div>

                <div class="field">
                    <label for="received_by">Reçu par</label>
                    <input class="input" id="received_by" name="received_by" value="{{ old('received_by', auth()->user()->name) }}" placeholder="Nom de la personne ayant reçu les fonds">
                </div>

                <button class="btn btn-primary">Enregistrer l’approvisionnement</button>
            </div>
        </form>

        <div class="panel">
            <div class="panel-head"><div class="panel-title">À savoir</div></div>
            <div class="panel-body" style="color:#68758a;font-size:12px;line-height:1.8">
                <p style="margin-top:0"><strong>Approvisionnement Caisse</strong> est désormais le point d’entrée unique de tous les encaissements.</p>
                <p>Choisissez <strong>Approvisionnement (Banque / Fonds propre)</strong> pour alimenter la caisse, <strong>Paiement Client (Proforma)</strong> pour lier un règlement à une proforma, ou <strong>Autre Entrée</strong> pour tout autre encaissement.</p>
                <p style="margin-bottom:0">Toutes les entrées apparaissent dans l’<strong>Historique / Journal de caisse</strong> avec leur source et mettent à jour le solde immédiatement.</p>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head"><div class="panel-title">Historique des approvisionnements & entrées</div></div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Source</th>
                        <th>Caisse</th>
                        <th>Mode</th>
                        <th>Banque / N° Chèque</th>
                        <th>Montant</th>
                        <th>Motif</th>
                        <th>Reçu par</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($history as $movement)
                        <tr>
                            <td>{{ $movement->movement_date->format('d/m/Y') }}</td>
                            <td>
                                <span class="badge {{ $movement->source_type === 'paiement_client' ? 'badge-green' : ($movement->type === 'transfert' ? 'badge-gray' : 'badge-orange') }}">
                                    {{ $movement->sourceLabel() }}
                                </span>
                                @if($movement->devis?->client)
                                    <div class="table-muted">{{ $movement->devis->client->name }}</div>
                                @endif
                            </td>
                            <td>{{ $movement->destination->name }}</td>
                            <td>{{ $movement->modeLabel() }}</td>
                            <td>
                                @if($movement->bank_name || $movement->cheque_number)
                                    <div class="table-primary">{{ $movement->bank_name ?: '—' }}</div>
                                    @if($movement->cheque_number)
                                        <div class="table-muted">N° {{ $movement->cheque_number }}</div>
                                    @endif
                                @else
                                    <span class="table-muted">—</span>
                                @endif
                            </td>
                            <td class="table-primary" style="color:#278151">+{{ number_format($movement->amount, 0, ',', ' ') }} FCFA</td>
                            <td>{{ $movement->note ?: '—' }}</td>
                            <td>{{ $movement->received_by ?: ($movement->createdBy?->name ?? '—') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-state">Aucun approvisionnement enregistré.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $history->links() }}</div>
    </div>

    <script>
        (() => {
            const sourceType = document.getElementById('source_type');
            const proformaField = document.getElementById('proforma-field');
            const devisSelect = document.getElementById('devis_id');
            const sourceField = document.getElementById('source-field');
            const caisseSource = document.getElementById('caisse_source_id');
            const destination = document.getElementById('caisse_destination_id');
            const amountInput = document.getElementById('amount');

            const update = () => {
                const isClientPayment = sourceType.value === 'paiement_client';
                const isTransfer = sourceType.value === 'transfert';

                proformaField.style.display = isClientPayment ? 'grid' : 'none';
                devisSelect.required = isClientPayment;
                devisSelect.disabled = !isClientPayment;
                if (!isClientPayment) devisSelect.value = '';

                sourceField.style.display = isTransfer ? 'grid' : 'none';
                caisseSource.required = isTransfer;
                caisseSource.disabled = !isTransfer;
                if (!isTransfer) caisseSource.value = '';

                destination.required = true;
            };

            devisSelect.addEventListener('change', () => {
                const selected = devisSelect.options[devisSelect.selectedIndex];
                if (selected && selected.dataset.total && !amountInput.value) {
                    amountInput.value = selected.dataset.total;
                }
            });

            sourceType.addEventListener('change', update);
            update();
        })();
    </script>
@endsection
