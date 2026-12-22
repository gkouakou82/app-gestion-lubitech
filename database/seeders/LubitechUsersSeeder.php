<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\ModulePermissions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class LubitechUsersSeeder extends Seeder
{
    public function run(): void
    {
        $passwordHash = Hash::make('lubitech2025');

        $accounts = [
            ['email' => 'sales@lubitech-ci.com', 'name' => 'Sales Lubitech', 'role' => 'admin', 'is_admin' => true],
            ['email' => 'fanta.djebi@lubitech-ci.com', 'name' => 'Fanta Djebi', 'role' => 'vendeur', 'is_admin' => false],
            ['email' => 'ariane.koko@lubitech-ci.com', 'name' => 'Ariane Koko', 'role' => 'vendeur', 'is_admin' => false],
            ['email' => 'emmanuela.konin@lubitech-ci.com', 'name' => 'Emmanuela Konin', 'role' => 'vendeur', 'is_admin' => false],
            ['email' => 'jeremie.kouakou@lubitech-ci.com', 'name' => 'Jeremie Kouakou', 'role' => 'vendeur', 'is_admin' => false],
            ['email' => 'berenice.kado@lubitech-ci.com', 'name' => 'Berenice Kado', 'role' => 'vendeur', 'is_admin' => false],
            ['email' => 'viviane.kouakou@lubitech-ci.com', 'name' => 'Viviane Kouakou', 'role' => 'vendeur', 'is_admin' => false],
            ['email' => 'rosemonde.oulai@lubitech-ci.com', 'name' => 'Rosemonde Oulai', 'role' => 'vendeur', 'is_admin' => false],
            ['email' => 'victoire.klokouie@lubitech-ci.com', 'name' => 'Victoire Klokouie', 'role' => 'vendeur', 'is_admin' => false],
            ['email' => 'nadege.any@lubitech-ci.com', 'name' => 'Nadege Any', 'role' => 'vendeur', 'is_admin' => false],
        ];

        foreach ($accounts as $account) {
            $user = User::query()->where('email', $account['email'])->first();

            if ($user) {
                $user->forceFill([
                    'name' => $account['name'],
                    'password' => $passwordHash,
                    'role' => $account['role'],
                    'is_admin' => $account['is_admin'],
                    'is_active' => true,
                    'must_change_password' => true,
                ])->save();
            } else {
                $user = User::query()->create([
                    'name' => $account['name'],
                    'email' => $account['email'],
                    'password' => $passwordHash,
                    'role' => $account['role'],
                    'is_admin' => $account['is_admin'],
                    'is_active' => true,
                    'must_change_password' => true,
                ]);
            }

            ModulePermissions::syncForUser($user, ModulePermissions::defaultMatrixForUser($user));
        }
    }
}
