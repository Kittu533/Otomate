<?php

namespace App\Filament\Widgets;

use App\Models\Transaction;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FinanceRecapWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    protected function getStats(): array
    {
        $baseQuery = Transaction::query()
            ->whereNull('service_id')
            ->whereNull('payment_id')
            ->where('is_void', false);

        $income = (float) (clone $baseQuery)->where('tipe', 'pemasukan')->sum('nominal');
        $expense = (float) (clone $baseQuery)
            ->where('tipe', 'pengeluaran')
            ->where('approval_status', 'approved')
            ->sum('nominal');
        $net = $income - $expense;

        return [
            Stat::make('Pemasukan', number_format($income, 0, ',', '.')),
            Stat::make('Pengeluaran', number_format($expense, 0, ',', '.')),
            Stat::make('Net', number_format($net, 0, ',', '.')),
        ];
    }
}
