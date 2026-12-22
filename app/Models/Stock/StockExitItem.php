<?php

namespace App\Models\Stock;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockExitItem extends Model
{
    protected $table = 'stock_exit_items';

    protected $fillable = [
        'stock_exit_id', 'article_id', 'available_before', 'quantity_requested',
        'quantity_issued', 'available_after', 'unit_cost', 'line_total',
    ];

    protected function casts(): array
    {
        return [
            'available_before' => 'integer',
            'quantity_requested' => 'integer',
            'quantity_issued' => 'integer',
            'available_after' => 'integer',
            'unit_cost' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function exit(): BelongsTo
    {
        return $this->belongsTo(StockExit::class, 'stock_exit_id');
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(StockArticle::class, 'article_id');
    }
}
