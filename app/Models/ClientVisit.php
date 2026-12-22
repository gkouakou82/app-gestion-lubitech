<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientVisit extends Model
{
    use HasFactory;

    protected $table = 'client_visits';

    public const CLIENT_TYPES = [
        'prospect' => 'Prospect',
        'recurrent' => 'Client récurrent',
    ];

    public const MOTIFS = [
        'prospection' => 'Prospection nouveau client',
        'presentation' => 'Présentation produits Lubitech',
        'suivi_offre' => 'Suivi offre / Proforma en cours',
        'relance_paiement' => 'Relance paiement',
        'livraison_sav' => 'Livraison / SAV',
        'autre' => 'Autre',
    ];

    public const OFFER_STATUSES = [
        'pas_offre' => 'Pas d’offre',
        'offre_envoyee' => 'Offre envoyée / Proforma envoyée',
        'en_negociation' => 'En négociation',
        'offre_acceptee' => 'Offre acceptée',
        'offre_refusee' => 'Offre refusée',
        'en_attente' => 'En attente de réponse',
    ];

    public const LOCATIONS = [
        'sur_place' => 'Sur place',
        'au_bureau' => 'Au bureau',
        'telephone' => 'Par téléphone',
        'whatsapp' => 'WhatsApp',
    ];

    protected $fillable = [
        'client_id',
        'user_id',
        'visit_date',
        'client_type',
        'interlocutor_name',
        'interlocutor_phone',
        'interlocutor_role',
        'motif',
        'motif_other',
        'report',
        'offer_status',
        'next_action_date',
        'next_action_note',
        'location_type',
        'is_validated',
        'validated_by',
        'validated_at',
    ];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'next_action_date' => 'date',
            'is_validated' => 'boolean',
            'validated_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function vendeur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function validatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function motifLabel(): string
    {
        if ($this->motif === 'autre' && filled($this->motif_other)) {
            return $this->motif_other;
        }

        return self::MOTIFS[$this->motif] ?? ucfirst((string) $this->motif);
    }

    public function offerStatusLabel(): string
    {
        return self::OFFER_STATUSES[$this->offer_status] ?? ucfirst((string) $this->offer_status);
    }

    public function locationLabel(): string
    {
        return self::LOCATIONS[$this->location_type] ?? ucfirst((string) $this->location_type);
    }
}
