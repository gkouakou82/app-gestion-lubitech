<?php

namespace App\Support;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ModulePermissions
{
    /**
     * Définition centralisée des modules de gestion et de leurs sous-menus.
     *
     * @return array<string, array{
     *     label: string,
     *     description: string,
     *     layout: string,
     *     section: string,
     *     submenus: array<string, array{label: string, route: string, params?: array<string, mixed>, anchor?: string}>
     * }>
     */
    public static function modules(): array
    {
        return [
            'proforma' => [
                'label' => 'Gestion de Proforma',
                'description' => 'Attribuez à chaque utilisateur les sous-menus autorisés dans l’espace Gestion de Proforma.',
                'layout' => 'proforma.layout',
                'section' => 'proforma_content',
                'submenus' => [
                    'proforma.dashboard' => ['label' => 'Tableau de bord Proforma', 'route' => 'proforma.dashboard'],
                    'proforma.create' => ['label' => 'Nouvelle Proforma', 'route' => 'devis.create'],
                    'proforma.list' => ['label' => 'Liste des Proformas', 'route' => 'devis.index'],
                    'proforma.orders' => ['label' => 'Bons de commande', 'route' => 'bons-commande.index'],
                    'proforma.deliveries' => ['label' => 'Bons de livraison', 'route' => 'bons-livraison.index'],
                    'proforma.clients' => ['label' => 'Clients', 'route' => 'clients.index'],
                    'proforma.products' => ['label' => 'Produits / Articles', 'route' => 'products.index'],
                ],
            ],
            'approcaisse' => [
                'label' => 'Gestion Approcaisse',
                'description' => 'Attribuez à chaque utilisateur les sous-menus autorisés dans l’espace Gestion Approcaisse.',
                'layout' => 'approcaisse.layout',
                'section' => 'approcaisse_content',
                'submenus' => [
                    'approcaisse.dashboard' => ['label' => 'Tableau de bord Caisse', 'route' => 'caisses.index'],
                    'approcaisse.supply' => ['label' => 'Approvisionnement Caisse', 'route' => 'approvisionnements.index'],
                    'approcaisse.exits' => ['label' => 'Sorties de caisse', 'route' => 'caisses.index', 'params' => ['type' => 'sortie'], 'anchor' => '#operation-form'],
                    'approcaisse.journal' => ['label' => 'Historique / Journal de caisse', 'route' => 'rapports.index'],
                    'approcaisse.balance' => ['label' => 'Solde de caisse', 'route' => 'caisses.index', 'anchor' => '#soldes-caisses'],
                ],
            ],
            'stock' => [
                'label' => 'Gestion de stock',
                'description' => 'Attribuez à chaque utilisateur les sous-menus autorisés dans l’espace Gestion de stock.',
                'layout' => 'stock.layout',
                'section' => 'stock_content',
                'submenus' => [
                    'stock.dashboard' => ['label' => 'Tableau de bord du stock', 'route' => 'stock.dashboard'],
                    'stock.articles' => ['label' => 'Articles et produits', 'route' => 'stock.articles.index'],
                    'stock.categories' => ['label' => 'Catégories', 'route' => 'stock.categories.index'],
                    'stock.state' => ['label' => 'État du stock', 'route' => 'stock.state.index'],
                    'stock.entries' => ['label' => 'Entrées de stock', 'route' => 'stock.entries.index'],
                    'stock.exits' => ['label' => 'Sorties de stock', 'route' => 'stock.exits.index'],
                    'stock.returns' => ['label' => 'Retours de matériel', 'route' => 'stock.returns.index'],
                    'stock.suppliers' => ['label' => 'Fournisseurs', 'route' => 'stock.suppliers.index'],
                    'stock.inventories' => ['label' => 'Inventaires', 'route' => 'stock.inventories.index'],
                    'stock.alerts' => ['label' => 'Alertes de stock', 'route' => 'stock.alerts.index'],
                    'stock.history' => ['label' => 'Historique des mouvements', 'route' => 'stock.history.index'],
                    'stock.reports' => ['label' => 'Rapports et statistiques', 'route' => 'stock.reports.index'],
                    'stock.settings' => ['label' => 'Paramètres du stock', 'route' => 'stock.settings.index'],
                ],
            ],
            'visites' => [
                'label' => 'Gestion des Visites Clients',
                'description' => 'Attribuez à chaque utilisateur les droits sur le suivi des visites clients et prospects.',
                'layout' => 'visites.layout',
                'section' => 'visites_content',
                'submenus' => [
                    'visites.dashboard' => ['label' => 'Tableau de bord Visites', 'route' => 'visites.index'],
                    'visites.list' => ['label' => 'Liste des visites', 'route' => 'visites.index'],
                    'visites.create' => ['label' => 'Nouvelle visite', 'route' => 'visites.create'],
                ],
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function keysForModule(string $module): array
    {
        return array_keys(self::modules()[$module]['submenus'] ?? []);
    }

    /**
     * @return array<int, string>
     */
    public static function allKeys(): array
    {
        $keys = [];
        foreach (self::modules() as $module) {
            foreach (array_keys($module['submenus']) as $key) {
                $keys[] = $key;
            }
        }

        return $keys;
    }

    public static function defaultForUser(User $user, string $key): bool
    {
        if ($user->canManageUsers()) {
            return true;
        }

        if (str_starts_with($key, 'proforma.')) {
            return $user->canManageQuotes();
        }

        if ($key === 'approcaisse.journal' && $user->role === 'vendeur') {
            return false;
        }

        if (str_starts_with($key, 'approcaisse.')) {
            return $user->canAccessCash();
        }

        if ($key === 'stock.settings') {
            return $user->hasStockPermission('manage_settings');
        }

        if ($key === 'stock.reports' && $user->role === 'vendeur') {
            return false;
        }

        if (str_starts_with($key, 'stock.')) {
            return $user->hasStockPermission('view');
        }

        if (str_starts_with($key, 'visites.')) {
            return $user->canManageQuotes() || $user->role === 'vendeur';
        }

        return false;
    }

    /**
     * Retourne les 3 modules et les sous-menus affichés sur la page Autorisations.
     *
     * @return array<string, array{label: string, submenus: array<string, string>}>
     */
    public static function matrixModules(): array
    {
        return [
            'proforma' => [
                'label' => 'Gestion de Proforma',
                'submenus' => [
                    'proforma.dashboard' => 'Tableau de bord',
                    'proforma.create' => 'Nouvelle Proforma',
                    'proforma.list' => 'Liste des Proformas',
                    'proforma.orders' => 'Bons de commande',
                    'proforma.deliveries' => 'Bons de livraison',
                    'proforma.clients' => 'Clients',
                    'proforma.products' => 'Produits',
                ],
            ],
            'approcaisse' => [
                'label' => 'Gestion Approcaisse',
                'submenus' => [
                    'approcaisse.dashboard' => 'Tableau de bord Caisse',
                    'approcaisse.supply' => 'Approvisionnement Caisse',
                    'approcaisse.exits' => 'Sorties de caisse',
                    'approcaisse.journal' => 'Historique',
                    'approcaisse.balance' => 'Solde',
                ],
            ],
            'stock' => [
                'label' => 'Gestion de Stock',
                'submenus' => [
                    'stock.dashboard' => 'Tableau de bord',
                    'stock.articles' => 'Articles',
                    'stock.categories' => 'Catégories',
                    'stock.state' => 'État du stock',
                    'stock.entries' => 'Entrées',
                    'stock.exits' => 'Sorties',
                    'stock.returns' => 'Retours',
                    'stock.suppliers' => 'Fournisseurs',
                    'stock.inventories' => 'Inventaires',
                    'stock.alerts' => 'Alertes',
                    'stock.history' => 'Historique',
                    'stock.reports' => 'Rapports',
                ],
            ],
            'visites' => [
                'label' => 'Gestion des Visites Clients',
                'submenus' => [
                    'visites.dashboard' => 'Tableau de bord Visites',
                    'visites.list' => 'Liste des visites',
                    'visites.create' => 'Nouvelle visite',
                ],
            ],
        ];
    }

    /**
     * Retourne la carte par défaut (5 niveaux) :
     * - admin / sales@lubitech-ci.com : Accès complet partout (voir, créer, modifier, supprimer, valider).
     * - autres utilisateurs : Proforma & Visites = voir + créer + modifier (supprimer/valider = false), Caisse & Stock = tout false.
     *
     * @return array<string, array{voir: bool, creer: bool, modifier: bool, supprimer: bool, valider: bool}>
     */
    public static function defaultMatrixForUser(User $user): array
    {
        $allAllowed = $user->canManageUsers() || mb_strtolower($user->email) === 'sales@lubitech-ci.com';
        $map = [];

        foreach (self::matrixModules() as $moduleKey => $module) {
            foreach (array_keys($module['submenus']) as $subKey) {
                if ($allAllowed) {
                    $map[$subKey] = [
                        'voir' => true,
                        'creer' => true,
                        'modifier' => true,
                        'supprimer' => true,
                        'valider' => true,
                    ];
                } elseif (in_array($moduleKey, ['proforma', 'visites'], true)) {
                    $map[$subKey] = [
                        'voir' => true,
                        'creer' => true,
                        'modifier' => true,
                        'supprimer' => false,
                        'valider' => false,
                    ];
                } else {
                    $map[$subKey] = [
                        'voir' => false,
                        'creer' => false,
                        'modifier' => false,
                        'supprimer' => false,
                        'valider' => false,
                    ];
                }
            }
        }

        return $map;
    }

    public static function defaultActionForUser(User $user, string $key, string $action): bool
    {
        if ($user->canManageUsers()) {
            return true;
        }

        if (in_array($action, ['supprimer', 'valider'], true)) {
            return false;
        }

        return self::defaultForUser($user, $key);
    }

    /**
     * Normalise un bloc de 5 droits selon les règles métier :
     * - Si voir est faux, tout est faux.
     *
     * @param  bool|array<string, mixed>  $entry
     * @return array{voir: bool, creer: bool, modifier: bool, supprimer: bool, valider: bool}
     */
    public static function normalizeActionSet(bool|array $entry): array
    {
        if (is_bool($entry)) {
            return [
                'voir' => $entry,
                'creer' => $entry,
                'modifier' => $entry,
                'supprimer' => false,
                'valider' => false,
            ];
        }

        $voir = (bool) ($entry['voir'] ?? $entry['peut_voir'] ?? false);
        $creer = (bool) ($entry['creer'] ?? $entry['peut_creer'] ?? false);
        $modifier = (bool) ($entry['modifier'] ?? $entry['peut_modifier'] ?? false);
        $supprimer = (bool) ($entry['supprimer'] ?? $entry['peut_supprimer'] ?? false);
        $valider = (bool) ($entry['valider'] ?? $entry['peut_valider'] ?? false);

        if (! $voir) {
            return [
                'voir' => false,
                'creer' => false,
                'modifier' => false,
                'supprimer' => false,
                'valider' => false,
            ];
        }

        return [
            'voir' => true,
            'creer' => $creer,
            'modifier' => $modifier,
            'supprimer' => $supprimer,
            'valider' => $valider,
        ];
    }

    /**
     * Synchronise les 5 niveaux de droits dans la table `permissions` et le cache JSON `users.submenu_permissions`.
     *
     * @param  array<string, bool|array<string, mixed>>  $submenuMap
     */
    public static function syncForUser(User $user, array $submenuMap): void
    {
        $moduleBySubmenu = [];
        foreach (self::modules() as $moduleKey => $module) {
            foreach (array_keys($module['submenus']) as $subKey) {
                $moduleBySubmenu[$subKey] = $moduleKey;
            }
        }

        DB::transaction(function () use ($user, $submenuMap, $moduleBySubmenu): void {
            $current = is_array($user->submenu_permissions) ? $user->submenu_permissions : [];

            foreach ($submenuMap as $subKey => $entry) {
                if (! isset($moduleBySubmenu[$subKey])) {
                    continue;
                }

                $set = self::normalizeActionSet($entry);
                $current[$subKey] = $set;

                Permission::query()->updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'module' => $moduleBySubmenu[$subKey],
                        'sous_menu' => $subKey,
                    ],
                    [
                        'autorise' => $set['voir'],
                        'peut_voir' => $set['voir'],
                        'peut_creer' => $set['creer'],
                        'peut_modifier' => $set['modifier'],
                        'peut_supprimer' => $set['supprimer'],
                        'peut_valider' => $set['valider'],
                    ],
                );
            }

            $user->forceFill(['submenu_permissions' => $current])->save();
        });
    }
}
