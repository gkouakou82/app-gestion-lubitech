<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('approvisionnements', function (Blueprint $table) {
            $table->string('bank_name', 120)->nullable()->after('mode');
            $table->string('cheque_number', 80)->nullable()->after('bank_name');
        });
    }

    public function down(): void
    {
        Schema::table('approvisionnements', function (Blueprint $table) {
            $table->dropColumn(['bank_name', 'cheque_number']);
        });
    }
};
