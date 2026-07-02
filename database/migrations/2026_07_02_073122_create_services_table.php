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
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kendaraan_id')->constrained('kendaraans')->restrictOnDelete();
            $table->foreignId('mekanik_id')->constrained('users')->restrictOnDelete();
            $table->date('tanggal');
            $table->string('keluhan', 1000);
            $table->string('status', 30)->default('draft');
            $table->unsignedInteger('odometer_saat_service')->nullable();
            $table->decimal('total_biaya', 15, 2)->default(0);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
