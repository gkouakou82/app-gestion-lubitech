<?php

namespace App\Models\Stock;

use App\Models\Client;
use App\Models\Devis;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockExit extends Model
{
    public const STATUS_LABELS = [
        'brouillon' => 'Brouillon',
        'en_attente' => 'En attente de validation',
        'valide' => 'Validé',
        'refuse' => 'Refusé',
        'annule' => 'Annulé',
    ];

    protected $table = 'stock_exits';

    protected $fillable = [
        'number', 'exit_date', 'client_id', 'devis_id', 'beneficiary', 'project_name',
        'po_reference', 'location_id', 'motif', 'requested_by', 'authorized_by',
        'received_by', 'notes', 'status', 'total_amount',
        'created_by', 'validated_by', 'validated_at',
    ];

    protected function casts(): array
    {
        return [
            'exit_date' => 'date',
            'total_amount' => 'decimal:2',
            'validated_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function devis(): BelongsTo
    {
        return $this->belongsTo(Devis::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockExitItem::class, 'stock_exit_id');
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
