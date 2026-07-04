<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('service_details', function (Blueprint $table) {
            $table->foreign('service_id')->references('id')->on('services')->cascadeOnDelete();
            $table->foreign('product_id')->references('id')->on('products')->restrictOnDelete();
        });

        Schema::table('stok_movements', function (Blueprint $table) {
            $table->foreign('stok_id')->references('id')->on('stoks')->cascadeOnDelete();
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreign('service_id')->references('id')->on('services')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['service_id']);
        });

        Schema::table('stok_movements', function (Blueprint $table) {
            $table->dropForeign(['stok_id']);
            $table->dropForeign(['product_id']);
        });

        Schema::table('service_details', function (Blueprint $table) {
            $table->dropForeign(['service_id']);
            $table->dropForeign(['product_id']);
        });
    }
};
