<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_section_redirects_guests_and_non_admins_to_login_with_error(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/admin/parametres')->assertRedirect(route('login'));
        $this->get('/admin/utilisateurs')->assertRedirect(route('login'));

        foreach (['devis', 'caisse', 'devis_caisse'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get('/admin')
                ->assertRedirect('/connexion')
                ->assertSessionHas('error', 'Accès réservé');

            $this->actingAs($user)
                ->get('/admin/parametres')
                ->assertRedirect('/connexion')
                ->assertSessionHas('error', 'Accès réservé');

            $this->actingAs($user)
                ->post(route('admin.settings.update'), [
                    'app_name' => 'Test',
                    'default_tax_rate' => 18,
                ])
                ->assertRedirect('/connexion')
                ->assertSessionHas('error', 'Accès réservé');

            $this->actingAs($user)
                ->get('/admin/utilisateurs')
                ->assertRedirect('/connexion')
                ->assertSessionHas('error', 'Accès réservé');
        }
    }

    public function test_admin_can_navigate_dashboard_settings_and_users_and_update_site_settings(): void
    {
        $admin = User::factory()->create(['name' => 'Admin Principal', 'role' => 'admin']);
        $member = User::factory()->create(['name' => 'Agent Devis', 'email' => 'agent@example.test', 'role' => 'devis']);
        Client::create(['name' => 'Client Test']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Tableau de bord administrateur')
            ->assertSee('Admin Principal')
            ->assertSee('Voir le site')
            ->assertSee('Paramètres du site');

        $this->actingAs($admin)
            ->get(route('admin.settings'))
            ->assertOk()
            ->assertSee('Paramètres du site')
            ->assertSee('Logo de l’entreprise');

        $this->actingAs($admin)
            ->post(route('admin.settings.update'), [
                'app_name' => 'LUBITECH',
                'company_tagline' => 'Solutions commerciales',
                'company_email' => 'contact@lubitech-ci.com',
                'company_phone' => '+225 01 02 03 04 05',
                'company_address' => 'Abidjan Plateau',
                'default_tax_rate' => 20,
                'login_title' => 'Bienvenue chez LUBITECH',
                'login_subtitle' => 'Identifiez-vous pour ouvrir votre espace pro.',
            ])
            ->assertRedirect(route('admin.settings'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('site_settings', [
            'app_name' => 'LUBITECH',
            'company_email' => 'contact@lubitech-ci.com',
            'default_tax_rate' => '20.00',
        ]);

        $this->assertSame('LUBITECH', SiteSetting::current()->app_name);

        $this->actingAs($admin)
            ->get(route('admin.users'))
            ->assertOk()
            ->assertSee('Utilisateurs inscrits')
            ->assertSee($member->name)
            ->assertSee($member->email);

        $this->actingAs($admin)
            ->get(route('devis.create'))
            ->assertOk()
            ->assertSee('value="20.00"', false);

        $this->actingAsGuest()
            ->get(route('login'))
            ->assertOk()
            ->assertSee('LUBITECH')
            ->assertSee('Bienvenue chez LUBITECH')
            ->assertSee('Identifiez-vous pour ouvrir votre espace pro.');
    }

    public function test_user_with_is_admin_flag_can_access_admin_section(): void
    {
        $user = User::factory()->create(['role' => 'devis']);
        $this->assertFalse($user->fresh()->is_admin);

        $user->update(['is_admin' => true]);
        $this->assertTrue($user->fresh()->is_admin);

        $this->actingAs($user->fresh())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Tableau de bord administrateur');
    }
}
