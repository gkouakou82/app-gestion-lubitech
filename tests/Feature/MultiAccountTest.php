<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_open_multiple_accounts_and_switch_between_them(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Principal',
            'email' => 'admin@lubitech.test',
            'password' => 'secret123',
            'role' => 'admin',
            'is_admin' => true,
        ]);

        $caissier = User::factory()->create([
            'name' => 'Caissier Bureau',
            'email' => 'caisse@lubitech.test',
            'password' => 'secret456',
            'role' => 'caisse',
        ]);

        // 1. Connexion du premier compte
        $this->post('/connexion', [
            'email' => $admin->email,
            'password' => 'secret123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($admin);

        // 2. Accès au formulaire d'ajout de compte tout en restant connecté
        $this->get('/comptes/ajouter')
            ->assertOk()
            ->assertSee('Ouvrir un autre compte')
            ->assertSee($admin->name);

        // 3. Ajout du second compte
        $this->post('/comptes/ajouter', [
            'email' => $caissier->email,
            'password' => 'secret456',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($caissier);

        // Le sélecteur affiche bien les 2 comptes ouverts
        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('2 comptes ouverts')
            ->assertSee($admin->name)
            ->assertSee($caissier->name);

        // 4. Bascule en 1 clic vers le premier compte
        $this->post("/comptes/basculer/{$admin->id}")
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($admin);

        // 5. Déconnexion du compte actif -> bascule automatique sur l'autre compte ouvert
        $this->post('/deconnexion')
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($caissier);

        // 6. Déconnexion du dernier compte -> redirection vers /connexion
        $this->post('/deconnexion')
            ->assertRedirect('/connexion');

        $this->assertGuest();
    }

    public function test_cannot_switch_to_unconnected_or_revoked_account(): void
    {
        $userA = User::factory()->create([
            'email' => 'a@lubitech.test',
            'password' => 'pass123',
            'role' => 'devis',
        ]);

        $userB = User::factory()->create([
            'email' => 'b@lubitech.test',
            'password' => 'pass456',
            'role' => 'caisse',
        ]);

        $stranger = User::factory()->create([
            'email' => 'stranger@lubitech.test',
            'password' => 'pass789',
            'role' => 'admin',
            'is_admin' => true,
        ]);

        $this->post('/connexion', [
            'email' => $userA->email,
            'password' => 'pass123',
        ])->assertRedirect('/dashboard');

        // Impossible de basculer vers un compte jamais connecté
        $this->post("/comptes/basculer/{$stranger->id}")
            ->assertRedirect('/dashboard')
            ->assertSessionHas('error');

        $this->assertAuthenticatedAs($userA);

        // On ajoute userB
        $this->post('/comptes/ajouter', [
            'email' => $userB->email,
            'password' => 'pass456',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($userB);

        // Si userA est révoqué (auth_version incrémentée), impossible de rebasculer dessus
        $userA->forceFill(['auth_version' => $userA->auth_version + 1])->save();

        $this->post("/comptes/basculer/{$userA->id}")
            ->assertRedirect('/dashboard')
            ->assertSessionHas('error');

        $this->assertAuthenticatedAs($userB);
    }

    public function test_wrong_password_when_adding_account_keeps_current_session_and_logout_all_clears_everything(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin2@lubitech.test',
            'password' => 'secret123',
            'role' => 'admin',
            'is_admin' => true,
        ]);

        $other = User::factory()->create([
            'email' => 'other@lubitech.test',
            'password' => 'secret456',
            'role' => 'devis',
        ]);

        $this->post('/connexion', [
            'email' => $admin->email,
            'password' => 'secret123',
        ])->assertRedirect('/dashboard');

        // Mauvais mot de passe lors de l'ajout -> on reste connecté en tant qu'admin
        $this->post('/comptes/ajouter', [
            'email' => $other->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertAuthenticatedAs($admin);

        // Ajout valide puis déconnexion de tous les comptes
        $this->post('/comptes/ajouter', [
            'email' => $other->email,
            'password' => 'secret456',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($other);

        $this->post('/deconnexion-tous')
            ->assertRedirect('/connexion');

        $this->assertGuest();
    }

    public function test_login_page_can_be_opened_in_another_tab_while_authenticated_without_disconnecting_existing_sessions(): void
    {
        $userA = User::factory()->create([
            'name' => 'Admin Onglet 1',
            'email' => 'tab1@lubitech-ci.com',
            'password' => 'secret123',
            'role' => 'admin',
            'is_admin' => true,
        ]);

        $userB = User::factory()->create([
            'name' => 'Vendeur Onglet 2',
            'email' => 'tab2@lubitech-ci.com',
            'password' => 'secret456',
            'role' => 'vendeur',
        ]);

        // Connexion initiale sur onglet 1
        $this->post('/connexion', [
            'email' => $userA->email,
            'password' => 'secret123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($userA);

        // Ouverture de /connexion dans un autre onglet -> 200 OK sans redirection ni déconnexion
        $this->get('/connexion')
            ->assertOk()
            ->assertSee('Ouvrir un autre compte')
            ->assertSee($userA->name);

        // Mauvais mot de passe dans l'autre onglet -> ne déconnecte pas l'onglet 1
        $this->post('/connexion', [
            'email' => $userB->email,
            'password' => 'mauvais',
        ])->assertSessionHasErrors('email');

        $this->assertAuthenticatedAs($userA);

        // Connexion valide de userB via /connexion -> userA reste connecté dans la session
        $this->post('/connexion', [
            'email' => $userB->email,
            'password' => 'secret456',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($userB);

        // On peut toujours basculer instantanément vers userA sans ressaisir son mot de passe
        $this->post("/comptes/basculer/{$userA->id}")
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($userA);
    }
}
