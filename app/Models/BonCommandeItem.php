<?php

namespace App\Models;

use App\Models\Stock\StockArticle;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BonCommandeItem extends Model
{
    use HasFactory;

    protected $table = 'bon_commande_items';

    protected $fillable = [
        'bon_commande_id',
        'stock_article_id',
        'position',
        'description',
        'quantity',
        'unit',
        'unit_price',
        'line_total',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function bonCommande(): BelongsTo
    {
        return $this->belongsTo(BonCommande::class, 'bon_commande_id');
    }

    public function stockArticle(): BelongsTo
    {
        return $this->belongsTo(StockArticle::class, 'stock_article_id');
    }
}
