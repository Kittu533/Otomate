<?php

namespace App\Filament\Widgets;

use App\Models\Transaction;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OwnerRevenueWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->role === 'owner';
    }

    protected function getStats(): array
    {
        $baseQuery = Transaction::query()->where('is_void', false);

        $todayRevenue = (float) (clone $baseQuery)
            ->where('tipe', 'pemasukan')
            ->whereDate('tanggal', today())
            ->sum('nominal');

        $monthRevenue = (float) (clone $baseQuery)
            ->where('tipe', 'pemasukan')
            ->whereYear('tanggal', today()->year)
            ->whereMonth('tanggal', today()->month)
            ->sum('nominal');

        $totalIncome = (float) (clone $baseQuery)->where('tipe', 'pemasukan')->sum('nominal');
        $totalExpense = (float) (clone $baseQuery)
            ->where('tipe', 'pengeluaran')
            ->where('approval_status', 'approved')
            ->sum('nominal');
        $paidServiceTransactions = (clone $baseQuery)
            ->where('tipe', 'pemasukan')
            ->whereNotNull('service_id')
            ->with('service.serviceDetails.product')
            ->get();
        $totalHpp = (float) $paidServiceTransactions->sum(function (Transaction $transaction): float {
            return (float) $transaction->service?->serviceDetails
                ->where('product.tipe', 'barang')
                ->sum(fn ($detail): float => (float) $detail->hpp_snapshot * $detail->qty);
        });
        $totalMargin = (float) $paidServiceTransactions->sum(function (Transaction $transaction): float {
            $service = $transaction->service;

            if (! $service) {
                return 0;
            }

            $hpp = (float) $service->serviceDetails
                ->where('product.tipe', 'barang')
                ->sum(fn ($detail): float => (float) $detail->hpp_snapshot * $detail->qty);

            return (float) $service->total_biaya - $hpp;
        });
        $net = $totalIncome - $totalExpense;

        return [
            Stat::make('Revenue Hari Ini', number_format($todayRevenue, 0, ',', '.')),
            Stat::make('Revenue Bulan Ini', number_format($monthRevenue, 0, ',', '.')),
            Stat::make('Total Pemasukan', number_format($totalIncome, 0, ',', '.')),
            Stat::make('Total Pengeluaran', number_format($totalExpense, 0, ',', '.')),
            Stat::make('Total HPP Barang', number_format($totalHpp, 0, ',', '.')),
            Stat::make('Total Margin', number_format($totalMargin, 0, ',', '.')),
            Stat::make('Net Total', number_format($net, 0, ',', '.')),
        ];
    }
}
