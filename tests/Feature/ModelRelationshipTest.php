<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Kategori;
use App\Models\Kendaraan;
use App\Models\Payment;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Service;
use App\Models\Stok;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelRelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_core_model_relationships_are_wired(): void
    {
        $mekanik = User::factory()->create(['role' => 'mekanik']);
        $customerUser = User::factory()->create(['role' => 'customer']);

        $customer = Customer::create([
            'user_id' => $customerUser->id,
            'name' => 'Budi',
            'phone' => '08123456789',
            'address' => 'Jl. Bengkel 1',
        ]);

        $kendaraan = Kendaraan::create([
            'customer_id' => $customer->id,
            'jenis' => 'motor',
            'merk' => 'Honda',
            'model' => 'Beat',
            'plat_nomor' => 'B 1234 CD',
            'tahun' => 2024,
            'odometer_terakhir' => 1200,
        ]);

        $kategori = Kategori::create([
            'name' => 'Oli',
            'tipe' => 'produk',
        ]);

        $product = Product::create([
            'kategori_id' => $kategori->id,
            'name' => 'Oli Mesin',
            'harga' => 75000,
            'satuan' => 'botol',
            'tipe' => 'barang',
        ]);

        $stok = Stok::create([
            'product_id' => $product->id,
            'jumlah' => 10,
            'satuan' => 'botol',
            'minimum_threshold' => 2,
        ]);

        $service = Service::create([
            'kendaraan_id' => $kendaraan->id,
            'mekanik_id' => $mekanik->id,
            'tanggal' => now()->toDateString(),
            'keluhan' => 'Ganti oli',
            'status' => 'draft',
            'odometer_saat_service' => 1250,
            'total_biaya' => 75000,
        ]);

        $payment = Payment::create([
            'service_id' => $service->id,
            'metode' => 'cash',
            'jumlah' => 75000,
            'tanggal' => now()->toDateString(),
            'status' => 'lunas',
        ]);

        $supplier = Supplier::create([
            'name' => 'PT Supplier Oli',
            'is_active' => true,
        ]);

        $purchaseOrder = PurchaseOrder::create([
            'supplier_id' => $supplier->id,
            'tanggal' => now()->toDateString(),
            'status' => 'draft',
        ]);

        $purchaseOrderItem = $purchaseOrder->items()->create([
            'product_id' => $product->id,
            'qty' => 3,
            'harga_beli' => 50000,
        ]);

        $audit = AuditLog::create([
            'actor_user_id' => $mekanik->id,
            'action' => 'service.submitted',
        ]);

        $this->assertTrue($customerUser->customer->is($customer));
        $this->assertTrue($customer->kendaraans->first()->is($kendaraan));
        $this->assertTrue($kendaraan->services->first()->is($service));
        $this->assertTrue($kategori->products->first()->is($product));
        $this->assertTrue($product->stok->is($stok));
        $this->assertTrue($product->purchaseOrderItems->first()->is($purchaseOrderItem));
        $this->assertTrue($service->payments->first()->is($payment));
        $this->assertTrue($supplier->purchaseOrders->first()->is($purchaseOrder));
        $this->assertTrue($mekanik->auditLogs->first()->is($audit));
    }
}
