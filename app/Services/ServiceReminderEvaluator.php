<?php

namespace App\Services;

use App\Models\Service;
use App\Models\ServiceReminderRule;
use Illuminate\Support\Collection;

class ServiceReminderEvaluator
{
    public function isDue(Service $service, ServiceReminderRule $rule): bool
    {
        $dueByDays = false;
        $dueByKm = false;

        if ($rule->days_interval !== null) {
            $dueByDays = $service->tanggal !== null
                && $service->tanggal->lte(today()->subDays($rule->days_interval));
        }

        if ($rule->km_interval !== null) {
            $kendaraanKm = (int) ($service->kendaraan?->odometer_terakhir ?? 0);
            $serviceKm = (int) ($service->odometer_saat_service ?? 0);
            $dueByKm = ($kendaraanKm - $serviceKm) >= $rule->km_interval;
        }

        return $dueByDays || $dueByKm;
    }

    public function messageFor(Service $service, ServiceReminderRule $rule): string
    {
        $distance = max(0, (int) ($service->kendaraan?->odometer_terakhir ?? 0) - (int) ($service->odometer_saat_service ?? 0));

        if ($rule->km_interval !== null && $distance > 0) {
            return trim("Aturan {$rule->name}: sudah menempuh {$distance} km sejak servis terakhir.");
        }

        return trim("Pengingat servis untuk {$service->kendaraan->merk} {$service->kendaraan->model} berdasarkan aturan {$rule->name}.");
    }

    public function recommendationForService(Service $service, Collection $rules): ?array
    {
        $matchingRules = $rules
            ->filter(fn (ServiceReminderRule $rule): bool => $this->matchesVehicle($service, $rule))
            ->values();

        $matchingRule = $matchingRules
            ->first(fn (ServiceReminderRule $rule): bool => $this->isDue($service, $rule));

        if ($matchingRule) {
            return [
                'plat_nomor' => $service->kendaraan->plat_nomor,
                'message' => $this->messageFor($service, $matchingRule),
            ];
        }

        if ($matchingRules->isNotEmpty()) {
            return null;
        }

        $currentOdometer = $service->kendaraan?->odometer_terakhir;
        $lastServiceOdometer = $service->odometer_saat_service;

        if (! is_int($currentOdometer) || ! is_int($lastServiceOdometer)) {
            return null;
        }

        $distance = $currentOdometer - $lastServiceOdometer;

        if ($distance < 2000) {
            return null;
        }

        return [
            'plat_nomor' => $service->kendaraan->plat_nomor,
            'message' => 'Sudah menempuh ' . $distance . ' km sejak servis terakhir.',
        ];
    }

    public function matchesVehicle(Service $service, ServiceReminderRule $rule): bool
    {
        return $rule->vehicle_type === null || $rule->vehicle_type === $service->kendaraan?->jenis;
    }
}
