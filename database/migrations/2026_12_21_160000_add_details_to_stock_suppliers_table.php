<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_suppliers', function (Blueprint $table) {
            if (! Schema::hasColumn('stock_suppliers', 'activity_domain')) {
                $table->string('activity_domain', 255)->nullable()->after('name');
            }
            if (! Schema::hasColumn('stock_suppliers', 'secondary_phone')) {
                $table->string('secondary_phone', 180)->nullable()->after('phone');
            }
            if (! Schema::hasColumn('stock_suppliers', 'secondary_email')) {
                $table->string('secondary_email', 255)->nullable()->after('email');
            }
        });
    }

    public function down(): void
    {
        Schema::table('stock_suppliers', function (Blueprint $table) {
            $cols = array_filter(
                ['activity_domain', 'secondary_phone', 'secondary_email'],
                fn (string $col) => Schema::hasColumn('stock_suppliers', $col)
            );
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
