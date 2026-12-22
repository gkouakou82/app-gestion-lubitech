<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Stock\StockUserPermission;
use App\Support\ModulePermissions;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'is_admin', 'is_active', 'must_change_password', 'submenu_permissions'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const DEFAULT_EMAIL_DOMAIN = 'lubitech-ci.com';

    public const ROLE_LABELS = [
        'admin' => 'Administrateur',
        'devis' => 'Gestion des devis',
        'caisse' => 'Gestion de la caisse',
        'stock' => 'Gestion de stock',
        'devis_caisse' => 'Devis, caisse et stock',
        'vendeur' => 'Vendeur',
    ];

    public static function normalizeLoginEmail(?string $value): string
    {
        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return '';
        }

        if (str_contains($trimmed, '@')) {
            return mb_strtolower($trimmed);
        }

        return mb_strtolower($trimmed).'@'.self::DEFAULT_EMAIL_DOMAIN;
    }

    public function roleLabel(): string
    {
        return self::ROLE_LABELS[$this->role] ?? ucfirst((string) $this->role);
    }

    public function canManageUsers(): bool
    {
        return $this->role === 'admin' || (bool) $this->is_admin;
    }

    public function canManageQuotes(): bool
    {
        return in_array($this->role, ['admin', 'devis', 'devis_caisse', 'vendeur'], true);
    }

    public function canAccessCash(): bool
    {
        return in_array($this->role, ['admin', 'caisse', 'devis_caisse', 'vendeur'], true);
    }

    public function createdQuotes(): HasMany
    {
        return $this->hasMany(Devis::class, 'created_by');
    }

    public function createdCashTransactions(): HasMany
    {
        return $this->hasMany(CaisseTransaction::class, 'created_by');
    }

    public function createdApprovisionnements(): HasMany
    {
        return $this->hasMany(Approvisionnement::class, 'created_by');
    }

    public function stockPermission(): HasOne
    {
        return $this->hasOne(StockUserPermission::class, 'user_id');
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(Permission::class, 'user_id');
    }

    public function effectiveStockPermissions(): array
    {
        if ($this->canManageUsers()) {
            return StockUserPermission::PROFILE_PRESETS['admin'];
        }

        $record = $this->stockPermission;
        if ($record) {
            return [
                'can_view' => $record->can_view,
                'can_create' => $record->can_create,
                'can_edit' => $record->can_edit,
                'can_validate' => $record->can_validate,
                'can_print' => $record->can_print,
                'can_export' => $record->can_export,
                'can_view_financials' => $record->can_view_financials,
                'can_manage_settings' => $record->can_manage_settings,
            ];
        }

        if ($this->role === 'stock' || $this->canManageQuotes()) {
            return StockUserPermission::PROFILE_PRESETS['gestionnaire'];
        }

        if ($this->canAccessCash()) {
            return StockUserPermission::PROFILE_PRESETS['administratif'];
        }

        return StockUserPermission::PROFILE_PRESETS['utilisateur'];
    }

    public function hasStockPermission(string $ability): bool
    {
        if ($this->canManageUsers()) {
            return true;
        }

        $perms = $this->effectiveStockPermissions();
        $key = str_starts_with($ability, 'can_') ? $ability : 'can_'.$ability;

        return (bool) ($perms[$key] ?? false);
    }

    public function canSubmenuAction(string $key, string $action = 'voir'): bool
    {
        if ($this->canManageUsers()) {
            return true;
        }

        $overrides = $this->submenu_permissions;
        if (is_array($overrides) && array_key_exists($key, $overrides)) {
            $entry = $overrides[$key];
            if (is_array($entry)) {
                $canView = (bool) ($entry['voir'] ?? $entry['peut_voir'] ?? false);
                if (! $canView) {
                    return false;
                }

                return match ($action) {
                    'voir' => true,
                    'creer' => (bool) ($entry['creer'] ?? $entry['peut_creer'] ?? false),
                    'modifier' => (bool) ($entry['modifier'] ?? $entry['peut_modifier'] ?? false),
                    'supprimer' => (bool) ($entry['supprimer'] ?? $entry['peut_supprimer'] ?? false),
                    'valider' => (bool) ($entry['valider'] ?? $entry['peut_valider'] ?? false),
                    default => false,
                };
            }

            if (in_array($action, ['supprimer', 'valider'], true)) {
                return false;
            }

            return (bool) $entry;
        }

        return ModulePermissions::defaultActionForUser($this, $key, $action);
    }

    public function canAccessSubmenu(string $key): bool
    {
        return $this->canSubmenuAction($key, 'voir');
    }

    /**
     * @param  array<int, string>  $keys
     */
    public function canAccessAnySubmenu(array $keys): bool
    {
        foreach ($keys as $spec) {
            [$key, $action] = str_contains($spec, ':')
                ? explode(':', $spec, 2)
                : [$spec, 'voir'];

            if ($this->canSubmenuAction($key, $action)) {
                return true;
            }
        }

        return false;
    }

    public function canAccessModule(string $module): bool
    {
        return $this->canAccessAnySubmenu(ModulePermissions::keysForModule($module));
    }

    public function firstAccessibleRouteForModule(string $module): ?string
    {
        $submenus = ModulePermissions::modules()[$module]['submenus'] ?? [];

        foreach ($submenus as $key => $meta) {
            if ($this->canAccessSubmenu($key)) {
                $url = route($meta['route'], $meta['params'] ?? []);

                return $url.($meta['anchor'] ?? '');
            }
        }

        return null;
    }

    /**
     * @return array<string, bool>
     */
    public function effectiveSubmenuPermissions(?string $module = null): array
    {
        $keys = $module !== null
            ? ModulePermissions::keysForModule($module)
            : ModulePermissions::allKeys();

        $result = [];
        foreach ($keys as $key) {
            $result[$key] = $this->canAccessSubmenu($key);
        }

        return $result;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'auth_version' => 'integer',
            'is_admin' => 'boolean',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'submenu_permissions' => 'array',
        ];
    }
}
