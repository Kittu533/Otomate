<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Kategori;
use App\Models\Kendaraan;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceDetail;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ZipArchive;
use Tests\TestCase;

class OwnerTrendExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_export_trend_csv_with_period_and_date_filters(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $kategori = Kategori::create([
            'name' => 'Sparepart',
            'tipe' => 'produk',
        ]);

        $barang = Product::create([
            'kategori_id' => $kategori->id,
            'name' => 'Oli Mesin',
            'harga' => 75000,
            'satuan' => 'botol',
            'tipe' => 'barang',
        ]);

        $serviceYesterday = $this->makeService($mekanik, 200000, now()->subDay()->toDateString());

        ServiceDetail::create([
            'service_id' => $serviceYesterday->id,
            'product_id' => $barang->id,
            'qty' => 2,
            'harga_satuan' => 75000,
            'hpp_snapshot' => 40000,
            'subtotal' => 150000,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 200000,
            'keterangan' => 'TX-YESTERDAY',
            'tanggal' => $serviceYesterday->tanggal,
            'service_id' => $serviceYesterday->id,
            'created_by' => $mekanik->id,
        ]);

        $serviceToday = $this->makeService($mekanik, 150000, now()->toDateString());

        ServiceDetail::create([
            'service_id' => $serviceToday->id,
            'product_id' => $barang->id,
            'qty' => 1,
            'harga_satuan' => 75000,
            'hpp_snapshot' => 50000,
            'subtotal' => 75000,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 150000,
            'keterangan' => 'TX-TODAY',
            'tanggal' => $serviceToday->tanggal,
            'service_id' => $serviceToday->id,
            'created_by' => $mekanik->id,
        ]);

        $this->actingAs($owner);

        $response = $this->get(route('owner.trends.export', [
            'period' => 'daily_7',
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $response->assertSee('Laporan Tren Owner', false);
        $response->assertSee('Pendapatan', false);
        $response->assertSee('Margin', false);
        $response->assertSee('Rata-rata Tiket', false);
        $response->assertSee('Rp 150.000', false);
        $response->assertSee('Rp 100.000', false);
        $response->assertDontSee('TX-YESTERDAY');
        $response->assertDontSee('Rp 200.000');
    }

    public function test_owner_can_export_trend_xlsx_with_period_and_date_filters(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $kategori = Kategori::create([
            'name' => 'Sparepart',
            'tipe' => 'produk',
        ]);

        $barang = Product::create([
            'kategori_id' => $kategori->id,
            'name' => 'Oli Mesin',
            'harga' => 75000,
            'satuan' => 'botol',
            'tipe' => 'barang',
        ]);

        $serviceToday = $this->makeService($mekanik, 150000, now()->toDateString());

        ServiceDetail::create([
            'service_id' => $serviceToday->id,
            'product_id' => $barang->id,
            'qty' => 1,
            'harga_satuan' => 75000,
            'hpp_snapshot' => 50000,
            'subtotal' => 75000,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 150000,
            'keterangan' => 'TX-TODAY',
            'tanggal' => $serviceToday->tanggal,
            'service_id' => $serviceToday->id,
            'created_by' => $mekanik->id,
        ]);

        $this->actingAs($owner);

        $response = $this->get(route('owner.trends.export', [
            'period' => 'daily_7',
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'format' => 'xlsx',
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->assertHeader('content-disposition', 'attachment; filename=owner-trend-report.xlsx');
        $this->assertStringStartsWith('PK', $response->getContent());

        $entries = $this->xlsxEntries($response->getContent());

        $this->assertStringContainsString('Ringkasan', $entries['xl/workbook.xml']);
        $this->assertStringContainsString('Detail Tren', $entries['xl/workbook.xml']);
        $this->assertStringContainsString('Pendapatan', $entries['xl/worksheets/sheet1.xml']);
        $this->assertStringContainsString('Rp 150.000', $entries['xl/worksheets/sheet1.xml']);
    }

    public function test_trend_export_route_is_owner_only(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('owner.trends.export'))
            ->assertForbidden();
    }

    private function makeService(User $mekanik, int $totalBiaya, string $tanggal): Service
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
