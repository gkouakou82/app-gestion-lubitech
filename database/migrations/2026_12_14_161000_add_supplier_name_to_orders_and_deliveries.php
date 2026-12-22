<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bons_commande', function (Blueprint $table) {
            $table->string('supplier_name', 150)->nullable()->after('client_id');
        });

        Schema::table('bons_livraison', function (Blueprint $table) {
            $table->string('supplier_name', 150)->nullable()->after('client_id');
        });
    }

    public function down(): void
    {
        Schema::table('bons_livraison', function (Blueprint $table) {
            $table->dropColumn('supplier_name');
        });

        Schema::table('bons_commande', function (Blueprint $table) {
            $table->dropColumn('supplier_name');
        });
    }
};
