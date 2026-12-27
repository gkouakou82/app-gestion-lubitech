<?php

namespace Tests\Feature;

use App\Models\Approvisionnement;
use App\Models\Caisse;
use App\Models\CaisseTransaction;
use App\Models\Client;
use App\Models\Devis;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_business_totals_and_the_five_latest_records(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $clients = collect([
            Client::create(['name' => 'Client Alpha']),
            Client::create(['name' => 'Client Beta']),
        ]);
        foreach (range(1, 3) as $number) {
            Product::create(['name' => 'Produit '.$number, 'price' => 100]);
        }
        $caisse = Caisse::create(['name' => 'Caisse principale', 'opening_balance' => 500]);

        foreach (range(1, 6) as $number) {
            Devis::create([
                'number' => 'DEV-TEST-'.str_pad((string) $number, 3, '0', STR_PAD_LEFT),
                'client_id' => $clients->first()->id,
                'devis_date' => now()->toDateString(),
                'status' => 'brouillon',
                'total' => 100,
                'created_at' => now()->subMinutes($number),
                'updated_at' => now()->subMinutes($number),
            ]);

            CaisseTransaction::create([
                'caisse_id' => $caisse->id,
                'type' => 'entree',
                'amount' => $number,
                'transaction_date' => now()->toDateString(),
            ]);
        }

        CaisseTransaction::create([
            'caisse_id' => $caisse->id,
            'type' => 'entree',
            'amount' => 70,
            'transaction_date' => now()->subDay()->toDateString(),
        ]);
        CaisseTransaction::create([
            'caisse_id' => $caisse->id,
            'type' => 'sortie',
            'amount' => 50,
            'transaction_date' => now()->subDay()->toDateString(),
        ]);
        CaisseTransaction::create([
            'caisse_id' => $caisse->id,
            'type' => 'entree',
            'amount' => 999,
            'transaction_date' => now()->addDay()->toDateString(),
        ]);

        Approvisionnement::create([
            'caisse_destination_id' => $caisse->id,
            'type' => 'apport',
            'amount' => 100,
            'movement_date' => now()->toDateString(),
        ]);
        Approvisionnement::create([
            'caisse_destination_id' => $caisse->id,
            'type' => 'apport',
            'amount' => 25,
            'movement_date' => now()->subDay()->toDateString(),
        ]);
        Approvisionnement::create([
            'caisse_destination_id' => $caisse->id,
            'type' => 'apport',
            'amount' => 400,
            'movement_date' => now()->addDay()->toDateString(),
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Total Clients')
            ->assertSee('Total Produits')
            ->assertSee('Factures Proforma')
            ->assertSee('Bons de commande')
            ->assertSee('Bons de livraison')
            ->assertDontSee('Solde Caisse du jour')
            ->assertDontSee('Total Approvisionnements')
            ->assertDontSee('Les 5 dernières transactions de caisse')
            ->assertSee('Dashboard')
            ->assertSee('Gestion de Proforma')
            ->assertSee('Gestion Approcaisse')
            ->assertSee('Clients')
            ->assertSee('Produits / Articles')
            ->assertSee('Gestion de stock')
            ->assertSee('Tableau de bord Caisse')
            ->assertSee('Approvisionnement Caisse')
            ->assertSee('Sorties de caisse')
            ->assertSee('Historique de caisse')
            ->assertSee('Journal de caisse')
            ->assertSee('Solde de caisse')
            ->assertDontSee('Entrées de caisse')
            ->assertDontSee('aria-disabled="true"', false)
            ->assertViewHas('totalClients', fn ($total): bool => $total === 2)
            ->assertViewHas('totalProducts', fn ($total): bool => $total === 3)
            ->assertViewHas('totalQuotes', fn ($total): bool => $total === 6)
            ->assertViewHas('recentQuotes', fn ($quotes): bool => $quotes->count() === 5)
            ->assertSee('DEV-TEST-001')
            ->assertDontSee('DEV-TEST-006');
    }

    public function test_dashboard_grays_out_modules_and_hides_their_totals_for_users_without_permission(): void
    {
        $quoteUser = User::factory()->create(['role' => 'devis']);

        $response = $this->actingAs($quoteUser)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Gestion Approcaisse')
            ->assertSee('aria-disabled="true"', false)
            ->assertSee('nav-link-disabled', false)
            ->assertDontSee('Solde Caisse du jour')
            ->assertViewHas('totalClients', fn ($total): bool => $total === 0);
    }

    public function test_proforma_dashboard_displays_kpis_statuses_and_five_latest_proformas(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $client = Client::create(['name' => 'Client Proforma']);
        $caisse = Caisse::create(['name' => 'Caisse Espèces']);

        Devis::create([
            'number' => 'FP101226-01',
            'client_id' => $client->id,
            'devis_date' => now()->toDateString(),
            'status' => 'brouillon',
            'subtotal' => 100000,
            'total' => 118000,
        ]);
        Devis::create([
            'number' => 'FP101226-02',
            'client_id' => $client->id,
            'devis_date' => now()->toDateString(),
            'status' => 'accepte',
            'subtotal' => 200000,
            'total' => 236000,
        ]);
        $paid = Devis::create([
            'number' => 'FP101226-03',
            'client_id' => $client->id,
            'devis_date' => now()->toDateString(),
            'status' => 'accepte',
            'subtotal' => 300000,
            'total' => 354000,
        ]);
        CaisseTransaction::create([
            'caisse_id' => $caisse->id,
            'devis_id' => $paid->id,
            'type' => 'entree',
            'amount' => 354000,
            'transaction_date' => now()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->get(route('proforma.dashboard'))
            ->assertOk()
            ->assertSeeInOrder([
                'Tableau de bord Proforma',
                'Nouvelle Proforma',
                'Liste des Proformas',
                'Clients',
                'Produits / Articles',
            ])
            ->assertSee('600 000')
            ->assertSee('FP101226-01')
            ->assertSee('FP101226-02')
            ->assertSee('FP101226-03')
            ->assertViewHas('totalProformas', 3)
            ->assertViewHas('draftCount', 1)
            ->assertViewHas('validatedCount', 1)
            ->assertViewHas('paidCount', 1);
    }
}
