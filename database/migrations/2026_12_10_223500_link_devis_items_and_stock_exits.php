<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devis_items', function (Blueprint $table) {
            $table->foreignId('stock_article_id')
                ->nullable()
                ->after('product_id')
                ->constrained('stock_articles')
                ->nullOnDelete();
        });

        Schema::table('stock_exits', function (Blueprint $table) {
            $table->foreignId('devis_id')
                ->nullable()
                ->after('client_id')
                ->constrained('devis')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('stock_exits', function (Blueprint $table) {
            $table->dropConstrainedForeignId('devis_id');
        });

        Schema::table('devis_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('stock_article_id');
        });
    }
};
