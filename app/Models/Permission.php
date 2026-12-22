<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Permission extends Model
{
    protected $table = 'permissions';

    protected $fillable = [
        'user_id',
        'module',
        'sous_menu',
        'autorise',
        'peut_voir',
        'peut_creer',
        'peut_modifier',
        'peut_supprimer',
        'peut_valider',
    ];

    protected function casts(): array
    {
        return [
            'autorise' => 'boolean',
            'peut_voir' => 'boolean',
            'peut_creer' => 'boolean',
            'peut_modifier' => 'boolean',
            'peut_supprimer' => 'boolean',
            'peut_valider' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
