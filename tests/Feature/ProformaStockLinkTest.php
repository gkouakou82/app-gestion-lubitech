<?php

namespace Tests\Feature;

use App\Models\Caisse;
use App\Models\Client;
use App\Models\Devis;
use App\Models\Stock\StockArticle;
use App\Models\Stock\StockEntry;
use App\Models\Stock\StockEntryItem;
use App\Models\Stock\StockExit;
use App\Models\User;
use App\Services\Stock\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProformaStockLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_proforma_blocks_when_stock_is_empty_allows_after_entry_and_auto_creates_stock_exit_on_billing(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_admin' => true]);
        $this->actingAs($admin);

        $client = Client::create(['name' => 'Client Industriel']);
        $caisse = Caisse::create(['name' => 'Caisse Principale']);

        $article = StockArticle::create([
            'reference' => 'ART-LUB-001',
            'name' => 'Huile Hydraulique 20L',
            'unit' => 'BIDON',
            'initial_quantity' => 0,
            'available_quantity' => 0,
            'min_threshold' => 2,
            'purchase_price' => 30000,
            'average_cost' => 30000,
            'sale_price' => 45000,
            'status' => 'actif',
        ]);

        // 1. Stock vide -> impossible de créer/facturer la proforma
        $this->from(route('devis.create'))
            ->post(route('devis.store'), [
                'client_id' => $client->id,
                'devis_date' => '2026-12-10',
                'tax_rate' => 18,
                'items' => [[
                    'stock_article_id' => $article->id,
                    'description' => $article->name,
                    'quantity' => 3,
                    'unit' => 'BIDON',
                    'unit_price' => 45000,
                ]],
            ])
            ->assertRedirect(route('devis.create'))
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('devis', 0);

        // 2. Entrée de stock validée -> stock passe de 0 à 10
        $stockService = app(StockService::class);
        $entry = StockEntry::create([
            'number' => $stockService->nextDocumentNumber('stock_entries', 'BE', '2026-12-10'),
            'entry_date' => '2026-12-10',
            'motif' => 'achat',
            'received_by' => $admin->name,
            'status' => 'en_attente',
            'created_by' => $admin->id,
        ]);
        StockEntryItem::create([
            'stock_entry_id' => $entry->id,
            'article_id' => $article->id,
            'quantity' => 10,
            'unit_price' => 30000,
            'line_total' => 300000,
        ]);
        $stockService->validateEntry($entry, $admin);
        $this->assertEquals(10.0, (float) $article->fresh()->available_quantity);

        // 3. Demande supérieure au stock (12 > 10) -> bloquée
        $this->from(route('devis.create'))
            ->post(route('devis.store'), [
                'client_id' => $client->id,
                'devis_date' => '2026-12-10',
                'tax_rate' => 18,
                'items' => [[
                    'stock_article_id' => $article->id,
                    'description' => $article->name,
                    'quantity' => 12,
                    'unit' => 'BIDON',
                    'unit_price' => 45000,
                ]],
            ])
            ->assertSessionHasErrors('items');

        // 4. Demande valide (4 <= 10) -> proforma créée
        $this->post(route('devis.store'), [
            'client_id' => $client->id,
            'devis_date' => '2026-12-10',
            'tax_rate' => 18,
            'items' => [[
                'stock_article_id' => $article->id,
                'description' => $article->name,
                'quantity' => 4,
                'unit' => 'BIDON',
                'unit_price' => 45000,
            ]],
        ])->assertRedirect();

        $proforma = Devis::with('items')->latest('id')->firstOrFail();
        $this->assertSame($article->id, $proforma->items->first()->stock_article_id);

        // 5. Si le stock est vidé entre-temps, l'acceptation est bloquée
        $article->refresh();
        $article->update(['available_quantity' => 0]);
        $this->patch(route('devis.status', $proforma), ['status' => 'accepte'])
            ->assertSessionHas('error');
        $this->assertSame('brouillon', $proforma->fresh()->status);

        // 6. Stock rétabli à 10 -> acceptation + encaissement -> sortie de stock automatique (10 - 4 = 6)
        $article->update(['available_quantity' => 10]);
        $this->patch(route('devis.status', $proforma), ['status' => 'accepte'])
            ->assertRedirect(route('devis.show', $proforma));

        $this->post(route('devis.collect', $proforma), [
            'caisse_id' => $caisse->id,
            'mode' => 'banque',
        ])->assertRedirect(route('devis.show', $proforma));

        $this->assertEquals(6.0, (float) $article->fresh()->available_quantity);

        $exit = StockExit::where('devis_id', $proforma->id)->first();
        $this->assertNotNull($exit);
        $this->assertSame('valide', $exit->status);
        $this->assertSame($proforma->number, $exit->po_reference);

        $this->assertDatabaseHas('stock_movements', [
            'article_id' => $article->id,
            'type' => 'sortie',
            'document_number' => $exit->number,
            'quantity_before' => 10,
            'quantity_after' => 6,
        ]);

        // La page show affiche le lien vers le bon de sortie généré
        $this->get(route('devis.show', $proforma))
            ->assertOk()
            ->assertSee($exit->number)
            ->assertSee('Déduit du stock');
    }
}
