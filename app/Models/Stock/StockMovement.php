<?php

namespace App\Models\Stock;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const UPDATED_AT = null;

    public const TYPE_LABELS = [
        'stock_initial' => 'Stock initial',
        'entree' => 'Entrée de stock',
        'sortie' => 'Sortie de stock',
        'retour_client' => 'Retour client',
        'retour_materiel' => 'Retour matériel',
        'retour_defectueux' => 'Quarantaine / Défectueux',
        'retour_fournisseur' => 'Retour fournisseur',
        'inventaire' => 'Régularisation inventaire',
        'transfert' => 'Transfert d’emplacement',
        'annulation' => 'Mouvement inverse (Annulation)',
    ];

    protected $table = 'stock_movements';

    protected $fillable = [
        'movement_date', 'type', 'document_number', 'article_id', 'location_id',
        'quantity_before', 'quantity_change', 'quantity_after', 'unit_cost',
        'performed_by', 'validated_by', 'motif', 'status',
        'reference_type', 'reference_id', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'movement_date' => 'datetime',
            'created_at' => 'datetime',
            'quantity_before' => 'integer',
            'quantity_change' => 'integer',
            'quantity_after' => 'integer',
            'unit_cost' => 'decimal:2',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(StockArticle::class, 'article_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}
