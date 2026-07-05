<?php

namespace App\Filament\Widgets;

use App\Models\Transaction;
use App\Support\Rupiah;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FinanceRecapWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = 'full';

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
        $pendingExpense = (float) (clone $baseQuery)
            ->where('tipe', 'pengeluaran')
            ->where('approval_status', 'pending')
            ->sum('nominal');
        $voidedCount = Transaction::query()
            ->whereNull('service_id')
            ->whereNull('payment_id')
            ->where('is_void', true)
            ->count();
        $validTransactionCount = (clone $baseQuery)->count();
        $net = $income - $expense;

        return [
            Stat::make('Pemasukan', Rupiah::format($income))
                ->description(number_format($validTransactionCount) . ' transaksi valid')
                ->color('success'),
            Stat::make('Pengeluaran Disetujui', Rupiah::format($expense))
                ->description('Sudah lolos persetujuan owner')
                ->color('danger'),
            Stat::make('Saldo Bersih', Rupiah::format($net))
                ->description('Selisih pemasukan dan pengeluaran')
                ->color($net >= 0 ? 'primary' : 'danger'),
            Stat::make('Menunggu Persetujuan', Rupiah::format($pendingExpense))
                ->description('Pengeluaran yang belum disetujui')
                ->color('warning'),
            Stat::make('Transaksi Dibatalkan', number_format($voidedCount))
                ->description('Tidak dihitung ke ringkasan keuangan')
                ->color('gray'),
        ];
    }
}
