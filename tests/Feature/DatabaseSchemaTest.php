<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_mvp_tables_exist(): void
    {
        foreach ([
            'users',
            'customers',
            'kendaraans',
            'kategoris',
            'products',
            'stoks',
            'stok_movements',
            'suppliers',
            'purchase_orders',
            'purchase_order_items',
            'service_reminder_rules',
            'service_reminders',
            'service_bookings',
            'service_reviews',
            'services',
            'service_details',
            'payments',
            'transactions',
            'audit_logs',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
        }
    }

    public function test_service_bookings_table_has_capacity_and_timeline_columns(): void
    {
        foreach ([
            'booking_code',
            'reviewed_by',
            'reviewed_at',
            'review_note',
            'assigned_mekanik_id',
            'confirmed_capacity_snapshot',
            'check_in_at',
            'inspection_at',
            'started_at',
            'ready_at',
            'completed_at',
        ] as $column) {
            $this->assertTrue(
                Schema::hasColumn('service_bookings', $column),
                "Missing service_bookings column: {$column}",
            );
        }
    }
}
