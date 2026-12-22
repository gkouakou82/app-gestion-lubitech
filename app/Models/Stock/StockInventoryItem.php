<?php

namespace App\Models\Stock;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockInventoryItem extends Model
{
    protected $table = 'stock_inventory_items';

    protected $fillable = [
        'stock_inventory_id', 'article_id', 'theoretical_quantity', 'physical_quantity',
        'variance', 'unit_cost', 'variance_value', 'reason', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'theoretical_quantity' => 'integer',
            'physical_quantity' => 'integer',
            'variance' => 'integer',
            'unit_cost' => 'decimal:2',
            'variance_value' => 'decimal:2',
        ];
    }

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(StockInventory::class, 'stock_inventory_id');
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(StockArticle::class, 'article_id');
    }
}
