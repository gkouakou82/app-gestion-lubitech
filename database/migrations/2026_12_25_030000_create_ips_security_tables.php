<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('security_events')) {
            Schema::create('security_events', function (Blueprint $table) {
                $table->id();
                $table->string('ip_address', 45)->index();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('event_type', 60)->index();
                $table->string('severity', 20)->default('medium')->index();
                $table->string('method', 10)->default('GET');
                $table->string('path', 255);
                $table->string('user_agent', 255)->nullable();
                $table->text('details')->nullable();
                $table->boolean('blocked')->default(false)->index();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }

        if (! Schema::hasTable('blocked_ips')) {
            Schema::create('blocked_ips', function (Blueprint $table) {
                $table->id();
                $table->string('ip_address', 45)->unique();
                $table->string('reason', 255);
                $table->unsignedInteger('strikes')->default(1);
                $table->timestamp('blocked_until')->nullable()->index();
                $table->foreignId('blocked_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_ips');
        Schema::dropIfExists('security_events');
    }
};
