<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BonCommande extends Model
{
    use HasFactory;

    protected $table = 'bons_commande';

    public const STATUS_LABELS = [
        'brouillon' => 'Brouillon',
        'confirme' => 'Confirmé',
        'en_cours' => 'En cours',
        'livre' => 'Livré',
        'annule' => 'Annulé',
    ];

    protected $fillable = [
        'number',
        'devis_id',
        'client_id',
        'supplier_name',
        'order_date',
        'reference_client',
        'delai_livraison',
        'mode_paiement',
        'status',
        'subtotal',
        'discount',
        'tax_rate',
        'tax_amount',
        'total',
        'notes',
        'created_by',
    ];

    public static function generateNumber(string|Carbon $date): string
    {
        $prefix = 'BC'.Carbon::parse($date)->format('dmy').'-';
        $existing = self::query()
            ->where('number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->pluck('number');

        $max = 0;
        foreach ($existing as $num) {
            $suffix = substr($num, strlen($prefix));
            if (ctype_digit($suffix)) {
                $max = max($max, (int) $suffix);
            }
        }

        return $prefix.str_pad((string) ($max + 1), 2, '0', STR_PAD_LEFT);
    }

    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function devis(): BelongsTo
    {
        return $this->belongsTo(Devis::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BonCommandeItem::class, 'bon_commande_id')->orderBy('position')->orderBy('id');
    }

    public function bonsLivraison(): HasMany
    {
        return $this->hasMany(BonLivraison::class, 'bon_commande_id')->latest('delivery_date');
    }
}
