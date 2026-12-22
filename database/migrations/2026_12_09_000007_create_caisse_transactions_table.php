<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('caisse_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caisse_id')->constrained('caisses')->restrictOnDelete();
            $table->foreignId('categorie_caisse_id')->nullable()->constrained('categories_caisse')->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('devis_id')->nullable()->unique()->constrained('devis')->restrictOnDelete();
            $table->string('type');
            $table->decimal('amount', 15, 2);
            $table->string('mode')->nullable();
            $table->date('transaction_date')->index();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['caisse_id', 'type', 'transaction_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('caisse_transactions');
    }
};
