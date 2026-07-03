<?php

namespace Tests\Feature;

use App\Filament\Resources\Services\Pages\ListServices;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Kendaraan;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_assigned_mekanik_can_update_operational_status(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $service = $this->makeService($mekanik);

        $this->actingAs($mekanik)
            ->post(route('mekanik.services.update-status', $service), [
                'operational_status' => 'in_progress',
            ])
            ->assertRedirect(route('mekanik.services.show', $service));

        $service->refresh();

        $this->assertSame('in_progress', $service->operational_status);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $mekanik->id,
            'action' => 'service.operational_status.updated',
            'subject_type' => 'Service',
            'subject_id' => $service->id,
        ]);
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
                'operational_status' => 'done',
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
}
