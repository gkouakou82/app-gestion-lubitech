<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompanyLogoTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_shows_centered_brand_and_logo_box_placeholder_before_upload(): void
    {
        Storage::fake('public');
        User::factory()->create();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('office-stage-img', false)
            ->assertSee('split-auth-card', false)
            ->assertDontSee('split-auth-logo-top', false);

        $this->get(route('company.logo'))->assertNotFound();
    }

    public function test_admin_can_upload_and_delete_company_logo_and_non_admin_cannot(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $nonAdmin = User::factory()->create(['role' => 'devis']);

        $pngData = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+X2dIAAAAASUVORK5CYII=');
        $file = UploadedFile::fake()->createWithContent('logo.png', $pngData);

        $this->actingAs($nonAdmin)
            ->post(route('company.logo.update'), ['logo' => $file])
            ->assertForbidden();

        $this->actingAs($admin)
            ->from(route('users.index'))
            ->post(route('company.logo.update'), ['logo' => $file])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        Storage::disk('public')->assertExists('company/logo.png');

        $this->get(route('company.logo'))->assertOk();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('company.logo'), false);

        $this->actingAs($admin)
            ->from(route('users.index'))
            ->delete(route('company.logo.destroy'))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        Storage::disk('public')->assertMissing('company/logo.png');
    }

    public function test_initial_setup_accepts_optional_company_logo(): void
    {
        Storage::fake('public');
        $pngData = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+X2dIAAAAASUVORK5CYII=');
        $file = UploadedFile::fake()->createWithContent('brand.png', $pngData);

        $this->post(route('setup.store'), [
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'abcde',
            'password_confirmation' => 'abcde',
            'logo' => $file,
        ])->assertRedirect(route('dashboard'));

        Storage::disk('public')->assertExists('company/logo.png');
    }
}
