<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_reminder_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('vehicle_type', 20)->nullable();
            $table->unsignedInteger('days_interval')->nullable();
            $table->unsignedInteger('km_interval')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_reminder_rules');
    }
};
