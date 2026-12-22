<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('login_title', 160)->nullable()->default('Bon retour parmi nous')->after('default_tax_rate');
            $table->string('login_subtitle', 255)->nullable()->default('Connectez-vous pour accéder à votre espace de gestion.')->after('login_title');
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn(['login_title', 'login_subtitle']);
        });
    }
};
