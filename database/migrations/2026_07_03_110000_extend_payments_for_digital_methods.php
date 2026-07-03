<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE payments MODIFY metode VARCHAR(30)');
        }

        Schema::table('payments', function (Blueprint $table) {
            $table->string('provider', 100)->nullable()->after('metode');
            $table->string('reference', 100)->nullable()->after('provider');
            $table->string('sync_status', 20)->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['provider', 'reference', 'sync_status']);
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE payments MODIFY metode ENUM('cash','transfer','qris_statis')");
        }
    }
};
