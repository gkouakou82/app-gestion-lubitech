<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Produit extends Model
{
    use HasFactory;

    public const UNITES = [
        'Pcs',
        'L',
        'Kg',
        'Carton',
        'Boîte',
    ];

    protected $table = 'produits';

    protected $fillable = [
        'code',
        'description',
        'unite',
        'prix_ht',
        'stock_actuel',
        'stock_minimum',
    ];

    protected function casts(): array
    {
        return [
            'prix_ht' => 'decimal:2',
            'stock_actuel' => 'integer',
            'stock_minimum' => 'integer',
        ];
    }

    public function mouvements(): HasMany
    {
        return $this->hasMany(MouvementStock::class, 'produit_id');
    }

    public function isAlert(): bool
    {
        return $this->stock_actuel <= $this->stock_minimum;
    }
}
