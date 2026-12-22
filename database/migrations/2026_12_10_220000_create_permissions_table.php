<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('module', 60);
            $table->string('sous_menu', 80);
            $table->boolean('autorise')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'module', 'sous_menu']);
            $table->index(['user_id', 'autorise']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permissions');
    }
};
