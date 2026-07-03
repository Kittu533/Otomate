<?php

namespace App\Filament\Widgets;

use App\Models\Stok;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class LowStockAlertWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return in_array(auth()->user()?->role, ['admin', 'owner'], true);
    }

    protected function getStats(): array
    {
        $criticalStocks = Stok::query()
            ->critical()
            ->with('product:id,name')
            ->orderBy('jumlah')
            ->orderBy('product_id')
            ->get();

        return [
            Stat::make('Stok Kritis', (string) $criticalStocks->count())
                ->description(
                    $criticalStocks->isEmpty()
                        ? 'Semua stok barang aman.'
                        : $criticalStocks->pluck('product.name')->implode(', ')
                ),
        ];
    }
}
