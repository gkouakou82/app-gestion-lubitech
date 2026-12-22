<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Database\Seeders\LubitechUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LubitechUsersTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_10_users_without_duplicates_and_enforces_first_login_password_change(): void
    {
        $this->seed(LubitechUsersSeeder::class);
        $this->seed(LubitechUsersSeeder::class);

        $this->assertSame(10, User::count());

        $sales = User::where('email', 'sales@lubitech-ci.com')->firstOrFail();
        $fanta = User::where('email', 'fanta.djebi@lubitech-ci.com')->firstOrFail();

        $this->assertSame('Sales Lubitech', $sales->name);
        $this->assertSame('admin', $sales->role);
        $this->assertTrue($sales->is_admin);
        $this->assertTrue($sales->is_active);
        $this->assertTrue($sales->must_change_password);
        $this->assertTrue(Hash::check('lubitech2025', $sales->password));

        $this->assertSame('Fanta Djebi', $fanta->name);
        $this->assertSame('vendeur', $fanta->role);
        $this->assertFalse($fanta->is_admin);
        $this->assertTrue($fanta->is_active);
        $this->assertTrue($fanta->must_change_password);
        $this->assertTrue(Hash::check('lubitech2025', $fanta->password));

        // 1ère connexion -> forcé vers /changer-mot-de-passe
        $this->post(route('login.store'), [
            'email' => 'fanta.djebi@lubitech-ci.com',
            'password' => 'lubitech2025',
        ])->assertRedirect(route('password.change.form'));

        $this->get(route('dashboard'))->assertRedirect(route('password.change.form'));

        // Refus si mot de passe identique au temporaire
        $this->post(route('password.change.update'), [
            'password' => 'lubitech2025',
            'password_confirmation' => 'lubitech2025',
        ])->assertSessionHasErrors('password');

        // Nouveau mot de passe valide -> accès débloqué
        $this->post(route('password.change.update'), [
            'password' => 'FantaSecret2026!',
            'password_confirmation' => 'FantaSecret2026!',
        ])->assertRedirect(route('dashboard'));

        $fanta->refresh();
        $this->assertFalse($fanta->must_change_password);
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_vendeur_accesses_3_modules_without_delete_or_full_reports_while_sales_has_full_access_and_can_deactivate(): void
    {
        $this->seed(LubitechUsersSeeder::class);

        $sales = User::where('email', 'sales@lubitech-ci.com')->firstOrFail();
        $fanta = User::where('email', 'fanta.djebi@lubitech-ci.com')->firstOrFail();

        $sales->forceFill(['must_change_password' => false])->save();
        $fanta->forceFill(['must_change_password' => false])->save();

        $client = Client::create(['name' => 'Client Test Lubitech']);

        // Par défaut : Proforma = Voir + Créer + Modifier (Supprimer = false), Caisse & Stock = tout false
        $this->assertDatabaseHas('permissions', [
            'user_id' => $fanta->id,
            'module' => 'proforma',
            'sous_menu' => 'proforma.clients',
            'peut_voir' => true,
            'peut_creer' => true,
            'peut_modifier' => true,
            'peut_supprimer' => false,
        ]);
        $this->assertDatabaseHas('permissions', [
            'user_id' => $fanta->id,
            'module' => 'approcaisse',
            'sous_menu' => 'approcaisse.dashboard',
            'peut_voir' => false,
            'peut_creer' => false,
            'peut_modifier' => false,
            'peut_supprimer' => false,
        ]);
        $this->assertDatabaseHas('permissions', [
            'user_id' => $sales->id,
            'module' => 'stock',
            'sous_menu' => 'stock.reports',
            'peut_voir' => true,
            'peut_creer' => true,
            'peut_modifier' => true,
            'peut_supprimer' => true,
        ]);

        // Vendeur par défaut : sur Clients voit Nouveau + Modifier mais PAS Supprimer
        $this->actingAs($fanta);
        $this->get(route('clients.index'))
            ->assertOk()
            ->assertSee('Nouveau client')
            ->assertSee('Modifier')
            ->assertDontSee('Supprimer');
        $this->get(route('caisses.index'))->assertForbidden()->assertSee('Accès non autorisé');
        $this->get(route('stock.dashboard'))->assertForbidden()->assertSee('Accès non autorisé');
        $this->delete(route('clients.destroy', $client))->assertForbidden()->assertSee('Accès non autorisé');

        // Sales ouvre la page Autorisations (4 niveaux) filtrée sur Fanta
        $this->actingAs($sales);
        $this->get(route('admin.permissions.index', ['user_id' => $fanta->id]))
            ->assertOk()
            ->assertSee('Tout Voir')
            ->assertSee('Tout Créer')
            ->assertSee('Lecture seule')
            ->assertSee('Accès complet');

        // Sales passe Clients en Lecture seule (Voir uniquement) et donne Créer sur Approvisionnement (auto-coche Voir)
        $this->post(route('admin.permissions.save'), [
            'user_ids' => [$fanta->id],
            'permissions' => [
                $fanta->id => [
                    'proforma.dashboard' => ['voir' => '1'],
                    'proforma.clients' => ['voir' => '1'],
                    'approcaisse.supply' => ['creer' => '1'],
                    'stock.articles' => ['voir' => '1'],
                ],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('permissions', [
            'user_id' => $fanta->id,
            'sous_menu' => 'proforma.clients',
            'peut_voir' => true,
            'peut_creer' => false,
            'peut_modifier' => false,
            'peut_supprimer' => false,
        ]);
        $this->assertDatabaseHas('permissions', [
            'user_id' => $fanta->id,
            'sous_menu' => 'approcaisse.supply',
            'peut_voir' => true,
            'peut_creer' => true,
            'peut_modifier' => false,
            'peut_supprimer' => false,
        ]);

        // Fanta voit la liste Clients mais sans boutons Nouveau / Modifier / Supprimer, et /clients/create est bloqué
        $this->actingAs($fanta->fresh());
        $this->get(route('clients.index'))
            ->assertOk()
            ->assertDontSee('Nouveau client')
            ->assertDontSee('Modifier')
            ->assertDontSee('Supprimer');
        $this->get(route('clients.create'))->assertForbidden()->assertSee('Accès non autorisé');
        $this->get(route('clients.edit', $client))->assertForbidden()->assertSee('Accès non autorisé');
        $this->get(route('approvisionnements.index'))->assertOk();
        $this->get(route('stock.articles.index'))->assertOk();
        $this->get(route('rapports.index'))->assertForbidden();

        // Sales (Admin / Vente) : accès aux rapports complets, suppression et désactivation utilisateur
        $this->actingAs($sales);
        $this->get(route('rapports.index'))->assertOk();
        $this->get(route('stock.reports.index'))->assertOk();
        $this->delete(route('clients.destroy', $client))->assertRedirect();
        $this->assertDatabaseMissing('clients', ['id' => $client->id]);

        // Désactivation de Fanta depuis Admin -> Utilisateurs
        $this->get(route('admin.users'))
            ->assertOk()
            ->assertSee('Fanta Djebi')
            ->assertSee('Désactiver');

        $this->patch(route('admin.users.toggle', $fanta))->assertRedirect();
        $this->assertFalse($fanta->fresh()->is_active);

        // Fanta ne peut plus se connecter
        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => 'fanta.djebi@lubitech-ci.com',
            'password' => 'lubitech2025',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_change_and_reset_user_passwords_from_admin_and_users_pages(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
            'password' => 'AdminPass1',
        ]);

        $vendeur = User::factory()->create([
            'name' => 'Ariane Koko',
            'email' => 'ariane.koko@lubitech-ci.com',
            'role' => 'vendeur',
            'password' => 'OldPass123',
            'must_change_password' => false,
        ]);

        $this->actingAs($admin);

        // 1. Changement de mot de passe personnalisé avec changement forcé depuis /admin/utilisateurs
        $this->post(route('admin.users.password', $vendeur), [
            'password' => 'NouveauMdp2026',
            'password_confirmation' => 'NouveauMdp2026',
            'must_change_password' => '1',
        ])->assertRedirect();

        $vendeur->refresh();
        $this->assertTrue(Hash::check('NouveauMdp2026', $vendeur->password));
        $this->assertTrue($vendeur->must_change_password);

        // 2. Réinitialisation par défaut (lubitech2025) depuis /utilisateurs
        $this->post(route('users.password.default', $vendeur))
            ->assertRedirect(route('users.index'));

        $vendeur->refresh();
        $this->assertTrue(Hash::check('lubitech2025', $vendeur->password));
        $this->assertTrue($vendeur->must_change_password);

        // 3. Changement de son propre mot de passe depuis /admin/utilisateurs sans se déconnecter
        $this->post(route('admin.users.password', $admin), [
            'password' => 'AdminNewPass9',
            'password_confirmation' => 'AdminNewPass9',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('AdminNewPass9', $admin->fresh()->password));
        $this->assertAuthenticatedAs($admin->fresh());
    }
}
