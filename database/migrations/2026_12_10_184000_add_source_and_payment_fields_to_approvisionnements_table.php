<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('approvisionnements', function (Blueprint $table) {
            $table->string('source_type', 40)->default('approvisionnement')->after('type');
            $table->foreignId('devis_id')->nullable()->after('source_type')->constrained('devis')->nullOnDelete();
            $table->string('mode', 40)->nullable()->after('amount');
            $table->string('received_by', 120)->nullable()->after('note');
        });

        DB::table('approvisionnements')
            ->where('type', 'transfert')
            ->update(['source_type' => 'transfert']);
    }

    public function down(): void
    {
        Schema::table('approvisionnements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('devis_id');
            $table->dropColumn(['source_type', 'mode', 'received_by']);
        });
    }
};
