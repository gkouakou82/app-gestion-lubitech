<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Approvisionnement extends Model
{
    use HasFactory;

    public const SOURCE_LABELS = [
        'approvisionnement' => 'Approvisionnement (Banque / Fonds propre)',
        'paiement_client' => 'Paiement Client (Proforma)',
        'autre_entree' => 'Autre Entrée',
        'transfert' => 'Transfert entre caisses',
    ];

    public const PAYMENT_MODES = [
        'especes' => 'Espèces',
        'mobile_money' => 'Mobile Money',
        'virement' => 'Virement',
        'cheque' => 'Chèque',
    ];

    public const DEFAULT_BANKS = [
        'SGBCI',
        'BICICI',
        'SIB',
        'NSIA Banque',
        'Ecobank',
        'BOA Côte d’Ivoire',
        'Coris Bank',
        'UBA',
        'BNI',
        'Banque Atlantique',
        'Bridge Bank',
        'Orabank',
    ];

    protected $fillable = [
        'caisse_source_id',
        'caisse_destination_id',
        'type',
        'source_type',
        'devis_id',
        'amount',
        'mode',
        'bank_name',
        'cheque_number',
        'movement_date',
        'note',
        'received_by',
        'created_by',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'movement_date' => 'date'];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Caisse::class, 'caisse_source_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Caisse::class, 'caisse_destination_id');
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
        if ($this->type === 'transfert' || $this->source_type === 'transfert') {
            return 'Transfert'.($this->source ? ' ('.$this->source->name.')' : '');
        }

        $label = self::SOURCE_LABELS[$this->source_type] ?? self::SOURCE_LABELS['approvisionnement'];

        if ($this->source_type === 'paiement_client' && $this->devis) {
            return 'Paiement Client ('.$this->devis->number.')';
        }

        return $label;
    }

    public function modeLabel(): string
    {
        return self::PAYMENT_MODES[$this->mode] ?? ($this->mode ? ucfirst($this->mode) : '—');
    }

    public function bankChequeSummary(): ?string
    {
        $parts = [];
        if (filled($this->bank_name)) {
            $parts[] = $this->bank_name;
        }
        if (filled($this->cheque_number)) {
            $parts[] = 'Chèque n° '.$this->cheque_number;
        }

        return $parts !== [] ? implode(' · ', $parts) : null;
    }
}
