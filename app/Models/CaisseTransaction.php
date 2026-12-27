<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaisseTransaction extends Model
{
    use HasFactory;

    protected $table = 'caisse_transactions';

    protected $fillable = [
        'caisse_id', 'categorie_caisse_id', 'client_id', 'devis_id',
        'type', 'amount', 'mode', 'transaction_date', 'note', 'recipient_name', 'created_by',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'transaction_date' => 'date'];
    }

    public function caisse(): BelongsTo
    {
        return $this->belongsTo(Caisse::class);
    }

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(CategorieCaisse::class, 'categorie_caisse_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function devis(): BelongsTo
    {
        return $this->belongsTo(Devis::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sourceLabel(): string
    {
        if ($this->type === 'sortie') {
            return 'Sortie — '.($this->categorie?->name ?? 'Dépense');
        }

        if ($this->devis_id && $this->devis) {
            return 'Paiement Client ('.$this->devis->number.')';
        }

        if ($this->client_id && $this->client) {
            return 'Paiement Client ('.$this->client->name.')';
        }

        return $this->categorie?->name ?? 'Autre Entrée';
    }
}
