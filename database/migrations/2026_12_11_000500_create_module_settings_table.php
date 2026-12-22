<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('module_settings', function (Blueprint $table) {
            $table->id();
            $table->string('module_key', 40)->unique();
            $table->string('label', 120);
            $table->string('description', 255)->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->unsignedTinyInteger('sort_order')->default(1);
            $table->json('config')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('module_settings');
    }
};
