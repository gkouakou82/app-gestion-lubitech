<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('app_name', 100)->default('IMPRODEV');
            $table->string('company_tagline', 160)->nullable()->default('Gestion commerciale');
            $table->string('company_email')->nullable();
            $table->string('company_phone', 60)->nullable();
            $table->string('company_address', 255)->nullable();
            $table->decimal('default_tax_rate', 5, 2)->default(18);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
