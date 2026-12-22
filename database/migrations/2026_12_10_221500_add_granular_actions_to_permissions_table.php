<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permissions', function (Blueprint $table) {
            $table->boolean('peut_voir')->default(false)->after('autorise');
            $table->boolean('peut_creer')->default(false)->after('peut_voir');
            $table->boolean('peut_modifier')->default(false)->after('peut_creer');
            $table->boolean('peut_supprimer')->default(false)->after('peut_modifier');
        });

        DB::table('permissions')->update([
            'peut_voir' => DB::raw('autorise'),
            'peut_creer' => DB::raw('autorise'),
            'peut_modifier' => DB::raw('autorise'),
            'peut_supprimer' => false,
        ]);
    }

    public function down(): void
    {
        Schema::table('permissions', function (Blueprint $table) {
            $table->dropColumn(['peut_voir', 'peut_creer', 'peut_modifier', 'peut_supprimer']);
        });
    }
};
