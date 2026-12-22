<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bons_commande', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();
            $table->foreignId('devis_id')->nullable()->constrained('devis')->nullOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->date('order_date');
            $table->string('reference_client', 255)->nullable();
            $table->string('delai_livraison', 160)->nullable();
            $table->string('mode_paiement', 80)->nullable();
            $table->string('status', 30)->default('brouillon');
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(18);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['order_date', 'status']);
        });

        Schema::create('bon_commande_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bon_commande_id')->constrained('bons_commande')->cascadeOnDelete();
            $table->foreignId('stock_article_id')->nullable()->constrained('stock_articles')->nullOnDelete();
            $table->unsignedInteger('position')->default(1);
            $table->string('description', 255);
            $table->decimal('quantity', 12, 2);
            $table->string('unit', 30)->default('PCE');
            $table->decimal('unit_price', 15, 2);
            $table->decimal('line_total', 15, 2);
            $table->timestamps();
        });

        Schema::create('bons_livraison', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();
            $table->foreignId('devis_id')->nullable()->constrained('devis')->nullOnDelete();
            $table->foreignId('bon_commande_id')->nullable()->constrained('bons_commande')->nullOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->date('delivery_date');
            $table->string('delivery_address', 255)->nullable();
            $table->string('delivered_by', 120)->nullable();
            $table->string('received_by', 120)->nullable();
            $table->string('status', 30)->default('en_preparation');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['delivery_date', 'status']);
        });

        Schema::create('bon_livraison_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bon_livraison_id')->constrained('bons_livraison')->cascadeOnDelete();
            $table->foreignId('stock_article_id')->nullable()->constrained('stock_articles')->nullOnDelete();
            $table->unsignedInteger('position')->default(1);
            $table->string('description', 255);
            $table->decimal('quantity_ordered', 12, 2)->default(0);
            $table->decimal('quantity_delivered', 12, 2)->default(0);
            $table->string('unit', 30)->default('PCE');
            $table->string('observation', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bon_livraison_items');
        Schema::dropIfExists('bons_livraison');
        Schema::dropIfExists('bon_commande_items');
        Schema::dropIfExists('bons_commande');
    }
};
