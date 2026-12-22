<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientVisit;
use App\Models\ModuleSetting;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClientVisitController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $canViewAll = $this->canViewAllVisits($user);

        $baseQuery = ClientVisit::query()
            ->when(! $canViewAll, fn ($q) => $q->where('user_id', $user->id));

        $today = now()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $stats = [
            'month_visits' => (clone $baseQuery)->whereBetween('visit_date', [$monthStart, $monthEnd])->count(),
            'prospects_visited' => (clone $baseQuery)->where('client_type', 'prospect')->distinct('client_id')->count('client_id'),
            'recurrent_visited' => (clone $baseQuery)->where('client_type', 'recurrent')->distinct('client_id')->count('client_id'),
            'offers_negotiating' => (clone $baseQuery)->where('offer_status', 'en_negociation')->count(),
            'followups_today' => (clone $baseQuery)->whereDate('next_action_date', $today)->count(),
        ];

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'vendeur_id' => $canViewAll ? ($request->integer('vendeur_id') ?: null) : null,
            'client_type' => (string) $request->query('client_type', ''),
            'offer_status' => (string) $request->query('offer_status', ''),
            'date_from' => (string) $request->query('date_from', ''),
            'date_to' => (string) $request->query('date_to', ''),
        ];

        $visits = (clone $baseQuery)
            ->with(['client', 'vendeur', 'validatedBy'])
            ->when($filters['vendeur_id'], fn ($q) => $q->where('user_id', $filters['vendeur_id']))
            ->when(
                in_array($filters['client_type'], array_keys(ClientVisit::CLIENT_TYPES), true),
                fn ($q) => $q->where('client_type', $filters['client_type']),
            )
            ->when(
                in_array($filters['offer_status'], array_keys(ClientVisit::OFFER_STATUSES), true),
                fn ($q) => $q->where('offer_status', $filters['offer_status']),
            )
            ->when($filters['date_from'] !== '', fn ($q) => $q->whereDate('visit_date', '>=', $filters['date_from']))
            ->when($filters['date_to'] !== '', fn ($q) => $q->whereDate('visit_date', '<=', $filters['date_to']))
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $term = '%'.$filters['q'].'%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('interlocutor_name', 'like', $term)
                        ->orWhere('interlocutor_phone', 'like', $term)
                        ->orWhereHas('client', fn ($cq) => $cq->where('name', 'like', $term)->orWhere('company', 'like', $term));
                });
            })
            ->latest('visit_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('visites.index', [
            'visits' => $visits,
            'stats' => $stats,
            'filters' => $filters,
            'canViewAll' => $canViewAll,
            'vendeurs' => $canViewAll ? User::query()->orderBy('name')->get() : collect([$user]),
        ]);
    }

    public function create(): View
    {
        $visitConfig = ModuleSetting::forModule('visites');

        return view('visites.form', [
            'visit' => new ClientVisit([
                'visit_date' => now()->toDateString(),
                'client_type' => $visitConfig->configValue('default_client_type', 'prospect'),
                'offer_status' => 'pas_offre',
                'location_type' => $visitConfig->configValue('default_location', 'sur_place'),
            ]),
            'clients' => Client::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, true);

        $visit = DB::transaction(function () use ($data, $request): ClientVisit {
            $clientId = $data['client_id'] ?? null;

            if ($request->boolean('create_new_client') || (! $clientId && filled($data['new_client_name'] ?? null))) {
                $client = Client::create([
                    'name' => trim((string) $data['new_client_name']),
                    'company' => filled($data['new_client_company'] ?? null) ? trim((string) $data['new_client_company']) : null,
                    'phone' => filled($data['new_client_phone'] ?? null) ? trim((string) $data['new_client_phone']) : null,
                    'email' => filled($data['new_client_email'] ?? null) ? trim((string) $data['new_client_email']) : null,
                    'country' => 'Côte d’Ivoire',
                ]);
                $clientId = $client->id;
            }

            return ClientVisit::create([
                'client_id' => $clientId,
                'user_id' => $request->user()->id,
                'visit_date' => $data['visit_date'],
                'client_type' => $data['client_type'],
                'interlocutor_name' => $data['interlocutor_name'],
                'interlocutor_phone' => $data['interlocutor_phone'] ?? null,
                'interlocutor_role' => $data['interlocutor_role'] ?? null,
                'motif' => $data['motif'],
                'motif_other' => $data['motif'] === 'autre' ? ($data['motif_other'] ?? null) : null,
                'report' => $data['report'],
                'offer_status' => $data['offer_status'],
                'next_action_date' => $data['next_action_date'] ?? null,
                'next_action_note' => $data['next_action_note'] ?? null,
                'location_type' => $data['location_type'],
            ]);
        });

        return redirect()->route('visites.show', $visit)
            ->with('success', 'Visite client enregistrée avec succès.');
    }

    public function show(Request $request, ClientVisit $visite): View
    {
        $this->authorizeVisitAccess($request->user(), $visite);
        $visite->load(['client', 'vendeur', 'validatedBy']);

        $clientProformas = $visite->client->devis()
            ->with(['createdBy', 'transaction'])
            ->latest('devis_date')
            ->latest('id')
            ->get();

        $ongoingOffers = ClientVisit::with('vendeur')
            ->where('client_id', $visite->client_id)
            ->whereIn('offer_status', ['offre_envoyee', 'en_negociation', 'en_attente', 'offre_acceptee'])
            ->when(! $this->canViewAllVisits($request->user()), fn ($q) => $q->where('user_id', $request->user()->id))
            ->latest('visit_date')
            ->latest('id')
            ->get();

        return view('visites.show', [
            'visit' => $visite,
            'clientProformas' => $clientProformas,
            'ongoingOffers' => $ongoingOffers,
            'canViewAll' => $this->canViewAllVisits($request->user()),
        ]);
    }

    public function pdf(Request $request, ClientVisit $visite)
    {
        $this->authorizeVisitAccess($request->user(), $visite);
        $visite->load(['client', 'vendeur', 'validatedBy']);

        $clientProformas = $visite->client->devis()
            ->with(['createdBy', 'transaction'])
            ->latest('devis_date')
            ->latest('id')
            ->get();

        $ongoingOffers = ClientVisit::with('vendeur')
            ->where('client_id', $visite->client_id)
            ->whereIn('offer_status', ['offre_envoyee', 'en_negociation', 'en_attente', 'offre_acceptee'])
            ->when(! $this->canViewAllVisits($request->user()), fn ($q) => $q->where('user_id', $request->user()->id))
            ->latest('visit_date')
            ->latest('id')
            ->get();

        return Pdf::loadView('visites.pdf', [
            'visit' => $visite,
            'clientProformas' => $clientProformas,
            'ongoingOffers' => $ongoingOffers,
        ])
            ->setPaper('a4', 'portrait')
            ->download('rapport-visite-'.$visite->id.'-'.$visite->visit_date->format('Ymd').'.pdf');
    }

    public function edit(Request $request, ClientVisit $visite): View
    {
        $this->authorizeVisitAccess($request->user(), $visite);

        return view('visites.form', [
            'visit' => $visite,
            'clients' => Client::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, ClientVisit $visite): RedirectResponse
    {
        $this->authorizeVisitAccess($request->user(), $visite);
        $data = $this->validated($request, false);

        $visite->update([
            'client_id' => $data['client_id'],
            'visit_date' => $data['visit_date'],
            'client_type' => $data['client_type'],
            'interlocutor_name' => $data['interlocutor_name'],
            'interlocutor_phone' => $data['interlocutor_phone'] ?? null,
            'interlocutor_role' => $data['interlocutor_role'] ?? null,
            'motif' => $data['motif'],
            'motif_other' => $data['motif'] === 'autre' ? ($data['motif_other'] ?? null) : null,
            'report' => $data['report'],
            'offer_status' => $data['offer_status'],
            'next_action_date' => $data['next_action_date'] ?? null,
            'next_action_note' => $data['next_action_note'] ?? null,
            'location_type' => $data['location_type'],
        ]);

        return redirect()->route('visites.show', $visite)
            ->with('success', 'Visite client mise à jour.');
    }

    public function validateVisit(Request $request, ClientVisit $visite): RedirectResponse
    {
        $visite->update([
            'is_validated' => true,
            'validated_by' => $request->user()->id,
            'validated_at' => now(),
        ]);

        return back()->with('success', 'Visite validée.');
    }

    public function destroy(Request $request, ClientVisit $visite): RedirectResponse
    {
        $this->authorizeVisitAccess($request->user(), $visite);
        $visite->delete();

        return redirect()->route('visites.index')->with('success', 'Visite supprimée.');
    }

    public function clientHistory(Request $request, Client $client): View
    {
        $user = $request->user();
        $canViewAll = $this->canViewAllVisits($user);

        $visits = ClientVisit::with(['vendeur', 'validatedBy'])
            ->where('client_id', $client->id)
            ->when(! $canViewAll, fn ($q) => $q->where('user_id', $user->id))
            ->latest('visit_date')
            ->latest('id')
            ->get();

        $proformas = $client->devis()
            ->with('createdBy')
            ->latest('devis_date')
            ->latest('id')
            ->get();

        $activeOffers = $visits->whereIn('offer_status', ['offre_envoyee', 'en_negociation', 'en_attente']);

        return view('visites.client', [
            'client' => $client,
            'visits' => $visits,
            'proformas' => $proformas,
            'activeOffers' => $activeOffers,
        ]);
    }

    private function canViewAllVisits(User $user): bool
    {
        return $user->canManageUsers()
            || mb_strtolower($user->email) === 'sales@lubitech-ci.com'
            || $user->canSubmenuAction('visites.list', 'valider')
            || (bool) ModuleSetting::forModule('visites')->configValue('allow_vendeur_see_all', false);
    }

    private function authorizeVisitAccess(User $user, ClientVisit $visit): void
    {
        if (! $this->canViewAllVisits($user) && (int) $visit->user_id !== (int) $user->id) {
            abort(403, 'Accès non autorisé');
        }
    }

    private function validated(Request $request, bool $allowNewClient): array
    {
        $creatingNew = $allowNewClient && $request->boolean('create_new_client');

        return $request->validate([
            'create_new_client' => ['nullable', 'boolean'],
            'client_id' => [$creatingNew ? 'nullable' : 'required', 'exists:clients,id'],
            'new_client_name' => [$creatingNew ? 'required' : 'nullable', 'string', 'max:150'],
            'new_client_company' => ['nullable', 'string', 'max:150'],
            'new_client_phone' => ['nullable', 'string', 'max:60'],
            'new_client_email' => ['nullable', 'email', 'max:255'],
            'visit_date' => ['required', 'date'],
            'client_type' => ['required', Rule::in(array_keys(ClientVisit::CLIENT_TYPES))],
            'interlocutor_name' => ['required', 'string', 'max:120'],
            'interlocutor_phone' => ['nullable', 'string', 'max:60'],
            'interlocutor_role' => ['nullable', 'string', 'max:120'],
            'motif' => ['required', Rule::in(array_keys(ClientVisit::MOTIFS))],
            'motif_other' => ['nullable', 'required_if:motif,autre', 'string', 'max:255'],
            'report' => ['required', 'string', 'max:10000'],
            'offer_status' => ['required', Rule::in(array_keys(ClientVisit::OFFER_STATUSES))],
            'next_action_date' => ['nullable', 'date'],
            'next_action_note' => ['nullable', 'string', 'max:255'],
            'location_type' => ['required', Rule::in(array_keys(ClientVisit::LOCATIONS))],
        ], [
            'motif_other.required_if' => 'Veuillez préciser le motif de la visite.',
            'new_client_name.required' => 'Veuillez saisir le nom du nouveau client.',
        ]);
    }
}
