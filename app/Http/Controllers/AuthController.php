<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\IpsSecurityService;
use App\Support\AccountSwitcher;
use App\Support\CompanyLogo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function home(): RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return User::query()->exists()
            ? redirect()->route('login')
            : redirect()->route('setup');
    }

    public function loginForm(Request $request): View|RedirectResponse
    {
        if (! User::query()->exists()) {
            return redirect()->route('setup');
        }

        return view('auth.login', [
            'addingAccount' => Auth::check(),
            'connectedAccounts' => Auth::check() ? AccountSwitcher::all($request) : collect(),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => User::normalizeLoginEmail($request->input('email')),
        ]);

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($credentials['email']).'|'.$request->ip());
        $ipThrottleKey = 'ips:login:ip:'.$request->ip();
        $ips = app(IpsSecurityService::class);

        if (RateLimiter::tooManyAttempts($ipThrottleKey, 15)) {
            $seconds = RateLimiter::availableIn($ipThrottleKey);
            $ips->recordEvent($request, 'login_throttled', 'high', "Limite globale IP dépassée ({$credentials['email']})", blocked: true, addStrike: true);

            throw ValidationException::withMessages([
                'email' => "Trop de tentatives depuis votre adresse IP. Réessayez dans {$seconds} secondes.",
            ]);
        }

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $ips->recordEvent($request, 'login_throttled', 'medium', "Compte temporairement limité ({$credentials['email']})", blocked: true);

            throw ValidationException::withMessages([
                'email' => "Trop de tentatives de connexion. Réessayez dans {$seconds} secondes.",
            ]);
        }

        $target = User::query()->where('email', $credentials['email'])->first();

        if (! $target || ! Hash::check($credentials['password'], $target->password)) {
            RateLimiter::hit($throttleKey, 60);
            RateLimiter::hit($ipThrottleKey, 900);
            $ips->recordEvent($request, 'login_failed', 'low', "Identifiants invalides pour {$credentials['email']}");

            throw ValidationException::withMessages([
                'email' => 'Ces identifiants ne correspondent pas à un compte.',
            ]);
        }

        if ($target->is_active === false) {
            throw ValidationException::withMessages([
                'email' => 'Ce compte a été désactivé. Contactez un administrateur.',
            ]);
        }

        $previousUser = $request->user();
        if ($previousUser) {
            AccountSwitcher::remember($request, $previousUser);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($target, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->put('auth_version', (int) $target->auth_version);
        AccountSwitcher::remember($request, $target);

        if ($target->must_change_password) {
            return redirect()->route('password.change.form');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function forcePasswordForm(Request $request): View|RedirectResponse
    {
        if (! $request->user()?->must_change_password) {
            return redirect()->route('dashboard');
        }

        return view('auth.force-password-change');
    }

    public function forcePasswordUpdate(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        if (Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'password' => 'Veuillez choisir un nouveau mot de passe différent du mot de passe temporaire.',
            ]);
        }

        $user->forceFill([
            'password' => $data['password'],
            'must_change_password' => false,
            'auth_version' => (int) $user->auth_version + 1,
        ])->save();

        Auth::login($user->fresh());
        $request->session()->regenerate();
        $request->session()->put('auth_version', (int) $user->fresh()->auth_version);
        AccountSwitcher::remember($request, $user->fresh());

        return redirect()->route('dashboard')
            ->with('success', 'Votre mot de passe a été mis à jour avec succès.');
    }

    public function addAccountForm(): View
    {
        return view('auth.login', ['addingAccount' => true]);
    }

    public function addAccount(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => User::normalizeLoginEmail($request->input('email')),
        ]);

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($credentials['email']).'|'.$request->ip());
        $ipThrottleKey = 'ips:login:ip:'.$request->ip();
        $ips = app(IpsSecurityService::class);

        if (RateLimiter::tooManyAttempts($ipThrottleKey, 15)) {
            $seconds = RateLimiter::availableIn($ipThrottleKey);
            $ips->recordEvent($request, 'login_throttled', 'high', "Limite globale IP dépassée ({$credentials['email']})", blocked: true, addStrike: true);

            throw ValidationException::withMessages([
                'email' => "Trop de tentatives depuis votre adresse IP. Réessayez dans {$seconds} secondes.",
            ]);
        }

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $ips->recordEvent($request, 'login_throttled', 'medium', "Compte temporairement limité ({$credentials['email']})", blocked: true);

            throw ValidationException::withMessages([
                'email' => "Trop de tentatives de connexion. Réessayez dans {$seconds} secondes.",
            ]);
        }

        $target = User::query()->where('email', $credentials['email'])->first();

        if (! $target || ! Hash::check($credentials['password'], $target->password)) {
            RateLimiter::hit($throttleKey, 60);
            RateLimiter::hit($ipThrottleKey, 900);
            $ips->recordEvent($request, 'login_failed', 'low', "Identifiants invalides pour {$credentials['email']}");

            throw ValidationException::withMessages([
                'email' => 'Ces identifiants ne correspondent pas à un compte.',
            ]);
        }

        if ($target->is_active === false) {
            throw ValidationException::withMessages([
                'email' => 'Ce compte a été désactivé. Contactez un administrateur.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        $current = $request->user();
        if ($current) {
            AccountSwitcher::remember($request, $current);
        }

        Auth::login($target, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->put('auth_version', (int) $target->auth_version);
        AccountSwitcher::remember($request, $target);

        if ($target->must_change_password) {
            return redirect()->route('password.change.form');
        }

        return redirect()->route('dashboard')
            ->with('success', "Compte {$target->name} ouvert. Vous pouvez basculer entre vos comptes depuis la barre supérieure.");
    }

    public function switchAccount(Request $request, User $user): RedirectResponse
    {
        if (! AccountSwitcher::canSwitchTo($request, $user)) {
            AccountSwitcher::forget($request, $user->id);

            return redirect()->route('dashboard')
                ->with('error', 'Ce compte n’est plus connecté ou sa session a expiré. Veuillez le reconnecter.');
        }

        $current = $request->user();
        if ($current) {
            AccountSwitcher::remember($request, $current);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('auth_version', (int) $user->auth_version);
        AccountSwitcher::remember($request, $user);

        return redirect()->route('dashboard')
            ->with('success', "Vous êtes maintenant connecté sur le compte {$user->name}.");
    }

    public function setupForm(): View|RedirectResponse
    {
        return User::query()->exists()
            ? redirect()->route('login')
            : view('auth.setup');
    }

    public function setup(Request $request): RedirectResponse
    {
        if (User::query()->exists()) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', 'min:5'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        if ($request->hasFile('logo')) {
            CompanyLogo::store($request->file('logo'));
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'admin',
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('auth_version', (int) $user->auth_version);
        AccountSwitcher::remember($request, $user);

        return redirect()->route('dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        $current = $request->user();

        if ($current && ! $request->boolean('all')) {
            $nextUser = AccountSwitcher::nextAvailable($request, $current->id);
            AccountSwitcher::forget($request, $current->id);

            if ($nextUser) {
                Auth::login($nextUser);
                $request->session()->regenerate();
                $request->session()->put('auth_version', (int) $nextUser->auth_version);
                AccountSwitcher::remember($request, $nextUser);

                return redirect()->route('dashboard')
                    ->with('success', "Compte {$current->name} déconnecté. Vous êtes maintenant sur le compte {$nextUser->name}.");
            }
        }

        AccountSwitcher::clear($request);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function logoutAll(Request $request): RedirectResponse
    {
        AccountSwitcher::clear($request);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Tous les comptes ont été déconnectés sur cet ordinateur.');
    }
}
