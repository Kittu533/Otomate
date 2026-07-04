<?php

namespace Tests\Feature;

use App\Filament\Resources\Services\Pages\ListServices;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Kendaraan;
use App\Models\Service;
use App\Models\ServiceBooking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class ServiceAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_service_defaults_to_assigned_mekanik_and_queued_operational_status(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $service = $this->makeService($mekanik);

        $this->assertSame($mekanik->id, $service->assigned_mekanik_id);
        $this->assertSame('queued', $service->operational_status);
    }

    public function test_admin_can_assign_service_to_active_mekanik_with_audit_log(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $mekanikAwal = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $mekanikBaru = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $service = $this->makeService($mekanikAwal);

        $this->actingAs($admin);

        Livewire::test(ListServices::class)
            ->callTableAction('assign', $service, [
                'assigned_mekanik_id' => $mekanikBaru->id,
            ])
            ->assertHasNoFormErrors();

        $service->refresh();

        $this->assertSame($mekanikBaru->id, $service->assigned_mekanik_id);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'service.assigned',
            'subject_type' => 'Service',
            'subject_id' => $service->id,
        ]);
    }

    public function test_admin_cannot_assign_service_to_non_mekanik(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $customer = User::factory()->create([
            'role' => 'customer',
            'is_active' => true,
        ]);

        $service = $this->makeService($mekanik);

        $this->actingAs($admin);

        Livewire::test(ListServices::class)
            ->callTableAction('assign', $service, [
                'assigned_mekanik_id' => $customer->id,
            ])
            ->assertHasFormErrors([
                'assigned_mekanik_id',
            ]);
    }

    public function test_assigned_mekanik_can_advance_operational_status_and_sync_linked_booking(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $service = $this->makeService($mekanik);
        $booking = $this->makeBookingForService($service, $mekanik);

        $this->actingAs($mekanik)
            ->post(route('mekanik.services.update-status', $service), [
                'operational_status' => 'checked_in',
            ])
            ->assertRedirect(route('mekanik.services.show', $service));

        $service->refresh();
        $booking->refresh();

        $this->assertSame('checked_in', $service->operational_status);
        $this->assertSame('checked_in', $booking->status);
        $this->assertNotNull($booking->check_in_at);
        $this->assertNull($booking->inspection_at);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $mekanik->id,
            'action' => 'service.operational_status.updated',
            'subject_type' => 'Service',
            'subject_id' => $service->id,
        ]);
    }

    public function test_linked_booking_receives_each_workflow_timestamp_as_service_advances(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $service = $this->makeService($mekanik);
        $booking = $this->makeBookingForService($service, $mekanik);

        foreach ([
            'checked_in' => 'check_in_at',
            'inspection' => 'inspection_at',
            'in_progress' => 'started_at',
            'ready_for_pickup' => 'ready_at',
        ] as $status => $timestampField) {
            $this->actingAs($mekanik)
                ->post(route('mekanik.services.update-status', $service), [
                    'operational_status' => $status,
                ])
                ->assertRedirect(route('mekanik.services.show', $service));

            $service->refresh();
            $booking->refresh();

            $this->assertSame($status, $service->operational_status);
            $this->assertSame($status, $booking->status);
            $this->assertNotNull($booking->{$timestampField});
        }

        $this->assertNull($booking->completed_at);
    }

    public function test_booking_timeline_timestamp_is_not_overwritten_on_repeat_sync(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $service = $this->makeService($mekanik);
        $booking = $this->makeBookingForService($service, $mekanik);

        $service->updateOperationalStatus('checked_in');
        $booking->refresh();
        $firstCheckInAt = $booking->check_in_at;

        $booking->syncOperationalStatus('checked_in');
        $booking->refresh();

        $this->assertTrue($firstCheckInAt?->equalTo($booking->check_in_at));
    }

    public function test_assigned_mekanik_cannot_skip_or_revert_operational_status(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $service = $this->makeService($mekanik);

        $this->actingAs($mekanik)
            ->from(route('mekanik.services.show', $service))
            ->post(route('mekanik.services.update-status', $service), [
                'operational_status' => 'in_progress',
            ])
            ->assertRedirect(route('mekanik.services.show', $service))
            ->assertSessionHasErrors(['operational_status']);

        $service->refresh();

        $this->assertSame('queued', $service->operational_status);

        $this->actingAs($mekanik)
            ->post(route('mekanik.services.update-status', $service), [
                'operational_status' => 'checked_in',
            ])
            ->assertRedirect(route('mekanik.services.show', $service));

        $this->actingAs($mekanik)
            ->from(route('mekanik.services.show', $service))
            ->post(route('mekanik.services.update-status', $service), [
                'operational_status' => 'queued',
            ])
            ->assertRedirect(route('mekanik.services.show', $service))
            ->assertSessionHasErrors(['operational_status']);

        $service->refresh();

        $this->assertSame('checked_in', $service->operational_status);
    }

    public function test_assigned_mekanik_can_update_operational_status_without_linked_booking(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $service = $this->makeService($mekanik);

        $this->actingAs($mekanik)
            ->post(route('mekanik.services.update-status', $service), [
                'operational_status' => 'checked_in',
            ])
            ->assertRedirect(route('mekanik.services.show', $service));

        $service->refresh();

        $this->assertSame('checked_in', $service->operational_status);
    }

    public function test_assigned_mekanik_cannot_mark_service_done_manually(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $service = $this->makeService($mekanik);
        $booking = $this->makeBookingForService($service, $mekanik);

        foreach (['checked_in', 'inspection', 'in_progress', 'ready_for_pickup'] as $status) {
            $this->actingAs($mekanik)
                ->post(route('mekanik.services.update-status', $service), [
                    'operational_status' => $status,
                ])
                ->assertRedirect(route('mekanik.services.show', $service));
        }

        $this->actingAs($mekanik)
            ->from(route('mekanik.services.show', $service))
            ->post(route('mekanik.services.update-status', $service), [
                'operational_status' => 'done',
            ])
            ->assertRedirect(route('mekanik.services.show', $service))
            ->assertSessionHasErrors(['operational_status']);

        $service->refresh();
        $booking->refresh();

        $this->assertSame('ready_for_pickup', $service->operational_status);
        $this->assertSame('ready_for_pickup', $booking->status);
        $this->assertNull($booking->completed_at);
    }

    public function test_service_update_operational_status_rejects_stale_current_state(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $service = $this->makeService($mekanik);
        $staleService = Service::query()->findOrFail($service->id);
        $currentService = Service::query()->findOrFail($service->id);

        $currentService->updateOperationalStatus('checked_in');
        $currentService->updateOperationalStatus('inspection');

        try {
            $staleService->updateOperationalStatus('checked_in');
            $this->fail('Expected stale status update to be rejected.');
        } catch (ValidationException) {
        }

        $service->refresh();

        $this->assertSame('inspection', $service->operational_status);
    }

    public function test_only_assigned_mekanik_can_view_service_detail(): void
    {
        $mekanikAwal = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $mekanikBaru = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $mekanikLain = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $service = $this->makeService($mekanikAwal);
        $service->update([
            'assigned_mekanik_id' => $mekanikBaru->id,
        ]);

        $this->actingAs($mekanikBaru)
            ->get(route('mekanik.services.show', $service))
            ->assertOk();

        $this->actingAs($mekanikAwal)
            ->get(route('mekanik.services.show', $service))
            ->assertForbidden();

        $this->actingAs($mekanikLain)
            ->get(route('mekanik.services.show', $service))
            ->assertForbidden();
    }

    public function test_original_mekanik_owner_cannot_update_operational_status_after_reassignment(): void
    {
        $mekanikAwal = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $mekanikBaru = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $service = $this->makeService($mekanikAwal);
        $service->update([
            'assigned_mekanik_id' => $mekanikBaru->id,
        ]);

        $this->actingAs($mekanikAwal)
            ->post(route('mekanik.services.update-status', $service), [
                'operational_status' => 'checked_in',
            ])
            ->assertForbidden();

        $service->refresh();

        $this->assertSame('queued', $service->operational_status);
    }

    public function test_other_mekanik_cannot_update_operational_status(): void
    {
        $mekanikAwal = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $mekanikLain = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $service = $this->makeService($mekanikAwal);

        $this->actingAs($mekanikLain)
            ->post(route('mekanik.services.update-status', $service), [
                'operational_status' => 'checked_in',
            ])
            ->assertForbidden();
    }

    private function makeService(User $mekanik): Service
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
            'plat_nomor' => fake()->bothify('B #### ??'),
            'tahun' => 2024,
            'odometer_terakhir' => 1200,
        ]);

        return Service::create([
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
    }

    private function makeBookingForService(Service $service, User $mekanik): ServiceBooking
    {
        return ServiceBooking::create([
            'customer_id' => $service->kendaraan->customer_id,
            'kendaraan_id' => $service->kendaraan_id,
            'preferred_date' => now()->toDateString(),
            'preferred_time' => '09:00',
            'complaint' => $service->keluhan,
            'status' => 'assigned',
            'service_id' => $service->id,
            'assigned_mekanik_id' => $mekanik->id,
        ]);
    }
}
