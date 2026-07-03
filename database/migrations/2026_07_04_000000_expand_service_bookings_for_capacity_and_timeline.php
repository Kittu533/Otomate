<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_bookings', function (Blueprint $table) {
            $table->string('booking_code')->nullable()->unique()->after('id');
            $table->foreignId('reviewed_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            $table->text('review_note')->nullable()->after('reviewed_at');
            $table->foreignId('assigned_mekanik_id')->nullable()->after('review_note')->constrained('users')->nullOnDelete();
            $table->unsignedInteger('confirmed_capacity_snapshot')->nullable()->after('assigned_mekanik_id');
            $table->timestamp('check_in_at')->nullable()->after('confirmed_capacity_snapshot');
            $table->timestamp('inspection_at')->nullable()->after('check_in_at');
            $table->timestamp('started_at')->nullable()->after('inspection_at');
            $table->timestamp('ready_at')->nullable()->after('started_at');
            $table->timestamp('completed_at')->nullable()->after('ready_at');
        });
    }

    public function down(): void
    {
        Schema::table('service_bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropConstrainedForeignId('assigned_mekanik_id');
            $table->dropUnique(['booking_code']);
            $table->dropColumn([
                'booking_code',
                'reviewed_at',
                'review_note',
                'confirmed_capacity_snapshot',
                'check_in_at',
                'inspection_at',
                'started_at',
                'ready_at',
                'completed_at',
            ]);
        });
    }
};
