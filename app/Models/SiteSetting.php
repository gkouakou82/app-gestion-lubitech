<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class SiteSetting extends Model
{
    protected $fillable = [
        'app_name',
        'company_tagline',
        'company_email',
        'company_fixe',
        'company_phone',
        'company_address',
        'default_tax_rate',
        'login_title',
        'login_subtitle',
    ];

    protected function casts(): array
    {
        return [
            'default_tax_rate' => 'decimal:2',
        ];
    }

    public static function defaults(): array
    {
        return [
            'app_name' => (string) config('app.name', 'LUBITECHSARL'),
            'company_tagline' => 'Votre Avantage, Notre Savoir-Faire',
            'company_email' => 'sales@lubitech-ci.com',
            'company_fixe' => '2722422859',
            'company_phone' => '+2250707326624',
            'company_address' => 'PLATEAU DOKUI CITE FOREST',
            'default_tax_rate' => 18.00,
            'login_title' => 'BIENVENUE SUR LE PORTAIL DE GESTION INTEGREE DE LUBITECH',
            'login_subtitle' => 'Connectez-vous pour accéder à votre espace de gestion.',
        ];
    }

    public static function current(): self
    {
        if (! Schema::hasTable('site_settings')) {
            return new self(self::defaults());
        }

        return self::query()->first() ?? new self(self::defaults());
    }

    public static function updateSettings(array $data): self
    {
        $settings = self::query()->first();

        if ($settings) {
            $settings->update($data);

            return $settings->fresh();
        }

        return self::create($data);
    }
}
