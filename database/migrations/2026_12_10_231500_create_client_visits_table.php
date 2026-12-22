<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('visit_date');
            $table->string('client_type', 30);
            $table->string('interlocutor_name', 120);
            $table->string('interlocutor_phone', 60)->nullable();
            $table->string('interlocutor_role', 120)->nullable();
            $table->string('motif', 60);
            $table->string('motif_other', 255)->nullable();
            $table->text('report');
            $table->string('offer_status', 40)->default('pas_offre');
            $table->date('next_action_date')->nullable();
            $table->string('next_action_note', 255)->nullable();
            $table->string('location_type', 30)->default('sur_place');
            $table->boolean('is_validated')->default(false);
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->index(['visit_date', 'user_id']);
            $table->index(['client_type', 'offer_status']);
            $table->index('next_action_date');
        });

        if (! Schema::hasColumn('permissions', 'peut_valider')) {
            Schema::table('permissions', function (Blueprint $table) {
                $table->boolean('peut_valider')->default(false)->after('peut_supprimer');
            });

            DB::table('permissions')
                ->where('peut_supprimer', true)
                ->update(['peut_valider' => true]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('permissions', 'peut_valider')) {
            Schema::table('permissions', function (Blueprint $table) {
                $table->dropColumn('peut_valider');
            });
        }

        Schema::dropIfExists('client_visits');
    }
};
