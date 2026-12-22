<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MouvementStock extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $table = 'mouvements_stock';

    protected $fillable = [
        'produit_id',
        'type',
        'quantite',
        'stock_apres',
        'motif',
        'user_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'quantite' => 'integer',
            'stock_apres' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function produit(): BelongsTo
    {
        return $this->belongsTo(Produit::class, 'produit_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function record(Produit $produit, string $type, int $quantite, ?string $motif = null, ?int $userId = null): self
    {
        return DB::transaction(function () use ($produit, $type, $quantite, $motif, $userId): self {
            $locked = Produit::whereKey($produit->id)->lockForUpdate()->firstOrFail();

            $newStock = $type === 'entree'
                ? $locked->stock_actuel + $quantite
                : $locked->stock_actuel - $quantite;

            if ($type === 'sortie' && $newStock < 0) {
                throw ValidationException::withMessages([
                    'quantite' => 'Stock insuffisant',
                ]);
            }

            $locked->update(['stock_actuel' => $newStock]);

            return self::create([
                'produit_id' => $locked->id,
                'type' => $type,
                'quantite' => $quantite,
                'stock_apres' => $newStock,
                'motif' => $motif,
                'user_id' => $userId,
                'created_at' => now(),
            ]);
        });
    }
}
