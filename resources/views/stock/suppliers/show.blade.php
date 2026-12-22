@extends('stock.layout')
@section('title', 'Fournisseur — '.$supplier->name)
@section('stock_content')
    <div class="stock-header">
        <div>
            <h1>{{ $supplier->name }}</h1>
            <p>
                {{ collect([$supplier->activity_domain, $supplier->contact_name, $supplier->phone, $supplier->email])->filter()->implode(' · ') ?: 'Fiche fournisseur' }}
            </p>
        </div>
        <a href="{{ route('stock.suppliers.index') }}" class="btn btn-secondary">← Retour aux fournisseurs</a>
    </div>

    <div class="panel" style="margin-bottom:18px">
        <div class="panel-head"><div class="panel-title">Informations complètes du fournisseur</div></div>
        @if(auth()->user()->hasStockPermission('update'))
            <form method="POST" action="{{ route('stock.suppliers.update', $supplier) }}">
                @csrf @method('PUT')
                <div class="panel-body">
                    <div class="form-grid">
                        <div class="field"><label for="name">Raison sociale *</label><input id="name" name="name" class="input" value="{{ old('name', $supplier->name) }}" required></div>
                        <div class="field"><label for="activity_domain">Domaine d’activité</label><input id="activity_domain" name="activity_domain" class="input" value="{{ old('activity_domain', $supplier->activity_domain) }}"></div>
                        <div class="field"><label for="contact_name">Nom du contact</label><input id="contact_name" name="contact_name" class="input" value="{{ old('contact_name', $supplier->contact_name) }}"></div>
                        <div class="field"><label for="phone">Téléphone principal</label><input id="phone" name="phone" class="input" value="{{ old('phone', $supplier->phone) }}"></div>
                        <div class="field"><label for="secondary_phone">Autres téléphones</label><input id="secondary_phone" name="secondary_phone" class="input" value="{{ old('secondary_phone', $supplier->secondary_phone) }}"></div>
                        <div class="field"><label for="whatsapp">WhatsApp</label><input id="whatsapp" name="whatsapp" class="input" value="{{ old('whatsapp', $supplier->whatsapp) }}"></div>
                        <div class="field"><label for="email">E-mail principal</label><input id="email" type="email" name="email" class="input" value="{{ old('email', $supplier->email) }}"></div>
                        <div class="field"><label for="secondary_email">Autres e-mails</label><input id="secondary_email" name="secondary_email" class="input" value="{{ old('secondary_email', $supplier->secondary_email) }}"></div>
                        <div class="field"><label for="address">Adresse géographique</label><input id="address" name="address" class="input" value="{{ old('address', $supplier->address) }}"></div>
                        <div class="field wide"><label for="products_supplied">Produits fournis</label><input id="products_supplied" name="products_supplied" class="input" value="{{ old('products_supplied', $supplier->products_supplied) }}"></div>
                        <div class="field wide"><label for="notes">Observations</label><input id="notes" name="notes" class="input" value="{{ old('notes', $supplier->notes) }}"></div>
                    </div>
                </div>
                <div class="panel-head" style="justify-content:flex-end"><button class="btn btn-primary">Mettre à jour la fiche</button></div>
            </form>
        @else
            <div class="panel-body">
                <div class="form-grid">
                    <div><strong>Domaine d’activité :</strong> {{ $supplier->activity_domain ?: '—' }}</div>
                    <div><strong>Contact :</strong> {{ $supplier->contact_name ?: '—' }}</div>
                    <div><strong>Téléphone :</strong> {{ $supplier->phone ?: '—' }}</div>
                    <div><strong>Autres téléphones :</strong> {{ $supplier->secondary_phone ?: '—' }}</div>
                    <div><strong>WhatsApp :</strong> {{ $supplier->whatsapp ?: '—' }}</div>
                    <div><strong>E-mail :</strong> {{ $supplier->email ?: '—' }}</div>
                    <div><strong>Autres e-mails :</strong> {{ $supplier->secondary_email ?: '—' }}</div>
                    <div><strong>Adresse :</strong> {{ $supplier->address ?: '—' }}</div>
                    <div class="wide"><strong>Produits fournis :</strong> {{ $supplier->products_supplied ?: '—' }}</div>
                    <div class="wide"><strong>Observations :</strong> {{ $supplier->notes ?: '—' }}</div>
                </div>
            </div>
        @endif
    </div>

    <div class="panel" style="margin-bottom:18px">
        <div class="panel-head"><div class="panel-title">Historique des entrées de stock ({{ $supplier->entries->count() }})</div></div>
        <div class="table-wrap"><table class="data-table stock-table">
            <thead><tr><th>N° Bon</th><th>Date</th><th>Motif</th><th>Statut</th>@if($canViewFinancials)<th style="text-align:right">Montant</th>@endif<th>Par</th></tr></thead>
            <tbody>
            @forelse($supplier->entries as $e)
                <tr>
                    <td class="table-primary"><a href="{{ route('stock.entries.show', $e) }}" style="text-decoration:none;color:#0A2A5E">{{ $e->number }}</a></td>
                    <td>{{ $e->entry_date->format('d/m/Y') }}</td>
                    <td>{{ $e->motif }}</td>
                    <td><span class="badge {{ $e->status === 'valide' ? 'badge-green' : 'badge-orange' }}">{{ \App\Models\Stock\StockEntry::STATUS_LABELS[$e->status] ?? $e->status }}</span></td>
                    @if($canViewFinancials)<td class="table-primary" style="text-align:right">{{ number_format((float) $e->total_amount, 0, ',', ' ') }} FCFA</td>@endif
                    <td>{{ $e->createdBy?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ $canViewFinancials ? 6 : 5 }}" class="empty-state">Aucune entrée enregistrée pour ce fournisseur.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
@endsection
