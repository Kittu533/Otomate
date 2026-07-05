<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Kendaraan;
use App\Models\Kategori;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceBooking;
use App\Models\ServiceDetail;
use App\Models\ServiceReminder;
use App\Models\ServiceReminderRule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerSelfServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_see_own_service_history_and_invoice(): void
    {
        [$customerUser, $service] = $this->makeCustomerService('customer-a@example.test');

        $this->actingAs($customerUser)
            ->get(route('customer.services.index'))
            ->assertOk()
            ->assertSee($service->kendaraan->plat_nomor)
            ->assertSee('Servis rutin')
            ->assertSee('Dikerjakan');

        $this->get(route('customer.services.show', $service))
            ->assertOk()
            ->assertSee($service->kendaraan->customer->name)
            ->assertSee($service->serviceDetails[0]->product->name)
            ->assertSee('Dikerjakan');

        $this->get(route('customer.invoices.show', $service))
            ->assertOk()
            ->assertSee('Tunai')
            ->assertSee('125.000');
    }

    public function test_customer_cannot_see_other_customers_data(): void
    {
        [$customerA] = $this->makeCustomerService('customer-a@example.test');
        [, $serviceB] = $this->makeCustomerService('customer-b@example.test');

        $this->actingAs($customerA)
            ->get(route('customer.services.show', $serviceB))
            ->assertForbidden();

        $this->get(route('customer.invoices.show', $serviceB))
            ->assertForbidden();
    }

    public function test_customer_dashboard_shows_own_pending_reminders_only(): void
    {
        [$customerUser, $service] = $this->makeCustomerService('customer-a@example.test');
        [, $serviceOther] = $this->makeCustomerService('customer-b@example.test');

        ServiceBooking::create([
            'booking_code' => 'BK-2407003',
            'customer_id' => $service->kendaraan->customer->id,
            'kendaraan_id' => $service->kendaraan_id,
            'preferred_date' => now()->addDay()->toDateString(),
            'preferred_time' => '09:00',
            'complaint' => 'Booking aktif',
            'status' => 'inspection',
        ]);

        ServiceBooking::create([
            'booking_code' => 'BK-2407004',
            'customer_id' => $service->kendaraan->customer->id,
            'kendaraan_id' => $service->kendaraan_id,
            'preferred_date' => now()->addDays(2)->toDateString(),
            'preferred_time' => '10:00',
            'complaint' => 'Booking selesai',
            'status' => 'done',
        ]);

        $rule = ServiceReminderRule::create([
            'name' => 'Motor 90 Hari',
            'vehicle_type' => 'motor',
            'days_interval' => 90,
            'is_active' => true,
        ]);

        ServiceReminder::create([
            'service_reminder_rule_id' => $rule->id,
            'customer_id' => $service->kendaraan->customer->id,
            'kendaraan_id' => $service->kendaraan_id,
            'service_id' => $service->id,
            'recommended_date' => now()->toDateString(),
            'status' => 'pending',
            'message' => 'Waktunya service lagi',
        ]);

        ServiceReminder::create([
            'service_reminder_rule_id' => $rule->id,
            'customer_id' => $serviceOther->kendaraan->customer->id,
            'kendaraan_id' => $serviceOther->kendaraan_id,
            'service_id' => $serviceOther->id,
            'recommended_date' => now()->toDateString(),
            'status' => 'pending',
            'message' => 'Reminder orang lain',
        ]);

        $this->actingAs($customerUser)
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee('Booking Servis')
            ->assertSee('Riwayat Servis')
            ->assertSee('Keluar')
            ->assertSee('Booking Aktif')
            ->assertSee('1')
            ->assertSee('Pengingat Servis')
            ->assertSee('Waktunya service lagi')
            ->assertDontSee('Reminder orang lain');
    }

    public function test_customer_dashboard_shows_recommendation_for_due_vehicle(): void
    {
        [$customerUser, $service] = $this->makeCustomerService('customer-a@example.test');
        [, $serviceOther] = $this->makeCustomerService('customer-b@example.test');

        $service->kendaraan->update([
            'odometer_terakhir' => 4100,
        ]);

        $serviceOther->kendaraan->update([
            'odometer_terakhir' => 1800,
        ]);

        $this->actingAs($customerUser)
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee('Rekomendasi Servis')
            ->assertSee($service->kendaraan->plat_nomor)
            ->assertSee('Sudah menempuh 2600 km sejak servis terakhir.')
            ->assertDontSee($serviceOther->kendaraan->plat_nomor);
    }

    public function test_customer_dashboard_uses_active_reminder_rule_for_recommendation_threshold(): void
    {
        [$customerUser, $service] = $this->makeCustomerService('customer-a@example.test');

        ServiceReminderRule::create([
            'name' => 'Motor 3000 KM',
            'vehicle_type' => 'motor',
            'days_interval' => null,
            'km_interval' => 3000,
            'is_active' => true,
        ]);

        $service->kendaraan->update([
            'odometer_terakhir' => 4100,
        ]);

        $this->actingAs($customerUser)
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada rekomendasi servis tambahan.')
            ->assertDontSee('Sudah menempuh 2600 km sejak servis terakhir.');

        ServiceReminderRule::query()->update([
            'km_interval' => 2500,
        ]);

        $this->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee($service->kendaraan->plat_nomor)
            ->assertSee('Motor 3000 KM');
    }

    public function test_customer_dashboard_hides_recommendation_for_vehicle_that_is_not_due(): void
    {
        [$customerUser, $service] = $this->makeCustomerService('customer-a@example.test');

        $service->kendaraan->update([
            'odometer_terakhir' => 2200,
        ]);

        $this->actingAs($customerUser)
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada rekomendasi servis tambahan.')
            ->assertDontSee('Sudah menempuh 1000 km sejak servis terakhir.');
    }

    public function test_customer_dashboard_shows_latest_booking_and_latest_service_sections(): void
    {
        [$customerUser, $service] = $this->makeCustomerService('customer-a@example.test');

        $booking = ServiceBooking::create([
            'booking_code' => 'BK-2407005',
            'customer_id' => $service->kendaraan->customer->id,
            'kendaraan_id' => $service->kendaraan_id,
            'preferred_date' => now()->addDay()->toDateString(),
            'preferred_time' => '09:00',
            'complaint' => 'Motor brebet',
            'status' => 'confirmed',
        ]);

        $this->actingAs($customerUser)
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee('Booking Terbaru')
            ->assertSee('BK-2407005')
            ->assertSee('Servis Terakhir')
            ->assertSee($service->kendaraan->plat_nomor)
            ->assertSee(route('customer.bookings.show', $booking), false)
            ->assertSee(route('customer.services.show', $service), false);
    }

    public function test_customer_service_history_lists_detail_and_invoice_actions(): void
    {
        [$customerUser, $service] = $this->makeCustomerService('customer-a@example.test');

        $this->actingAs($customerUser)
            ->get(route('customer.services.index'))
            ->assertOk()
            ->assertSee('Keluar')
            ->assertSee(route('customer.services.show', $service), false)
            ->assertSee(route('customer.invoices.show', $service), false);
    }

    private function makeCustomerService(string $email): array
    {
        $customerUser = User::factory()->create([
            'email' => $email,
            'role' => 'customer',
            'is_active' => true,
        ]);

        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $customer = Customer::create([
            'user_id' => $customerUser->id,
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

        $kategori = Kategori::create([
            'name' => 'Jasa ' . fake()->unique()->word(),
            'tipe' => 'jasa',
        ]);

        $product = Product::create([
            'kategori_id' => $kategori->id,
            'name' => 'Tune Up',
            'harga' => 125000,
            'satuan' => 'paket',
            'tipe' => 'jasa',
        ]);

        $service = Service::create([
            'kendaraan_id' => $kendaraan->id,
            'mekanik_id' => $mekanik->id,
            'assigned_mekanik_id' => $mekanik->id,
            'tanggal' => now()->toDateString(),
            'keluhan' => 'Servis rutin',
            'status' => 'submitted',
            'operational_status' => 'in_progress',
            'odometer_saat_service' => 1500,
            'total_biaya' => 125000,
        ]);

        ServiceDetail::create([
            'service_id' => $service->id,
            'product_id' => $product->id,
            'qty' => 1,
            'harga_satuan' => 125000,
            'subtotal' => 125000,
        ]);

        Payment::create([
            'service_id' => $service->id,
            'metode' => 'cash',
            'jumlah' => 125000,
            'tanggal' => now()->toDateString(),
            'status' => 'lunas',
        ]);

        return [$customerUser, $service->fresh(['kendaraan.customer', 'serviceDetails.product', 'payments'])];
    }
}
