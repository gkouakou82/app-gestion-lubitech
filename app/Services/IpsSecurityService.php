<?php

namespace App\Services;

use App\Models\BlockedIp;
use App\Models\SecurityEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;

class IpsSecurityService
{
    public const STRIKE_THRESHOLD = 5;

    public const AUTO_BAN_MINUTES = 30;

    public const STRIKE_WINDOW_SECONDS = 900;

    /**
     * Sensitive paths frequently probed by automated scanners.
     *
     * @var array<int, string>
     */
    private const BLOCKED_PATH_FRAGMENTS = [
        '/.env',
        '/.git',
        '/.htaccess',
        '/.htpasswd',
        '/wp-admin',
        '/wp-login',
        '/wp-content',
        '/xmlrpc.php',
        '/phpmyadmin',
        '/pma/',
        '/adminer',
        '/cgi-bin/',
        '/etc/passwd',
        '/composer.json',
        '/composer.lock',
        '/artisan',
        '/vendor/phpunit',
    ];

    /**
     * Input keys skipped from payload signature inspection (e.g. passwords may contain symbols).
     *
     * @var array<int, string>
     */
    private const SKIPPED_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        '_token',
    ];

    private static ?bool $tablesReady = null;

    public static function resetTableCache(): void
    {
        self::$tablesReady = null;
    }

    public function tablesExist(): bool
    {
        if (self::$tablesReady === null) {
            try {
                self::$tablesReady = Schema::hasTable('blocked_ips') && Schema::hasTable('security_events');
            } catch (\Throwable) {
                return false;
            }
        }

        return self::$tablesReady;
    }

    public function activeBlockFor(string $ip): ?BlockedIp
    {
        if (! $this->tablesExist()) {
            return null;
        }

        $cached = Cache::remember('ips:blocked:'.$ip, 300, function () use ($ip): array|string {
            $block = BlockedIp::query()
                ->where('ip_address', $ip)
                ->active()
                ->first();

            if (! $block) {
                return 'clean';
            }

            return [
                'ip_address' => $block->ip_address,
                'reason' => $block->reason,
                'strikes' => $block->strikes,
                'blocked_until' => $block->blocked_until?->toIso8601String(),
            ];
        });

        if (! is_array($cached)) {
            return null;
        }

        $model = new BlockedIp($cached);
        if (! $model->isActive()) {
            Cache::forget('ips:blocked:'.$ip);

            return null;
        }

        return $model;
    }

    /**
     * Inspect request path, query string, and inputs for intrusion signatures.
     *
     * @return array{type: string, severity: string, details: string}|null
     */
    public function inspectRequest(Request $request): ?array
    {
        $rawUri = urldecode((string) $request->getRequestUri());
        $lowerPath = strtolower('/'.ltrim($request->path(), '/'));

        foreach (self::BLOCKED_PATH_FRAGMENTS as $fragment) {
            if (str_contains($lowerPath, $fragment) || str_contains(strtolower($rawUri), $fragment)) {
                return [
                    'type' => 'ips_blocked_path',
                    'severity' => 'high',
                    'details' => "Accès à un chemin sensible bloqué ({$fragment})",
                ];
            }
        }

        if ($this->matchesPathTraversal($rawUri)) {
            return [
                'type' => 'ips_payload_traversal',
                'severity' => 'high',
                'details' => 'Signature de Path Traversal détectée dans l’URL',
            ];
        }

        $values = $this->flattenInputs($request->except(self::SKIPPED_KEYS));

        foreach ($values as $key => $value) {
            if ($this->matchesPathTraversal($value)) {
                return [
                    'type' => 'ips_payload_traversal',
                    'severity' => 'high',
                    'details' => "Signature de Path Traversal dans le champ « {$key} »",
                ];
            }

            if ($this->matchesSqlInjection($value)) {
                return [
                    'type' => 'ips_payload_sqli',
                    'severity' => 'critical',
                    'details' => "Signature SQL Injection détectée dans le champ « {$key} »",
                ];
            }

            if ($this->matchesXss($value)) {
                return [
                    'type' => 'ips_payload_xss',
                    'severity' => 'high',
                    'details' => "Signature XSS / Script détectée dans le champ « {$key} »",
                ];
            }
        }

        return null;
    }

    public function recordEvent(
        Request $request,
        string $eventType,
        string $severity = 'medium',
        ?string $details = null,
        bool $blocked = false,
        bool $addStrike = false,
    ): void {
        $ip = (string) ($request->ip() ?: '0.0.0.0');

        Log::warning('[IPS] '.$eventType, [
            'ip' => $ip,
            'user_id' => $request->user()?->id,
            'severity' => $severity,
            'method' => $request->method(),
            'path' => '/'.ltrim($request->path(), '/'),
            'blocked' => $blocked,
            'details' => $details,
        ]);

        if (! $this->tablesExist()) {
            return;
        }

        SecurityEvent::create([
            'ip_address' => $ip,
            'user_id' => $request->user()?->id,
            'event_type' => $eventType,
            'severity' => $severity,
            'method' => substr($request->method(), 0, 10),
            'path' => substr('/'.ltrim($request->path(), '/'), 0, 255),
            'user_agent' => $request->userAgent() ? substr((string) $request->userAgent(), 0, 255) : null,
            'details' => $details,
            'blocked' => $blocked,
            'created_at' => now(),
        ]);

        if ($addStrike) {
            $this->registerStrike($request, $details ?: $eventType);
        }
    }

    public function registerStrike(Request $request, string $reason): bool
    {
        $ip = (string) ($request->ip() ?: '0.0.0.0');
        $key = 'ips:strikes:'.$ip;
        $strikes = (int) Cache::get($key, 0) + 1;
        Cache::put($key, $strikes, self::STRIKE_WINDOW_SECONDS);

        if ($strikes >= self::STRIKE_THRESHOLD) {
            $this->blockIp($ip, "Bannissement automatique ({$strikes} alertes) : {$reason}", self::AUTO_BAN_MINUTES, null, $strikes);
            Cache::forget($key);

            if ($this->tablesExist()) {
                SecurityEvent::create([
                    'ip_address' => $ip,
                    'user_id' => $request->user()?->id,
                    'event_type' => 'ip_banned',
                    'severity' => 'critical',
                    'method' => substr($request->method(), 0, 10),
                    'path' => substr('/'.ltrim($request->path(), '/'), 0, 255),
                    'user_agent' => $request->userAgent() ? substr((string) $request->userAgent(), 0, 255) : null,
                    'details' => 'IP bannie automatiquement pour '.self::AUTO_BAN_MINUTES." min ({$strikes} infractions).",
                    'blocked' => true,
                    'created_at' => now(),
                ]);
            }

            return true;
        }

        return false;
    }

    public function blockIp(
        string $ip,
        string $reason,
        ?int $minutes = 30,
        ?int $blockedBy = null,
        int $strikes = 1,
    ): BlockedIp {
        Cache::forget('ips:blocked:'.$ip);

        return BlockedIp::updateOrCreate(
            ['ip_address' => $ip],
            [
                'reason' => substr($reason, 0, 255),
                'strikes' => max(1, $strikes),
                'blocked_until' => $minutes !== null ? now()->addMinutes($minutes) : null,
                'blocked_by' => $blockedBy,
            ]
        );
    }

    public function unblockIp(string $ip): void
    {
        if ($this->tablesExist()) {
            BlockedIp::where('ip_address', $ip)->delete();
        }
        Cache::forget('ips:blocked:'.$ip);
        Cache::forget('ips:strikes:'.$ip);
        RateLimiter::clear('ips:login:ip:'.$ip);
    }

    private function matchesPathTraversal(string $value): bool
    {
        return (bool) preg_match('/(\.\.[\/\\\\]|%2e%2e[%2f%5c]|\/etc\/passwd|boot\.ini|win\.ini)/i', $value);
    }

    private function matchesSqlInjection(string $value): bool
    {
        return (bool) preg_match(
            '/(\bunion\s+(all\s+)?select\b|\binformation_schema\b|\bsleep\s*\(\s*\d+\s*\)|\bbenchmark\s*\(|\bwaitfor\s+delay\b|;\s*(drop|truncate|alter)\s+table\b|\'\s*or\s+[\'"]?\d+[\'"]?\s*=\s*[\'"]?\d+)/i',
            $value
        );
    }

    private function matchesXss(string $value): bool
    {
        return (bool) preg_match(
            '/(<\s*script\b|javascript\s*:|\bon(error|load|click|mouseover|focus)\s*=|<\s*iframe\b|<\s*object\b|<\s*embed\b)/i',
            $value
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    private function flattenInputs(array $data, string $prefix = ''): array
    {
        $flat = [];
        foreach ($data as $key => $value) {
            $fullKey = $prefix === '' ? (string) $key : "{$prefix}.{$key}";
            if (is_array($value)) {
                $flat = [...$flat, ...$this->flattenInputs($value, $fullKey)];
            } elseif (is_string($value) && $value !== '') {
                $flat[$fullKey] = $value;
            }
        }

        return $flat;
    }
}
