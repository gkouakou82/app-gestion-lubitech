<?php

namespace App\Models\Stock;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockReturn extends Model
{
    public const TYPE_LABELS = [
        'retour_client' => 'Retour client',
        'retour_materiel' => 'Retour de matériel non utilisé',
        'retour_defectueux' => 'Retour produit défectueux',
        'retour_fournisseur' => 'Retour au fournisseur',
    ];

    public const CONDITION_LABELS = [
        'neuf' => 'Neuf',
        'bon_etat' => 'Bon état',
        'endommage' => 'Endommagé',
        'inutilisable' => 'Inutilisable',
    ];

    public const STATUS_LABELS = [
        'brouillon' => 'Brouillon',
        'en_attente' => 'En attente de validation',
        'valide' => 'Validé',
        'annule' => 'Annulé',
    ];

    protected $table = 'stock_returns';

    protected $fillable = [
        'number', 'return_date', 'return_type', 'initial_reference', 'article_id',
        'quantity', 'condition', 'motif', 'responsible_name', 'notes', 'status',
        'created_by', 'validated_by', 'validated_at',
    ];

    protected function casts(): array
    {
        return [
            'return_date' => 'date',
            'quantity' => 'integer',
            'validated_at' => 'datetime',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(StockArticle::class, 'article_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function validatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}
