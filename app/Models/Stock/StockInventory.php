<?php

namespace App\Models\Stock;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockInventory extends Model
{
    public const STATUS_LABELS = [
        'brouillon' => 'Brouillon',
        'en_attente' => 'En attente de validation',
        'valide' => 'Validé',
        'annule' => 'Annulé',
    ];

    protected $table = 'stock_inventories';

    protected $fillable = [
        'number', 'inventory_date', 'responsible_name', 'location_id', 'scope',
        'notes', 'status', 'total_variance_value', 'created_by', 'validated_by', 'validated_at',
    ];

    protected function casts(): array
    {
        return [
            'inventory_date' => 'date',
            'total_variance_value' => 'decimal:2',
            'validated_at' => 'datetime',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockInventoryItem::class, 'stock_inventory_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function validatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}
