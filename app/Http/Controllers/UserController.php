<?php

namespace App\Http\Controllers;

use App\Models\Stock\StockMovement;
use App\Models\Stock\StockUserPermission;
use App\Models\User;
use App\Support\ModulePermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('users.index', [
            'users' => User::withCount(['createdQuotes', 'createdCashTransactions', 'createdApprovisionnements'])
                ->orderBy('name')->get(),
            'roles' => User::ROLE_LABELS,
            'modules' => ModulePermissions::modules(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => User::normalizeLoginEmail($request->input('email')),
        ]);

        $hasModuleCheckboxes = $request->boolean('use_module_checkboxes') || $request->has('modules') || $request->has('submenus');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => [$hasModuleCheckboxes ? 'nullable' : 'required', Rule::in(array_keys(User::ROLE_LABELS))],
            'password' => ['required', 'string', 'min:5', 'confirmed'],
            'is_admin_access' => ['nullable', 'boolean'],
            'modules' => ['nullable', 'array'],
            'modules.*' => ['string', Rule::in(array_keys(ModulePermissions::modules()))],
            'submenus' => ['nullable', 'array'],
            'submenus.*' => ['string', Rule::in(ModulePermissions::allKeys())],
            'allow_delete' => ['nullable', 'boolean'],
            'allow_validate' => ['nullable', 'boolean'],
            'must_change_password' => ['nullable', 'boolean'],
        ]);

        $isAdmin = $request->boolean('is_admin_access') || (($data['role'] ?? null) === 'admin');
        $selectedModules = collect($data['modules'] ?? [])->unique()->values()->all();
        $selectedSubmenus = collect($data['submenus'] ?? [])->unique()->values()->all();

        if ($hasModuleCheckboxes && ! $isAdmin && $selectedModules === [] && $selectedSubmenus === []) {
            return back()
                ->withInput()
                ->withErrors(['modules' => 'Veuillez cocher au moins un module (Proforma, Caisse, Stock ou Visites) ou Administrateur.']);
        }

        // Détermine le rôle cohérent à partir des cases cochées
        $role = $data['role'] ?? 'devis';
        if ($hasModuleCheckboxes) {
            if ($isAdmin) {
                $role = 'admin';
            } else {
                $effectiveModules = $this->resolveSelectedModules($selectedModules, $selectedSubmenus);
                if ($effectiveModules === ['proforma']) {
                    $role = 'devis';
                } elseif ($effectiveModules === ['approcaisse']) {
                    $role = 'caisse';
                } elseif ($effectiveModules === ['stock']) {
                    $role = 'stock';
                } elseif ($effectiveModules === ['visites']) {
                    $role = 'vendeur';
                } else {
                    $role = 'devis_caisse';
                }
            }
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $role,
            'password' => $data['password'],
            'is_admin' => $isAdmin,
            'must_change_password' => $request->boolean('must_change_password'),
        ]);

        if ($hasModuleCheckboxes && ! $isAdmin) {
            $allowDelete = $request->boolean('allow_delete');
            $allowValidate = $request->boolean('allow_validate');
            $matrix = [];

            foreach (ModulePermissions::modules() as $moduleKey => $moduleConfig) {
                $moduleChecked = in_array($moduleKey, $selectedModules, true);
                foreach (array_keys($moduleConfig['submenus']) as $subKey) {
                    $allowed = $selectedSubmenus !== []
                        ? in_array($subKey, $selectedSubmenus, true)
                        : $moduleChecked;

                    $matrix[$subKey] = [
                        'voir' => $allowed,
                        'creer' => $allowed,
                        'modifier' => $allowed,
                        'supprimer' => $allowed && $allowDelete,
                        'valider' => $allowed && $allowValidate,
                    ];
                }
            }

            ModulePermissions::syncForUser($user, $matrix);

            $hasStock = collect(ModulePermissions::keysForModule('stock'))
                ->contains(fn (string $k) => ($matrix[$k]['voir'] ?? false) === true);

            StockUserPermission::updateOrCreate(
                ['user_id' => $user->id],
                $hasStock
                    ? [
                        'profile' => 'gestionnaire',
                        'can_view' => true,
                        'can_create' => true,
                        'can_edit' => true,
                        'can_validate' => $allowValidate,
                        'can_print' => true,
                        'can_export' => true,
                        'can_view_financials' => $allowValidate,
                        'can_manage_settings' => false,
                    ]
                    : [
                        'profile' => 'utilisateur',
                        'can_view' => false,
                        'can_create' => false,
                        'can_edit' => false,
                        'can_validate' => false,
                        'can_print' => false,
                        'can_export' => false,
                        'can_view_financials' => false,
                        'can_manage_settings' => false,
                    ]
            );
        }

        return redirect()->route('users.index')->with('success', "Utilisateur {$user->name} créé avec ses habilitations.");
    }

    /**
     * @param  array<int, string>  $selectedModules
     * @param  array<int, string>  $selectedSubmenus
     * @return array<int, string>
     */
    private function resolveSelectedModules(array $selectedModules, array $selectedSubmenus): array
    {
        if ($selectedSubmenus === []) {
            return $selectedModules;
        }

        $found = [];
        foreach (ModulePermissions::modules() as $moduleKey => $moduleConfig) {
            foreach (array_keys($moduleConfig['submenus']) as $subKey) {
                if (in_array($subKey, $selectedSubmenus, true)) {
                    $found[$moduleKey] = true;
                    break;
                }
            }
        }

        return array_keys($found);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $request->merge([
            'email' => User::normalizeLoginEmail($request->input('email')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(array_keys(User::ROLE_LABELS))],
        ]);

        if ($user->role === 'admin' && $data['role'] !== 'admin' && User::where('role', 'admin')->count() <= 1) {
            return back()->with('error', 'Le dernier administrateur ne peut pas perdre son rôle.');
        }

        $roleChanged = $user->role !== $data['role'];

        $user->update([
            ...$data,
            'is_admin' => $data['role'] === 'admin',
        ]);

        if ($roleChanged) {
            $freshUser = $user->fresh();
            ModulePermissions::syncForUser($freshUser, ModulePermissions::defaultMatrixForUser($freshUser));

            $hasStock = in_array($freshUser->role, ['admin', 'stock', 'devis_caisse'], true);
            StockUserPermission::updateOrCreate(
                ['user_id' => $freshUser->id],
                $hasStock
                    ? [
                        'profile' => $freshUser->role === 'admin' ? 'admin' : 'gestionnaire',
                        'can_view' => true,
                        'can_create' => true,
                        'can_edit' => true,
                        'can_validate' => $freshUser->role === 'admin',
                        'can_print' => true,
                        'can_export' => true,
                        'can_view_financials' => $freshUser->role === 'admin',
                        'can_manage_settings' => $freshUser->role === 'admin',
                    ]
                    : [
                        'profile' => 'utilisateur',
                        'can_view' => false,
                        'can_create' => false,
                        'can_edit' => false,
                        'can_validate' => false,
                        'can_print' => false,
                        'can_export' => false,
                        'can_view_financials' => false,
                        'can_manage_settings' => false,
                    ]
            );

            if (! $user->is($request->user())) {
                $this->invalidateSessions($user);
            }
        }

        return redirect()->route('users.index')->with('success', 'Utilisateur mis à jour.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:5', 'confirmed'],
            'must_change_password' => ['nullable', 'boolean'],
        ]);

        $this->invalidateSessions($user, $data['password']);

        if (! $user->is($request->user())) {
            $user->forceFill([
                'must_change_password' => $request->boolean('must_change_password'),
            ])->save();
        } else {
            $user->forceFill(['must_change_password' => false])->save();
        }

        if ($user->is($request->user())) {
            $freshUser = $user->fresh();
            Auth::login($freshUser);
            $request->session()->regenerate();
            $request->session()->put('auth_version', (int) $freshUser->auth_version);

            return redirect()->route('users.index')
                ->with('success', 'Votre mot de passe a été réinitialisé; vos autres sessions ont été déconnectées.');
        }

        return redirect()->route('users.index')
            ->with('success', 'Mot de passe réinitialisé; toutes les sessions de cet utilisateur ont été déconnectées.');
    }

    public function resetDefaultPassword(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Définissez un nouveau mot de passe personnalisé pour votre propre compte.');
        }

        $this->invalidateSessions($user, 'lubitech2025');
        $user->forceFill(['must_change_password' => true])->save();

        return redirect()->route('users.index')
            ->with('success', "Mot de passe de {$user->name} réinitialisé à « lubitech2025 » (changement obligatoire à la prochaine connexion).");
    }

    public function disconnect(User $user): RedirectResponse
    {
        if ($user->is(auth()->user())) {
            return back()->with('error', 'Utilisez le bouton Déconnexion pour fermer votre propre session.');
        }

        $this->invalidateSessions($user);

        return redirect()->route('users.index')
            ->with('success', 'Toutes les sessions de cet utilisateur ont été déconnectées.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Vous ne pouvez pas désactiver votre propre compte.');
        }

        if ($user->is_active && $user->canManageUsers() && User::where('is_active', true)->where(fn ($q) => $q->where('role', 'admin')->orWhere('is_admin', true))->count() <= 1) {
            return back()->with('error', 'Le dernier administrateur actif ne peut pas être désactivé.');
        }

        $newState = ! $user->is_active;
        $user->forceFill(['is_active' => $newState])->save();

        if (! $newState) {
            $this->invalidateSessions($user);
        }

        return redirect()->route('users.index')->with('success', $newState
            ? "Compte {$user->name} réactivé."
            : "Compte {$user->name} désactivé.");
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->is(auth()->user())) {
            return back()->with('error', 'Vous ne pouvez pas supprimer votre propre compte.');
        }

        if ($user->role === 'admin' && User::where('role', 'admin')->count() <= 1) {
            return back()->with('error', 'Le dernier administrateur ne peut pas être supprimé.');
        }

        if (
            $user->createdQuotes()->exists()
            || $user->createdCashTransactions()->exists()
            || $user->createdApprovisionnements()->exists()
            || StockMovement::where('performed_by', $user->id)->orWhere('validated_by', $user->id)->exists()
        ) {
            return back()->with('error', 'Cet utilisateur a un historique d’opérations. Modifiez plutôt son rôle.');
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'Utilisateur supprimé.');
    }

    private function invalidateSessions(User $user, ?string $password = null): void
    {
        DB::transaction(function () use ($user, $password): void {
            $user->forceFill([
                ...($password === null ? [] : ['password' => $password]),
                'remember_token' => Str::random(60),
            ])->save();
            $user->increment('auth_version');
        });
    }
}
