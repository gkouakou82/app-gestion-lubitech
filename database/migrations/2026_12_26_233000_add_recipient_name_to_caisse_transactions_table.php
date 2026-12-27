<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('caisse_transactions', function (Blueprint $table) {
            if (! Schema::hasColumn('caisse_transactions', 'recipient_name')) {
                $table->string('recipient_name', 150)->nullable()->after('note');
            }
        });
    }

    public function down(): void
    {
        Schema::table('caisse_transactions', function (Blueprint $table) {
            if (Schema::hasColumn('caisse_transactions', 'recipient_name')) {
                $table->dropColumn('recipient_name');
            }
        });
    }
};
