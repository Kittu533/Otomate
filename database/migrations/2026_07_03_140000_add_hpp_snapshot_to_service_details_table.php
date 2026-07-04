<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_details', function (Blueprint $table) {
            $table->decimal('hpp_snapshot', 15, 2)->default(0)->after('harga_satuan');
        });
    }

    public function down(): void
    {
        Schema::table('service_details', function (Blueprint $table) {
            $table->dropColumn('hpp_snapshot');
        });
    }
};
