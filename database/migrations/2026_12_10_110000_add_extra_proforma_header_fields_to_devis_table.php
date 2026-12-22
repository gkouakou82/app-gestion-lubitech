<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devis', function (Blueprint $table) {
            $table->string('fax_suivi', 60)->nullable()->after('telephone_suivi');
            $table->string('numero_compte', 120)->nullable()->after('email_suivi');
            $table->string('ref_ddp', 160)->nullable()->after('numero_compte');
        });
    }

    public function down(): void
    {
        Schema::table('devis', function (Blueprint $table) {
            $table->dropColumn(['fax_suivi', 'numero_compte', 'ref_ddp']);
        });
    }
};
