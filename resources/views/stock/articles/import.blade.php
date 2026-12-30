@extends('stock.layout')
@section('title', 'Importation en masse d’articles')
@section('stock_content')
    <div class="stock-header">
        <div>
            <h1>Importation en masse d’articles (Excel / CSV)</h1>
            <p>Vérification automatique des données et détection des doublons avant enregistrement.</p>
        </div>
        <a href="{{ route('stock.articles.index') }}" class="btn btn-secondary">← Retour aux articles</a>
    </div>

    <form method="POST" action="{{ route('stock.articles.import.preview') }}" enctype="multipart/form-data" class="panel" style="margin-bottom:18px">
        @csrf
        <div class="panel-head"><div class="panel-title">1. Charger le fichier Excel ou CSV (.xlsx, .ods, .csv, .txt, .xml, .xls)</div></div>
        <div class="panel-body" style="display:grid;gap:12px">
            <div class="table-muted">Colonnes reconnues : <code>designation;categorie;marque;unite;quantite_initiale;seuil_minimum;prix_achat;prix_vente;code_barres</code></div>
            <div style="display:flex;gap:12px;align-items:end;flex-wrap:wrap">
                <div class="field" style="flex:1 1 260px"><label for="file">Fichier Excel / CSV *</label><input id="file" type="file" name="file" accept=".xlsx,.xls,.ods,.csv,.txt,.tsv,.xml" class="input" required></div>
                <button class="btn btn-primary">Analyser et vérifier les doublons</button>
            </div>
        </div>
    </form>

    @if(! empty($preview))
        @php($validCount = collect($preview)->where('valid', true)->count())
        <div class="panel">
            <div class="panel-head">
                <div class="panel-title">2. Résultat de vérification ({{ $validCount }}/{{ count($preview) }} valide(s))</div>
                @if($validCount > 0)
                    <form method="POST" action="{{ route('stock.articles.import.confirm') }}">
                        @csrf
                        <button class="btn btn-primary">Valider et importer {{ $validCount }} article(s)</button>
                    </form>
                @endif
            </div>
            <div class="table-wrap"><table class="data-table">
                <thead><tr><th>Ligne</th><th>Désignation</th><th>Catégorie</th><th>Unité</th><th>Qté init.</th><th>Prix achat</th><th>Contrôle</th></tr></thead>
                <tbody>
                @foreach($preview as $row)
                    <tr class="{{ $row['valid'] ? '' : 'stock-row-alert' }}">
                        <td>{{ $row['line'] }}</td>
                        <td class="table-primary">{{ $row['name'] ?: '—' }}</td>
                        <td>{{ $row['category'] ?: '—' }}</td>
                        <td>{{ $row['unit'] }}</td>
                        <td>{{ $row['initial_quantity'] }}</td>
                        <td>{{ number_format($row['purchase_price'], 0, ',', ' ') }} FCFA</td>
                        <td>
                            @if($row['valid'])
                                <span class="badge badge-green">Valide</span>
                            @else
                                <span class="badge badge-red">{{ implode(' · ', $row['errors']) }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        </div>
    @endif
@endsection
