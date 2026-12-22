<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientVisit;
use App\Models\Devis;
use App\Models\User;
use Database\Seeders\LubitechUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientVisitModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendeurs_manage_their_own_visits_and_sales_sees_validates_and_deletes_all(): void
    {
        $this->seed(LubitechUsersSeeder::class);
        User::query()->update(['must_change_password' => false]);

        $sales = User::where('email', 'sales@lubitech-ci.com')->firstOrFail();
        $fanta = User::where('email', 'fanta.djebi@lubitech-ci.com')->firstOrFail();
        $ariane = User::where('email', 'ariane.koko@lubitech-ci.com')->firstOrFail();

        // 1. Fanta crée une visite en créant un nouveau client à la volée
        $this->actingAs($fanta);
        $this->get(route('visites.create'))->assertOk()->assertSee('Nouvelle Visite Client');

        $this->post(route('visites.store'), [
            'create_new_client' => '1',
            'new_client_name' => 'Garage Yopougon',
            'new_client_company' => 'YOP AUTO SARL',
            'new_client_phone' => '0707001122',
            'visit_date' => now()->toDateString(),
            'client_type' => 'prospect',
            'interlocutor_name' => 'M. Konaté',
            'interlocutor_phone' => '0707001122',
            'interlocutor_role' => 'Chef d’atelier',
            'motif' => 'autre',
            'motif_other' => 'Démonstration huile moteur',
            'report' => 'Le client souhaite tester nos fûts 208L dès la semaine prochaine.',
            'offer_status' => 'en_negociation',
            'next_action_date' => now()->toDateString(),
            'next_action_note' => 'Envoyer proforma fût 208L',
            'location_type' => 'sur_place',
        ])->assertRedirect();

        $clientFanta = Client::where('name', 'Garage Yopougon')->firstOrFail();
        $visitFanta = ClientVisit::where('client_id', $clientFanta->id)->firstOrFail();
        $this->assertSame($fanta->id, $visitFanta->user_id);

        // Proforma liée à ce client pour vérifier la page détail client
        Devis::create([
            'number' => 'FP101226-99',
            'client_id' => $clientFanta->id,
            'devis_date' => now()->toDateString(),
            'status' => 'envoye',
            'subtotal' => 100000,
            'tax_rate' => 18,
            'tax_amount' => 18000,
            'discount' => 0,
            'total' => 118000,
            'created_by' => $fanta->id,
        ]);

        // 2. Ariane crée sa propre visite sur un autre client
        $clientAriane = Client::create(['name' => 'Transports Abobo']);
        $this->actingAs($ariane);
        $this->post(route('visites.store'), [
            'client_id' => $clientAriane->id,
            'visit_date' => now()->toDateString(),
            'client_type' => 'recurrent',
            'interlocutor_name' => 'Mme Kouadio',
            'motif' => 'suivi_offre',
            'report' => 'Suivi de la commande mensuelle.',
            'offer_status' => 'offre_envoyee',
            'location_type' => 'telephone',
        ])->assertRedirect();

        $visitAriane = ClientVisit::where('client_id', $clientAriane->id)->firstOrFail();

        // Ariane ne voit PAS la visite de Fanta et ne peut pas y accéder
        $this->get(route('visites.index'))
            ->assertOk()
            ->assertSee('Transports Abobo')
            ->assertDontSee('Garage Yopougon');

        $this->get(route('visites.show', $visitFanta))->assertForbidden();
        $this->get(route('visites.pdf', $visitFanta))->assertForbidden();
        $this->post(route('visites.validate', $visitAriane))->assertForbidden();
        $this->delete(route('visites.destroy', $visitAriane))->assertForbidden();

        // Ariane peut imprimer/exporter en PDF sa propre visite
        $this->get(route('visites.pdf', $visitAriane))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // 3. Sales voit TOUTES les visites, filtre, consulte la fiche client, imprime le rapport PDF, valide et supprime
        $this->actingAs($sales);
        $this->get(route('visites.show', $visitFanta))
            ->assertOk()
            ->assertSee('Imprimer / PDF')
            ->assertSee('FP101226-99')
            ->assertSee('En négociation');

        $this->get(route('visites.pdf', $visitFanta))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->get(route('visites.index'))
            ->assertOk()
            ->assertSee('Garage Yopougon')
            ->assertSee('Transports Abobo');

        // Filtre par recherche
        $this->get(route('visites.index', ['q' => 'Konaté']))
            ->assertOk()
            ->assertSee('Garage Yopougon')
            ->assertDontSee('Transports Abobo');

        // Page Détail Client : historique visites + proforma liée
        $this->get(route('visites.client', $clientFanta))
            ->assertOk()
            ->assertSee('Garage Yopougon')
            ->assertSee('Démonstration huile moteur')
            ->assertSee('FP101226-99');

        // Validation de la visite par sales
        $this->post(route('visites.validate', $visitFanta))->assertRedirect();
        $this->assertTrue($visitFanta->fresh()->is_validated);

        // Page Autorisations affiche le module Visites avec les 5 droits dont Valider
        $this->get(route('admin.permissions.index', ['user_id' => $fanta->id]))
            ->assertOk()
            ->assertSee('Gestion des Visites Clients')
            ->assertSee('Valider');

        // Suppression par sales
        $this->delete(route('visites.destroy', $visitAriane))->assertRedirect(route('visites.index'));
        $this->assertDatabaseMissing('client_visits', ['id' => $visitAriane->id]);
    }
}
