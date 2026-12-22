<?php

namespace App\Models\Stock;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockArticle extends Model
{
    protected $table = 'stock_articles';

    protected $fillable = [
        'reference', 'barcode', 'name', 'photo_path', 'category_id', 'subcategory_id',
        'brand', 'description', 'packaging', 'unit', 'initial_quantity',
        'available_quantity', 'quarantine_quantity', 'min_threshold',
        'purchase_price', 'average_cost', 'sale_price', 'supplier_id',
        'location_id', 'recorded_at', 'notes', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'initial_quantity' => 'integer',
            'available_quantity' => 'integer',
            'quarantine_quantity' => 'integer',
            'min_threshold' => 'integer',
            'purchase_price' => 'decimal:2',
            'average_cost' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'recorded_at' => 'date',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(StockCategory::class, 'category_id');
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(StockCategory::class, 'subcategory_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(StockSupplier::class, 'supplier_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'article_id');
    }

    public function stockValue(): float
    {
        return round($this->available_quantity * (float) $this->average_cost, 2);
    }

    public function stockState(): string
    {
        if ($this->status === 'archive') {
            return 'archive';
        }
        if ($this->available_quantity <= 0) {
            return 'rupture';
        }
        if ($this->available_quantity <= $this->min_threshold) {
            return 'faible';
        }

        return 'normal';
    }

    public static function generateReference(): string
    {
        $prefix = strtoupper(StockSetting::current()->prefix_article ?: 'ART').'-';
        $last = self::query()
            ->where('reference', 'like', $prefix.'%')
            ->lockForUpdate()
            ->pluck('reference')
            ->map(fn (string $ref) => (int) preg_replace('/\D+/', '', substr($ref, strlen($prefix))))
            ->max() ?? 0;

        return $prefix.str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT);
    }
}
