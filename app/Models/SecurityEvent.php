<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecurityEvent extends Model
{
    public $timestamps = false;

    public const TYPE_LABELS = [
        'ips_blocked_path' => 'Scan chemin sensible',
        'ips_payload_sqli' => 'Tentative SQL Injection',
        'ips_payload_xss' => 'Tentative XSS / Script',
        'ips_payload_traversal' => 'Tentative Path Traversal',
        'login_failed' => 'Échec de connexion',
        'login_throttled' => 'Brute-force / Spraying bloqué',
        'ip_banned' => 'IP bannie par IPS',
        'access_denied' => 'Accès refusé (403)',
    ];

    protected $fillable = [
        'ip_address',
        'user_id',
        'event_type',
        'severity',
        'method',
        'path',
        'user_agent',
        'details',
        'blocked',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'blocked' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->event_type] ?? $this->event_type;
    }

    public function severityBadgeClass(): string
    {
        return match ($this->severity) {
            'critical', 'high' => 'badge-red',
            'medium' => 'badge-orange',
            default => 'badge-gray',
        };
    }
}
