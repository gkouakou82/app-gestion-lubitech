<?php

namespace Database\Seeders;

use App\Models\Caisse;
use App\Models\CategorieCaisse;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'Vente', 'type' => 'entree'],
            ['name' => 'Devis', 'type' => 'entree'],
            ['name' => 'Autre', 'type' => 'entree'],
            ['name' => 'Achat', 'type' => 'sortie'],
            ['name' => 'Salaire', 'type' => 'sortie'],
            ['name' => 'Loyer', 'type' => 'sortie'],
            ['name' => 'Transport', 'type' => 'sortie'],
            ['name' => 'Autre', 'type' => 'sortie'],
        ] as $category) {
            CategorieCaisse::firstOrCreate($category);
        }

        foreach (['Caisse Espèces', 'Caisse Orange Money', 'Caisse Wave', 'Caisse Banque'] as $name) {
            Caisse::firstOrCreate(['name' => $name], ['opening_balance' => 0]);
        }
    }
}
