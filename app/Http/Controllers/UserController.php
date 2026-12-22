<?php

namespace App\Http\Controllers;

use App\Models\Stock\StockMovement;
use App\Models\User;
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
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => User::normalizeLoginEmail($request->input('email')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(array_keys(User::ROLE_LABELS))],
            'password' => ['required', 'string', 'min:5', 'confirmed'],
        ]);

        User::create([
            ...$data,
            'is_admin' => $data['role'] === 'admin',
        ]);

        return redirect()->route('users.index')->with('success', 'Utilisateur créé.');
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

        if ($roleChanged && ! $user->is($request->user())) {
            $this->invalidateSessions($user);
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
