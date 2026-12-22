<?php

namespace Tests\Feature;

use App\Models\Caisse;
use App\Models\CategorieCaisse;
use App\Models\Client;
use App\Models\Devis;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_quote_and_cash_roles_are_restricted_to_their_modules(): void
    {
        $quoteUser = User::factory()->create(['role' => 'devis']);
        $cashUser = User::factory()->create(['role' => 'caisse']);
        $combinedUser = User::factory()->create(['role' => 'devis_caisse']);

        $this->actingAs($quoteUser)->get(route('clients.index'))->assertOk();
        $this->get(route('devis.index'))->assertOk();
        $this->get(route('caisses.index'))->assertForbidden();
        $this->get(route('devis.to-collect'))->assertForbidden();
        $this->get(route('users.index'))->assertForbidden();

        $this->actingAs($cashUser)->get(route('caisses.index'))->assertOk();
        $this->get(route('rapports.index'))->assertOk();
        $this->get(route('devis.index'))->assertForbidden();
        $this->get(route('devis.create'))->assertForbidden();
        $this->get(route('users.index'))->assertForbidden();

        $this->actingAs($combinedUser)->get(route('devis.index'))->assertOk();
        $this->get(route('caisses.index'))->assertOk();
        $this->get(route('users.index'))->assertForbidden();
    }

    public function test_only_cash_roles_can_collect_accepted_quotes_and_the_action_is_attributed(): void
    {
        $quoteUser = User::factory()->create(['role' => 'devis']);
        $cashUser = User::factory()->create(['role' => 'caisse']);
        $client = Client::create(['name' => 'Client Exemple']);
        $caisse = Caisse::create(['name' => 'Caisse Espèces']);
        $quote = Devis::create([
            'number' => 'DEV-TEST-001',
            'client_id' => $client->id,
            'devis_date' => now()->toDateString(),
            'status' => 'accepte',
            'total' => 118,
        ]);

        $this->actingAs($quoteUser)->get(route('devis.to-collect'))->assertForbidden();
        $this->post(route('devis.collect', $quote), [
            'caisse_id' => $caisse->id,
            'mode' => 'especes',
        ])->assertForbidden();

        $this->actingAs($cashUser)->get(route('devis.show', $quote))
            ->assertOk()
            ->assertSee('Ajouter en entrée de caisse');
        $this->post(route('devis.collect', $quote), [
            'caisse_id' => $caisse->id,
            'mode' => 'especes',
        ])->assertRedirect(route('devis.show', $quote));

        $this->assertDatabaseHas('caisse_transactions', [
            'devis_id' => $quote->id,
            'created_by' => $cashUser->id,
        ]);

        $category = CategorieCaisse::create(['name' => 'Vente', 'type' => 'entree']);
        $this->post(route('caisse-transactions.store'), [
            'caisse_id' => $caisse->id,
            'type' => 'entree',
            'categorie_caisse_id' => $category->id,
            'amount' => 50,
            'transaction_date' => now()->toDateString(),
        ])->assertRedirect();
        $this->assertDatabaseHas('caisse_transactions', [
            'categorie_caisse_id' => $category->id,
            'created_by' => $cashUser->id,
        ]);

        $this->actingAs($quoteUser)->get(route('devis.show', $quote))
            ->assertOk()
            ->assertDontSee('Enregistré en entrée')
            ->assertDontSee('Mettre à jour');
    }

    public function test_quote_creation_records_its_author(): void
    {
        $user = User::factory()->create(['role' => 'devis']);
        $client = Client::create(['name' => 'Client Exemple']);
        $product = Product::create(['name' => 'Prestation', 'price' => 100]);

        $this->actingAs($user)->post(route('devis.store'), [
            'client_id' => $client->id,
            'devis_date' => now()->toDateString(),
            'tax_rate' => 18,
            'items' => [[
                'product_id' => $product->id,
                'description' => 'Prestation',
                'quantity' => 1,
                'unit_price' => 100,
            ]],
        ])->assertRedirect();

        $this->assertDatabaseHas('devis', [
            'client_id' => $client->id,
            'created_by' => $user->id,
        ]);
    }

    public function test_administrator_can_manage_users_and_last_admin_is_protected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('users.index'))->assertOk();
        $this->post(route('users.store'), [
            'name' => 'Responsable caisse',
            'email' => 'caisse@example.test',
            'role' => 'caisse',
            'password' => 'mot-de-passe-securise',
            'password_confirmation' => 'mot-de-passe-securise',
        ])->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'caisse@example.test',
            'role' => 'caisse',
        ]);

        $this->put(route('users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'devis',
        ])->assertSessionHas('error');

        $this->delete(route('users.destroy', $admin))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin']);
    }
}
