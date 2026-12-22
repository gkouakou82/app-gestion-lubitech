<?php

namespace Tests\Feature;

use App\Models\BonCommande;
use App\Models\BonLivraison;
use App\Models\Client;
use App\Models\Devis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommercialOrderDeliveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_proforma_can_convert_to_bon_commande_and_bon_livraison_with_pdfs(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_admin' => true]);
        $this->actingAs($admin);

        $client = Client::create([
            'name' => 'Société Abidjan Industrie',
            'company' => 'SAI CI',
            'phone' => '0707112233',
        ]);

        $this->post(route('devis.store'), [
            'client_id' => $client->id,
            'devis_date' => '2026-12-14',
            'tax_rate' => 18,
            'items' => [[
                'description' => 'Huile moteur 15W40 Fût 208L',
                'quantity' => 5,
                'unit' => 'FUT',
                'unit_price' => 120000,
            ]],
        ])->assertRedirect();

        $proforma = Devis::with('items')->latest('id')->firstOrFail();

        // La page Proforma affiche les 2 boutons de conversion et les 2 sous-menus
        $this->get(route('devis.show', $proforma))
            ->assertOk()
            ->assertSee('Bons de commande')
            ->assertSee('Bons de livraison')
            ->assertSee('→ Bon de commande')
            ->assertSee('→ Bon de livraison');

        // 1. Conversion Proforma -> Bon de commande
        $this->post(route('bons-commande.from-devis', $proforma))->assertRedirect();

        $order = BonCommande::with('items')->latest('id')->firstOrFail();
        $this->assertStringStartsWith('BC', $order->number);
        $this->assertSame($proforma->id, $order->devis_id);
        $this->assertSame('708000.00', $order->total);

        $this->get(route('bons-commande.show', $order))
            ->assertOk()
            ->assertSee($order->number)
            ->assertSee('Huile moteur 15W40');

        $this->get(route('bons-commande.pdf', $order))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // 2. Conversion Bon de commande -> Bon de livraison
        $this->post(route('bons-livraison.from-order', $order))->assertRedirect();

        $delivery = BonLivraison::with('items')->latest('id')->firstOrFail();
        $this->assertStringStartsWith('BL', $delivery->number);
        $this->assertSame($order->id, $delivery->bon_commande_id);
        $this->assertSame($proforma->id, $delivery->devis_id);
        $this->assertSame('livre', $order->fresh()->status);

        $this->get(route('bons-livraison.show', $delivery))
            ->assertOk()
            ->assertSee($delivery->number)
            ->assertSee('Huile moteur 15W40');

        $this->get(route('bons-livraison.pdf', $delivery))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // 3. Listes BC et BL accessibles
        $this->get(route('bons-commande.index'))
            ->assertOk()
            ->assertSee($order->number);

        $this->get(route('bons-livraison.index'))
            ->assertOk()
            ->assertSee($delivery->number);
    }
}
