<?php

namespace Tests\Feature;

use App\Models\MouvementStock;
use App\Models\Produit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_pages_enforce_role_permissions_and_display_sidebar_menu(): void
    {
        $cashUser = User::factory()->create(['role' => 'caisse']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($cashUser)->get(route('produits.index'))->assertForbidden();
        $this->actingAs($cashUser)->get(route('mouvements-stock.index'))->assertForbidden();

        $this->actingAs($admin)
            ->get(route('produits.index'))
            ->assertOk()
            ->assertSee('Stock')
            ->assertSee('Produits')
            ->assertSee('Mouvements')
            ->assertSee('+ Nouveau Produit');
    }

    public function test_product_crud_search_and_alert_status_badges(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('produits.store'), [
                'code' => 'LUB-001',
                'description' => 'Huile moteur 5W40',
                'unite' => 'L',
                'prix_ht' => 4500,
                'stock_actuel' => 12,
                'stock_minimum' => 5,
            ])
            ->assertRedirect(route('produits.index'))
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->post(route('produits.store'), [
                'code' => 'LUB-002',
                'description' => 'Filtre à huile',
                'unite' => 'Pcs',
                'prix_ht' => 3000,
                'stock_actuel' => 3,
                'stock_minimum' => 5,
            ])
            ->assertRedirect(route('produits.index'));

        $okProduct = Produit::where('code', 'LUB-001')->firstOrFail();
        $alertProduct = Produit::where('code', 'LUB-002')->firstOrFail();

        $this->assertFalse($okProduct->isAlert());
        $this->assertTrue($alertProduct->isAlert());
        $this->assertDatabaseHas('mouvements_stock', [
            'produit_id' => $okProduct->id,
            'type' => 'entree',
            'quantite' => 12,
            'stock_apres' => 12,
            'motif' => 'Stock initial',
            'user_id' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('produits.index'))
            ->assertOk()
            ->assertSee('LUB-001')
            ->assertSee('LUB-002')
            ->assertSee('OK')
            ->assertSee('ALERTE')
            ->assertSee('stock-row-alert', false);

        $this->actingAs($admin)
            ->get(route('produits.index', ['q' => 'Filtre']))
            ->assertOk()
            ->assertSee('LUB-002')
            ->assertDontSee('Huile moteur 5W40');

        $this->actingAs($admin)
            ->put(route('produits.update', $okProduct), [
                'code' => 'LUB-001',
                'description' => 'Huile moteur 5W40 Synthétique',
                'unite' => 'Carton',
                'prix_ht' => 4800,
                'stock_minimum' => 6,
            ])
            ->assertRedirect(route('produits.index'));

        $okProduct->refresh();
        $this->assertSame('Huile moteur 5W40 Synthétique', $okProduct->description);
        $this->assertSame('Carton', $okProduct->unite);
        $this->assertSame(12, $okProduct->stock_actuel);
    }

    public function test_manual_stock_entry_exit_and_insufficient_stock_blocking(): void
    {
        $admin = User::factory()->create(['name' => 'Responsable Stock', 'role' => 'admin']);
        $produit = Produit::create([
            'code' => 'LUB-010',
            'description' => 'Graisse industrielle',
            'unite' => 'Kg',
            'prix_ht' => 6500,
            'stock_actuel' => 10,
            'stock_minimum' => 5,
        ]);

        $this->actingAs($admin)
            ->from(route('produits.index'))
            ->post(route('mouvements-stock.store'), [
                'produit_id' => $produit->id,
                'type' => 'entree',
                'quantite' => 8,
                'motif' => 'Achat fournisseur',
            ])
            ->assertRedirect(route('produits.index'))
            ->assertSessionHas('success');

        $this->assertSame(18, $produit->fresh()->stock_actuel);

        $this->actingAs($admin)
            ->from(route('produits.index'))
            ->post(route('mouvements-stock.store'), [
                'produit_id' => $produit->id,
                'type' => 'sortie',
                'quantite' => 15,
                'motif' => 'Livraison client',
            ])
            ->assertRedirect(route('produits.index'))
            ->assertSessionHas('success');

        $this->assertSame(3, $produit->fresh()->stock_actuel);
        $this->assertTrue($produit->fresh()->isAlert());

        $this->actingAs($admin)
            ->from(route('produits.index'))
            ->post(route('mouvements-stock.store'), [
                'produit_id' => $produit->id,
                'type' => 'sortie',
                'quantite' => 4,
                'motif' => 'Sortie excessive',
            ])
            ->assertRedirect(route('produits.index'))
            ->assertSessionHasErrors(['quantite' => 'Stock insuffisant']);

        $this->assertSame(3, $produit->fresh()->stock_actuel);
        $this->assertSame(2, MouvementStock::where('produit_id', $produit->id)->count());

        $this->actingAs($admin)
            ->get(route('mouvements-stock.index', ['produit_id' => $produit->id]))
            ->assertOk()
            ->assertSee('LUB-010')
            ->assertSee('Achat fournisseur')
            ->assertSee('Livraison client')
            ->assertSee('Responsable Stock')
            ->assertSee('18 Kg')
            ->assertSee('3 Kg');
    }
}
