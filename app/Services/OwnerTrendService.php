<?php

namespace App\Services;

use App\Models\Service;
use App\Models\Transaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class OwnerTrendService
{
    public function getReport(string $period = 'daily_7', ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $definition = $this->getPeriodDefinition($period, $dateFrom, $dateTo);
        $startDate = $definition['start']->toDateString();
        $endDate = $definition['end']->toDateString();

        $serviceCounts = Service::query()
            ->whereDate('tanggal', '>=', $startDate)
            ->whereDate('tanggal', '<=', $endDate)
            ->get()
            ->groupBy(fn (Service $service): string => $this->getBucketKey($period, Carbon::parse($service->tanggal)))
            ->map->count();

        $transactionsByDate = Transaction::query()
            ->where('is_void', false)
            ->where('tipe', 'pemasukan')
            ->whereNotNull('service_id')
            ->whereDate('tanggal', '>=', $startDate)
            ->whereDate('tanggal', '<=', $endDate)
            ->with('service.mekanik', 'service.serviceDetails.product')
            ->get()
            ->groupBy(fn (Transaction $transaction): string => $this->getBucketKey($period, Carbon::parse($transaction->tanggal)));

        $rows = collect($definition['points'])
            ->map(function (Carbon $point) use ($period, $serviceCounts, $transactionsByDate, $definition): array {
                $dateKey = $this->getBucketKey($period, $point);
                $transactions = $transactionsByDate->get($dateKey, collect());
                $revenue = (float) $transactions->sum('nominal');
                $margin = (float) $transactions->sum(function (Transaction $transaction): float {
                    $service = $transaction->service;

                    if (! $service) {
                        return 0;
                    }

                    $hpp = (float) $service->serviceDetails
                        ->where('product.tipe', 'barang')
                        ->sum(fn ($detail): float => (float) $detail->hpp_snapshot * $detail->qty);

                    return (float) $service->total_biaya - $hpp;
                });
                $volume = (int) ($serviceCounts[$dateKey] ?? 0);
                $transactionCount = $transactions->count();
                $averageTicket = $transactionCount > 0 ? $revenue / $transactionCount : 0;
                [$bucketStart, $bucketEnd] = $this->getBucketBounds($period, $point, $definition['start'], $definition['end']);

                $topMekanik = $transactions
                    ->groupBy(fn (Transaction $transaction): string => $transaction->service?->mekanik?->name ?? 'Tanpa Mekanik')
                    ->map(fn (Collection $group): float => (float) $group->sum('nominal'))
                    ->sortDesc()
                    ->keys()
                    ->first();

                $topService = $transactions
                    ->flatMap(fn (Transaction $transaction): Collection => $transaction->service?->serviceDetails ?? collect())
                    ->groupBy(fn ($detail): string => $detail->product?->name ?? 'Tanpa Layanan')
                    ->map(fn (Collection $group): float => (float) $group->sum('subtotal'))
                    ->sortDesc()
                    ->keys()
                    ->first();

                return [
                    'date_label' => $definition['label']($point),
                    'date_key' => $dateKey,
                    'start_date' => $bucketStart->toDateString(),
                    'end_date' => $bucketEnd->toDateString(),
                    'revenue' => $revenue,
                    'margin' => $margin,
                    'volume' => $volume,
                    'transaction_count' => $transactionCount,
                    'average_ticket' => $averageTicket,
                    'top_mekanik_label' => $topMekanik ?? 'Belum ada mekanik',
                    'top_service_label' => $topService ?? 'Belum ada layanan',
                ];
            })
            ->values();

        return [
            'period' => $period,
            'heading' => $definition['heading'],
            'description' => $definition['description'],
            'rows' => $rows->all(),
            'maxRevenue' => max(1, (int) $rows->max('revenue')),
            'maxMargin' => max(1, (int) $rows->max('margin')),
            'maxVolume' => max(1, (int) $rows->max('volume')),
        ];
    }

    private function getBucketKey(string $period, Carbon $date): string
    {
        return match ($period) {
            'weekly_12' => $date->copy()->startOfWeek()->toDateString(),
            'monthly_6' => $date->format('Y-m'),
            default => $date->toDateString(),
        };
    }

    private function getPeriodDefinition(string $period, ?string $dateFrom, ?string $dateTo): array
    {
        $definition = match ($period) {
            'daily_30' => [
                'heading' => 'Tren 30 Hari',
                'description' => 'Ringkasan pendapatan, margin, dan volume servis harian untuk 30 hari terakhir.',
                'start' => today()->subDays(29)->startOfDay(),
                'end' => today()->endOfDay(),
                'points' => $this->buildDailyPoints(today()->subDays(29)->startOfDay(), today()->endOfDay()),
                'label' => fn (Carbon $date): string => $date->format('d M'),
            ],
            'weekly_12' => [
                'heading' => 'Tren 12 Minggu',
                'description' => 'Ringkasan pendapatan, margin, dan volume servis mingguan untuk 12 minggu terakhir.',
                'start' => today()->subWeeks(11)->startOfWeek(),
                'end' => today()->endOfWeek(),
                'points' => $this->buildWeeklyPoints(today()->subWeeks(11)->startOfWeek(), today()->endOfWeek()),
                'label' => fn (Carbon $date): string => 'Minggu '.$date->format('d M'),
            ],
            'monthly_6' => [
                'heading' => 'Tren 6 Bulan',
                'description' => 'Ringkasan pendapatan, margin, dan volume servis bulanan untuk 6 bulan terakhir.',
                'start' => today()->subMonths(5)->startOfMonth(),
                'end' => today()->endOfMonth(),
                'points' => $this->buildMonthlyPoints(today()->subMonths(5)->startOfMonth(), today()->endOfMonth()),
                'label' => fn (Carbon $date): string => $date->translatedFormat('M Y'),
            ],
            default => [
                'heading' => 'Tren 7 Hari',
                'description' => 'Ringkasan pendapatan, margin, dan volume servis harian.',
                'start' => today()->subDays(6)->startOfDay(),
                'end' => today()->endOfDay(),
                'points' => $this->buildDailyPoints(today()->subDays(6)->startOfDay(), today()->endOfDay()),
                'label' => fn (Carbon $date): string => $date->format('d M'),
            ],
        };

        if (! $dateFrom && ! $dateTo) {
            return $definition;
        }

        $start = Carbon::parse($dateFrom ?? $definition['start'])->startOfDay();
        $end = Carbon::parse($dateTo ?? $definition['end'])->endOfDay();

        if ($start->gt($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        $points = match ($period) {
            'weekly_12' => $this->buildWeeklyPoints($start, $end),
            'monthly_6' => $this->buildMonthlyPoints($start, $end),
            default => $this->buildDailyPoints($start, $end),
        };

        return [
            'heading' => $definition['heading'],
            'description' => 'Ringkasan pendapatan, margin, dan volume servis sesuai rentang tanggal terpilih.',
            'start' => $start,
            'end' => $end,
            'points' => $points,
            'label' => $definition['label'],
        ];
    }

    private function buildDailyPoints(Carbon $start, Carbon $end): Collection
    {
        $points = [];
        $cursor = $start->copy()->startOfDay();
        $last = $end->copy()->startOfDay();

        while ($cursor->lte($last)) {
            $points[] = $cursor->copy();
            $cursor->addDay();
        }

        return collect($points);
    }

    private function buildWeeklyPoints(Carbon $start, Carbon $end): Collection
    {
        $points = [];
        $cursor = $start->copy()->startOfWeek();
        $last = $end->copy()->startOfWeek();

        while ($cursor->lte($last)) {
            $points[] = $cursor->copy();
            $cursor->addWeek();
        }

        return collect($points);
    }

    private function buildMonthlyPoints(Carbon $start, Carbon $end): Collection
    {
        $points = [];
        $cursor = $start->copy()->startOfMonth();
        $last = $end->copy()->startOfMonth();

        while ($cursor->lte($last)) {
            $points[] = $cursor->copy();
            $cursor->addMonth();
        }

        return collect($points);
    }

    private function getBucketBounds(string $period, Carbon $point, Carbon $rangeStart, Carbon $rangeEnd): array
    {
        [$start, $end] = match ($period) {
            'weekly_12' => [$point->copy()->startOfWeek(), $point->copy()->endOfWeek()],
            'monthly_6' => [$point->copy()->startOfMonth(), $point->copy()->endOfMonth()],
            default => [$point->copy()->startOfDay(), $point->copy()->endOfDay()],
        };

        if ($start->lt($rangeStart)) {
            $start = $rangeStart->copy();
        }

        if ($end->gt($rangeEnd)) {
            $end = $rangeEnd->copy();
        }

        return [$start, $end];
    }
}
