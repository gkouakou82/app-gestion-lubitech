<?php

namespace App\Models;

use App\Models\Stock\StockArticle;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DevisItem extends Model
{
    use HasFactory;

    protected $fillable = ['product_id', 'stock_article_id', 'position', 'description', 'quantity', 'unit', 'unit_price', 'line_total'];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function devis(): BelongsTo
    {
        return $this->belongsTo(Devis::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function stockArticle(): BelongsTo
    {
        return $this->belongsTo(StockArticle::class, 'stock_article_id');
    }
}
