<?php

namespace App\Filament\Widgets;

use App\Models\Transaction;
use App\Support\Rupiah;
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
            Stat::make('Pendapatan Hari Ini', Rupiah::format($todayRevenue)),
            Stat::make('Pendapatan Bulan Ini', Rupiah::format($monthRevenue)),
            Stat::make('Total Pemasukan', Rupiah::format($totalIncome)),
            Stat::make('Total Pengeluaran', Rupiah::format($totalExpense)),
            Stat::make('Total HPP Barang', Rupiah::format($totalHpp)),
            Stat::make('Total Margin', Rupiah::format($totalMargin)),
            Stat::make('Total Bersih', Rupiah::format($net)),
        ];
    }
}
