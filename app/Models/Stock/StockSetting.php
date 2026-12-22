<?php

namespace App\Models\Stock;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class StockSetting extends Model
{
    public const DEFAULT_UNITS = [
        'Pièce', 'Carton', 'Boîte', 'Litre', 'Kilogramme',
        'Bidon', 'Fût', 'Rouleau', 'Mètre', 'Ensemble',
    ];

    public const DEFAULT_ENTRY_MOTIFS = [
        'Achat', 'Retour client', 'Retour de matériel', 'Régularisation',
    ];

    public const DEFAULT_EXIT_MOTIFS = [
        'Vente', 'Livraison', 'Utilisation interne', 'Projet', 'Perte', 'Détérioration',
    ];

    protected $table = 'stock_settings';

    protected $fillable = [
        'prefix_article', 'prefix_entree', 'prefix_sortie', 'prefix_retour',
        'prefix_inventaire', 'prefix_transfert', 'default_min_threshold',
        'require_validation_entree', 'require_validation_sortie',
        'require_validation_retour', 'require_validation_inventaire',
        'custom_units', 'entry_motifs', 'exit_motifs',
    ];

    protected function casts(): array
    {
        return [
            'default_min_threshold' => 'integer',
            'require_validation_entree' => 'boolean',
            'require_validation_sortie' => 'boolean',
            'require_validation_retour' => 'boolean',
            'require_validation_inventaire' => 'boolean',
            'custom_units' => 'array',
            'entry_motifs' => 'array',
            'exit_motifs' => 'array',
        ];
    }

    public static function current(): self
    {
        if (! Schema::hasTable('stock_settings')) {
            return new self(self::defaults());
        }

        return self::query()->first() ?? self::create(self::defaults());
    }

    public static function defaults(): array
    {
        return [
            'prefix_article' => 'ART',
            'prefix_entree' => 'BE',
            'prefix_sortie' => 'BS',
            'prefix_retour' => 'BR',
            'prefix_inventaire' => 'INV',
            'prefix_transfert' => 'TR',
            'default_min_threshold' => 5,
            'require_validation_entree' => true,
            'require_validation_sortie' => true,
            'require_validation_retour' => true,
            'require_validation_inventaire' => true,
            'custom_units' => self::DEFAULT_UNITS,
            'entry_motifs' => self::DEFAULT_ENTRY_MOTIFS,
            'exit_motifs' => self::DEFAULT_EXIT_MOTIFS,
        ];
    }

    public function units(): array
    {
        return ! empty($this->custom_units) ? $this->custom_units : self::DEFAULT_UNITS;
    }

    public function entryMotifs(): array
    {
        return ! empty($this->entry_motifs) ? $this->entry_motifs : self::DEFAULT_ENTRY_MOTIFS;
    }

    public function exitMotifs(): array
    {
        return ! empty($this->exit_motifs) ? $this->exit_motifs : self::DEFAULT_EXIT_MOTIFS;
    }
}
