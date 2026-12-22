<?php

namespace Tests\Feature;

use App\Models\Stock\StockSupplier;
use App\Models\User;
use Database\Seeders\SupplierDirectorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplier_directory_seeder_imports_all_42_unique_suppliers_idempotently(): void
    {
        $this->seed(SupplierDirectorySeeder::class);
        $this->seed(SupplierDirectorySeeder::class);

        $this->assertSame(42, StockSupplier::count());

        $bernabe = StockSupplier::where('name', 'BERNABE')->firstOrFail();
        $this->assertStringContainsString('QUINCAILLERIE', (string) $bernabe->activity_domain);
        $this->assertStringContainsString('TUYAUTERIE', (string) $bernabe->activity_domain);
        $this->assertSame('proforma.yop@bernabeafrique.com', $bernabe->email);
        $this->assertStringContainsString('vah.sogodogo@bernabeafrique.com', (string) $bernabe->secondary_email);

        $tc = StockSupplier::where('name', 'TC AFRIQUE')->firstOrFail();
        $this->assertSame('TUYAUTERIE ET ROBINETTERIE', $tc->activity_domain);
        $this->assertStringContainsString('MANOMETRE', (string) $tc->products_supplied);
    }

    public function test_admin_can_filter_suppliers_by_domain_and_update_full_profile(): void
    {
        $this->seed(SupplierDirectorySeeder::class);
        $admin = User::factory()->create(['role' => 'admin', 'is_admin' => true]);

        $this->actingAs($admin)
            ->get('/stock/fournisseurs?domain=EPI')
            ->assertOk()
            ->assertSee('EPCI')
            ->assertSee('UNIVERS DES EPI');

        $supplier = StockSupplier::where('name', 'EPCI')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('stock.suppliers.show', $supplier))
            ->assertOk()
            ->assertSee('Informations complètes du fournisseur');

        $this->actingAs($admin)
            ->put(route('stock.suppliers.update', $supplier), [
                'name' => 'EPCI',
                'activity_domain' => 'EPI',
                'contact_name' => 'Service Commercial EPCI',
                'phone' => '07-77-77-26-77',
                'secondary_phone' => '27-21-00-00-00',
                'whatsapp' => '07-77-77-26-77',
                'email' => 'vente@epci-ci.com',
                'secondary_email' => 'commercial2@epci-ci.com / assistante1@epci-ci.com',
                'address' => 'Abidjan',
                'products_supplied' => 'EPI complets',
                'notes' => 'OK',
            ])
            ->assertRedirect();

        $this->assertSame('Service Commercial EPCI', $supplier->fresh()->contact_name);
        $this->assertSame('Abidjan', $supplier->fresh()->address);
    }
}
