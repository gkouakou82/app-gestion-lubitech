<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class AccountSwitcher
{
    public const SESSION_KEY = 'connected_accounts';

    public const MAX_ACCOUNTS = 8;

    public static function remember(Request $request, User $user): void
    {
        $accounts = self::raw($request);
        $key = (string) $user->id;

        $accounts[$key] = [
            'auth_version' => (int) $user->auth_version,
            'added_at' => $accounts[$key]['added_at'] ?? now()->toIso8601String(),
        ];

        if (count($accounts) > self::MAX_ACCOUNTS) {
            $accounts = array_slice($accounts, -self::MAX_ACCOUNTS, null, true);
        }

        $request->session()->put(self::SESSION_KEY, $accounts);
    }

    public static function forget(Request $request, int $userId): void
    {
        $accounts = self::raw($request);
        unset($accounts[(string) $userId], $accounts[$userId]);

        $request->session()->put(self::SESSION_KEY, $accounts);
    }

    /**
     * @return Collection<int, User>
     */
    public static function all(Request $request): Collection
    {
        $currentUser = $request->user();
        if ($currentUser) {
            self::remember($request, $currentUser);
        }

        $accounts = self::raw($request);
        if ($accounts === []) {
            return collect();
        }

        $ids = array_map('intval', array_keys($accounts));
        $usersById = User::query()->whereIn('id', $ids)->get()->keyBy('id');

        $validAccounts = [];
        $validUsers = collect();

        foreach ($accounts as $idKey => $meta) {
            $id = (int) $idKey;
            /** @var User|null $user */
            $user = $usersById->get($id);

            if (! $user || $user->is_active === false) {
                continue;
            }

            if ((int) ($meta['auth_version'] ?? -1) !== (int) $user->auth_version) {
                continue;
            }

            $validAccounts[(string) $id] = $meta;
            $validUsers->push($user);
        }

        if (count($validAccounts) !== count($accounts)) {
            $request->session()->put(self::SESSION_KEY, $validAccounts);
        }

        if ($currentUser) {
            return $validUsers
                ->sortByDesc(fn (User $u) => $u->id === $currentUser->id)
                ->values();
        }

        return $validUsers->values();
    }

    public static function canSwitchTo(Request $request, User $target): bool
    {
        $accounts = self::raw($request);
        $meta = $accounts[(string) $target->id] ?? null;

        if (! is_array($meta) || $target->is_active === false) {
            return false;
        }

        return (int) ($meta['auth_version'] ?? -1) === (int) $target->auth_version;
    }

    public static function nextAvailable(Request $request, int $excludeUserId): ?User
    {
        return self::all($request)
            ->first(fn (User $user) => $user->id !== $excludeUserId);
    }

    public static function clear(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }

    /**
     * @return array<string, array{auth_version: int, added_at?: string}>
     */
    private static function raw(Request $request): array
    {
        $raw = $request->session()->get(self::SESSION_KEY, []);

        return is_array($raw) ? $raw : [];
    }
}
