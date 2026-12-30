<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'phone', 'email', 'company', 'referent', 'country', 'address'];

    public function devis(): HasMany
    {
        return $this->hasMany(Devis::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(CaisseTransaction::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(ClientVisit::class)->latest('visit_date')->latest('id');
    }
}
