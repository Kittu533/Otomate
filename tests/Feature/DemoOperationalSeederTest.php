<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Service;
use App\Models\ServiceBooking;
use App\Models\User;
use Database\Seeders\DemoOperationalSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoOperationalSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_operational_seeder_builds_customer_history_and_mekanik_jobs(): void
    {
        $this->seed([
            UserSeeder::class,
            MasterDataSeeder::class,
            DemoOperationalSeeder::class,
        ]);

        $customerUser = User::query()->where('email', 'customer@example.test')->firstOrFail();
        $mekanikUser = User::query()->where('email', 'mekanik@example.test')->firstOrFail();
        $customer = Customer::query()->where('user_id', $customerUser->id)->firstOrFail();

        $this->assertGreaterThanOrEqual(
            6,
            ServiceBooking::query()->where('customer_id', $customer->id)->count(),
        );

        $completedServices = Service::query()
            ->whereHas('kendaraan', fn ($query) => $query->where('customer_id', $customer->id))
            ->where('assigned_mekanik_id', $mekanikUser->id)
            ->where('operational_status', 'done')
            ->whereHas('serviceDetails')
            ->get();

        $this->assertGreaterThanOrEqual(4, $completedServices->count());
        $this->assertGreaterThanOrEqual(
            4,
            Payment::query()
                ->whereIn('service_id', $completedServices->pluck('id'))
                ->whereIn('status', Payment::settledStatuses())
                ->count(),
        );

        $activeJobs = Service::query()
            ->where('assigned_mekanik_id', $mekanikUser->id)
            ->whereDate('tanggal', today())
            ->whereIn('operational_status', Service::mekanikOperationalWorkflow())
            ->get();

        $this->assertGreaterThanOrEqual(4, $activeJobs->count());
        $this->assertGreaterThanOrEqual(1, $activeJobs->where('operational_status', 'queued')->count());
        $this->assertGreaterThanOrEqual(1, $activeJobs->whereIn('operational_status', ['checked_in', 'inspection', 'in_progress'])->count());
        $this->assertGreaterThanOrEqual(1, $activeJobs->where('operational_status', 'ready_for_pickup')->count());
    }
}
