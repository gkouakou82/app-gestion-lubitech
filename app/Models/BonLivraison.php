<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BonLivraison extends Model
{
    use HasFactory;

    protected $table = 'bons_livraison';

    public const STATUS_LABELS = [
        'en_preparation' => 'En préparation',
        'partiel' => 'Livré partiellement',
        'livre' => 'Livré',
        'annule' => 'Annulé',
    ];

    protected $fillable = [
        'number',
        'devis_id',
        'bon_commande_id',
        'client_id',
        'supplier_name',
        'delivery_date',
        'delivery_address',
        'delivered_by',
        'received_by',
        'status',
        'notes',
        'created_by',
    ];

    public static function generateNumber(string|Carbon $date): string
    {
        $prefix = 'BL'.Carbon::parse($date)->format('dmy').'-';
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
            'delivery_date' => 'date',
        ];
    }

    public function devis(): BelongsTo
    {
        return $this->belongsTo(Devis::class);
    }

    public function bonCommande(): BelongsTo
    {
        return $this->belongsTo(BonCommande::class, 'bon_commande_id');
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
        return $this->hasMany(BonLivraisonItem::class, 'bon_livraison_id')->orderBy('position')->orderBy('id');
    }
}
