<?php

namespace Tests\Feature;

use App\Filament\Resources\ServiceBookings\Pages\ListServiceBookings;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Kendaraan;
use App\Models\Service;
use App\Models\ServiceBooking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class ServiceBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_create_booking_for_own_vehicle(): void
    {
        [$customerUser, $kendaraan] = $this->makeCustomerVehicle('customer-a@example.test');

        $this->actingAs($customerUser)
            ->post(route('customer.bookings.store'), [
                'kendaraan_id' => $kendaraan->id,
                'preferred_date' => now()->addDay()->toDateString(),
                'preferred_time' => '09:00',
                'complaint' => 'Servis rutin',
            ])
            ->assertRedirect(route('customer.bookings.index'));

        $booking = ServiceBooking::query()->firstOrFail();

        $this->assertSame($kendaraan->customer_id, $booking->customer_id);
        $this->assertSame($kendaraan->id, $booking->kendaraan_id);
        $this->assertSame('requested', $booking->status);
        $this->assertSame('Servis rutin', $booking->complaint);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $customerUser->id,
            'action' => 'service_booking.created',
            'subject_type' => 'ServiceBooking',
            'subject_id' => $booking->id,
        ]);
    }

    public function test_customer_cannot_create_booking_for_other_vehicle(): void
    {
        [$customerUser] = $this->makeCustomerVehicle('customer-a@example.test');
        [, $kendaraanOther] = $this->makeCustomerVehicle('customer-b@example.test');

        $this->actingAs($customerUser)
            ->post(route('customer.bookings.store'), [
                'kendaraan_id' => $kendaraanOther->id,
                'preferred_date' => now()->addDay()->toDateString(),
                'preferred_time' => '09:00',
                'complaint' => 'Bukan kendaraan saya',
            ])
            ->assertForbidden();
    }

    public function test_customer_cannot_create_booking_on_taken_slot(): void
    {
        [$customerUser, $kendaraan] = $this->makeCustomerVehicle('customer-a@example.test');
        [, $kendaraanOther] = $this->makeCustomerVehicle('customer-b@example.test');

        config()->set('workshop.booking.slot_capacity', 1);

        ServiceBooking::create([
            'customer_id' => $kendaraanOther->customer_id,
            'kendaraan_id' => $kendaraanOther->id,
            'preferred_date' => now()->addDay()->toDateString(),
            'preferred_time' => '09:00',
            'complaint' => 'Sudah ada',
            'status' => 'requested',
        ]);

        $this->actingAs($customerUser)
            ->from(route('customer.bookings.create'))
            ->post(route('customer.bookings.store'), [
                'kendaraan_id' => $kendaraan->id,
                'preferred_date' => now()->addDay()->toDateString(),
                'preferred_time' => '09:00',
                'complaint' => 'Bentrok slot',
            ])
            ->assertRedirect(route('customer.bookings.create'))
            ->assertSessionHasErrors('preferred_time');
    }

    public function test_customer_cannot_create_booking_in_past(): void
    {
        [$customerUser, $kendaraan] = $this->makeCustomerVehicle('customer-a@example.test');

        Carbon::setTestNow('2026-07-04 10:00:00');

        try {
            $this->actingAs($customerUser)
                ->from(route('customer.bookings.create'))
                ->post(route('customer.bookings.store'), [
                    'kendaraan_id' => $kendaraan->id,
                    'preferred_date' => '2026-07-03',
                    'preferred_time' => '09:00',
                    'complaint' => 'Tanggal lewat',
                ])
                ->assertRedirect(route('customer.bookings.create'))
                ->assertSessionHasErrors('preferred_date');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_customer_cannot_create_booking_when_slot_capacity_is_full_for_occupied_statuses(): void
    {
        [$customerUser, $kendaraan] = $this->makeCustomerVehicle('customer-a@example.test');
        [, $kendaraanOtherA] = $this->makeCustomerVehicle('customer-b@example.test');
        [, $kendaraanOtherB] = $this->makeCustomerVehicle('customer-c@example.test');

        config()->set('workshop.booking.slot_capacity', 2);

        $date = now()->addDay()->toDateString();

        ServiceBooking::create([
            'customer_id' => $kendaraanOtherA->customer_id,
            'kendaraan_id' => $kendaraanOtherA->id,
            'preferred_date' => $date,
            'preferred_time' => '09:00',
            'complaint' => 'Antrian 1',
            'status' => 'inspection',
        ]);

        ServiceBooking::create([
            'customer_id' => $kendaraanOtherB->customer_id,
            'kendaraan_id' => $kendaraanOtherB->id,
            'preferred_date' => $date,
            'preferred_time' => '09:00',
            'complaint' => 'Antrian 2',
            'status' => 'ready_for_pickup',
        ]);

        $this->actingAs($customerUser)
            ->from(route('customer.bookings.create'))
            ->post(route('customer.bookings.store'), [
                'kendaraan_id' => $kendaraan->id,
                'preferred_date' => $date,
                'preferred_time' => '09:00',
                'complaint' => 'Kapasitas penuh',
            ])
            ->assertRedirect(route('customer.bookings.create'))
            ->assertSessionHasErrors('preferred_time');
    }

    public function test_customer_can_create_booking_when_capacity_is_two_and_one_slot_is_taken(): void
    {
        [$customerUser, $kendaraan] = $this->makeCustomerVehicle('customer-a@example.test');
        [, $kendaraanOther] = $this->makeCustomerVehicle('customer-b@example.test');

        config()->set('workshop.booking.slot_capacity', 2);

        $date = now()->addDay()->toDateString();

        ServiceBooking::create([
            'customer_id' => $kendaraanOther->customer_id,
            'kendaraan_id' => $kendaraanOther->id,
            'preferred_date' => $date,
            'preferred_time' => '09:00',
            'complaint' => 'Antrian 1',
            'status' => 'confirmed',
        ]);

        $this->actingAs($customerUser)
            ->post(route('customer.bookings.store'), [
                'kendaraan_id' => $kendaraan->id,
                'preferred_date' => $date,
                'preferred_time' => '09:00',
                'complaint' => 'Antrian 2',
            ])
            ->assertRedirect(route('customer.bookings.index'));

        $this->assertSame(2, ServiceBooking::query()->count());
    }

    public function test_customer_can_create_booking_when_existing_bookings_are_not_occupying(): void
    {
        [$customerUser, $kendaraan] = $this->makeCustomerVehicle('customer-a@example.test');
        [, $kendaraanOtherA] = $this->makeCustomerVehicle('customer-b@example.test');
        [, $kendaraanOtherB] = $this->makeCustomerVehicle('customer-c@example.test');

        config()->set('workshop.booking.slot_capacity', 1);

        $date = now()->addDay()->toDateString();

        ServiceBooking::create([
            'customer_id' => $kendaraanOtherA->customer_id,
            'kendaraan_id' => $kendaraanOtherA->id,
            'preferred_date' => $date,
            'preferred_time' => '09:00',
            'complaint' => 'Batal',
            'status' => 'cancelled',
        ]);

        ServiceBooking::create([
            'customer_id' => $kendaraanOtherB->customer_id,
            'kendaraan_id' => $kendaraanOtherB->id,
            'preferred_date' => $date,
            'preferred_time' => '09:00',
            'complaint' => 'Tolak',
            'status' => 'rejected',
        ]);

        $this->actingAs($customerUser)
            ->post(route('customer.bookings.store'), [
                'kendaraan_id' => $kendaraan->id,
                'preferred_date' => $date,
                'preferred_time' => '09:00',
                'complaint' => 'Slot masih kosong',
            ])
            ->assertRedirect(route('customer.bookings.index'));

        $booking = ServiceBooking::query()
            ->where('customer_id', $kendaraan->customer_id)
            ->where('preferred_time', '09:00')
            ->where('status', 'requested')
            ->firstOrFail();

        $this->assertSame($date, $booking->preferred_date?->toDateString());
    }

    public function test_customer_booking_uses_slot_lock_during_creation(): void
    {
        [$customerUser, $kendaraan] = $this->makeCustomerVehicle('customer-a@example.test');

        $date = now()->addDay()->toDateString();
        $time = '09:00';
        $lockKey = sprintf('service-booking-slot:%s:%s', $date, $time);

        $lock = \Mockery::mock(Lock::class);
        $lock->shouldReceive('block')
            ->once()
            ->with(5, \Closure::class)
            ->andReturnUsing(function (int $seconds, \Closure $callback) {
                return $callback();
            });

        Cache::shouldReceive('lock')
            ->once()
            ->with($lockKey, 10)
            ->andReturn($lock);

        $this->actingAs($customerUser)
            ->post(route('customer.bookings.store'), [
                'kendaraan_id' => $kendaraan->id,
                'preferred_date' => $date,
                'preferred_time' => $time,
                'complaint' => 'Butuh lock',
            ])
            ->assertRedirect(route('customer.bookings.index'));
    }

    public function test_customer_can_view_own_booking_detail_and_booking_index_links_to_it(): void
    {
        [$customerUser, $kendaraan] = $this->makeCustomerVehicle('customer-a@example.test');

        $mekanik = User::factory()->create([
            'name' => 'Mekanik Siap',
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $booking = ServiceBooking::create([
            'booking_code' => 'BK-2407001',
            'customer_id' => $kendaraan->customer_id,
            'kendaraan_id' => $kendaraan->id,
            'preferred_date' => '2026-07-05',
            'preferred_time' => '09:30',
            'complaint' => 'Motor bergetar',
            'status' => 'ready_for_pickup',
            'review_note' => 'Unit sudah siap diambil.',
            'assigned_mekanik_id' => $mekanik->id,
            'reviewed_at' => '2026-07-05 08:15:00',
            'reviewed_by' => $mekanik->id,
            'check_in_at' => '2026-07-05 10:00:00',
            'inspection_at' => '2026-07-05 10:30:00',
            'started_at' => '2026-07-05 11:00:00',
            'ready_at' => '2026-07-05 12:00:00',
        ]);

        $this->actingAs($customerUser)
            ->get(route('customer.bookings.index'))
            ->assertOk()
            ->assertSee('Ready For Pickup')
            ->assertSee(route('customer.bookings.show', $booking), false)
            ->assertSee('12:00');

        $this->get(route('customer.bookings.show', $booking))
            ->assertOk()
            ->assertSee('BK-2407001')
            ->assertSee('Ready For Pickup')
            ->assertSee('2026-07-05')
            ->assertSee('09:30')
            ->assertSee('Unit sudah siap diambil.')
            ->assertSee('Mekanik Siap')
            ->assertSee('Confirmed')
            ->assertSee('Assigned')
            ->assertSee('Checked In')
            ->assertSee('Inspection')
            ->assertSee('In Progress');
    }

    public function test_customer_cannot_view_other_customers_booking_detail(): void
    {
        [$customerUser] = $this->makeCustomerVehicle('customer-a@example.test');
        [, $kendaraanOther] = $this->makeCustomerVehicle('customer-b@example.test');

        $booking = ServiceBooking::create([
            'booking_code' => 'BK-2407002',
            'customer_id' => $kendaraanOther->customer_id,
            'kendaraan_id' => $kendaraanOther->id,
            'preferred_date' => now()->addDay()->toDateString(),
            'preferred_time' => '10:00',
            'complaint' => 'Bukan booking saya',
            'status' => 'requested',
        ]);

        $this->actingAs($customerUser)
            ->get(route('customer.bookings.show', $booking))
            ->assertForbidden();
    }

    public function test_mekanik_pages_show_pretty_operational_status_labels(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $customer = Customer::create([
            'name' => 'Budi Mekanik',
            'phone' => fake()->numerify('08##########'),
            'address' => 'Jl. Bengkel 1',
        ]);

        $kendaraan = Kendaraan::create([
            'customer_id' => $customer->id,
            'jenis' => 'motor',
            'merk' => 'Honda',
            'model' => 'Beat',
            'plat_nomor' => 'B 4455 ZZ',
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
            'operational_status' => 'ready_for_pickup',
            'odometer_saat_service' => 1400,
            'total_biaya' => 0,
        ]);

        $queuedService = Service::create([
            'kendaraan_id' => $kendaraan->id,
            'mekanik_id' => $mekanik->id,
            'assigned_mekanik_id' => $mekanik->id,
            'tanggal' => now()->toDateString(),
            'keluhan' => 'Servis rutin',
            'status' => 'submitted',
            'operational_status' => 'queued',
            'odometer_saat_service' => 1400,
            'total_biaya' => 0,
        ]);

        $this->actingAs($mekanik)
            ->get(route('mekanik.dashboard'))
            ->assertOk()
            ->assertSee('Ready For Pickup');

        $this->get(route('mekanik.jobs.index'))
            ->assertOk()
            ->assertSee('Ready For Pickup');

        $this->get(route('mekanik.services.show', $service))
            ->assertOk()
            ->assertSee('Ready For Pickup');

        $this->get(route('mekanik.services.show', $queuedService))
            ->assertOk()
            ->assertSee('Ubah ke Checked In')
            ->assertDontSee('Ubah ke Inspection')
            ->assertDontSee('Ubah ke In Progress')
            ->assertDontSee('Ubah ke Ready For Pickup')
            ->assertDontSee('Ubah ke Done');
    }

    public function test_admin_can_confirm_and_reject_booking(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        [, $kendaraan] = $this->makeCustomerVehicle('customer-a@example.test');

        $booking = ServiceBooking::create([
            'customer_id' => $kendaraan->customer_id,
            'kendaraan_id' => $kendaraan->id,
            'preferred_date' => now()->addDay()->toDateString(),
            'preferred_time' => '09:00',
            'complaint' => 'Servis rutin',
            'status' => 'requested',
        ]);

        $this->actingAs($admin);

        Livewire::test(ListServiceBookings::class)
            ->callTableAction('confirm', $booking, [
                'review_note' => 'Slot tersedia, lanjutkan.',
            ])
            ->assertHasNoFormErrors();

        $booking->refresh();
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame($admin->id, $booking->reviewed_by);
        $this->assertSame('Slot tersedia, lanjutkan.', $booking->review_note);
        $this->assertNotNull($booking->reviewed_at);
        $this->assertSame(1, $booking->confirmed_capacity_snapshot);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'service_booking.confirmed',
            'subject_type' => 'ServiceBooking',
            'subject_id' => $booking->id,
        ]);

        Livewire::test(ListServiceBookings::class)
            ->callTableAction('reject', $booking, [
                'review_note' => 'Bengkel penuh hari ini.',
            ])
            ->assertHasNoFormErrors();

        $booking->refresh();
        $this->assertSame('rejected', $booking->status);
        $this->assertSame($admin->id, $booking->reviewed_by);
        $this->assertSame('Bengkel penuh hari ini.', $booking->review_note);
        $this->assertNotNull($booking->reviewed_at);
        $audit = AuditLog::query()
            ->where('action', 'service_booking.rejected')
            ->where('subject_id', $booking->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('confirmed', $audit->before_data['status']);
        $this->assertIsString($audit->before_data['reviewed_at']);
        $this->assertIsString($audit->after_data['reviewed_at']);
        $this->assertSame('rejected', $audit->after_data['status']);
    }

    public function test_customer_can_cancel_own_booking(): void
    {
        [$customerUser, $kendaraan] = $this->makeCustomerVehicle('customer-a@example.test');

        $booking = ServiceBooking::create([
            'customer_id' => $kendaraan->customer_id,
            'kendaraan_id' => $kendaraan->id,
            'preferred_date' => now()->addDay()->toDateString(),
            'preferred_time' => '09:00',
            'complaint' => 'Servis rutin',
            'status' => 'requested',
        ]);

        $this->actingAs($customerUser)
            ->post(route('customer.bookings.cancel', $booking))
            ->assertRedirect(route('customer.bookings.index'));

        $booking->refresh();

        $this->assertSame('cancelled', $booking->status);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $customerUser->id,
            'action' => 'service_booking.cancelled',
            'subject_type' => 'ServiceBooking',
            'subject_id' => $booking->id,
        ]);
    }

    public function test_customer_cannot_cancel_booking_that_was_assigned_with_linked_service(): void
    {
        [$customerUser, $kendaraan] = $this->makeCustomerVehicle('customer-a@example.test');

        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $booking = ServiceBooking::create([
            'customer_id' => $kendaraan->customer_id,
            'kendaraan_id' => $kendaraan->id,
            'preferred_date' => now()->addDay()->toDateString(),
            'preferred_time' => '09:00',
            'complaint' => 'Servis rutin',
            'status' => 'confirmed',
        ]);

        $service = Service::create([
            'kendaraan_id' => $kendaraan->id,
            'mekanik_id' => $mekanik->id,
            'assigned_mekanik_id' => $mekanik->id,
            'tanggal' => $booking->preferred_date,
            'keluhan' => $booking->complaint,
            'status' => 'submitted',
            'operational_status' => 'queued',
            'odometer_saat_service' => $kendaraan->odometer_terakhir,
            'total_biaya' => 0,
        ]);

        ServiceBooking::query()
            ->whereKey($booking->id)
            ->update([
                'status' => 'assigned',
                'assigned_mekanik_id' => $mekanik->id,
                'service_id' => $service->id,
            ]);

        $this->actingAs($customerUser)
            ->post(route('customer.bookings.cancel', $booking))
            ->assertForbidden();

        $booking->refresh();

        $this->assertSame('assigned', $booking->status);
        $this->assertSame($service->id, $booking->service_id);
        $this->assertDatabaseMissing('audit_logs', [
            'actor_user_id' => $customerUser->id,
            'action' => 'service_booking.cancelled',
            'subject_type' => 'ServiceBooking',
            'subject_id' => $booking->id,
        ]);
    }

    public function test_admin_cannot_confirm_booking_when_slot_is_over_capacity(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        [, $kendaraanA] = $this->makeCustomerVehicle('customer-a@example.test');
        [, $kendaraanB] = $this->makeCustomerVehicle('customer-b@example.test');

        config()->set('workshop.booking.slot_capacity', 1);

        $date = now()->addDay()->toDateString();

        ServiceBooking::create([
            'customer_id' => $kendaraanA->customer_id,
            'kendaraan_id' => $kendaraanA->id,
            'preferred_date' => $date,
            'preferred_time' => '09:00',
            'complaint' => 'Sudah confirmed',
            'status' => 'confirmed',
        ]);

        $booking = ServiceBooking::create([
            'customer_id' => $kendaraanB->customer_id,
            'kendaraan_id' => $kendaraanB->id,
            'preferred_date' => $date,
            'preferred_time' => '09:00',
            'complaint' => 'Masih requested',
            'status' => 'requested',
        ]);

        $this->actingAs($admin);

        Livewire::test(ListServiceBookings::class)
            ->callTableAction('confirm', $booking, [
                'review_note' => 'Cek ulang kapasitas.',
            ]);

        $booking->refresh();

        $this->assertSame('requested', $booking->status);
        $this->assertNull($booking->reviewed_by);
        $this->assertNull($booking->confirmed_capacity_snapshot);
    }

    public function test_stale_confirm_action_cannot_overwrite_cancelled_booking(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        [, $kendaraan] = $this->makeCustomerVehicle('customer-a@example.test');

        $booking = ServiceBooking::create([
            'customer_id' => $kendaraan->customer_id,
            'kendaraan_id' => $kendaraan->id,
            'preferred_date' => now()->addDay()->toDateString(),
            'preferred_time' => '09:00',
            'complaint' => 'Servis rutin',
            'status' => 'requested',
        ]);

        $this->actingAs($admin);

        $component = Livewire::test(ListServiceBookings::class)
            ->mountTableAction('confirm', $booking)
            ->setTableActionData([
                'review_note' => 'Tetap konfirmasi.',
            ]);

        ServiceBooking::query()
            ->whereKey($booking->id)
            ->update(['status' => 'cancelled']);

        $component->callMountedTableAction();

        $booking->refresh();

        $this->assertSame('cancelled', $booking->status);
        $this->assertNull($booking->reviewed_by);
        $this->assertNull($booking->reviewed_at);
        $this->assertNull($booking->review_note);
        $this->assertDatabaseMissing('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'service_booking.confirmed',
            'subject_type' => 'ServiceBooking',
            'subject_id' => $booking->id,
        ]);
    }

    public function test_admin_can_assign_confirmed_booking_to_service(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        [, $kendaraan] = $this->makeCustomerVehicle('customer-a@example.test');

        $booking = ServiceBooking::create([
            'customer_id' => $kendaraan->customer_id,
            'kendaraan_id' => $kendaraan->id,
            'preferred_date' => now()->addDay()->toDateString(),
            'preferred_time' => '09:00',
            'complaint' => 'Servis rutin',
            'status' => 'confirmed',
        ]);

        $this->actingAs($admin);

        Livewire::test(ListServiceBookings::class)
            ->callTableAction('assign', $booking, [
                'assigned_mekanik_id' => $mekanik->id,
            ])
            ->assertHasNoFormErrors();

        $booking->refresh();
        $service = Service::query()->firstOrFail();

        $this->assertSame('assigned', $booking->status);
        $this->assertSame($mekanik->id, $booking->assigned_mekanik_id);
        $this->assertSame($service->id, $booking->service_id);
        $this->assertSame($kendaraan->id, $service->kendaraan_id);
        $this->assertSame($mekanik->id, $service->mekanik_id);
        $this->assertSame($mekanik->id, $service->assigned_mekanik_id);
        $this->assertSame('submitted', $service->status);
        $this->assertSame('queued', $service->operational_status);
        $this->assertSame('Servis rutin', $service->keluhan);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'service_booking.assigned',
            'subject_type' => 'ServiceBooking',
            'subject_id' => $booking->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'service.submitted',
            'subject_type' => 'Service',
            'subject_id' => $service->id,
        ]);
    }

    public function test_admin_cannot_assign_booking_to_inactive_mekanik(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $inactiveMekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => false,
        ]);

        [, $kendaraan] = $this->makeCustomerVehicle('customer-a@example.test');

        $booking = ServiceBooking::create([
            'customer_id' => $kendaraan->customer_id,
            'kendaraan_id' => $kendaraan->id,
            'preferred_date' => now()->addDay()->toDateString(),
            'preferred_time' => '09:00',
            'complaint' => 'Servis rutin',
            'status' => 'confirmed',
        ]);

        $this->actingAs($admin);

        Livewire::test(ListServiceBookings::class)
            ->callTableAction('assign', $booking, [
                'assigned_mekanik_id' => $inactiveMekanik->id,
            ])
            ->assertHasFormErrors(['assigned_mekanik_id']);

        $this->assertSame(0, Service::query()->count());
    }

    public function test_admin_cannot_assign_booking_when_selected_mekanik_becomes_inactive_before_submit(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        [, $kendaraan] = $this->makeCustomerVehicle('customer-a@example.test');

        $booking = ServiceBooking::create([
            'customer_id' => $kendaraan->customer_id,
            'kendaraan_id' => $kendaraan->id,
            'preferred_date' => now()->addDay()->toDateString(),
            'preferred_time' => '09:00',
            'complaint' => 'Servis rutin',
            'status' => 'confirmed',
        ]);

        $this->actingAs($admin);

        $component = Livewire::test(ListServiceBookings::class)
            ->mountTableAction('assign', $booking)
            ->setTableActionData([
                'assigned_mekanik_id' => $mekanik->id,
            ]);

        $mekanik->update(['is_active' => false]);

        $component->callMountedTableAction();

        $booking->refresh();

        $this->assertSame('confirmed', $booking->status);
        $this->assertNull($booking->assigned_mekanik_id);
        $this->assertNull($booking->service_id);
        $this->assertSame(0, Service::query()->count());
    }

    public function test_admin_cannot_assign_booking_when_selected_user_is_no_longer_mekanik_before_submit(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        [, $kendaraan] = $this->makeCustomerVehicle('customer-a@example.test');

        $booking = ServiceBooking::create([
            'customer_id' => $kendaraan->customer_id,
            'kendaraan_id' => $kendaraan->id,
            'preferred_date' => now()->addDay()->toDateString(),
            'preferred_time' => '09:00',
            'complaint' => 'Servis rutin',
            'status' => 'confirmed',
        ]);

        $this->actingAs($admin);

        $component = Livewire::test(ListServiceBookings::class)
            ->mountTableAction('assign', $booking)
            ->setTableActionData([
                'assigned_mekanik_id' => $mekanik->id,
            ]);

        $mekanik->update(['role' => 'customer']);

        $component->callMountedTableAction();

        $booking->refresh();

        $this->assertSame('confirmed', $booking->status);
        $this->assertNull($booking->assigned_mekanik_id);
        $this->assertNull($booking->service_id);
        $this->assertSame(0, Service::query()->count());
    }

    public function test_admin_cannot_assign_booking_that_already_has_service(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $mekanikAwal = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        [, $kendaraan] = $this->makeCustomerVehicle('customer-a@example.test');

        $booking = ServiceBooking::create([
            'customer_id' => $kendaraan->customer_id,
            'kendaraan_id' => $kendaraan->id,
            'preferred_date' => now()->addDay()->toDateString(),
            'preferred_time' => '09:00',
            'complaint' => 'Servis rutin',
            'status' => 'confirmed',
        ]);

        $existingService = Service::create([
            'kendaraan_id' => $kendaraan->id,
            'mekanik_id' => $mekanikAwal->id,
            'assigned_mekanik_id' => $mekanikAwal->id,
            'tanggal' => $booking->preferred_date,
            'keluhan' => $booking->complaint,
            'status' => 'submitted',
            'operational_status' => 'queued',
            'odometer_saat_service' => $kendaraan->odometer_terakhir,
            'total_biaya' => 0,
        ]);

        ServiceBooking::query()
            ->whereKey($booking->id)
            ->update([
                'status' => 'assigned',
                'assigned_mekanik_id' => $mekanikAwal->id,
                'service_id' => $existingService->id,
            ]);

        $this->actingAs($admin);

        Livewire::test(ListServiceBookings::class)
            ->assertTableActionHidden('assign', $booking);

        $booking->refresh();

        $this->assertSame(1, Service::query()->count());
        $this->assertSame('assigned', $booking->status);
        $this->assertSame($existingService->id, $booking->service_id);
        $this->assertSame($mekanikAwal->id, $booking->assigned_mekanik_id);
    }

    public function test_owner_cannot_access_service_booking_resource(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->get('/admin/service-bookings')
            ->assertForbidden();
    }

    /**
     * @return array{0: User, 1: Kendaraan}
     */
    private function makeCustomerVehicle(string $email): array
    {
        $customerUser = User::factory()->create([
            'email' => $email,
            'role' => 'customer',
            'is_active' => true,
        ]);

        $customer = Customer::create([
            'user_id' => $customerUser->id,
            'name' => 'Customer ' . $email,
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

        return [$customerUser, $kendaraan];
    }
}
