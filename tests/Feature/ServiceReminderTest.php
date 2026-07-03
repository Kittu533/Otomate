<?php

namespace Tests\Feature;

use App\Filament\Resources\ServiceReminderRules\Pages\CreateServiceReminderRule;
use App\Filament\Resources\ServiceReminders\Pages\ListServiceReminders;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Kendaraan;
use App\Models\Service;
use App\Models\ServiceReminder;
use App\Models\ServiceReminderRule;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Tests\TestCase;

class ServiceReminderTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_service_reminder_rule_with_audit_log(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        Livewire::test(CreateServiceReminderRule::class)
            ->fillForm([
                'name' => 'Motor 90 Hari',
                'vehicle_type' => 'motor',
                'days_interval' => 90,
                'km_interval' => null,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $rule = ServiceReminderRule::query()->where('name', 'Motor 90 Hari')->firstOrFail();

        $this->assertSame('motor', $rule->vehicle_type);
        $this->assertSame(90, $rule->days_interval);
        $this->assertTrue($rule->is_active);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'service_reminder_rule.created',
            'subject_type' => 'ServiceReminderRule',
            'subject_id' => $rule->id,
        ]);
    }

    public function test_generate_service_reminders_creates_due_reminder_once(): void
    {
        $rule = ServiceReminderRule::create([
            'name' => 'Motor 90 Hari',
            'vehicle_type' => 'motor',
            'days_interval' => 90,
            'km_interval' => null,
            'is_active' => true,
        ]);

        [$customer, $kendaraan, $service] = $this->makeCustomerService(now()->subDays(91));

        Artisan::call('reminders:generate-service');

        $reminder = ServiceReminder::query()->firstOrFail();

        $this->assertSame($rule->id, $reminder->service_reminder_rule_id);
        $this->assertSame($customer->id, $reminder->customer_id);
        $this->assertSame($kendaraan->id, $reminder->kendaraan_id);
        $this->assertSame($service->id, $reminder->service_id);
        $this->assertSame('pending', $reminder->status);

        Artisan::call('reminders:generate-service');

        $this->assertSame(1, ServiceReminder::query()->count());
    }

    public function test_generate_service_reminders_ignores_inactive_rule(): void
    {
        ServiceReminderRule::create([
            'name' => 'Motor Nonaktif',
            'vehicle_type' => 'motor',
            'days_interval' => 30,
            'km_interval' => null,
            'is_active' => false,
        ]);

        $this->makeCustomerService(now()->subDays(40));

        Artisan::call('reminders:generate-service');

        $this->assertDatabaseCount('service_reminders', 0);
    }

    public function test_generate_service_reminders_can_use_km_interval(): void
    {
        $rule = ServiceReminderRule::create([
            'name' => 'Motor 200 KM',
            'vehicle_type' => 'motor',
            'days_interval' => null,
            'km_interval' => 200,
            'is_active' => true,
        ]);

        [$customer, $kendaraan, $service] = $this->makeCustomerService(now()->subDays(10));

        $kendaraan->update([
            'odometer_terakhir' => 1500,
        ]);

        $service->update([
            'odometer_saat_service' => 1200,
        ]);

        Artisan::call('reminders:generate-service');

        $this->assertDatabaseHas('service_reminders', [
            'service_reminder_rule_id' => $rule->id,
            'customer_id' => $customer->id,
            'kendaraan_id' => $kendaraan->id,
            'service_id' => $service->id,
            'status' => 'pending',
        ]);
    }

    public function test_admin_can_view_generated_service_reminders_list(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $rule = ServiceReminderRule::create([
            'name' => 'Motor 90 Hari',
            'vehicle_type' => 'motor',
            'days_interval' => 90,
            'is_active' => true,
        ]);

        [$customer, $kendaraan, $service] = $this->makeCustomerService(now()->subDays(91));

        ServiceReminder::create([
            'service_reminder_rule_id' => $rule->id,
            'customer_id' => $customer->id,
            'kendaraan_id' => $kendaraan->id,
            'service_id' => $service->id,
            'recommended_date' => now()->toDateString(),
            'status' => 'pending',
            'message' => 'Waktunya service lagi',
        ]);

        $this->actingAs($admin)
            ->get('/admin/service-reminders')
            ->assertOk()
            ->assertSee('Waktunya service lagi')
            ->assertSee($kendaraan->plat_nomor);
    }

    public function test_admin_can_mark_service_reminder_sent_and_failed(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $rule = ServiceReminderRule::create([
            'name' => 'Motor 90 Hari',
            'vehicle_type' => 'motor',
            'days_interval' => 90,
            'is_active' => true,
        ]);

        [$customer, $kendaraan, $service] = $this->makeCustomerService(now()->subDays(91));

        $reminder = ServiceReminder::create([
            'service_reminder_rule_id' => $rule->id,
            'customer_id' => $customer->id,
            'kendaraan_id' => $kendaraan->id,
            'service_id' => $service->id,
            'recommended_date' => now()->toDateString(),
            'status' => 'pending',
            'message' => 'Waktunya service lagi',
        ]);

        $this->actingAs($admin);

        Livewire::test(ListServiceReminders::class)
            ->callTableAction('mark_sent', $reminder)
            ->assertHasNoFormErrors();

        $reminder->refresh();
        $this->assertSame('sent', $reminder->status);
        $this->assertNotNull($reminder->sent_at);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'service_reminder.sent',
            'subject_type' => 'ServiceReminder',
            'subject_id' => $reminder->id,
        ]);

        Livewire::test(ListServiceReminders::class)
            ->callTableAction('mark_failed', $reminder)
            ->assertHasNoFormErrors();

        $reminder->refresh();
        $this->assertSame('failed', $reminder->status);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'service_reminder.failed',
            'subject_type' => 'ServiceReminder',
            'subject_id' => $reminder->id,
        ]);
    }

    public function test_owner_cannot_access_service_reminder_rule_resource(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->get('/admin/service-reminder-rules')
            ->assertForbidden();
    }

    public function test_service_reminder_command_is_scheduled_daily(): void
    {
        Artisan::call('schedule:list');

        $event = collect(app(Schedule::class)->events())
            ->first(fn ($scheduledEvent) => str_contains($scheduledEvent->command ?? '', 'reminders:generate-service'));

        $this->assertNotNull($event);
        $this->assertSame('0 0 * * *', $event->getExpression());
    }

    /**
     * @return array{0: Customer, 1: Kendaraan, 2: Service}
     */
    private function makeCustomerService(\Carbon\Carbon $serviceDate): array
    {
        $customerUser = User::factory()->create([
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
            'odometer_terakhir' => 1500,
        ]);

        $service = Service::create([
            'kendaraan_id' => $kendaraan->id,
            'mekanik_id' => $mekanik->id,
            'assigned_mekanik_id' => $mekanik->id,
            'tanggal' => $serviceDate->toDateString(),
            'keluhan' => 'Servis rutin',
            'status' => 'submitted',
            'operational_status' => 'done',
            'odometer_saat_service' => 1200,
            'total_biaya' => 125000,
        ]);

        return [$customer, $kendaraan, $service];
    }
}
