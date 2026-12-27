<?php

namespace Tests\Feature;

use App\Models\BlockedIp;
use App\Models\User;
use App\Services\IpsSecurityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class IpsSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        IpsSecurityService::resetTableCache();
        Cache::flush();
    }

    public function test_ips_blocks_sensitive_path_probes_and_logs_event(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->get('/wp-admin')
            ->assertForbidden();

        $this->assertDatabaseHas('security_events', [
            'ip_address' => '203.0.113.10',
            'event_type' => 'ips_blocked_path',
            'blocked' => true,
        ]);
    }

    public function test_ips_blocks_sqli_and_xss_payloads_but_allows_normal_french_text(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_admin' => true]);

        $this->actingAs($admin)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.11'])
            ->get('/stock/fournisseurs?q='.urlencode("1' UNION SELECT password FROM users"))
            ->assertForbidden();

        $this->assertDatabaseHas('security_events', [
            'ip_address' => '203.0.113.11',
            'event_type' => 'ips_payload_sqli',
            'blocked' => true,
        ]);

        $this->actingAs($admin)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.12'])
            ->get('/stock/fournisseurs?q='.urlencode('<script>alert(1)</script>'))
            ->assertForbidden();

        $this->assertDatabaseHas('security_events', [
            'ip_address' => '203.0.113.12',
            'event_type' => 'ips_payload_xss',
            'blocked' => true,
        ]);

        // Normal French business query must NEVER be blocked
        $this->actingAs($admin)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.13'])
            ->get('/stock/fournisseurs?q='.urlencode("LES FERS D'AFRIQUE - TUBE API"))
            ->assertOk();
    }

    public function test_repeated_strikes_automatically_ban_ip(): void
    {
        $ip = '203.0.113.20';

        for ($i = 0; $i < IpsSecurityService::STRIKE_THRESHOLD; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->get('/phpmyadmin')
                ->assertForbidden();
        }

        $this->assertDatabaseHas('blocked_ips', ['ip_address' => $ip]);

        // Even a clean page like /connexion is now blocked for the banned IP
        User::factory()->create();
        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->get('/connexion')
            ->assertForbidden();
    }

    public function test_global_ip_rate_limit_stops_password_spraying(): void
    {
        $ip = '203.0.113.30';
        RateLimiter::clear('ips:login:ip:'.$ip);

        for ($i = 1; $i <= 15; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->post('/connexion', [
                    'email' => "user{$i}@lubitech-ci.com",
                    'password' => 'wrong-pass',
                ])
                ->assertSessionHasErrors('email');
        }

        // 16th attempt on a brand-new email is blocked by global IP limit
        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post('/connexion', [
                'email' => 'brandnew@lubitech-ci.com',
                'password' => 'wrong-pass',
            ])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseHas('security_events', [
            'ip_address' => $ip,
            'event_type' => 'login_throttled',
            'blocked' => true,
        ]);
    }

    public function test_admin_can_view_ips_console_and_block_or_unblock_ip_and_csp_is_set(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_admin' => true]);

        $response = $this->actingAs($admin)->get(route('admin.ips.index'));
        $response->assertOk()
            ->assertSee('Sécurité IPS')
            ->assertHeader('Content-Security-Policy');

        $this->actingAs($admin)
            ->post(route('admin.ips.block'), [
                'ip_address' => '198.51.100.42',
                'duration_minutes' => 60,
                'reason' => 'Activité suspecte confirmée',
            ])
            ->assertRedirect();

        $blocked = BlockedIp::where('ip_address', '198.51.100.42')->firstOrFail();

        $this->actingAs($admin)
            ->delete(route('admin.ips.unblock', $blocked))
            ->assertRedirect();

        $this->assertDatabaseMissing('blocked_ips', ['ip_address' => '198.51.100.42']);
    }
}
