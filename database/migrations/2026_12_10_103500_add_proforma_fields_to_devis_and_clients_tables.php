<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('country', 120)->nullable()->default('Côte d’Ivoire')->after('company');
        });

        Schema::table('devis', function (Blueprint $table) {
            $table->string('affaire_suivi_par', 120)->nullable()->after('client_id');
            $table->string('telephone_suivi', 60)->nullable()->after('affaire_suivi_par');
            $table->string('email_suivi')->nullable()->after('telephone_suivi');
            $table->string('reference_client', 255)->nullable()->after('email_suivi');
            $table->string('delai_livraison', 160)->nullable()->default('Disponible sauf vente')->after('valid_until');
            $table->string('validite_offre', 120)->nullable()->default('1 mois')->after('delai_livraison');
            $table->string('mode_paiement', 60)->nullable()->default('Virement')->after('validite_offre');
        });

        Schema::table('devis_items', function (Blueprint $table) {
            $table->unsignedInteger('position')->default(1)->after('product_id');
            $table->string('unit', 30)->default('PCE')->after('quantity');
        });
    }

    public function down(): void
    {
        Schema::table('devis_items', function (Blueprint $table) {
            $table->dropColumn(['position', 'unit']);
        });

        Schema::table('devis', function (Blueprint $table) {
            $table->dropColumn([
                'affaire_suivi_par',
                'telephone_suivi',
                'email_suivi',
                'reference_client',
                'delai_livraison',
                'validite_offre',
                'mode_paiement',
            ]);
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('country');
        });
    }
};
