@extends('proforma.layout')
@section('title', 'Facture Proforma '.$devis->number)
@section('proforma_content')
    <div class="page-heading no-print">
        <div>
            <h1>Facture Proforma {{ $devis->number }}</h1>
            <p>Émise le {{ $devis->devis_date->format('d/m/Y') }} pour {{ $devis->client->name }}@if($devis->createdBy) · Créée par {{ $devis->createdBy->name }}@endif</p>
        </div>
        <div class="row-actions">
            <a class="btn btn-secondary" href="{{ route($canManageQuotes ? 'devis.index' : 'devis.to-collect') }}">← Retour</a>
            @if($canManageQuotes)
                @if(auth()->user()->canSubmenuAction('proforma.orders', 'creer'))
                    <form method="POST" action="{{ route('bons-commande.from-devis', $devis) }}">
                        @csrf
                        <button class="btn btn-secondary">→ Bon de commande</button>
                    </form>
                @endif
                @if(auth()->user()->canSubmenuAction('proforma.deliveries', 'creer'))
                    <form method="POST" action="{{ route('bons-livraison.from-devis', $devis) }}">
                        @csrf
                        <button class="btn btn-secondary">→ Bon de livraison</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('devis.duplicate', $devis) }}">
                    @csrf
                    <button class="btn btn-secondary">⧉ Dupliquer</button>
                </form>
            @endif
            <a class="btn btn-secondary" href="{{ route('devis.preview', $devis) }}" target="_blank" rel="noopener">👁 Aperçu exact</a>
            <button type="button" class="btn btn-secondary" onclick="window.print()">🖨 Imprimer</button>
            <a class="btn btn-primary" href="{{ route('devis.pdf', $devis) }}">↓ Imprimer / Exporter PDF</a>
        </div>
    </div>

    <div class="quote-paper proforma-sheet" style="padding: 28px 30px;">
        @include('admin.proformas._document', [
            'proforma' => $devis,
            'logoSrc' => $companyLogoUrl,
        ])
    </div>

    <div class="no-print" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr));gap:16px;margin-top:18px">
        @php($linkedStockItems = $devis->items->whereNotNull('stock_article_id'))
        @if($linkedStockItems->isNotEmpty())
            <div class="panel">
                <div class="panel-head"><div class="panel-title">Liaison Stock (temps réel)</div></div>
                <div class="panel-body" style="display:grid;gap:10px">
                    @if($devis->stockExit)
                        <div class="flash" style="margin:0">
                            Sortie de stock générée automatiquement :
                            <a href="{{ route('stock.exits.show', $devis->stockExit) }}" style="font-weight:700;color:#0A2A5E">{{ $devis->stockExit->number }}</a>.
                        </div>
                    @elseif(! empty($stockIssues))
                        <div class="flash flash-error" style="margin:0">
                            <strong>Facturation bloquée :</strong> {{ $stockIssues[0] }}
                        </div>
                    @endif
                    <table class="data-table">
                        <thead><tr><th>Article</th><th>Qté proforma</th><th>Stock dispo</th><th>État</th></tr></thead>
                        <tbody>
                            @foreach($linkedStockItems as $line)
                                @php($avail = (float) ($line->stockArticle?->available_quantity ?? 0))
                                <tr>
                                    <td class="table-primary">{{ $line->stockArticle?->reference }} — {{ $line->stockArticle?->name ?? $line->description }}</td>
                                    <td>{{ rtrim(rtrim(number_format((float) $line->quantity, 2, ',', ' '), '0'), ',') }}</td>
                                    <td>{{ rtrim(rtrim(number_format($avail, 2, ',', ' '), '0'), ',') }}</td>
                                    <td>
                                        @if($devis->stockExit)
                                            <span class="badge badge-green">Déduit du stock</span>
                                        @elseif($avail <= 0)
                                            <span class="badge badge-red">Stock vide</span>
                                        @elseif($avail < (float) $line->quantity)
                                            <span class="badge badge-orange">Insuffisant</span>
                                        @else
                                            <span class="badge badge-green">Disponible</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <div class="panel"><div class="panel-head"><div class="panel-title">Statut de la proforma</div></div>
            <div class="panel-body">
                @if($canAccessCash && $devis->transaction)
                    <div class="flash" style="margin:0">Enregistrée en entrée dans {{ $devis->transaction->caisse->name }} le {{ $devis->transaction->transaction_date->format('d/m/Y') }}@if($devis->transaction->createdBy) par {{ $devis->transaction->createdBy->name }}@endif.</div>
                @else
                    @if($canManageQuotes && ! $isCollected)
                    <form method="POST" action="{{ route('devis.status', $devis) }}" style="display:flex;gap:10px;align-items:end">
                        @csrf @method('PATCH')
                        <div class="field" style="flex:1"><label for="status">Statut</label><select id="status" name="status" class="input">@foreach(\App\Models\Devis::STATUS_LABELS as $value => $label)<option value="{{ $value }}" @selected($devis->status === $value)>{{ $label }}</option>@endforeach</select></div>
                        <button class="btn btn-primary">Mettre à jour</button>
                    </form>
                    @endif
                    @if($canAccessCash && $devis->status === 'accepte')
                        <form method="POST" action="{{ route('devis.collect', $devis) }}" style="margin-top:18px;padding-top:18px;border-top:1px solid #edf0f5">
                            @csrf
                            <div style="font-size:12px;font-weight:750;color:#278151;margin-bottom:12px">Ajouter {{ number_format($devis->total, 0, ',', ' ') }} FCFA en entrée de caisse ?</div>
                            <div class="form-grid" style="margin-bottom:12px">
                                @if($caisses->count() === 1)
                                    <input type="hidden" name="caisse_id" value="{{ $caisses->first()->id }}">
                                    <div class="field"><label>Caisse</label><input class="input" type="text" value="{{ $caisses->first()->name }}" readonly style="background:#f8fafc;color:#0A2A5E;font-weight:700"></div>
                                @else
                                    <div class="field"><label for="caisse_id">Caisse</label><select class="input" name="caisse_id" id="caisse_id" required>@foreach($caisses as $caisse)<option value="{{ $caisse->id }}">{{ $caisse->name }}</option>@endforeach</select></div>
                                @endif
                                <div class="field"><label for="mode">Mode de paiement</label><select class="input" name="mode" id="mode" required><option value="especes">Espèces</option><option value="orange_money">Orange Money</option><option value="wave">Wave</option><option value="banque">Banque</option><option value="autre">Autre</option></select></div>
                                <div class="field wide"><label for="collect_date">Date d’encaissement</label><input class="input" type="date" id="collect_date" name="transaction_date" value="{{ old('transaction_date', now()->toDateString()) }}" required>@include('components.date-backdate-tools', ['targetId' => 'collect_date'])</div>
                            </div>
                            <button class="btn btn-primary" @disabled($caisses->isEmpty() || ! empty($stockIssues))>Ajouter en entrée de caisse</button>
                            @if(! empty($stockIssues))<div class="table-muted" style="margin-top:10px;color:#b91c1c">Impossible de facturer : stock vide ou insuffisant.</div>@endif
                            @if($caisses->isEmpty())<div class="table-muted" style="margin-top:10px">Créez d’abord une caisse.</div>@endif
                        </form>
                    @endif
                @endif
            </div>
        </div>
        @if($canManageQuotes && $devis->status === 'brouillon')
            <div class="panel"><div class="panel-head"><div class="panel-title">Actions</div></div><div class="panel-body" style="display:flex;gap:9px;flex-wrap:wrap">
                <a class="btn btn-secondary" href="{{ route('devis.edit', $devis) }}">Modifier la proforma</a>
                <form method="POST" action="{{ route('devis.duplicate', $devis) }}">@csrf<button class="btn btn-secondary">Dupliquer</button></form>
                <form method="POST" action="{{ route('devis.destroy', $devis) }}" onsubmit="return confirm('Supprimer cette facture proforma ?')">@csrf @method('DELETE')<button class="btn btn-danger">Supprimer</button></form>
            </div></div>
        @endif
    </div>
@endsection
