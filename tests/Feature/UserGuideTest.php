<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserGuideTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_guides(): void
    {
        $this->get('/aide')->assertRedirect('/connexion');
        $this->get('/aide/proforma/pdf')->assertRedirect('/connexion');
    }

    public function test_admin_can_view_both_guides_and_download_pdfs(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'is_admin' => true]);

        $this->actingAs($user)
            ->get('/aide')
            ->assertOk()
            ->assertSee('Guide Utilisateur — Module Devis (Gestion de Proforma)')
            ->assertSee('role="tablist"', false);

        $this->actingAs($user)
            ->get('/aide/approcaisse')
            ->assertOk()
            ->assertSee('Guide Utilisateur — Module Gestion Approcaisse')
            ->assertSee('Banque de retrait')
            ->assertSee('Numéro de chèque');

        $this->actingAs($user)
            ->get('/aide/proforma/pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($user)
            ->get('/aide/approcaisse/pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($user)
            ->get('/aide/inconnu')
            ->assertNotFound();
    }

    public function test_devis_only_user_cannot_see_or_access_approcaisse_guide(): void
    {
        $devisUser = User::factory()->create(['role' => 'devis', 'is_admin' => false]);

        $this->actingAs($devisUser)
            ->get('/aide')
            ->assertOk()
            ->assertSee('Guide Utilisateur — Module Devis (Gestion de Proforma)')
            ->assertDontSee('role="tablist"', false)
            ->assertDontSee('Guide Utilisateur — Module Gestion Approcaisse');

        $this->actingAs($devisUser)
            ->get('/aide/approcaisse')
            ->assertForbidden();

        $this->actingAs($devisUser)
            ->get('/aide/approcaisse/pdf')
            ->assertForbidden();

        $this->actingAs($devisUser)
            ->get('/aide/proforma/pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_caisse_only_user_cannot_see_or_access_proforma_guide(): void
    {
        $caisseUser = User::factory()->create(['role' => 'caisse', 'is_admin' => false]);

        $this->actingAs($caisseUser)
            ->get('/aide')
            ->assertOk()
            ->assertSee('Guide Utilisateur — Module Gestion Approcaisse')
            ->assertDontSee('role="tablist"', false)
            ->assertDontSee('Guide Utilisateur — Module Devis (Gestion de Proforma)');

        $this->actingAs($caisseUser)
            ->get('/aide/proforma')
            ->assertForbidden();

        $this->actingAs($caisseUser)
            ->get('/aide/proforma/pdf')
            ->assertForbidden();

        $this->actingAs($caisseUser)
            ->get('/aide/approcaisse/pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
