<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Service;
use App\Models\ServiceBooking;
use App\Models\ServiceReminder;
use App\Models\Stok;
use App\Models\Transaction;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RealisticOperationalSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RealisticOperationalSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_realistic_operational_seeder_builds_linked_multi_period_business_data(): void
    {
        config()->set('workshop.demo.operational_months', 6);
        config()->set('workshop.demo.service_target', 120);
        config()->set('workshop.demo.customer_target', 70);
        config()->set('workshop.demo.login_customer_target', 10);

        $this->seed([
            UserSeeder::class,
            MasterDataSeeder::class,
            RealisticOperationalSeeder::class,
        ]);

        $customerCount = Customer::query()->count();
        $serviceCount = Service::query()->count();
        $bookingCount = ServiceBooking::query()->count();

        $this->assertGreaterThanOrEqual(70, $customerCount);
        $this->assertGreaterThanOrEqual(120, $serviceCount);
        $this->assertGreaterThanOrEqual($serviceCount, $bookingCount);

        $this->assertNotNull(Service::query()->where('operational_status', 'done')->first());
        $this->assertNotNull(Service::query()->where('operational_status', 'ready_for_pickup')->first());
        $this->assertNotNull(Service::query()->where('operational_status', 'in_progress')->first());

        $this->assertNotNull(ServiceBooking::query()->where('status', 'requested')->first());
        $this->assertNotNull(ServiceBooking::query()->where('status', 'cancelled')->first());
        $this->assertNotNull(ServiceBooking::query()->where('status', 'rejected')->first());

        $this->assertNotNull(Payment::query()->where('status', 'failed')->first());
        $this->assertNotNull(Payment::query()->where('status', 'expired')->first());
        $this->assertNotNull(Transaction::query()->where('is_void', true)->first());
        $this->assertNotNull(Stok::query()->critical()->first());
        $this->assertNotNull(ServiceReminder::query()->first());

        $this->assertNotNull(
            Service::query()
                ->whereNotNull('assigned_mekanik_id')
                ->whereHas('serviceDetails')
                ->whereHas('payments')
                ->first(),
        );

        $this->assertTrue(Service::query()->oldest('tanggal')->firstOrFail()->tanggal->lte(now()->subMonths(5)));
    }
}
