<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_settings', function (Blueprint $table) {
            $table->id();
            $table->string('prefix_article', 20)->default('ART');
            $table->string('prefix_entree', 20)->default('BE');
            $table->string('prefix_sortie', 20)->default('BS');
            $table->string('prefix_retour', 20)->default('BR');
            $table->string('prefix_inventaire', 20)->default('INV');
            $table->string('prefix_transfert', 20)->default('TR');
            $table->unsignedInteger('default_min_threshold')->default(5);
            $table->boolean('require_validation_entree')->default(true);
            $table->boolean('require_validation_sortie')->default(true);
            $table->boolean('require_validation_retour')->default(true);
            $table->boolean('require_validation_inventaire')->default(true);
            $table->json('custom_units')->nullable();
            $table->json('entry_motifs')->nullable();
            $table->json('exit_motifs')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('stock_categories')->nullOnDelete();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->boolean('is_archived')->default(false);
            $table->timestamps();

            $table->index(['parent_id', 'is_archived']);
        });

        Schema::create('stock_locations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('code', 30)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('stock_suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 180);
            $table->string('contact_name', 120)->nullable();
            $table->string('phone', 60)->nullable();
            $table->string('whatsapp', 60)->nullable();
            $table->string('email')->nullable();
            $table->string('address', 255)->nullable();
            $table->text('products_supplied')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('stock_articles', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 60)->unique();
            $table->string('barcode', 100)->nullable()->unique();
            $table->string('name', 200);
            $table->string('photo_path')->nullable();
            $table->foreignId('category_id')->nullable()->constrained('stock_categories')->nullOnDelete();
            $table->foreignId('subcategory_id')->nullable()->constrained('stock_categories')->nullOnDelete();
            $table->string('brand', 100)->nullable();
            $table->text('description')->nullable();
            $table->string('packaging', 100)->nullable();
            $table->string('unit', 40)->default('Pièce');
            $table->integer('initial_quantity')->default(0);
            $table->integer('available_quantity')->default(0);
            $table->integer('quarantine_quantity')->default(0);
            $table->integer('min_threshold')->default(5);
            $table->decimal('purchase_price', 15, 2)->default(0);
            $table->decimal('average_cost', 15, 2)->default(0);
            $table->decimal('sale_price', 15, 2)->nullable();
            $table->foreignId('supplier_id')->nullable()->constrained('stock_suppliers')->nullOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('stock_locations')->nullOnDelete();
            $table->date('recorded_at')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('actif')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['category_id', 'status']);
            $table->index(['available_quantity', 'min_threshold']);
        });

        Schema::create('stock_entries', function (Blueprint $table) {
            $table->id();
            $table->string('number', 60)->unique();
            $table->date('entry_date')->index();
            $table->foreignId('supplier_id')->nullable()->constrained('stock_suppliers')->nullOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('stock_locations')->nullOnDelete();
            $table->string('po_reference', 120)->nullable();
            $table->string('invoice_reference', 120)->nullable();
            $table->string('delivery_note_reference', 120)->nullable();
            $table->string('motif', 80)->default('Achat');
            $table->string('received_by', 120)->nullable();
            $table->string('attachment_path')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 25)->default('en_attente')->index();
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_entry_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_entry_id')->constrained('stock_entries')->cascadeOnDelete();
            $table->foreignId('article_id')->constrained('stock_articles')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('line_total', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('stock_exits', function (Blueprint $table) {
            $table->id();
            $table->string('number', 60)->unique();
            $table->date('exit_date')->index();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('beneficiary', 160)->nullable();
            $table->string('project_name', 160)->nullable();
            $table->string('po_reference', 120)->nullable();
            $table->foreignId('location_id')->nullable()->constrained('stock_locations')->nullOnDelete();
            $table->string('motif', 80)->default('Vente');
            $table->string('requested_by', 120)->nullable();
            $table->string('authorized_by', 120)->nullable();
            $table->string('received_by', 120)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 25)->default('en_attente')->index();
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_exit_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_exit_id')->constrained('stock_exits')->cascadeOnDelete();
            $table->foreignId('article_id')->constrained('stock_articles')->restrictOnDelete();
            $table->integer('available_before')->default(0);
            $table->unsignedInteger('quantity_requested');
            $table->unsignedInteger('quantity_issued');
            $table->integer('available_after')->default(0);
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->decimal('line_total', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('stock_returns', function (Blueprint $table) {
            $table->id();
            $table->string('number', 60)->unique();
            $table->date('return_date')->index();
            $table->string('return_type', 40);
            $table->string('initial_reference', 120)->nullable();
            $table->foreignId('article_id')->constrained('stock_articles')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('condition', 30)->default('bon_etat');
            $table->string('motif', 255);
            $table->string('responsible_name', 120)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 25)->default('en_attente')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_inventories', function (Blueprint $table) {
            $table->id();
            $table->string('number', 60)->unique();
            $table->date('inventory_date')->index();
            $table->string('responsible_name', 120);
            $table->foreignId('location_id')->nullable()->constrained('stock_locations')->nullOnDelete();
            $table->string('scope', 20)->default('complet');
            $table->text('notes')->nullable();
            $table->string('status', 25)->default('en_attente')->index();
            $table->decimal('total_variance_value', 15, 2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_inventory_id')->constrained('stock_inventories')->cascadeOnDelete();
            $table->foreignId('article_id')->constrained('stock_articles')->restrictOnDelete();
            $table->integer('theoretical_quantity')->default(0);
            $table->integer('physical_quantity')->default(0);
            $table->integer('variance')->default(0);
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->decimal('variance_value', 15, 2)->default(0);
            $table->string('reason', 255)->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('number', 60)->unique();
            $table->date('transfer_date')->index();
            $table->foreignId('article_id')->constrained('stock_articles')->restrictOnDelete();
            $table->foreignId('from_location_id')->nullable()->constrained('stock_locations')->nullOnDelete();
            $table->foreignId('to_location_id')->constrained('stock_locations')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->text('notes')->nullable();
            $table->string('status', 25)->default('valide');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->timestamp('movement_date')->useCurrent()->index();
            $table->string('type', 40)->index();
            $table->string('document_number', 60)->index();
            $table->foreignId('article_id')->constrained('stock_articles')->restrictOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('stock_locations')->nullOnDelete();
            $table->integer('quantity_before')->default(0);
            $table->integer('quantity_change')->default(0);
            $table->integer('quantity_after')->default(0);
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('motif', 255)->nullable();
            $table->string('status', 25)->default('valide');
            $table->string('reference_type', 60)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['article_id', 'movement_date']);
        });

        Schema::create('stock_user_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('stock_profile', 30)->default('utilisateur');
            $table->boolean('can_view')->default(true);
            $table->boolean('can_create')->default(false);
            $table->boolean('can_edit')->default(false);
            $table->boolean('can_validate')->default(false);
            $table->boolean('can_print')->default(true);
            $table->boolean('can_export')->default(false);
            $table->boolean('can_view_financials')->default(false);
            $table->boolean('can_manage_settings')->default(false);
            $table->timestamps();
        });

        // Seed initial stock settings and default location/categories
        DB::table('stock_settings')->insert([
            'prefix_article' => 'ART',
            'prefix_entree' => 'BE',
            'prefix_sortie' => 'BS',
            'prefix_retour' => 'BR',
            'prefix_inventaire' => 'INV',
            'prefix_transfert' => 'TR',
            'default_min_threshold' => 5,
            'require_validation_entree' => true,
            'require_validation_sortie' => true,
            'require_validation_retour' => true,
            'require_validation_inventaire' => true,
            'custom_units' => json_encode(['Pièce', 'Carton', 'Boîte', 'Litre', 'Kilogramme', 'Bidon', 'Fût', 'Rouleau', 'Mètre', 'Ensemble']),
            'entry_motifs' => json_encode(['Achat', 'Retour client', 'Retour de matériel', 'Régularisation']),
            'exit_motifs' => json_encode(['Vente', 'Livraison', 'Utilisation interne', 'Projet', 'Perte', 'Détérioration']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('stock_locations')->insert([
            ['name' => 'Magasin Principal', 'code' => 'MAG-01', 'description' => 'Entrepôt principal LUBITECH', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Zone Quarantaine / SAV', 'code' => 'SAV-01', 'description' => 'Articles défectueux ou en attente d’expertise', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('stock_categories')->insert([
            ['name' => 'Lubrifiants & Huiles', 'description' => 'Huiles moteurs, hydrauliques et graisses', 'is_archived' => false, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Pièces & Filtres', 'description' => 'Filtres, joints et pièces détachées', 'is_archived' => false, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Équipements & Outillage', 'description' => 'Matériel technique et consommables', 'is_archived' => false, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_user_permissions');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('stock_inventory_items');
        Schema::dropIfExists('stock_inventories');
        Schema::dropIfExists('stock_returns');
        Schema::dropIfExists('stock_exit_items');
        Schema::dropIfExists('stock_exits');
        Schema::dropIfExists('stock_entry_items');
        Schema::dropIfExists('stock_entries');
        Schema::dropIfExists('stock_articles');
        Schema::dropIfExists('stock_suppliers');
        Schema::dropIfExists('stock_locations');
        Schema::dropIfExists('stock_categories');
        Schema::dropIfExists('stock_settings');
    }
};
