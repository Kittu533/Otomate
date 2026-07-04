<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Kendaraan;
use App\Models\Kategori;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceDetail;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentAndInvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_mekanik_can_record_payment_and_create_income_transaction(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $service = $this->makeSubmittedService($mekanik);

        $this->actingAs($mekanik)
            ->post(route('mekanik.payments.store'), [
                'service_id' => $service->id,
                'metode' => 'cash',
                'jumlah' => 125000,
                'status' => 'lunas',
            ])
            ->assertRedirect(route('mekanik.invoices.show', $service));

        $payment = Payment::query()->firstOrFail();
        $transaction = Transaction::query()->firstOrFail();

        $this->assertSame($service->id, $payment->service_id);
        $this->assertSame('cash', $payment->metode);
        $this->assertSame('125000.00', (string) $payment->jumlah);

        $this->assertSame('pemasukan', $transaction->tipe);
        $this->assertSame('125000.00', (string) $transaction->nominal);
        $this->assertSame($service->id, $transaction->service_id);
        $this->assertSame($payment->id, $transaction->payment_id);
        $this->assertSame($mekanik->id, $transaction->created_by);

        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $mekanik->id,
            'action' => 'payment.recorded',
            'subject_type' => 'Payment',
            'subject_id' => $payment->id,
        ]);
    }

    public function test_mekanik_can_record_pending_digital_payment_without_income_transaction(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $service = $this->makeSubmittedService($mekanik);

        $this->actingAs($mekanik)
            ->post(route('mekanik.payments.store'), [
                'service_id' => $service->id,
                'metode' => 'qris_dinamis',
                'provider' => 'midtrans_mock',
                'jumlah' => 125000,
                'status' => 'paid',
            ])
            ->assertRedirect(route('mekanik.invoices.show', $service));

        $payment = Payment::query()->firstOrFail();

        $this->assertSame('qris_dinamis', $payment->metode);
        $this->assertSame('midtrans_mock', $payment->provider);
        $this->assertSame('pending', $payment->status);
        $this->assertSame('pending', $payment->sync_status);
        $this->assertNotNull($payment->reference);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_mekanik_can_sync_pending_digital_payment_to_paid_and_create_income_transaction(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $service = $this->makeSubmittedService($mekanik);

        $payment = Payment::create([
            'service_id' => $service->id,
            'metode' => 'qris_dinamis',
            'provider' => 'midtrans_mock',
            'reference' => 'PAY-123',
            'jumlah' => 125000,
            'tanggal' => now()->toDateString(),
            'status' => 'pending',
            'sync_status' => 'pending',
        ]);

        $this->actingAs($mekanik)
            ->post(route('mekanik.payments.sync', $payment), [
                'status' => 'paid',
            ])
            ->assertRedirect(route('mekanik.invoices.show', $service));

        $payment->refresh();
        $transaction = Transaction::query()->firstOrFail();

        $this->assertSame('paid', $payment->status);
        $this->assertSame('paid', $payment->sync_status);
        $this->assertSame($payment->id, $transaction->payment_id);
        $this->assertSame($service->id, $transaction->service_id);
        $this->assertSame('125000.00', (string) $transaction->nominal);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $mekanik->id,
            'action' => 'payment.synced',
            'subject_type' => 'Payment',
            'subject_id' => $payment->id,
        ]);
    }

    public function test_paid_payment_finalizes_ready_for_pickup_service(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $service = $this->makeSubmittedService($mekanik, 'ready_for_pickup');

        $payment = Payment::create([
            'service_id' => $service->id,
            'metode' => 'qris_dinamis',
            'provider' => 'midtrans_mock',
            'reference' => 'PAY-123',
            'jumlah' => 125000,
            'tanggal' => now()->toDateString(),
            'status' => 'pending',
            'sync_status' => 'pending',
        ]);

        $this->actingAs($mekanik)
            ->post(route('mekanik.payments.sync', $payment), [
                'status' => 'paid',
            ])
            ->assertRedirect(route('mekanik.invoices.show', $service));

        $service->refresh();

        $this->assertSame('done', $service->operational_status);
    }

    public function test_ready_for_pickup_transition_finalizes_service_when_payment_is_already_lunas(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $service = $this->makeSubmittedService($mekanik, 'in_progress');

        Payment::create([
            'service_id' => $service->id,
            'metode' => 'cash',
            'jumlah' => 125000,
            'tanggal' => now()->toDateString(),
            'status' => 'lunas',
        ]);

        $this->actingAs($mekanik)
            ->post(route('mekanik.services.update-status', $service), [
                'operational_status' => 'ready_for_pickup',
            ])
            ->assertRedirect(route('mekanik.services.show', $service));

        $service->refresh();

        $this->assertSame('done', $service->operational_status);
    }

    public function test_invoice_page_renders_customer_kendaraan_rows_payment_and_total(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $service = $this->makeSubmittedService($mekanik);

        Payment::create([
            'service_id' => $service->id,
            'metode' => 'transfer',
            'jumlah' => 125000,
            'tanggal' => now()->toDateString(),
            'status' => 'lunas',
        ]);

        $this->actingAs($mekanik)
            ->get(route('mekanik.invoices.show', $service))
            ->assertOk()
            ->assertSee($service->kendaraan->customer->name)
            ->assertSee($service->kendaraan->plat_nomor)
            ->assertSee($service->serviceDetails[0]->product->name)
            ->assertSee($service->serviceDetails[1]->product->name)
            ->assertSee('transfer')
            ->assertSee('125.000');
    }

    public function test_only_mekanik_can_use_payment_workflow(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $service = $this->makeSubmittedService(
            User::factory()->create([
                'role' => 'mekanik',
                'is_active' => true,
            ]),
        );

        $this->actingAs($admin)
            ->get(route('mekanik.payments.create', $service))
            ->assertForbidden();
    }

    public function test_other_mekanik_cannot_access_or_record_payment_for_unassigned_service(): void
    {
        $assignedMekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $otherMekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $service = $this->makeSubmittedService($assignedMekanik, 'ready_for_pickup');

        $this->actingAs($otherMekanik)
            ->get(route('mekanik.payments.create', $service))
            ->assertForbidden();

        $this->actingAs($otherMekanik)
            ->post(route('mekanik.payments.store'), [
                'service_id' => $service->id,
                'metode' => 'cash',
                'jumlah' => 125000,
                'status' => 'lunas',
            ])
            ->assertForbidden();
    }

    private function makeSubmittedService(User $mekanik, string $operationalStatus = 'queued'): Service
    {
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

        $service = Service::create([
            'kendaraan_id' => $kendaraan->id,
            'mekanik_id' => $mekanik->id,
            'assigned_mekanik_id' => $mekanik->id,
            'tanggal' => now()->toDateString(),
            'keluhan' => 'Servis rutin',
            'status' => 'submitted',
            'operational_status' => $operationalStatus,
            'odometer_saat_service' => 1500,
            'total_biaya' => 125000,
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
            'qty' => 1,
            'harga_satuan' => 75000,
            'subtotal' => 75000,
        ]);

        return $service->fresh(['kendaraan.customer', 'serviceDetails.product']);
    }
}
