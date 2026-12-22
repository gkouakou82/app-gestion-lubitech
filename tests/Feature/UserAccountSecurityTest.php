<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserAccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_disconnect_a_user_and_revoke_their_active_session(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create(['role' => 'devis']);
        $previousVersion = (int) $target->auth_version;
        $previousRememberToken = $target->remember_token;

        $this->actingAs($admin)
            ->post(route('users.disconnect', $target))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $target->refresh();
        $this->assertSame($previousVersion + 1, (int) $target->auth_version);
        $this->assertNotSame($previousRememberToken, $target->remember_token);

        $this->actingAs($target)
            ->withSession(['auth_version' => $previousVersion])
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_only_an_administrator_can_force_disconnect_a_user(): void
    {
        $cashUser = User::factory()->create(['role' => 'caisse']);
        $target = User::factory()->create(['role' => 'devis']);

        $this->actingAs($cashUser)
            ->post(route('users.disconnect', $target))
            ->assertForbidden();

        $this->assertSame(0, (int) $target->fresh()->auth_version);
    }

    public function test_existing_sessions_remain_valid_until_the_account_is_disconnected(): void
    {
        $user = User::factory()->create(['role' => 'devis']);

        $this->actingAs($user)
            ->withSession(['auth_version' => null])
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_admin_can_reset_a_users_password_to_five_characters_and_revoke_sessions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create(['role' => 'devis']);

        $this->actingAs($admin)
            ->post(route('users.password', $target), [
                'password' => 'abcde',
                'password_confirmation' => 'abcde',
            ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $target->refresh();
        $this->assertTrue(Hash::check('abcde', $target->password));
        $this->assertSame(1, (int) $target->auth_version);

        $this->actingAs($target)
            ->withSession(['auth_version' => 0])
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();

        $this->actingAsGuest()
            ->post(route('login.store'), [
                'email' => $target->email,
                'password' => 'abcde',
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('auth_version', 1);
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_admin_cannot_reset_a_password_shorter_than_five_characters(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create(['role' => 'devis']);
        $previousPassword = $target->password;

        $this->actingAs($admin)
            ->post(route('users.password', $target), [
                'password' => 'abcd',
                'password_confirmation' => 'abcd',
            ])
            ->assertSessionHasErrors('password');

        $this->assertSame(0, (int) $target->fresh()->auth_version);
        $this->assertSame($previousPassword, $target->fresh()->password);
    }

    public function test_admin_can_create_an_account_with_a_five_character_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Responsable devis',
                'email' => 'devis@example.test',
                'role' => 'devis',
                'password' => 'abcde',
                'password_confirmation' => 'abcde',
            ])
            ->assertRedirect(route('users.index'));

        $createdUser = User::where('email', 'devis@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('abcde', $createdUser->password));
    }

    public function test_user_roles_have_distinct_badge_colors(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['role' => 'devis']);
        User::factory()->create(['role' => 'caisse']);
        User::factory()->create(['role' => 'devis_caisse']);

        $this->actingAs($admin)->get(route('users.index'))
            ->assertOk()
            ->assertSee('badge-role-admin', false)
            ->assertSee('badge-role-quotes', false)
            ->assertSee('badge-role-cash', false)
            ->assertSee('badge-role-combined', false);
    }

    public function test_admin_resetting_own_password_keeps_current_session_and_revokes_other_sessions(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'password' => 'ancien',
        ]);

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'ancien',
        ])->assertRedirect(route('dashboard'));

        $this->post(route('users.password', $admin), [
            'password' => 'nouveau',
            'password_confirmation' => 'nouveau',
        ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success')
            ->assertSessionHas('auth_version', 1);

        $this->get(route('users.index'))->assertOk();
        $this->assertTrue(Hash::check('nouveau', $admin->fresh()->password));

        $this->actingAs($admin->fresh())
            ->withSession(['auth_version' => 0])
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
    }
}
