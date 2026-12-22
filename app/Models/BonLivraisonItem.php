<?php

namespace App\Models;

use App\Models\Stock\StockArticle;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BonLivraisonItem extends Model
{
    use HasFactory;

    protected $table = 'bon_livraison_items';

    protected $fillable = [
        'bon_livraison_id',
        'stock_article_id',
        'position',
        'description',
        'quantity_ordered',
        'quantity_delivered',
        'unit',
        'observation',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'quantity_ordered' => 'decimal:2',
            'quantity_delivered' => 'decimal:2',
        ];
    }

    public function bonLivraison(): BelongsTo
    {
        return $this->belongsTo(BonLivraison::class, 'bon_livraison_id');
    }

    public function stockArticle(): BelongsTo
    {
        return $this->belongsTo(StockArticle::class, 'stock_article_id');
    }
}
