<?php

namespace Tests\Feature;

use App\Models\Approvisionnement;
use App\Models\Caisse;
use App\Models\CaisseTransaction;
use App\Models\CategorieCaisse;
use App\Models\Client;
use App\Models\Devis;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FinancialWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_quote_totals_are_computed_on_the_server_and_can_be_collected_once(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $client = Client::create(['name' => 'Client Exemple']);
        $product = Product::create(['name' => 'Prestation', 'price' => 50]);
        $caisse = Caisse::create(['name' => 'Espèces']);

        $this->post(route('devis.store'), [
            'client_id' => $client->id,
            'devis_date' => '2026-12-09',
            'tax_rate' => 18,
            'discount' => 10,
            'items' => [[
                'product_id' => $product->id,
                'description' => 'Prestation',
                'quantity' => 2,
                'unit_price' => 50,
            ]],
        ])->assertRedirect();

        $devis = Devis::with('items')->firstOrFail();
        $this->assertSame('100.00', $devis->subtotal);
        $this->assertSame('16.20', $devis->tax_amount);
        $this->assertSame('106.20', $devis->total);
        $this->assertSame('100.00', $devis->items->first()->line_total);

        $this->get(route('devis.pdf', $devis))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->patch(route('devis.status', $devis), ['status' => 'accepte'])
            ->assertRedirect(route('devis.show', $devis));

        $this->post(route('devis.collect', $devis), [
            'caisse_id' => $caisse->id,
            'mode' => 'especes',
        ])->assertRedirect(route('devis.show', $devis));

        $this->assertDatabaseCount('caisse_transactions', 1);
        $this->assertSame(106.2, $caisse->fresh()->balance());

        $this->from(route('devis.show', $devis))
            ->post(route('devis.collect', $devis), [
                'caisse_id' => $caisse->id,
                'mode' => 'especes',
            ])
            ->assertRedirect(route('devis.show', $devis))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('caisse_transactions', 1);
    }

    public function test_transfers_change_both_balances_without_creating_expenses(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $this->actingAs($user);
        $source = Caisse::create(['name' => 'Banque', 'opening_balance' => 1000]);
        $destination = Caisse::create(['name' => 'Espèces', 'opening_balance' => 0]);

        $this->post(route('approvisionnements.store'), [
            'type' => 'transfert',
            'caisse_source_id' => $source->id,
            'caisse_destination_id' => $destination->id,
            'amount' => 300,
            'movement_date' => '2026-12-09',
            'note' => 'Retrait banque',
        ])->assertRedirect();

        $this->assertSame(700.0, $source->fresh()->balance());
        $this->assertSame(300.0, $destination->fresh()->balance());
        $this->assertDatabaseCount('approvisionnements', 1);
        $this->assertDatabaseHas('approvisionnements', ['created_by' => $user->id]);
        $this->assertDatabaseCount('caisse_transactions', 0);

        $this->from(route('approvisionnements.index'))
            ->post(route('approvisionnements.store'), [
                'type' => 'transfert',
                'caisse_source_id' => $source->id,
                'caisse_destination_id' => $destination->id,
                'amount' => 701,
                'movement_date' => '2026-12-09',
            ])
            ->assertRedirect(route('approvisionnements.index'))
            ->assertSessionHasErrors('amount');

        $expenseCategory = CategorieCaisse::create(['name' => 'Achat', 'type' => 'sortie']);
        $this->from(route('caisses.index'))
            ->post(route('caisse-transactions.store'), [
                'caisse_id' => $destination->id,
                'type' => 'sortie',
                'categorie_caisse_id' => $expenseCategory->id,
                'amount' => 301,
                'transaction_date' => '2026-12-09',
            ])
            ->assertRedirect(route('caisses.index'))
            ->assertSessionHasErrors('amount');

        $this->assertSame(300.0, $destination->fresh()->balance());
        $this->assertSame(0, CaisseTransaction::count());
    }

    public function test_cash_report_filters_dates_and_exports_movements_and_funding_separately(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $caisse = Caisse::create(['name' => 'Caisse de test']);
        $entryCategory = CategorieCaisse::create(['name' => 'Vente', 'type' => 'entree']);
        $exitCategory = CategorieCaisse::create(['name' => 'Achat', 'type' => 'sortie']);

        CaisseTransaction::create([
            'caisse_id' => $caisse->id,
            'categorie_caisse_id' => $entryCategory->id,
            'type' => 'entree',
            'amount' => 100,
            'transaction_date' => '2026-12-09',
        ]);
        CaisseTransaction::create([
            'caisse_id' => $caisse->id,
            'categorie_caisse_id' => $exitCategory->id,
            'type' => 'sortie',
            'amount' => 30,
            'transaction_date' => '2026-11-30',
            'note' => 'HORS PERIODE',
        ]);
        Approvisionnement::create([
            'caisse_destination_id' => $caisse->id,
            'type' => 'apport',
            'amount' => 250,
            'movement_date' => '2026-12-09',
            'note' => 'Apport initial',
        ]);

        $filters = [
            'from' => '2026-12-01',
            'to' => '2026-12-31',
            'caisse_id' => $caisse->id,
        ];

        $this->get(route('rapports.index', $filters))
            ->assertOk()
            ->assertSee('100')
            ->assertSee('250')
            ->assertDontSee('HORS PERIODE');

        $this->get(route('rapports.pdf', $filters))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_approvisionnement_ui_exposes_destination_independently_and_records_personal_deposit(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $caisse = Caisse::create(['name' => 'Caisse Espèces', 'opening_balance' => 100]);

        $this->get(route('approvisionnements.index'))
            ->assertOk()
            ->assertSee('id="source-field"', false)
            ->assertSee('sourceField.style.display', false);

        $this->post(route('approvisionnements.store'), [
            'type' => 'apport',
            'caisse_destination_id' => $caisse->id,
            'amount' => 450,
            'movement_date' => '2026-12-09',
            'note' => 'Apport patron',
        ])->assertRedirect();

        $this->assertSame(550.0, $caisse->fresh()->balance());
    }

    public function test_caisse_page_separates_rename_from_status_toggle_and_avoids_n_plus_one_queries(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $caisses = collect(range(1, 5))->map(fn (int $i) => Caisse::create([
            'name' => "Caisse {$i}",
            'opening_balance' => $i * 100,
        ]));

        DB::enableQueryLog();
        $response = $this->get(route('caisses.index'));
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $response->assertOk()
            ->assertSee('Renommer')
            ->assertSee('Désactiver')
            ->assertSee('1 500');

        $this->assertLessThanOrEqual(10, $queryCount);

        $first = $caisses->first();
        $this->put(route('caisses.update', $first), [
            'name' => 'Caisse Principale',
            'is_active' => 1,
        ])->assertRedirect();

        $first->refresh();
        $this->assertSame('Caisse Principale', $first->name);
        $this->assertTrue($first->is_active);
    }

    public function test_quote_creation_rejects_overflowing_totals_and_allows_custom_lines_without_products(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $client = Client::create(['name' => 'Client Sans Catalogue']);

        $this->get(route('devis.create'))
            ->assertOk()
            ->assertDontSee('Ajoutez au moins un client et un produit/service');

        $this->from(route('devis.create'))
            ->post(route('devis.store'), [
                'client_id' => $client->id,
                'devis_date' => '2026-12-09',
                'tax_rate' => 18,
                'items' => [[
                    'description' => 'Montant hors limite',
                    'quantity' => 1000,
                    'unit_price' => 99999999999,
                ]],
            ])
            ->assertRedirect(route('devis.create'))
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('devis', 0);
    }

    public function test_cash_report_rejects_future_from_date_when_to_is_omitted(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->from(route('rapports.index'))
            ->get(route('rapports.index', ['from' => '2099-01-01']))
            ->assertRedirect(route('rapports.index'))
            ->assertSessionHasErrors('to');
    }

    public function test_proforma_generates_sequential_fp_numbers_renders_lubitech_layout_and_can_be_duplicated(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $client = Client::create([
            'name' => 'FLT CÔTE D’IVOIRE',
            'company' => 'FAB YOP',
            'country' => 'Côte d’Ivoire',
        ]);

        $payload = [
            'client_id' => $client->id,
            'devis_date' => '2026-10-28',
            'affaire_suivi_par' => 'ROSE-MONDE OULAI',
            'telephone_suivi' => '01 71 17 97 21',
            'fax_suivi' => '+225 27 00 00 00',
            'email_suivi' => 'rm.oulai@lubitech-ci.com',
            'numero_compte' => 'CI008 01111 00123456789 45',
            'ref_ddp' => 'DDP-2026-089',
            'reference_client' => "RFQ-FAB YOP-ADM-COLIS FIN D'ANNEE FLT",
            'delai_livraison' => 'Disponible sauf vente',
            'validite_offre' => '1 mois',
            'mode_paiement' => 'Virement',
            'tax_rate' => 18,
            'items' => [
                [
                    'position' => 1,
                    'description' => 'Colis fin d’année premium',
                    'quantity' => 10,
                    'unit' => 'PCE',
                    'unit_price' => 25000,
                ],
                [
                    'position' => 2,
                    'description' => 'Conditionnement & livraison',
                    'quantity' => 1,
                    'unit' => 'LOT',
                    'unit_price' => 50000,
                ],
            ],
        ];

        $this->post(route('devis.store'), $payload)->assertRedirect();
        $first = Devis::with('items')->latest('id')->firstOrFail();

        $this->assertSame('FP281026-01', $first->number);
        $this->assertSame('300000.00', $first->subtotal);
        $this->assertSame('54000.00', $first->tax_amount);
        $this->assertSame('354000.00', $first->total);
        $this->assertSame('PCE', $first->items[0]->unit);
        $this->assertSame('LOT', $first->items[1]->unit);

        $this->post(route('devis.store'), $payload)->assertRedirect();
        $second = Devis::latest('id')->firstOrFail();
        $this->assertSame('FP281026-02', $second->number);

        $this->get(route('devis.show', $first))
            ->assertOk()
            ->assertSee('FACTURE PROFORMA')
            ->assertSee('FP281026-01')
            ->assertSee('ROSE-MONDE OULAI')
            ->assertSee('RFQ-FAB YOP-ADM-COLIS FIN D&#039;ANNEE FLT', false)
            ->assertSee('Disponible sauf vente')
            ->assertSee('1 mois')
            ->assertSee('Virement')
            ->assertSee('P.U HT')
            ->assertSee('Total HT')
            ->assertSee('TOTAL HT')
            ->assertSee('TVA 18%')
            ->assertSee('TOTAL TTC')
            ->assertSee('Imprimer / Exporter PDF')
            ->assertSee('Aperçu exact')
            ->assertSee('Dupliquer');

        $this->get(route('devis.preview', $first))
            ->assertOk()
            ->assertSee('#0A2A5E', false)
            ->assertSee('#FFFFFF', false)
            ->assertSee('Sis :')
            ->assertSee('FACTURE PROFORMA')
            ->assertSee('Notre référence')
            ->assertSee('28/10/2026')
            ->assertSee('1/1')
            ->assertSee('Affaire suivi par :')
            ->assertSee('ROSE-MONDE OULAI')
            ->assertSee('01 71 17 97 21')
            ->assertSee('N° de compte :')
            ->assertSee('CI008 01111 00123456789 45')
            ->assertSee('Réf. DDP :')
            ->assertSee('DDP-2026-089')
            ->assertSee('Arial, Helvetica, sans-serif', false);

        $this->get(route('devis.pdf', $first))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->post(route('devis.duplicate', $first))
            ->assertRedirect();

        $copy = Devis::with('items')->latest('id')->firstOrFail();
        $this->assertNotSame($first->id, $copy->id);
        $this->assertSame('brouillon', $copy->status);
        $this->assertStringStartsWith('FP'.now()->format('dmy').'-', $copy->number);
        $this->assertSame($first->reference_client, $copy->reference_client);
        $this->assertSame($first->affaire_suivi_par, $copy->affaire_suivi_par);
        $this->assertCount(2, $copy->items);
        $this->assertSame('354000.00', $copy->total);
    }

    public function test_unified_approvisionnement_caisse_handles_all_sources_updates_balance_and_shows_source_in_journal(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'name' => 'Responsable Caisse']);
        $this->actingAs($user);

        $caisse = Caisse::create(['name' => 'Caisse Principale', 'opening_balance' => 0]);
        $client = Client::create(['name' => 'Société Ivoire']);
        $proforma = Devis::create([
            'client_id' => $client->id,
            'number' => 'FP101226-01',
            'devis_date' => '2026-12-10',
            'status' => 'accepte',
            'subtotal' => 200000,
            'tax_rate' => 18,
            'tax_amount' => 36000,
            'discount' => 0,
            'total' => 236000,
            'created_by' => $user->id,
        ]);
        $sortieCategory = CategorieCaisse::create(['name' => 'Carburant', 'type' => 'sortie']);

        // 1. Sidebar ne contient plus "Entrées de caisse" et expose la structure finale
        $this->get(route('approvisionnements.index'))
            ->assertOk()
            ->assertDontSee('Entrées de caisse')
            ->assertSee('Tableau de bord Caisse')
            ->assertSee('Approvisionnement Caisse')
            ->assertSee('Sorties de caisse')
            ->assertSee('Historique / Journal de caisse')
            ->assertSee('Solde de caisse')
            ->assertSee('Approvisionnement (Banque / Fonds propre)')
            ->assertSee('Paiement Client (Proforma)')
            ->assertSee('Autre Entrée')
            ->assertSee('Proforma liée');

        // 2. Paiement Client sans proforma -> erreur de validation
        $this->from(route('approvisionnements.index'))
            ->post(route('approvisionnements.store'), [
                'source_type' => 'paiement_client',
                'caisse_destination_id' => $caisse->id,
                'amount' => 236000,
                'mode' => 'virement',
                'movement_date' => '2026-12-10',
            ])
            ->assertSessionHasErrors('devis_id');

        // 3. Approvisionnement (Banque / Fonds propre) avec Banque de retrait et Numéro de chèque
        $this->post(route('approvisionnements.store'), [
            'source_type' => 'approvisionnement',
            'caisse_destination_id' => $caisse->id,
            'amount' => 500000,
            'mode' => 'cheque',
            'bank_name' => 'SGBCI',
            'cheque_number' => 'CHQ-0045892',
            'movement_date' => '2026-12-10',
            'note' => 'Retrait banque mensuel',
            'received_by' => 'Awa Koné',
        ])->assertRedirect();

        $this->assertDatabaseHas('approvisionnements', [
            'bank_name' => 'SGBCI',
            'cheque_number' => 'CHQ-0045892',
        ]);

        // 4. Paiement Client (Proforma liée)
        $this->post(route('approvisionnements.store'), [
            'source_type' => 'paiement_client',
            'devis_id' => $proforma->id,
            'caisse_destination_id' => $caisse->id,
            'amount' => 236000,
            'mode' => 'mobile_money',
            'movement_date' => '2026-12-10',
            'note' => 'Règlement proforma',
            'received_by' => 'Responsable Caisse',
        ])->assertRedirect();

        // 5. Sortie de caisse
        $this->post(route('caisse-transactions.store'), [
            'caisse_id' => $caisse->id,
            'type' => 'sortie',
            'categorie_caisse_id' => $sortieCategory->id,
            'amount' => 100000,
            'mode' => 'especes',
            'transaction_date' => '2026-12-10',
            'note' => 'Achat carburant',
        ])->assertRedirect();

        // Solde = (500 000 + 236 000) - 100 000 = 636 000
        $this->assertSame(636000.0, $caisse->fresh()->balance());

        // 6. Historique / Journal affiche toutes les entrées avec leur Source et Banque / N° Chèque
        $this->get(route('rapports.index', ['from' => '2026-12-01', 'to' => '2026-12-31']))
            ->assertOk()
            ->assertSee('Source')
            ->assertSee('Approvisionnement (Banque / Fonds propre)')
            ->assertSee('SGBCI')
            ->assertSee('CHQ-0045892')
            ->assertSee('Paiement Client (FP101226-01)')
            ->assertSee('Sortie — Carburant')
            ->assertSee('636 000');
    }
}
