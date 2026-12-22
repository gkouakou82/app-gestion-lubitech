<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuleSubmenuPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_grant_and_revoke_submenu_permissions_across_all_three_modules(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]);

        $agent = User::factory()->create([
            'name' => 'Agent Commercial',
            'role' => 'devis',
            'is_admin' => false,
        ]);

        // 1. L'admin accède aux pages de droits des 3 modules
        $this->actingAs($admin);
        $this->get(route('module-permissions.index', 'proforma'))
            ->assertOk()
            ->assertSee('Droits d’accès — Gestion de Proforma')
            ->assertSee('Nouvelle Proforma')
            ->assertSee('Clients');

        $this->get(route('module-permissions.index', 'approcaisse'))
            ->assertOk()
            ->assertSee('Droits d’accès — Gestion Approcaisse')
            ->assertSee('Approvisionnement Caisse')
            ->assertSee('Historique / Journal de caisse');

        $this->get(route('module-permissions.index', 'stock'))
            ->assertOk()
            ->assertSee('Droits d’accès — Gestion de stock')
            ->assertSee('Articles et produits')
            ->assertSee('Entrées de stock');

        // 2. L'admin restreint Proforma à dashboard + liste uniquement
        $this->put(route('module-permissions.update', ['proforma', $agent]), [
            'permissions' => ['proforma.dashboard', 'proforma.list'],
        ])->assertRedirect();

        // 3. L'admin accorde uniquement le journal dans Approcaisse
        $this->put(route('module-permissions.update', ['approcaisse', $agent]), [
            'permissions' => ['approcaisse.journal'],
        ])->assertRedirect();

        // 4. L'admin retire Entrées et Rapports dans Stock
        $this->put(route('module-permissions.update', ['stock', $agent]), [
            'permissions' => ['stock.dashboard', 'stock.articles'],
        ])->assertRedirect();

        $agent->refresh();

        // Vérification côté utilisateur : droits Proforma appliqués côté serveur et UI
        $this->actingAs($agent);
        $this->get(route('proforma.dashboard'))
            ->assertOk()
            ->assertSee('Liste des Proformas')
            ->assertDontSee('Nouvelle Proforma');

        $this->get(route('devis.index'))->assertOk();
        $this->get(route('devis.create'))->assertForbidden();
        $this->get(route('clients.index'))->assertForbidden();
        $this->get(route('products.index'))->assertForbidden();

        // Vérification Approcaisse : journal autorisé, approvisionnement/caisses bloqués
        $this->get(route('rapports.index'))->assertOk();
        $this->get(route('approvisionnements.index'))->assertForbidden();
        $this->get(route('caisses.index'))->assertForbidden();

        // Vérification Stock : dashboard/articles autorisés, entrées/rapports bloqués
        $this->get(route('stock.dashboard'))->assertOk();
        $this->get(route('stock.articles.index'))->assertOk();
        $this->get(route('stock.entries.index'))->assertForbidden();
        $this->get(route('stock.reports.index'))->assertForbidden();

        // 5. Réinitialisation des droits Proforma uniquement -> conserve les droits Approcaisse
        $this->actingAs($admin)
            ->post(route('module-permissions.reset', ['proforma', $agent]))
            ->assertRedirect();

        $this->actingAs($agent->fresh());
        $this->get(route('devis.create'))->assertOk();
        $this->get(route('rapports.index'))->assertOk();
        $this->get(route('approvisionnements.index'))->assertForbidden();
    }

    public function test_non_admin_cannot_access_or_modify_module_permissions(): void
    {
        $nonAdmin = User::factory()->create(['role' => 'devis_caisse', 'is_admin' => false]);
        $target = User::factory()->create(['role' => 'devis', 'is_admin' => false]);

        $this->actingAs($nonAdmin);
        $this->get(route('module-permissions.index', 'proforma'))->assertForbidden();
        $this->put(route('module-permissions.update', ['proforma', $target]), [
            'permissions' => ['proforma.dashboard'],
        ])->assertForbidden();
        $this->post(route('module-permissions.reset', ['proforma', $target]))->assertForbidden();
    }

    public function test_stock_role_and_lubitech_email_domain_completion_work_for_creation_and_login(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]);

        // 1. Création d'un compte avec le rôle "stock" et juste le préfixe "support"
        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Support Stock',
                'email' => 'support',
                'role' => 'stock',
                'password' => 'lubi2026',
                'password_confirmation' => 'lubi2026',
            ])
            ->assertRedirect(route('users.index'));

        $created = User::where('email', 'support@lubitech-ci.com')->firstOrFail();
        $this->assertSame('stock', $created->role);
        $this->assertFalse($created->canManageQuotes());
        $this->assertFalse($created->canAccessCash());
        $this->assertTrue($created->hasStockPermission('create'));
        $this->assertTrue($created->hasStockPermission('edit'));

        // 2. Déconnexion de l'admin puis connexion avec uniquement "support"
        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('@lubitech-ci.com');

        $this->post(route('login.store'), [
            'email' => 'support',
            'password' => 'lubi2026',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($created);

        // 3. Le rôle "stock" accède à Gestion de stock mais pas à Proforma ni Approcaisse
        $this->get(route('stock.dashboard'))->assertOk();
        $this->get(route('stock.articles.create'))->assertOk();
        $this->get(route('proforma.dashboard'))->assertForbidden();
        $this->get(route('caisses.index'))->assertForbidden();
    }
}
