<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlockedIp extends Model
{
    protected $fillable = [
        'ip_address',
        'reason',
        'strikes',
        'blocked_until',
        'blocked_by',
    ];

    protected function casts(): array
    {
        return [
            'strikes' => 'integer',
            'blocked_until' => 'datetime',
        ];
    }

    public function blockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where(function (Builder $sub) {
            $sub->whereNull('blocked_until')
                ->orWhere('blocked_until', '>', now());
        });
    }

    public function isActive(): bool
    {
        return $this->blocked_until === null || $this->blocked_until->isFuture();
    }
}
