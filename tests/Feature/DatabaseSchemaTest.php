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
}
