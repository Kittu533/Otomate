<?php

namespace App\Console\Commands;

use App\Models\Service;
use App\Models\ServiceReminder;
use App\Models\ServiceReminderRule;
use App\Services\ServiceReminderEvaluator;
use Illuminate\Console\Command;

class GenerateServiceReminders extends Command
{
    protected $signature = 'reminders:generate-service';

    protected $description = 'Generate due service reminders from active rules';

    public function __construct(
        private readonly ServiceReminderEvaluator $serviceReminderEvaluator,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $created = 0;

        $rules = ServiceReminderRule::query()
            ->where('is_active', true)
            ->get();

        foreach ($rules as $rule) {
            $services = Service::query()
                ->with('kendaraan.customer')
                ->when($rule->vehicle_type, fn ($query) => $query->whereHas('kendaraan', fn ($kendaraanQuery) => $kendaraanQuery->where('jenis', $rule->vehicle_type)))
                ->orderByDesc('tanggal')
                ->get()
                ->unique('kendaraan_id');

            foreach ($services as $service) {
                $customer = $service->kendaraan?->customer;

                if (! $customer) {
                    continue;
                }

                if (! $this->serviceReminderEvaluator->isDue($service, $rule)) {
                    continue;
                }

                $reminder = ServiceReminder::query()->firstOrCreate(
                    [
                        'service_reminder_rule_id' => $rule->id,
                        'customer_id' => $customer->id,
                        'kendaraan_id' => $service->kendaraan_id,
                        'service_id' => $service->id,
                    ],
                    [
                        'recommended_date' => today()->toDateString(),
                        'status' => 'pending',
                        'message' => $this->serviceReminderEvaluator->messageFor($service, $rule),
                    ],
                );

                if ($reminder->wasRecentlyCreated) {
                    $created++;
                }
            }
        }

        $this->info("Generated {$created} service reminder(s).");

        return self::SUCCESS;
    }
}
