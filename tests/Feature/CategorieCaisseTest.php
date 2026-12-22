<?php

namespace Tests\Feature;

use App\Models\Caisse;
use App\Models\CaisseTransaction;
use App\Models\CategorieCaisse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategorieCaisseTest extends TestCase
{
    use RefreshDatabase;

    public function test_categories_can_be_created_renamed_and_deleted_when_unused(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(route('categories-caisse.index'))
            ->assertOk()
            ->assertSee('Catégories de caisse');

        $this->post(route('categories-caisse.store'), [
            'name' => 'Prestation',
            'type' => 'entree',
        ])->assertRedirect(route('categories-caisse.index'));

        $category = CategorieCaisse::where('name', 'Prestation')->firstOrFail();

        $this->put(route('categories-caisse.update', $category), [
            'name' => 'Vente de service',
            'type' => 'sortie',
        ])->assertRedirect(route('categories-caisse.index'));

        $this->assertDatabaseHas('categories_caisse', [
            'id' => $category->id,
            'name' => 'Vente de service',
            'type' => 'sortie',
        ]);

        $this->delete(route('categories-caisse.destroy', $category))
            ->assertRedirect(route('categories-caisse.index'));

        $this->assertDatabaseMissing('categories_caisse', ['id' => $category->id]);
    }

    public function test_used_category_cannot_be_deleted_or_change_operation_type(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $category = CategorieCaisse::create(['name' => 'Transport', 'type' => 'sortie']);
        $caisse = Caisse::create(['name' => 'Caisse principale']);
        CaisseTransaction::create([
            'caisse_id' => $caisse->id,
            'categorie_caisse_id' => $category->id,
            'type' => 'sortie',
            'amount' => 100,
            'transaction_date' => '2026-12-09',
        ]);

        $this->from(route('categories-caisse.index'))
            ->put(route('categories-caisse.update', $category), [
                'name' => 'Transport',
                'type' => 'entree',
            ])
            ->assertRedirect(route('categories-caisse.index'))
            ->assertSessionHas('error');

        $this->from(route('categories-caisse.index'))
            ->delete(route('categories-caisse.destroy', $category))
            ->assertRedirect(route('categories-caisse.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories_caisse', [
            'id' => $category->id,
            'name' => 'Transport',
            'type' => 'sortie',
        ]);
    }

    public function test_category_names_are_unique_per_operation_type(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->post(route('categories-caisse.store'), ['name' => 'Divers', 'type' => 'entree'])
            ->assertRedirect(route('categories-caisse.index'));
        $this->post(route('categories-caisse.store'), ['name' => 'Divers', 'type' => 'sortie'])
            ->assertRedirect(route('categories-caisse.index'));

        $this->from(route('categories-caisse.index'))
            ->post(route('categories-caisse.store'), ['name' => 'Divers', 'type' => 'entree'])
            ->assertRedirect(route('categories-caisse.index'))
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('categories_caisse', 2);
    }
}
