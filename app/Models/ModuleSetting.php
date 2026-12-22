<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class ModuleSetting extends Model
{
    protected $table = 'module_settings';

    protected $fillable = [
        'module_key',
        'label',
        'description',
        'is_enabled',
        'sort_order',
        'config',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'sort_order' => 'integer',
            'config' => 'array',
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function defaults(): array
    {
        return [
            'proforma' => [
                'module_key' => 'proforma',
                'label' => 'Gestion de Proforma',
                'description' => 'Factures proforma, clients, produits / articles et liaison stock en temps réel.',
                'is_enabled' => true,
                'sort_order' => 1,
                'config' => [
                    'number_prefix' => 'FP',
                    'default_tax_rate' => 18,
                    'default_delivery_delay' => 'Disponible sauf vente',
                    'default_validity' => '1 mois',
                    'default_payment_mode' => 'Virement',
                    'block_out_of_stock' => true,
                    'auto_deduct_stock' => true,
                ],
            ],
            'approcaisse' => [
                'module_key' => 'approcaisse',
                'label' => 'Gestion Approcaisse',
                'description' => 'Approvisionnement caisse (entrées), sorties, soldes et journal de caisse.',
                'is_enabled' => true,
                'sort_order' => 2,
                'config' => [
                    'currency' => 'FCFA',
                    'default_payment_mode' => 'especes',
                    'require_proforma_on_client_payment' => true,
                ],
            ],
            'stock' => [
                'module_key' => 'stock',
                'label' => 'Gestion de stock',
                'description' => 'Articles, catégories, entrées, sorties, retours, inventaires, alertes et rapports.',
                'is_enabled' => true,
                'sort_order' => 3,
                'config' => [
                    'entry_prefix' => 'BE',
                    'exit_prefix' => 'BS',
                    'return_prefix' => 'BR',
                    'inventory_prefix' => 'INV',
                    'default_min_threshold' => 5,
                    'require_validation' => true,
                ],
            ],
            'visites' => [
                'module_key' => 'visites',
                'label' => 'Gestion des Visites Clients',
                'description' => 'Suivi des visites commerciales, prospects, comptes rendus, relances et rapports PDF.',
                'is_enabled' => true,
                'sort_order' => 4,
                'config' => [
                    'default_client_type' => 'prospect',
                    'default_location' => 'sur_place',
                    'allow_vendeur_see_all' => false,
                    'pdf_footer_note' => '',
                ],
            ],
        ];
    }

    /**
     * @return Collection<string, self>
     */
    public static function allModules(): Collection
    {
        $defaults = self::defaults();

        if (! Schema::hasTable('module_settings')) {
            return collect($defaults)->map(fn (array $row) => new self($row));
        }

        $existing = self::query()->get()->keyBy('module_key');
        $result = collect();

        foreach ($defaults as $key => $default) {
            if ($existing->has($key)) {
                $record = $existing->get($key);
                $record->config = array_merge($default['config'], is_array($record->config) ? $record->config : []);
                $result->put($key, $record);
            } else {
                $result->put($key, new self($default));
            }
        }

        return $result->sortBy('sort_order');
    }

    public static function forModule(string $moduleKey): self
    {
        $all = self::allModules();
        if ($all->has($moduleKey)) {
            return $all->get($moduleKey);
        }

        return new self(self::defaults()['proforma']);
    }

    public static function isEnabled(string $moduleKey): bool
    {
        return (bool) self::forModule($moduleKey)->is_enabled;
    }

    public function configValue(string $key, mixed $default = null): mixed
    {
        $config = is_array($this->config) ? $this->config : [];

        return $config[$key] ?? $default;
    }
}
