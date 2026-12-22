<?php

namespace App\Models;

use App\Models\Stock\StockExit;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Devis extends Model
{
    use HasFactory;

    protected $table = 'devis';

    public const STATUS_LABELS = [
        'brouillon' => 'Brouillon',
        'envoye' => 'Envoyé',
        'accepte' => 'Accepté',
        'refuse' => 'Refusé',
    ];

    public const PAYMENT_MODES = [
        'Virement',
        'Espèces',
        'Mobile Money',
        'Chèque',
    ];

    public const DEFAULT_UNITS = [
        'PCE',
        'LOT',
        'ENS',
        'BOITE',
        'CARTON',
        'KG',
        'L',
        'M',
        'FORFAIT',
    ];

    protected $fillable = [
        'number', 'client_id', 'affaire_suivi_par', 'telephone_suivi', 'fax_suivi', 'email_suivi',
        'numero_compte', 'ref_ddp', 'reference_client', 'devis_date', 'valid_until', 'delai_livraison',
        'validite_offre', 'mode_paiement', 'status',
        'subtotal', 'discount', 'tax_rate', 'tax_amount', 'total', 'notes', 'created_by',
    ];

    public static function generateProformaNumber(string|Carbon $date): string
    {
        $prefix = 'FP'.Carbon::parse($date)->format('dmy').'-';

        $existingNumbers = self::query()
            ->where('number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->pluck('number');

        $maxSequence = 0;

        foreach ($existingNumbers as $existing) {
            $suffix = substr($existing, strlen($prefix));
            if (ctype_digit($suffix)) {
                $maxSequence = max($maxSequence, (int) $suffix);
            }
        }

        return $prefix.str_pad((string) ($maxSequence + 1), 2, '0', STR_PAD_LEFT);
    }

    protected function casts(): array
    {
        return [
            'devis_date' => 'date',
            'valid_until' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
        ];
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
        return $this->hasMany(DevisItem::class)->orderBy('position')->orderBy('id');
    }

    public function transaction(): HasOne
    {
        return $this->hasOne(CaisseTransaction::class);
    }

    public function stockExit(): HasOne
    {
        return $this->hasOne(StockExit::class, 'devis_id');
    }

    public function bonsCommande(): HasMany
    {
        return $this->hasMany(BonCommande::class, 'devis_id')->latest('order_date');
    }

    public function bonsLivraison(): HasMany
    {
        return $this->hasMany(BonLivraison::class, 'devis_id')->latest('delivery_date');
    }
}
