<?php

namespace Tests\Feature;

use App\Models\ModuleSetting;
use App\Models\Stock\StockSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_configure_and_toggle_all_four_modules(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_admin' => true]);
        $vendeur = User::factory()->create(['role' => 'vendeur', 'is_admin' => false]);

        // Un non-admin ne peut pas accéder à /admin/modules
        $this->actingAs($vendeur)
            ->get(route('admin.modules.index'))
            ->assertRedirect(route('login'));

        // L'admin accède à la page Gestion des modules et voit les 4 modules
        $this->actingAs($admin);
        $this->get(route('admin.modules.index'))
            ->assertOk()
            ->assertSee('Gestion des modules')
            ->assertSee('Gestion de Proforma')
            ->assertSee('Gestion Approcaisse')
            ->assertSee('Gestion de stock')
            ->assertSee('Gestion des Visites Clients');

        // Modification du module Proforma
        $this->put(route('admin.modules.update', 'proforma'), [
            'label' => 'Proformas Lubitech',
            'description' => 'Offres commerciales',
            'sort_order' => 1,
            'is_enabled' => '1',
            'config' => [
                'number_prefix' => 'FP',
                'default_tax_rate' => 20,
                'default_delivery_delay' => '48 heures',
                'default_validity' => '2 mois',
                'default_payment_mode' => 'Virement',
                'block_out_of_stock' => '1',
                'auto_deduct_stock' => '1',
            ],
        ])->assertRedirect(route('admin.modules.index'));

        $proformaMod = ModuleSetting::forModule('proforma');
        $this->assertSame('Proformas Lubitech', $proformaMod->label);
        $this->assertEquals(20, $proformaMod->configValue('default_tax_rate'));

        // Le nouveau nom s'affiche dans la barre de navigation
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Proformas Lubitech');

        // Modification du module Stock synchronisée avec stock_settings
        $this->put(route('admin.modules.update', 'stock'), [
            'label' => 'Gestion de stock',
            'description' => 'Stock principal',
            'sort_order' => 3,
            'is_enabled' => '1',
            'config' => [
                'entry_prefix' => 'ENT',
                'exit_prefix' => 'SRT',
                'return_prefix' => 'RET',
                'inventory_prefix' => 'INV',
                'default_min_threshold' => 12,
                'require_validation' => '1',
            ],
        ])->assertRedirect(route('admin.modules.index'));

        $this->assertSame('ENT', StockSetting::current()->prefix_entree);
        $this->assertSame(12, StockSetting::current()->default_min_threshold);

        // Désactivation du module Visites -> accès bloqué (403), puis réactivation -> 200 OK
        $this->patch(route('admin.modules.toggle', 'visites'))
            ->assertRedirect(route('admin.modules.index'));

        $this->assertFalse(ModuleSetting::isEnabled('visites'));
        $this->get(route('visites.index'))->assertForbidden();

        $this->patch(route('admin.modules.toggle', 'visites'))
            ->assertRedirect(route('admin.modules.index'));

        $this->assertTrue(ModuleSetting::isEnabled('visites'));
        $this->get(route('visites.index'))->assertOk();
    }
}
