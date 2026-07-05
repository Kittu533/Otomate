<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AdminTrendService
{
    public function getReport(string $period = 'daily_7'): array
    {
        $definition = $this->getPeriodDefinition($period);
        $startDate = $definition['start']->toDateString();
        $endDate = $definition['end']->toDateString();

        $transactionsByDate = Transaction::query()
            ->whereNull('service_id')
            ->whereNull('payment_id')
            ->whereDate('tanggal', '>=', $startDate)
            ->whereDate('tanggal', '<=', $endDate)
            ->get()
            ->groupBy(fn (Transaction $transaction): string => $this->getBucketKey($period, Carbon::parse($transaction->tanggal)));

        $rows = collect($definition['points'])
            ->map(function (Carbon $point) use ($definition, $period, $transactionsByDate): array {
                $dateKey = $this->getBucketKey($period, $point);
                $transactions = $transactionsByDate->get($dateKey, collect());
                $validTransactions = $transactions->where('is_void', false);
                $income = (float) $validTransactions
                    ->where('tipe', 'pemasukan')
                    ->sum('nominal');
                $approvedExpense = (float) $validTransactions
                    ->where('tipe', 'pengeluaran')
                    ->where('approval_status', 'approved')
                    ->sum('nominal');
                $pendingExpense = (float) $validTransactions
                    ->where('tipe', 'pengeluaran')
                    ->where('approval_status', 'pending')
                    ->sum('nominal');
                $net = $income - $approvedExpense;

                return [
                    'date_label' => $definition['label']($point),
                    'income' => $income,
                    'approved_expense' => $approvedExpense,
                    'pending_expense' => $pendingExpense,
                    'net' => $net,
                    'valid_count' => $validTransactions->count(),
                    'void_count' => $transactions->where('is_void', true)->count(),
                    'approved_count' => $validTransactions
                        ->where('tipe', 'pengeluaran')
                        ->where('approval_status', 'approved')
                        ->count(),
                    'pending_count' => $validTransactions
                        ->where('tipe', 'pengeluaran')
                        ->where('approval_status', 'pending')
                        ->count(),
                ];
            })
            ->values();

        return [
            'heading' => $definition['heading'],
            'description' => $definition['description'],
            'rows' => $rows->all(),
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

    private function getPeriodDefinition(string $period): array
    {
        return match ($period) {
            'daily_30' => [
                'heading' => 'Tren Keuangan 30 Hari',
                'description' => 'Pantau pemasukan, pengeluaran yang disetujui, saldo bersih, dan jumlah transaksi selama 30 hari terakhir.',
                'start' => today()->subDays(29)->startOfDay(),
                'end' => today()->endOfDay(),
                'points' => $this->buildDailyPoints(today()->subDays(29)->startOfDay(), today()->endOfDay()),
                'label' => fn (Carbon $date): string => $date->translatedFormat('d M'),
            ],
            'weekly_12' => [
                'heading' => 'Tren Keuangan 12 Minggu',
                'description' => 'Lihat ritme pemasukan dan pengeluaran operasional bengkel per minggu untuk 12 minggu terakhir.',
                'start' => today()->subWeeks(11)->startOfWeek(),
                'end' => today()->endOfWeek(),
                'points' => $this->buildWeeklyPoints(today()->subWeeks(11)->startOfWeek(), today()->endOfWeek()),
                'label' => fn (Carbon $date): string => 'Minggu ' . $date->translatedFormat('d M'),
            ],
            'monthly_6' => [
                'heading' => 'Tren Keuangan 6 Bulan',
                'description' => 'Bandingkan performa keuangan operasional per bulan selama 6 bulan terakhir.',
                'start' => today()->subMonths(5)->startOfMonth(),
                'end' => today()->endOfMonth(),
                'points' => $this->buildMonthlyPoints(today()->subMonths(5)->startOfMonth(), today()->endOfMonth()),
                'label' => fn (Carbon $date): string => $date->translatedFormat('M Y'),
            ],
            default => [
                'heading' => 'Tren Keuangan 7 Hari',
                'description' => 'Ringkasan pemasukan, pengeluaran yang disetujui, dan saldo bersih harian untuk 7 hari terakhir.',
                'start' => today()->subDays(6)->startOfDay(),
                'end' => today()->endOfDay(),
                'points' => $this->buildDailyPoints(today()->subDays(6)->startOfDay(), today()->endOfDay()),
                'label' => fn (Carbon $date): string => $date->translatedFormat('d M'),
            ],
        };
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
}
