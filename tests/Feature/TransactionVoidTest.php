<?php

namespace Tests\Feature;

use App\Filament\Resources\Transactions\Pages\ListTransactions;
use App\Models\Customer;
use App\Models\Kendaraan;
use App\Models\Kategori;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceDetail;
use App\Models\Stok;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TransactionVoidTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_void_service_transaction_and_restore_stock(): void
    {
        [$transaction, $stok] = $this->makeServiceTransaction();

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        Livewire::test(ListTransactions::class)
            ->callTableAction('void', $transaction, [
                'void_reason' => 'Salah input nominal',
            ])
            ->assertHasNoFormErrors();

        $transaction->refresh();
        $stok->refresh();

        $this->assertTrue($transaction->is_void);
        $this->assertSame($admin->id, $transaction->voided_by);
        $this->assertSame('Salah input nominal', $transaction->void_reason);
        $this->assertSame(5, $stok->jumlah);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'transaction.voided',
            'subject_type' => 'Transaction',
            'subject_id' => $transaction->id,
        ]);
    }

    public function test_owner_can_void_transaction(): void
    {
        [$transaction] = $this->makeServiceTransaction();

        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $this->actingAs($owner);

        Livewire::test(ListTransactions::class)
            ->callTableAction('void', $transaction, [
                'void_reason' => 'Customer batal',
            ])
            ->assertHasNoFormErrors();

        $transaction->refresh();

        $this->assertTrue($transaction->is_void);
        $this->assertSame($owner->id, $transaction->voided_by);
    }

    public function test_mekanik_cannot_access_transaction_resource(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $this->actingAs($mekanik)
            ->get('/admin/transactions')
            ->assertForbidden();
    }

    public function test_double_void_is_rejected_and_stock_not_restored_twice(): void
    {
        [$transaction, $stok] = $this->makeServiceTransaction();

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        Livewire::test(ListTransactions::class)
            ->callTableAction('void', $transaction, [
                'void_reason' => 'Test void',
            ])
            ->assertHasNoFormErrors();

        $stok->refresh();
        $this->assertSame(5, $stok->jumlah);

        Livewire::test(ListTransactions::class)
            ->callTableAction('void', $transaction->fresh(), [
                'void_reason' => 'Dibatalkan lagi',
            ])
            ->assertHasFormErrors([
                'void_reason',
            ]);

        $stok->refresh();
        $this->assertSame(5, $stok->jumlah);
    }

    public function test_voided_transaction_is_excluded_from_default_non_void_query(): void
    {
        [$transaction] = $this->makeServiceTransaction();

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        Livewire::test(ListTransactions::class)
            ->callTableAction('void', $transaction, [
                'void_reason' => 'Exclude from report',
            ]);

        $this->assertSame(
            0,
            Transaction::query()->where('is_void', false)->count(),
        );
    }

    /**
     * @return array{0: Transaction, 1: Stok}
     */
    private function makeServiceTransaction(): array
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $customer = Customer::create([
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

        $kategoriJasa = Kategori::create([
            'name' => 'Jasa ' . fake()->unique()->word(),
            'tipe' => 'jasa',
        ]);

        $kategoriProduk = Kategori::create([
            'name' => 'Produk ' . fake()->unique()->word(),
            'tipe' => 'produk',
        ]);

        $jasa = Product::create([
            'kategori_id' => $kategoriJasa->id,
            'name' => 'Tune Up',
            'harga' => 50000,
            'satuan' => 'paket',
            'tipe' => 'jasa',
        ]);

        $barang = Product::create([
            'kategori_id' => $kategoriProduk->id,
            'name' => 'Oli Mesin',
            'harga' => 75000,
            'satuan' => 'botol',
            'tipe' => 'barang',
        ]);

        $stok = Stok::create([
            'product_id' => $barang->id,
            'jumlah' => 5,
            'satuan' => 'botol',
            'minimum_threshold' => 0,
        ]);

        $service = Service::create([
            'kendaraan_id' => $kendaraan->id,
            'mekanik_id' => $mekanik->id,
            'tanggal' => now()->toDateString(),
            'keluhan' => 'Servis dan ganti oli',
            'status' => 'submitted',
            'odometer_saat_service' => 1500,
            'total_biaya' => 125000,
        ]);

        ServiceDetail::create([
            'service_id' => $service->id,
            'product_id' => $jasa->id,
            'qty' => 1,
            'harga_satuan' => 50000,
            'subtotal' => 50000,
        ]);

        ServiceDetail::create([
            'service_id' => $service->id,
            'product_id' => $barang->id,
            'qty' => 2,
            'harga_satuan' => 75000,
            'subtotal' => 75000,
        ]);

        app(\App\Services\StokService::class)->deduct($barang, 2);
        $stok->refresh();

        $payment = Payment::create([
            'service_id' => $service->id,
            'metode' => 'cash',
            'jumlah' => 125000,
            'tanggal' => now()->toDateString(),
            'status' => 'lunas',
        ]);

        $transaction = Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 125000,
            'keterangan' => 'Pembayaran servis #' . $service->id,
            'tanggal' => now()->toDateString(),
            'service_id' => $service->id,
            'payment_id' => $payment->id,
            'created_by' => $mekanik->id,
        ]);

        return [$transaction, $stok];
    }
}
