<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Caisse extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'opening_balance', 'is_active'];

    protected function casts(): array
    {
        return ['opening_balance' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(CaisseTransaction::class);
    }

    public function incomingApprovisionnements(): HasMany
    {
        return $this->hasMany(Approvisionnement::class, 'caisse_destination_id');
    }

    public function outgoingApprovisionnements(): HasMany
    {
        return $this->hasMany(Approvisionnement::class, 'caisse_source_id');
    }

    public function balance(): float
    {
        $inflows = array_key_exists('entries_sum', $this->attributes)
            ? (float) $this->attributes['entries_sum']
            : (float) $this->transactions()->where('type', 'entree')->sum('amount');
        $outflows = array_key_exists('exits_sum', $this->attributes)
            ? (float) $this->attributes['exits_sum']
            : (float) $this->transactions()->where('type', 'sortie')->sum('amount');
        $incoming = array_key_exists('incoming_sum', $this->attributes)
            ? (float) $this->attributes['incoming_sum']
            : (float) $this->incomingApprovisionnements()->sum('amount');
        $outgoing = array_key_exists('outgoing_sum', $this->attributes)
            ? (float) $this->attributes['outgoing_sum']
            : (float) $this->outgoingApprovisionnements()->sum('amount');

        return (float) $this->opening_balance + $inflows - $outflows + $incoming - $outgoing;
    }
}
