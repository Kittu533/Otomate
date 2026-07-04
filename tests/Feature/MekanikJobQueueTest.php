<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Kendaraan;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MekanikJobQueueTest extends TestCase
{
    use RefreshDatabase;

    public function test_mekanik_can_view_assigned_jobs_for_the_day(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $otherMekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $serviceA = $this->makeService($mekanik, 'B 1111 AA', 'queued');
        $serviceB = $this->makeService($mekanik, 'B 2222 BB', 'inspection');
        $this->makeService($otherMekanik, 'B 3333 CC', 'queued');

        $this->actingAs($mekanik)
            ->get(route('mekanik.jobs.index'))
            ->assertOk()
            ->assertSee($serviceA->kendaraan->plat_nomor)
            ->assertSee($serviceB->kendaraan->plat_nomor)
            ->assertSee('Queued')
            ->assertSee('Inspection')
            ->assertDontSee('B 3333 CC');
    }

    public function test_non_mekanik_cannot_access_job_queue(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('mekanik.jobs.index'))
            ->assertForbidden();
    }

    public function test_mekanik_dashboard_shows_new_job_count_for_assigned_jobs(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $otherMekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $this->makeService($mekanik, 'B 1111 AA', 'queued');
        $this->makeService($mekanik, 'B 2222 BB', 'queued');
        $this->makeService($mekanik, 'B 3333 CC', 'ready_for_pickup');
        $this->makeService($otherMekanik, 'B 4444 DD', 'queued');

        $this->actingAs($mekanik)
            ->get(route('mekanik.dashboard'))
            ->assertOk()
            ->assertSee('Job Baru')
            ->assertSee('2')
            ->assertSee('Sedang Dikerjakan')
            ->assertSee('Menunggu Finalisasi')
            ->assertSee('1')
            ->assertSee('Logout')
            ->assertDontSee('B 4444 DD');
    }

    private function makeService(User $mekanik, string $platNomor, string $operationalStatus): Service
    {
        $customer = Customer::create([
            'name' => 'Budi ' . $platNomor,
            'phone' => fake()->numerify('08##########'),
            'address' => 'Jl. Bengkel 1',
        ]);

        $kendaraan = Kendaraan::create([
            'customer_id' => $customer->id,
            'jenis' => 'motor',
            'merk' => 'Honda',
            'model' => 'Beat',
            'plat_nomor' => $platNomor,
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
            'operational_status' => $operationalStatus,
            'odometer_saat_service' => 1400,
            'total_biaya' => 0,
        ]);
    }
}
