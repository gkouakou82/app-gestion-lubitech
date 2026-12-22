<?php

namespace Tests\Feature;

use App\Models\Stock\StockArticle;
use App\Models\Stock\StockExit;
use App\Models\Stock\StockLocation;
use App\Models\Stock\StockUserPermission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_demoting_an_admin_clears_is_admin_and_revokes_admin_access_and_sessions(): void
    {
        $primaryAdmin = User::factory()->create(['role' => 'admin', 'is_admin' => true]);
        $demotedAdmin = User::factory()->create(['role' => 'admin', 'is_admin' => true]);
        $previousAuthVersion = (int) $demotedAdmin->auth_version;

        $this->actingAs($primaryAdmin)
            ->put(route('users.update', $demotedAdmin), [
                'name' => $demotedAdmin->name,
                'email' => $demotedAdmin->email,
                'role' => 'devis',
            ])
            ->assertRedirect(route('users.index'));

        $demotedAdmin->refresh();
        $this->assertSame('devis', $demotedAdmin->role);
        $this->assertFalse($demotedAdmin->is_admin);
        $this->assertSame($previousAuthVersion + 1, (int) $demotedAdmin->auth_version);

        $this->actingAs($demotedAdmin)
            ->withSession(['auth_version' => $demotedAdmin->auth_version])
            ->get(route('admin.dashboard'))
            ->assertRedirect('/connexion')
            ->assertSessionHas('error', 'Accès réservé');
    }

    public function test_simple_stock_user_cannot_view_or_download_another_users_stock_exit(): void
    {
        $owner = User::factory()->create(['role' => 'caisse']);
        $other = User::factory()->create(['role' => 'caisse']);

        foreach ([$owner, $other] as $u) {
            StockUserPermission::create([
                'user_id' => $u->id,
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
        }

        $exit = StockExit::create([
            'number' => 'BS-20261210-001',
            'exit_date' => now()->toDateString(),
            'motif' => 'Utilisation interne',
            'status' => 'en_attente',
            'created_by' => $owner->id,
        ]);

        $this->actingAs($owner)->get(route('stock.exits.show', $exit))->assertOk();
        $this->actingAs($other)->get(route('stock.exits.show', $exit))->assertForbidden();
        $this->actingAs($other)->get(route('stock.exits.pdf', $exit))->assertForbidden();
    }

    public function test_non_admin_with_manage_settings_cannot_escalate_stock_permissions(): void
    {
        $manager = User::factory()->create(['role' => 'devis']);
        StockUserPermission::create([
            'user_id' => $manager->id,
            'stock_profile' => 'personnalise',
            'can_view' => true,
            'can_create' => true,
            'can_edit' => true,
            'can_validate' => false,
            'can_print' => true,
            'can_export' => true,
            'can_view_financials' => false,
            'can_manage_settings' => true,
        ]);

        $this->actingAs($manager)
            ->put(route('stock.settings.permissions.update', $manager), [
                'stock_profile' => 'personnalise',
                'can_view' => 1,
                'can_validate' => 1,
                'can_view_financials' => 1,
            ])
            ->assertForbidden();
    }

    public function test_csv_export_neutralizes_formula_injection_and_security_headers_are_set(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        StockArticle::create([
            'reference' => 'ART-9001',
            'name' => '=SUM(A1:A2)',
            'unit' => 'Pièce',
            'initial_quantity' => 5,
            'available_quantity' => 5,
            'min_threshold' => 2,
            'purchase_price' => 1000,
            'average_cost' => 1000,
            'status' => 'actif',
        ]);

        $response = $this->actingAs($admin)->get(route('stock.state.excel'));
        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $csvContent = $response->streamedContent();
        $this->assertStringContainsString("'=SUM(A1:A2)", $csvContent);
    }

    public function test_archived_articles_and_inactive_locations_are_rejected_and_authorized_by_is_stripped(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $archived = StockArticle::create([
            'reference' => 'ART-9002',
            'name' => 'Article Archivé',
            'unit' => 'Pièce',
            'initial_quantity' => 10,
            'available_quantity' => 10,
            'min_threshold' => 2,
            'purchase_price' => 1000,
            'average_cost' => 1000,
            'status' => 'archive',
        ]);
        $active = StockArticle::create([
            'reference' => 'ART-9003',
            'name' => 'Article Actif',
            'unit' => 'Pièce',
            'initial_quantity' => 10,
            'available_quantity' => 10,
            'min_threshold' => 2,
            'purchase_price' => 1000,
            'average_cost' => 1000,
            'status' => 'actif',
        ]);
        $inactiveLoc = StockLocation::create(['name' => 'Magasin Fermé', 'is_active' => false]);

        $this->actingAs($admin)
            ->post(route('stock.entries.store'), [
                'entry_date' => now()->toDateString(),
                'motif' => 'Achat',
                'items' => [['article_id' => $archived->id, 'quantity' => 2, 'unit_price' => 1000]],
            ])
            ->assertSessionHasErrors('items.0.article_id');

        $this->actingAs($admin)
            ->post(route('stock.settings.transfers.store'), [
                'article_id' => $active->id,
                'to_location_id' => $inactiveLoc->id,
                'quantity' => 1,
            ])
            ->assertSessionHasErrors('to_location_id');

        $requester = User::factory()->create(['role' => 'devis']);
        $this->actingAs($requester)
            ->post(route('stock.exits.store'), [
                'exit_date' => now()->toDateString(),
                'motif' => 'Vente',
                'authorized_by' => 'Directeur Forgé',
                'items' => [['article_id' => $active->id, 'quantity_requested' => 1, 'quantity_issued' => 1]],
            ])
            ->assertRedirect();

        $this->assertNull(StockExit::latest('id')->first()->authorized_by);
    }
}
