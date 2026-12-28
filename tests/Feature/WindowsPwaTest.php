<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WindowsPwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_exposes_pwa_manifest_and_windows_install_box(): void
    {
        User::factory()->create();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('windows-install-box', false)
            ->assertSee(route('windows.shortcut'), false);
    }

    public function test_windows_shortcut_download_returns_valid_url_file(): void
    {
        $response = $this->get(route('windows.shortcut'));

        $response->assertOk()
            ->assertHeader('content-type', 'application/internet-shortcut; charset=UTF-8');

        $this->assertStringContainsString('.url"', (string) $response->headers->get('content-disposition'));
        $this->assertStringContainsString('[InternetShortcut]', $response->getContent());
        $this->assertStringContainsString('URL='.url('/connexion'), $response->getContent());
    }
}
