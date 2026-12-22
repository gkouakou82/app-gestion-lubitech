<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approvisionnements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caisse_source_id')->nullable()->constrained('caisses')->restrictOnDelete();
            $table->foreignId('caisse_destination_id')->constrained('caisses')->restrictOnDelete();
            $table->string('type');
            $table->decimal('amount', 15, 2);
            $table->date('movement_date')->index();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['caisse_source_id', 'caisse_destination_id', 'movement_date'], 'approvisionnements_caisses_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approvisionnements');
    }
};
