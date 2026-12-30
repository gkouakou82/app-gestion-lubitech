@extends('proforma.layout')
@section('title', 'Clients')
@section('proforma_content')
    <div class="page-heading">
        <div><h1>Clients</h1><p>Centralisez les coordonnées et le suivi de vos clients.</p></div>
        @if(auth()->user()->canSubmenuAction('proforma.clients', 'creer'))
            <div class="row-actions">
                <a href="{{ route('excel-import.form', 'clients') }}" class="btn btn-secondary">📥 Importer Excel</a>
                <a href="{{ route('clients.create') }}" class="btn btn-primary">＋ Nouveau client</a>
            </div>
        @endif
    </div>
    <div class="panel">
        <div class="panel-head"><div class="panel-title">Liste des clients</div><span class="badge badge-gray">{{ $clients->total() }} client(s)</span></div>
        <div class="table-wrap"><table class="data-table">
            <thead><tr><th>Entreprise / Référent</th><th>Situation géographique</th><th>Téléphone</th><th>E-mail</th><th>Devis</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($clients as $client)
                <tr>
                    <td>
                        <div class="table-primary">{{ $client->company ?: $client->name }}</div>
                        @if($client->referent)<div class="table-muted">Référent : {{ $client->referent }}</div>@elseif($client->company && $client->name !== $client->company)<div class="table-muted">{{ $client->name }}</div>@endif
                    </td>
                    <td>{{ $client->address ?: '—' }}@if($client->country)<div class="table-muted">{{ $client->country }}</div>@endif</td>
                    <td>{{ $client->phone ?: '—' }}</td><td>{{ $client->email ?: '—' }}</td><td>{{ $client->devis_count }}</td>
                    <td><div class="row-actions">
                        @if(auth()->user()->canSubmenuAction('proforma.clients', 'modifier'))
                            <a class="btn btn-secondary btn-small" href="{{ route('clients.edit', $client) }}">Modifier</a>
                        @endif
                        @if(auth()->user()->canSubmenuAction('proforma.clients', 'supprimer'))
                            <form method="POST" action="{{ route('clients.destroy', $client) }}" onsubmit="return confirm('Supprimer ce client ?')">@csrf @method('DELETE')<button class="btn btn-danger btn-small">Supprimer</button></form>
                        @endif
                    </div></td>
                </tr>
            @empty<tr><td colspan="6" class="empty-state">Aucun client. Ajoutez votre premier client pour préparer un devis.</td></tr>@endforelse
            </tbody>
        </table></div>
        <div class="pagination">{{ $clients->links() }}</div>
    </div>
@endsection
