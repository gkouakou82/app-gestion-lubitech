<?php

namespace Tests\Feature;

use App\Models\BonCommande;
use App\Models\BonLivraison;
use App\Models\Client;
use App\Models\Devis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProformaArchiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_search_archived_proformas_orders_and_deliveries(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'is_admin' => true]);
        $client = Client::create(['name' => 'KAJY-TECHNOLOGIE', 'company' => 'KAJY']);

        Devis::create([
            'number' => 'FP301226-01',
            'client_id' => $client->id,
            'devis_date' => '2026-12-30',
            'status' => 'envoye',
            'subtotal' => 100000,
            'total' => 118000,
            'created_by' => $user->id,
        ]);

        BonCommande::create([
            'number' => 'BC301226-01',
            'client_id' => $client->id,
            'supplier_name' => 'BERNABE',
            'order_date' => '2026-12-30',
            'status' => 'confirme',
            'subtotal' => 100000,
            'total' => 118000,
            'created_by' => $user->id,
        ]);

        BonLivraison::create([
            'number' => 'BL301226-01',
            'client_id' => $client->id,
            'supplier_name' => 'BERNABE',
            'delivery_date' => '2026-12-30',
            'status' => 'livre',
            'created_by' => $user->id,
        ]);

        // Recherche globale
        $this->actingAs($user)
            ->get(route('proforma.archives'))
            ->assertOk()
            ->assertSee('FP301226-01')
            ->assertSee('BC301226-01')
            ->assertSee('BL301226-01');

        // Filtre par type (Bons de commande uniquement)
        $this->actingAs($user)
            ->get(route('proforma.archives', ['type' => 'commande']))
            ->assertOk()
            ->assertSee('BC301226-01')
            ->assertDontSee('FP301226-01')
            ->assertDontSee('BL301226-01');

        // Recherche par fournisseur
        $this->actingAs($user)
            ->get(route('proforma.archives', ['q' => 'BERNABE']))
            ->assertOk()
            ->assertSee('BC301226-01')
            ->assertSee('BL301226-01')
            ->assertDontSee('FP301226-01');
    }
}
