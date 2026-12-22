<?php

namespace App\Models\Stock;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTransfer extends Model
{
    protected $table = 'stock_transfers';

    protected $fillable = [
        'number', 'transfer_date', 'article_id', 'from_location_id',
        'to_location_id', 'quantity', 'notes', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'transfer_date' => 'date',
            'quantity' => 'integer',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(StockArticle::class, 'article_id');
    }

    public function fromLocation(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'from_location_id');
    }

    public function toLocation(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'to_location_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
