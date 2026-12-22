<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Stock\StockArticle;
use App\Models\Stock\StockEntry;
use App\Models\Stock\StockExit;
use App\Models\Stock\StockInventory;
use App\Models\Stock\StockLocation;
use App\Models\Stock\StockReturn;
use App\Models\Stock\StockSupplier;
use App\Models\Stock\StockUserPermission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class GestionStockModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_thirteen_stock_submenus_are_accessible_for_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $routes = [
            'stock.dashboard',
            'stock.articles.index',
            'stock.categories.index',
            'stock.state.index',
            'stock.entries.index',
            'stock.exits.index',
            'stock.returns.index',
            'stock.suppliers.index',
            'stock.inventories.index',
            'stock.alerts.index',
            'stock.history.index',
            'stock.reports.index',
            'stock.settings.index',
        ];

        foreach ($routes as $name) {
            $this->actingAs($admin)->get(route($name))->assertOk();
        }
    }

    public function test_entry_exit_return_inventory_and_exports_maintain_stock_integrity(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $supplier = StockSupplier::create(['name' => 'TotalEnergies CI']);
        $client = Client::create(['name' => 'Client Chantier']);
        $location = StockLocation::firstOrFail();

        // 1. Create article
        $this->actingAs($admin)->post(route('stock.articles.store'), [
            'name' => 'Huile Hydraulique ISO 46',
            'unit' => 'Bidon',
            'initial_quantity' => 10,
            'min_threshold' => 5,
            'purchase_price' => 10000,
            'supplier_id' => $supplier->id,
            'location_id' => $location->id,
        ])->assertRedirect();

        $article = StockArticle::firstOrFail();
        $this->assertSame('ART-0001', $article->reference);
        $this->assertSame(10, $article->available_quantity);

        // 2. Entry + CMP recalculation + double validation prevention
        $this->actingAs($admin)->post(route('stock.entries.store'), [
            'entry_date' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'location_id' => $location->id,
            'motif' => 'Achat',
            'action' => 'en_attente',
            'items' => [[
                'article_id' => $article->id,
                'quantity' => 10,
                'unit_price' => 12000,
            ]],
        ])->assertRedirect();

        $entry = StockEntry::firstOrFail();
        $this->assertSame('en_attente', $entry->status);
        $this->assertSame(10, $article->fresh()->available_quantity);

        $this->actingAs($admin)->post(route('stock.entries.validate', $entry))->assertRedirect();
        $article->refresh();
        $this->assertSame(20, $article->available_quantity);
        $this->assertSame('11000.00', $article->average_cost);

        // Second validation must fail
        $this->actingAs($admin)
            ->from(route('stock.entries.show', $entry))
            ->post(route('stock.entries.validate', $entry))
            ->assertSessionHasErrors('status');
        $this->assertSame(20, $article->fresh()->available_quantity);

        // Entry PDF
        $this->actingAs($admin)->get(route('stock.entries.pdf', $entry))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // 3. Exit blocked if > available stock
        $this->actingAs($admin)
            ->from(route('stock.exits.create'))
            ->post(route('stock.exits.store'), [
                'exit_date' => now()->toDateString(),
                'client_id' => $client->id,
                'motif' => 'Vente',
                'action' => 'valide',
                'items' => [[
                    'article_id' => $article->id,
                    'quantity_requested' => 25,
                    'quantity_issued' => 25,
                ]],
            ])
            ->assertSessionHasErrors('items');

        // Valid exit
        $this->actingAs($admin)->post(route('stock.exits.store'), [
            'exit_date' => now()->toDateString(),
            'client_id' => $client->id,
            'project_name' => 'Projet Yopougon',
            'motif' => 'Vente',
            'action' => 'valide',
            'items' => [[
                'article_id' => $article->id,
                'quantity_requested' => 5,
                'quantity_issued' => 5,
            ]],
        ])->assertRedirect();

        $exit = StockExit::firstOrFail();
        $this->assertSame(15, $article->fresh()->available_quantity);
        $this->actingAs($admin)->get(route('stock.exits.pdf', $exit))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // 4. Returns: usable reintegrates, defective goes to quarantine
        $this->actingAs($admin)->post(route('stock.returns.store'), [
            'return_date' => now()->toDateString(),
            'return_type' => 'retour_client',
            'article_id' => $article->id,
            'quantity' => 2,
            'condition' => 'bon_etat',
            'motif' => 'Surplus',
            'validate_now' => 1,
        ])->assertRedirect();
        $this->assertSame(17, $article->fresh()->available_quantity);

        $this->actingAs($admin)->post(route('stock.returns.store'), [
            'return_date' => now()->toDateString(),
            'return_type' => 'retour_defectueux',
            'article_id' => $article->id,
            'quantity' => 3,
            'condition' => 'endommage',
            'motif' => 'Bidon percé',
            'validate_now' => 1,
        ])->assertRedirect();
        $article->refresh();
        $this->assertSame(17, $article->available_quantity);
        $this->assertSame(3, $article->quarantine_quantity);
        $this->assertSame(2, StockReturn::count());

        // 5. Inventory variance regularization + exports
        $this->actingAs($admin)->post(route('stock.inventories.store'), [
            'inventory_date' => now()->toDateString(),
            'responsible_name' => 'Chef Magasin',
            'scope' => 'complet',
            'items' => [[
                'article_id' => $article->id,
                'physical_quantity' => 14,
                'reason' => 'Casse constatée',
            ]],
        ])->assertRedirect();

        $inventory = StockInventory::firstOrFail();
        $this->actingAs($admin)->post(route('stock.inventories.validate', $inventory))->assertRedirect();
        $this->assertSame(14, $article->fresh()->available_quantity);

        $this->actingAs($admin)->get(route('stock.inventories.pdf', $inventory))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->actingAs($admin)->get(route('stock.state.pdf'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->actingAs($admin)->get(route('stock.reports.pdf', ['type' => 'valorisation']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_bulk_csv_import_detects_duplicates_and_imports_valid_rows(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        StockArticle::create([
            'reference' => 'ART-0001',
            'name' => 'Article Existant',
            'unit' => 'Pièce',
            'initial_quantity' => 5,
            'available_quantity' => 5,
            'min_threshold' => 2,
            'purchase_price' => 1000,
            'average_cost' => 1000,
            'status' => 'actif',
        ]);

        $csv = "designation;categorie;unite;quantite_initiale;seuil_minimum;prix_achat\n"
            ."Article Existant;Lubrifiants;Pièce;3;2;1000\n"
            ."Nouveau Filtre Air;Filtres;Pièce;8;3;4500\n";

        $file = UploadedFile::fake()->createWithContent('articles.csv', $csv);

        $this->actingAs($admin)
            ->post(route('stock.articles.import.preview'), ['file' => $file])
            ->assertRedirect(route('stock.articles.import'));

        $this->actingAs($admin)
            ->post(route('stock.articles.import.confirm'))
            ->assertRedirect(route('stock.articles.index'));

        $this->assertDatabaseHas('stock_articles', ['name' => 'Nouveau Filtre Air', 'available_quantity' => 8]);
        $this->assertSame(2, StockArticle::count());
    }

    public function test_granular_stock_permissions_are_enforced_server_side(): void
    {
        $simpleUser = User::factory()->create(['role' => 'caisse']);
        StockUserPermission::create([
            'user_id' => $simpleUser->id,
            'stock_profile' => 'utilisateur',
            'can_view' => true,
            'can_create' => false,
            'can_edit' => false,
            'can_validate' => false,
            'can_print' => true,
            'can_export' => false,
            'can_view_financials' => false,
            'can_manage_settings' => false,
        ]);

        $this->actingAs($simpleUser)->get(route('stock.dashboard'))->assertOk();
        $this->actingAs($simpleUser)->get(route('stock.articles.create'))->assertForbidden();
        $this->actingAs($simpleUser)->get(route('stock.settings.index'))->assertForbidden();
        $this->actingAs($simpleUser)->get(route('stock.state.excel'))->assertForbidden();
        $this->actingAs($simpleUser)->get(route('stock.exits.create'))->assertOk();
    }
}
