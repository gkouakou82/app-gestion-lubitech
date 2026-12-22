<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('company_fixe', 60)->nullable()->after('company_email');
        });

        $defaults = [
            'company_tagline' => 'Votre Avantage, Notre Savoir-Faire',
            'company_address' => 'PLATEAU DOKUI CITE FOREST',
            'company_fixe' => '27xxxxxxxx',
            'company_phone' => '0707326624',
            'company_email' => 'sales@lubitech-ci.com',
        ];

        $existing = DB::table('site_settings')->first();

        if ($existing) {
            DB::table('site_settings')->where('id', $existing->id)->update([
                'company_tagline' => $existing->company_tagline && $existing->company_tagline !== 'Gestion commerciale'
                    ? $existing->company_tagline
                    : $defaults['company_tagline'],
                'company_address' => $existing->company_address ?: $defaults['company_address'],
                'company_fixe' => $existing->company_fixe ?: $defaults['company_fixe'],
                'company_phone' => $existing->company_phone ?: $defaults['company_phone'],
                'company_email' => $existing->company_email ?: $defaults['company_email'],
                'updated_at' => now(),
            ]);
        } else {
            DB::table('site_settings')->insert([
                'app_name' => config('app.name', 'IMPRODEV'),
                'default_tax_rate' => 18,
                ...$defaults,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn('company_fixe');
        });
    }
};
