<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Kendaraan;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerTransactionHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_filter_transaction_history(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $mekanikA = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
            'name' => 'Mekanik A',
        ]);

        $mekanikB = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
            'name' => 'Mekanik B',
        ]);

        $serviceA = $this->makeService($mekanikA);
        $serviceB = $this->makeService($mekanikB);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 100000,
            'keterangan' => 'TX-A',
            'tanggal' => '2026-07-01',
            'service_id' => $serviceA->id,
            'created_by' => $mekanikA->id,
        ]);

        Transaction::create([
            'tipe' => 'pengeluaran',
            'nominal' => 50000,
            'keterangan' => 'TX-B',
            'tanggal' => '2026-07-02',
            'service_id' => $serviceB->id,
            'created_by' => $mekanikB->id,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 250000,
            'keterangan' => 'TX-VOID',
            'tanggal' => '2026-07-02',
            'created_by' => $mekanikA->id,
            'is_void' => true,
            'voided_by' => $owner->id,
            'void_reason' => 'Salah input',
            'voided_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get('/admin/owner-transaction-history?date_from=2026-07-02&type=pengeluaran&mekanik_id=' . $mekanikB->id)
            ->assertOk()
            ->assertSee('Unduh XLSX')
            ->assertSee('TX-B')
            ->assertDontSee('TX-A')
            ->assertDontSee('TX-VOID');
    }

    public function test_owner_can_explicitly_show_voided_transactions(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 250000,
            'keterangan' => 'TX-VOID',
            'tanggal' => '2026-07-02',
            'created_by' => $owner->id,
            'is_void' => true,
            'voided_by' => $owner->id,
            'void_reason' => 'Salah input',
            'voided_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get('/admin/owner-transaction-history?show_voided=1')
            ->assertOk()
            ->assertSee('TX-VOID')
            ->assertSee('Salah input');
    }

    public function test_owner_can_export_filtered_transaction_history_to_csv(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $mekanikA = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
            'name' => 'Mekanik A',
        ]);

        $mekanikB = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
            'name' => 'Mekanik B',
        ]);

        $serviceA = $this->makeService($mekanikA);
        $serviceB = $this->makeService($mekanikB);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 100000,
            'keterangan' => 'TX-A',
            'tanggal' => '2026-07-01',
            'service_id' => $serviceA->id,
            'created_by' => $mekanikA->id,
        ]);

        Transaction::create([
            'tipe' => 'pengeluaran',
            'nominal' => 50000,
            'keterangan' => 'TX-B',
            'tanggal' => '2026-07-02',
            'service_id' => $serviceB->id,
            'created_by' => $mekanikB->id,
            'approval_status' => 'approved',
        ]);

        $this->actingAs($owner);

        $response = $this->get(route('owner.transactions.export', [
            'date_from' => '2026-07-02',
            'type' => 'pengeluaran',
            'mekanik_id' => $mekanikB->id,
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $response->assertSee('Tanggal,Tipe,"Nominal (Rp)",Keterangan,Mekanik,Dibatalkan,"Alasan Pembatalan"', false);
        $response->assertSee('Pengeluaran', false);
        $response->assertSee('Rp 50.000', false);
        $response->assertSee('Tidak', false);
        $response->assertDontSee('TX-A');
    }

    public function test_owner_can_export_filtered_transaction_history_to_xlsx(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
            'name' => 'Mekanik A',
        ]);

        $service = $this->makeService($mekanik);

        Transaction::create([
            'tipe' => 'pengeluaran',
            'nominal' => 50000,
            'keterangan' => 'TX-XLSX',
            'tanggal' => '2026-07-02',
            'service_id' => $service->id,
            'created_by' => $mekanik->id,
            'approval_status' => 'approved',
        ]);

        $this->actingAs($owner);

        $response = $this->get(route('owner.transactions.export', [
            'date_from' => '2026-07-02',
            'type' => 'pengeluaran',
            'format' => 'xlsx',
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->assertHeader('content-disposition', 'attachment; filename=owner-transaction-history.xlsx');
        $this->assertStringStartsWith('PK', $response->getContent());
    }

    public function test_page_is_owner_only_and_read_only(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get('/admin/owner-transaction-history')
            ->assertForbidden();

        $this->get(route('owner.transactions.export'))
            ->assertForbidden();
    }

    private function makeService(User $mekanik): Service
    {
        $customer = Customer::create([
            'name' => 'Budi',
            'phone' => fake()->numerify('08##########'),
            'address' => 'Jl. Bengkel 1',
        ]);

        $kendaraan = Kendaraan::create([
            'customer_id' => $customer->id,
            'jenis' => 'motor',
            'merk' => 'Honda',
            'model' => 'Beat',
            'plat_nomor' => fake()->bothify('B #### ??'),
            'tahun' => 2024,
            'odometer_terakhir' => 1200,
        ]);

        return Service::create([
            'kendaraan_id' => $kendaraan->id,
            'mekanik_id' => $mekanik->id,
            'tanggal' => now()->toDateString(),
            'keluhan' => 'Test',
            'status' => 'submitted',
            'odometer_saat_service' => 1500,
            'total_biaya' => 50000,
        ]);
    }
}
