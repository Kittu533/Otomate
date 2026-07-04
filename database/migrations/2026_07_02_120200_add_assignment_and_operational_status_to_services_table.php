<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->foreignId('assigned_mekanik_id')->nullable()->after('mekanik_id')->constrained('users')->nullOnDelete();
            $table->string('operational_status', 20)->default('queued')->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_mekanik_id');
            $table->dropColumn('operational_status');
        });
    }
};
