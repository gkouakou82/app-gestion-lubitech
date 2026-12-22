<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CategorieCaisse extends Model
{
    use HasFactory;

    protected $table = 'categories_caisse';

    protected $fillable = ['name', 'type'];

    public function transactions(): HasMany
    {
        return $this->hasMany(CaisseTransaction::class);
    }
}
