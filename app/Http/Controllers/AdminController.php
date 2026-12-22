<?php

namespace App\Http\Controllers;

use App\Models\Approvisionnement;
use App\Models\Caisse;
use App\Models\CaisseTransaction;
use App\Models\CategorieCaisse;
use App\Models\Client;
use App\Models\Devis;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\ModulePermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $caisses = Caisse::query()
            ->withSum(['transactions as entries_sum' => fn ($q) => $q->where('type', 'entree')], 'amount')
            ->withSum(['transactions as exits_sum' => fn ($q) => $q->where('type', 'sortie')], 'amount')
            ->withSum('incomingApprovisionnements as incoming_sum', 'amount')
            ->withSum('outgoingApprovisionnements as outgoing_sum', 'amount')
            ->get();

        $rawRoleCounts = User::query()
            ->select('role', DB::raw('COUNT(*) as total'))
            ->groupBy('role')
            ->pluck('total', 'role');

        $usersByRole = collect(User::ROLE_LABELS)->mapWithKeys(fn (string $label, string $role) => [
            $role => [
                'label' => $label,
                'count' => (int) ($rawRoleCounts[$role] ?? 0),
            ],
        ]);

        return view('admin.dashboard', [
            'settings' => SiteSetting::current(),
            'usersCount' => User::count(),
            'adminsCount' => $usersByRole['admin']['count'],
            'usersByRole' => $usersByRole,
            'clientsCount' => Client::count(),
            'productsCount' => Product::count(),
            'devisCount' => Devis::count(),
            'activeCaissesCount' => $caisses->where('is_active', true)->count(),
            'totalCaissesCount' => $caisses->count(),
            'categoriesCount' => CategorieCaisse::count(),
            'transactionsCount' => CaisseTransaction::count(),
            'approvisionnementsCount' => Approvisionnement::count(),
            'globalCashBalance' => $caisses->where('is_active', true)->sum(fn (Caisse $caisse) => $caisse->balance()),
            'recentQuotes' => Devis::with(['client', 'createdBy'])->latest()->take(5)->get(),
            'recentTransactions' => CaisseTransaction::with(['caisse', 'categorie', 'createdBy'])
                ->latest('transaction_date')->latest('id')->take(5)->get(),
            'system' => [
                'laravel' => app()->version(),
                'php' => PHP_VERSION,
                'dbDriver' => DB::connection()->getDriverName(),
                'dbName' => DB::connection()->getDatabaseName(),
                'timezone' => config('app.timezone'),
                'locale' => config('app.locale'),
                'environment' => app()->environment(),
            ],
        ]);
    }

    public function settings(): View
    {
        return view('admin.settings', [
            'settings' => SiteSetting::current(),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'app_name' => ['required', 'string', 'max:100'],
            'company_tagline' => ['nullable', 'string', 'max:160'],
            'company_email' => ['nullable', 'email', 'max:255'],
            'company_fixe' => ['nullable', 'string', 'max:60'],
            'company_phone' => ['nullable', 'string', 'max:60'],
            'company_address' => ['nullable', 'string', 'max:255'],
            'default_tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'login_title' => ['nullable', 'string', 'max:160'],
            'login_subtitle' => ['nullable', 'string', 'max:255'],
        ]);

        SiteSetting::updateSettings($data);

        return redirect()->route('admin.settings')->with('success', 'Paramètres du site mis à jour.');
    }

    public function users(): View
    {
        return view('admin.users', [
            'users' => User::withCount(['createdQuotes', 'createdCashTransactions', 'createdApprovisionnements'])
                ->orderBy('name')
                ->paginate(20),
            'roles' => User::ROLE_LABELS,
        ]);
    }

    public function toggleUserStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Vous ne pouvez pas désactiver votre propre compte.');
        }

        if ($user->is_active && $user->canManageUsers() && User::where('is_active', true)->where(fn ($q) => $q->where('role', 'admin')->orWhere('is_admin', true))->count() <= 1) {
            return back()->with('error', 'Le dernier administrateur actif ne peut pas être désactivé.');
        }

        $newState = ! $user->is_active;
        $user->forceFill([
            'is_active' => $newState,
            'auth_version' => (int) $user->auth_version + ($newState ? 0 : 1),
        ])->save();

        if (! $newState && config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        return back()->with('success', $newState
            ? "Compte {$user->name} réactivé."
            : "Compte {$user->name} désactivé et déconnecté.");
    }

    public function updateUserPassword(Request $request, User $user): RedirectResponse
    {
        if ($request->boolean('reset_default')) {
            if ($user->is($request->user())) {
                return back()->with('error', 'Choisissez un nouveau mot de passe personnalisé pour votre propre compte.');
            }

            $user->forceFill([
                'password' => 'lubitech2025',
                'must_change_password' => true,
                'remember_token' => Str::random(60),
                'auth_version' => (int) $user->auth_version + 1,
            ])->save();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            }

            return back()->with('success', "Mot de passe de {$user->name} réinitialisé à « lubitech2025 » (changement requis à la prochaine connexion).");
        }

        $data = $request->validate([
            'password' => ['required', 'string', 'min:5', 'confirmed'],
            'must_change_password' => ['nullable', 'boolean'],
        ]);

        $forceChange = ! $user->is($request->user()) && $request->boolean('must_change_password');

        $user->forceFill([
            'password' => $data['password'],
            'must_change_password' => $forceChange,
            'remember_token' => Str::random(60),
            'auth_version' => (int) $user->auth_version + 1,
        ])->save();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        if ($user->is($request->user())) {
            $freshUser = $user->fresh();
            Auth::login($freshUser);
            $request->session()->regenerate();
            $request->session()->put('auth_version', (int) $freshUser->auth_version);

            return back()->with('success', 'Votre mot de passe a été modifié avec succès.');
        }

        return back()->with('success', "Mot de passe de {$user->name} modifié et sessions déconnectées.");
    }

    public function permissions(Request $request): View
    {
        $selectedUserId = $request->integer('user_id') ?: null;
        $allUsers = User::query()->orderBy('name')->get();
        $users = User::query()
            ->with('permissions')
            ->when($selectedUserId, fn ($q) => $q->where('id', $selectedUserId))
            ->orderBy('name')
            ->get();

        return view('admin.permissions', [
            'users' => $users,
            'allUsers' => $allUsers,
            'selectedUserId' => $selectedUserId,
            'matrixModules' => ModulePermissions::matrixModules(),
            'roles' => User::ROLE_LABELS,
        ]);
    }

    public function savePermissions(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_ids' => ['required', 'array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
            'permissions' => ['nullable', 'array'],
        ]);

        $submittedByUser = is_array($data['permissions'] ?? null) ? $data['permissions'] : [];
        $matrixModules = ModulePermissions::matrixModules();

        $allSubKeys = [];
        foreach ($matrixModules as $module) {
            foreach (array_keys($module['submenus']) as $subKey) {
                $allSubKeys[] = $subKey;
            }
        }

        $users = User::query()->whereIn('id', $data['user_ids'])->get();

        foreach ($users as $user) {
            if ($user->canManageUsers()) {
                ModulePermissions::syncForUser($user, array_fill_keys($allSubKeys, [
                    'voir' => true,
                    'creer' => true,
                    'modifier' => true,
                    'supprimer' => true,
                    'valider' => true,
                ]));

                continue;
            }

            $userSubmitted = $submittedByUser[$user->id] ?? [];
            if (! is_array($userSubmitted)) {
                $userSubmitted = [];
            }

            $map = [];
            foreach ($allSubKeys as $subKey) {
                $raw = $userSubmitted[$subKey] ?? null;

                if (is_array($raw)) {
                    $creer = ! empty($raw['creer']);
                    $modifier = ! empty($raw['modifier']);
                    $supprimer = ! empty($raw['supprimer']);
                    $valider = ! empty($raw['valider']);
                    $voir = ! empty($raw['voir']) || $creer || $modifier || $supprimer || $valider;

                    $map[$subKey] = [
                        'voir' => $voir,
                        'creer' => $voir && $creer,
                        'modifier' => $voir && $modifier,
                        'supprimer' => $voir && $supprimer,
                        'valider' => $voir && $valider,
                    ];
                } else {
                    $checked = in_array($subKey, $userSubmitted, true);
                    $map[$subKey] = [
                        'voir' => $checked,
                        'creer' => $checked,
                        'modifier' => $checked,
                        'supprimer' => false,
                        'valider' => false,
                    ];
                }
            }

            ModulePermissions::syncForUser($user, $map);
        }

        return back()->with('success', 'Autorisations / droits d’accès enregistrés avec succès.');
    }
}
