<?php

namespace App\Services;

use App\Models\User;

class OwnerMekanikPerformanceService
{
    public function getReport(?string $dateFrom = null, ?string $dateTo = null): array
    {
        $mekaniks = User::query()
            ->where('role', 'mekanik')
            ->where('is_active', true)
            ->with([
                'services' => fn ($query) => $query
                    ->when($dateFrom, fn ($serviceQuery, string $value) => $serviceQuery->whereDate('tanggal', '>=', $value))
                    ->when($dateTo, fn ($serviceQuery, string $value) => $serviceQuery->whereDate('tanggal', '<=', $value))
                    ->with(['transactions' => fn ($transactionQuery) => $transactionQuery
                        ->where('tipe', 'pemasukan')
                        ->where('is_void', false)
                        ->when($dateFrom, fn ($nestedQuery, string $value) => $nestedQuery->whereDate('tanggal', '>=', $value))
                        ->when($dateTo, fn ($nestedQuery, string $value) => $nestedQuery->whereDate('tanggal', '<=', $value)),
                    ]),
            ])
            ->orderBy('name')
            ->get()
            ->map(function (User $mekanik): array {
                $services = $mekanik->services;
                $serviceCount = $services->count();
                $completedCount = $services->where('operational_status', 'done')->count();
                $revenue = $services
                    ->flatMap->transactions
                    ->sum('nominal');
                $averageTicket = $serviceCount > 0 ? $revenue / $serviceCount : 0;

                return [
                    'name' => $mekanik->name,
                    'service_count' => $serviceCount,
                    'completed_count' => $completedCount,
                    'revenue' => $revenue,
                    'average_ticket' => $averageTicket,
                ];
            })
            ->filter(fn (array $item): bool => $item['service_count'] > 0 || $item['revenue'] > 0)
            ->sortByDesc('revenue')
            ->values();

        return [
            'mekaniks' => $mekaniks,
        ];
    }
}
