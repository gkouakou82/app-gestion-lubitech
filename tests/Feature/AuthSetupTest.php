<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_visit_prompts_for_a_single_administrator_account(): void
    {
        $this->get('/')
            ->assertRedirect(route('setup'));

        $this->get(route('setup'))
            ->assertOk()
            ->assertSee('Créer le compte administrateur');

        $this->post(route('setup.store'), [
            'name' => 'Administrateur',
            'email' => 'admin@example.test',
            'password' => 'abcde',
            'password_confirmation' => 'abcde',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseCount('users', 1);
        $this->assertAuthenticated();
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('setup.store'), [
            'name' => 'Intrus',
            'email' => 'another@example.test',
            'password' => 'une-phrase-secrete-123',
            'password_confirmation' => 'une-phrase-secrete-123',
        ])->assertRedirect(route('login'));
        $this->assertDatabaseCount('users', 1);
    }

    public function test_business_pages_require_authentication(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('IMPRODEV');
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'secret123',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('login'))
                ->post(route('login.store'), [
                    'email' => $user->email,
                    'password' => 'wrong-password',
                ])
                ->assertRedirect(route('login'))
                ->assertSessionHasErrors('email');
        }

        $response = $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'secret123',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertStringContainsString(
            'Trop de tentatives de connexion.',
            session('errors')->first('email'),
        );

        $this->assertGuest();
    }

    public function test_login_page_displays_session_error_message(): void
    {
        User::factory()->create();

        $this->withSession(['error' => 'Votre session a été déconnectée. Veuillez vous reconnecter.'])
            ->get(route('login'))
            ->assertOk()
            ->assertSee('Votre session a été déconnectée. Veuillez vous reconnecter.');
    }
}
