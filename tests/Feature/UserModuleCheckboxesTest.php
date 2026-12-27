<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserModuleCheckboxesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_user_with_only_proforma_checkbox(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_admin' => true]);

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'use_module_checkboxes' => '1',
                'name' => 'Agent Proforma',
                'email' => 'agent.proforma',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'modules' => ['proforma'],
            ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $user = User::where('email', 'agent.proforma@lubitech-ci.com')->firstOrFail();

        $this->assertSame('devis', $user->role);
        $this->assertTrue($user->canAccessModule('proforma'));
        $this->assertFalse($user->canAccessModule('approcaisse'));
        $this->assertFalse($user->canAccessModule('stock'));
        $this->assertFalse($user->canAccessModule('visites'));

        $this->actingAs($user)->get(route('proforma.dashboard'))->assertOk();
        $this->actingAs($user)->get(route('caisses.index'))->assertForbidden();
        $this->actingAs($user)->get(route('stock.dashboard'))->assertForbidden();
    }

    public function test_admin_can_create_user_with_stock_and_caisse_checkboxes_combined(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_admin' => true]);

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'use_module_checkboxes' => '1',
                'name' => 'Agent Stock Caisse',
                'email' => 'agent.sc',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'modules' => ['stock', 'approcaisse'],
            ])
            ->assertRedirect(route('users.index'));

        $user = User::where('email', 'agent.sc@lubitech-ci.com')->firstOrFail();

        $this->assertTrue($user->canAccessModule('stock'));
        $this->assertTrue($user->canAccessModule('approcaisse'));
        $this->assertFalse($user->canAccessModule('proforma'));

        $this->actingAs($user)->get(route('stock.dashboard'))->assertOk();
        $this->actingAs($user)->get(route('caisses.index'))->assertOk();
        $this->actingAs($user)->get(route('proforma.dashboard'))->assertForbidden();
    }

    public function test_creating_user_without_any_module_checked_returns_validation_error(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_admin' => true]);

        $this->actingAs($admin)
            ->from(route('users.index'))
            ->post(route('users.store'), [
                'use_module_checkboxes' => '1',
                'name' => 'Sans Module',
                'email' => 'sans.module',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
            ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHasErrors('modules');
    }
}
