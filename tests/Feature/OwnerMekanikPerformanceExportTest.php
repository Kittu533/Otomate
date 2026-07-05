<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Kendaraan;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ZipArchive;
use Tests\TestCase;

class OwnerMekanikPerformanceExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_export_filtered_mekanik_performance_to_csv(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $mekanikA = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
            'name' => 'Mekanik-A',
        ]);

        $mekanikB = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
            'name' => 'Mekanik-B',
        ]);

        $oldService = $this->makeService($mekanikA, 100000, now()->subDays(3)->toDateString(), 'done');
        $todayService = $this->makeService($mekanikA, 150000, now()->toDateString(), 'done');
        $otherService = $this->makeService($mekanikB, 200000, now()->toDateString(), 'in_progress');

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 100000,
            'keterangan' => 'TX-OLD',
            'tanggal' => $oldService->tanggal,
            'service_id' => $oldService->id,
            'created_by' => $mekanikA->id,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 150000,
            'keterangan' => 'TX-TODAY-A',
            'tanggal' => $todayService->tanggal,
            'service_id' => $todayService->id,
            'created_by' => $mekanikA->id,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 200000,
            'keterangan' => 'TX-TODAY-B',
            'tanggal' => $otherService->tanggal,
            'service_id' => $otherService->id,
            'created_by' => $mekanikB->id,
        ]);

        $this->actingAs($owner);

        $response = $this->get(route('owner.mekanik-performance.export', [
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $response->assertSee('Laporan Performa Mekanik', false);
        $response->assertSee('Pendapatan', false);
        $response->assertSee('Rata-rata Tiket', false);
        $response->assertSee('Rp 150.000', false);
        $response->assertSee('Rp 200.000', false);
        $response->assertDontSee('Rp 100.000');
    }

    public function test_owner_can_export_filtered_mekanik_performance_to_xlsx(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
            'name' => 'Mekanik-A',
        ]);

        $service = $this->makeService($mekanik, 150000, now()->toDateString(), 'done');

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 150000,
            'keterangan' => 'TX-TODAY-A',
            'tanggal' => $service->tanggal,
            'service_id' => $service->id,
            'created_by' => $mekanik->id,
        ]);

        $this->actingAs($owner);

        $response = $this->get(route('owner.mekanik-performance.export', [
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'format' => 'xlsx',
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->assertHeader('content-disposition', 'attachment; filename=owner-mekanik-performance.xlsx');
        $this->assertStringStartsWith('PK', $response->getContent());

        $entries = $this->xlsxEntries($response->getContent());

        $this->assertStringContainsString('Ringkasan', $entries['xl/workbook.xml']);
        $this->assertStringContainsString('Detail Performa', $entries['xl/workbook.xml']);
        $this->assertStringContainsString('Pendapatan', $entries['xl/worksheets/sheet1.xml']);
        $this->assertStringContainsString('Rp 150.000', $entries['xl/worksheets/sheet1.xml']);
    }

    public function test_mekanik_performance_export_route_is_owner_only(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('owner.mekanik-performance.export'))
            ->assertForbidden();
    }

    private function makeService(User $mekanik, int $totalBiaya, string $tanggal, string $operationalStatus): Service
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
            'tanggal' => $tanggal,
            'keluhan' => 'Test',
            'status' => 'submitted',
            'operational_status' => $operationalStatus,
            'odometer_saat_service' => 1500,
            'total_biaya' => $totalBiaya,
        ]);
    }

    private function xlsxEntries(string $binary): array
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx-test');
        file_put_contents($path, $binary);

        $zip = new ZipArchive();
        $zip->open($path);

        $entries = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            $entries[$name] = $zip->getFromIndex($i);
        }

        $zip->close();
        @unlink($path);

        return $entries;
    }
}
