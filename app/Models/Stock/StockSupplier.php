<?php

namespace App\Models\Stock;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockSupplier extends Model
{
    protected $table = 'stock_suppliers';

    protected $fillable = [
        'name',
        'activity_domain',
        'contact_name',
        'phone',
        'secondary_phone',
        'whatsapp',
        'email',
        'secondary_email',
        'address',
        'products_supplied',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function articles(): HasMany
    {
        return $this->hasMany(StockArticle::class, 'supplier_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(StockEntry::class, 'supplier_id');
    }
}
