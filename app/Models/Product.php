<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'price', 'description'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2'];
    }

    public function devisItems(): HasMany
    {
        return $this->hasMany(DevisItem::class);
    }
}
