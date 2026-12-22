<?php

namespace App\Models\Stock;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockUserPermission extends Model
{
    public const PROFILE_LABELS = [
        'admin' => 'Administrateur / Direction',
        'gestionnaire' => 'Gestionnaire de stock',
        'administratif' => 'Personnel administratif',
        'utilisateur' => 'Utilisateur simple',
        'personnalise' => 'Personnalisé',
    ];

    public const PROFILE_PRESETS = [
        'admin' => [
            'can_view' => true, 'can_create' => true, 'can_edit' => true, 'can_validate' => true,
            'can_print' => true, 'can_export' => true, 'can_view_financials' => true, 'can_manage_settings' => true,
        ],
        'gestionnaire' => [
            'can_view' => true, 'can_create' => true, 'can_edit' => true, 'can_validate' => false,
            'can_print' => true, 'can_export' => true, 'can_view_financials' => false, 'can_manage_settings' => false,
        ],
        'administratif' => [
            'can_view' => true, 'can_create' => true, 'can_edit' => false, 'can_validate' => false,
            'can_print' => true, 'can_export' => true, 'can_view_financials' => false, 'can_manage_settings' => false,
        ],
        'utilisateur' => [
            'can_view' => true, 'can_create' => false, 'can_edit' => false, 'can_validate' => false,
            'can_print' => true, 'can_export' => false, 'can_view_financials' => false, 'can_manage_settings' => false,
        ],
    ];

    protected $table = 'stock_user_permissions';

    protected $fillable = [
        'user_id', 'stock_profile', 'can_view', 'can_create', 'can_edit',
        'can_validate', 'can_print', 'can_export', 'can_view_financials', 'can_manage_settings',
    ];

    protected function casts(): array
    {
        return [
            'can_view' => 'boolean',
            'can_create' => 'boolean',
            'can_edit' => 'boolean',
            'can_validate' => 'boolean',
            'can_print' => 'boolean',
            'can_export' => 'boolean',
            'can_view_financials' => 'boolean',
            'can_manage_settings' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
