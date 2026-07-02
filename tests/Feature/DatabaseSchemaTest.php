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
