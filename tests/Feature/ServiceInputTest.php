<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Kendaraan;
use App\Models\Kategori;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Service;
use App\Models\ServiceDetail;
use App\Models\Stok;
use App\Models\StokMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceInputTest extends TestCase
{
    use RefreshDatabase;

    public function test_mekanik_can_submit_jasa_only_service(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $kendaraan = $this->makeKendaraan();
        $jasa = $this->makeProduct('jasa', 50000);

        $this->actingAs($mekanik)
            ->post(route('mekanik.services.store'), [
                'kendaraan_id' => $kendaraan->id,
                'keluhan' => 'Servis rutin',
                'odometer_saat_service' => 1500,
                'items' => [
                    [
                        'product_id' => $jasa->id,
                        'qty' => 1,
                    ],
                ],
            ])
            ->assertRedirect();

        $service = Service::query()->firstOrFail();

        $this->assertSame($kendaraan->id, $service->kendaraan_id);
        $this->assertSame($mekanik->id, $service->mekanik_id);
        $this->assertSame('submitted', $service->status);
        $this->assertSame('50000.00', (string) $service->total_biaya);
        $this->assertDatabaseHas('service_details', [
            'service_id' => $service->id,
            'product_id' => $jasa->id,
            'qty' => 1,
        ]);
        $this->assertDatabaseCount('stok_movements', 0);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $mekanik->id,
            'action' => 'service.submitted',
            'subject_type' => 'Service',
            'subject_id' => $service->id,
        ]);
    }

    public function test_mekanik_can_submit_mixed_service_and_deduct_stock(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $kendaraan = $this->makeKendaraan();
        $jasa = $this->makeProduct('jasa', 50000);
        $barang = $this->makeProduct('barang', 75000);

        $stok = Stok::create([
            'product_id' => $barang->id,
            'jumlah' => 5,
            'satuan' => 'botol',
            'minimum_threshold' => 1,
        ]);

        $this->actingAs($mekanik)
            ->post(route('mekanik.services.store'), [
                'kendaraan_id' => $kendaraan->id,
                'keluhan' => 'Ganti oli dan servis',
                'odometer_saat_service' => 1800,
                'items' => [
                    [
                        'product_id' => $jasa->id,
                        'qty' => 1,
                    ],
                    [
                        'product_id' => $barang->id,
                        'qty' => 2,
                    ],
                ],
            ])
            ->assertRedirect();

        $service = Service::query()->firstOrFail();
        $stok->refresh();

        $this->assertSame(3, $stok->jumlah);
        $this->assertSame('200000.00', (string) $service->total_biaya);
        $this->assertSame(2, ServiceDetail::query()->where('service_id', $service->id)->count());
        $this->assertDatabaseHas('stok_movements', [
            'stok_id' => $stok->id,
            'product_id' => $barang->id,
            'qty' => 2,
            'direction' => 'out',
            'reason' => 'service.used',
            'created_by' => $mekanik->id,
        ]);
    }

    public function test_barang_service_detail_captures_hpp_snapshot_from_latest_purchase_order_item(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $kendaraan = $this->makeKendaraan();
        $barang = $this->makeProduct('barang', 75000);

        Stok::create([
            'product_id' => $barang->id,
            'jumlah' => 5,
            'satuan' => 'botol',
            'minimum_threshold' => 1,
        ]);

        $supplier = Supplier::create([
            'name' => 'PT Supplier Oli',
            'is_active' => true,
        ]);

        $purchaseOrder = PurchaseOrder::create([
            'supplier_id' => $supplier->id,
            'tanggal' => now()->subDay()->toDateString(),
            'status' => 'received',
        ]);

        PurchaseOrderItem::create([
            'purchase_order_id' => $purchaseOrder->id,
            'product_id' => $barang->id,
            'qty' => 10,
            'harga_beli' => 40000,
        ]);

        $this->actingAs($mekanik)
            ->post(route('mekanik.services.store'), [
                'kendaraan_id' => $kendaraan->id,
                'keluhan' => 'Ganti oli',
                'odometer_saat_service' => 1800,
                'items' => [
                    [
                        'product_id' => $barang->id,
                        'qty' => 2,
                    ],
                ],
            ])
            ->assertRedirect();

        $detail = ServiceDetail::query()->firstOrFail();

        $this->assertSame('40000.00', (string) $detail->hpp_snapshot);

        PurchaseOrderItem::create([
            'purchase_order_id' => $purchaseOrder->id,
            'product_id' => $barang->id,
            'qty' => 5,
            'harga_beli' => 90000,
        ]);

        $detail->refresh();

        $this->assertSame('40000.00', (string) $detail->hpp_snapshot);
    }

    public function test_insufficient_stock_blocks_all_service_changes(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $kendaraan = $this->makeKendaraan();
        $jasa = $this->makeProduct('jasa', 50000);
        $barang = $this->makeProduct('barang', 75000);

        $stok = Stok::create([
            'product_id' => $barang->id,
            'jumlah' => 1,
            'satuan' => 'botol',
            'minimum_threshold' => 0,
        ]);

        $this->actingAs($mekanik)
            ->from(route('mekanik.services.create'))
            ->post(route('mekanik.services.store'), [
                'kendaraan_id' => $kendaraan->id,
                'keluhan' => 'Butuh 2 botol oli',
                'odometer_saat_service' => 2100,
                'items' => [
                    [
                        'product_id' => $jasa->id,
                        'qty' => 1,
                    ],
                    [
                        'product_id' => $barang->id,
                        'qty' => 2,
                    ],
                ],
            ])
            ->assertRedirect(route('mekanik.services.create'))
            ->assertSessionHasErrors('qty');

        $stok->refresh();

        $this->assertSame(1, $stok->jumlah);
        $this->assertDatabaseCount('services', 0);
        $this->assertDatabaseCount('service_details', 0);
        $this->assertDatabaseCount('stok_movements', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_only_mekanik_can_use_service_workflow(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('mekanik.services.create'))
            ->assertForbidden();
    }

    private function makeKendaraan(): Kendaraan
    {
        $customer = Customer::create([
            'name' => 'Budi',
            'phone' => fake()->numerify('08##########'),
            'address' => 'Jl. Bengkel 1',
        ]);

        return Kendaraan::create([
            'customer_id' => $customer->id,
            'jenis' => 'motor',
            'merk' => 'Honda',
            'model' => 'Beat',
            'plat_nomor' => fake()->bothify('B #### ??'),
            'tahun' => 2024,
            'odometer_terakhir' => 1200,
        ]);
    }

    private function makeProduct(string $tipe, int $harga): Product
    {
        $kategori = Kategori::create([
            'name' => fake()->unique()->word(),
            'tipe' => $tipe === 'barang' ? 'produk' : 'jasa',
        ]);

        return Product::create([
            'kategori_id' => $kategori->id,
            'name' => fake()->unique()->words(2, true),
            'harga' => $harga,
            'satuan' => $tipe === 'barang' ? 'botol' : 'paket',
            'tipe' => $tipe,
        ]);
    }
}
