<?php

namespace App\Filament\Widgets;

use App\Models\Stok;
use Illuminate\Database\Eloquent\Builder;
use Filament\Widgets\ChartWidget;

class OwnerStockStatusChartWidget extends ChartWidget
{
    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = 1;

    protected ?string $maxHeight = '18rem';

    public static function canView(): bool
    {
        return auth()->user()?->role === 'owner';
    }

    public function getHeading(): ?string
    {
        return 'Kesehatan Stok Barang';
    }

    public function getDescription(): ?string
    {
        $criticalNames = Stok::query()
            ->critical()
            ->with('product:id,name')
            ->orderBy('jumlah')
            ->limit(4)
            ->get()
            ->pluck('product.name')
            ->filter()
            ->implode(', ');

        return $criticalNames !== '' ? 'Kritis: ' . $criticalNames : 'Semua stok barang aman.';
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $total = Stok::query()
            ->whereHas('product', fn (Builder $query): Builder => $query->where('tipe', 'barang'))
            ->count();
        $critical = Stok::query()->critical()->count();

        return [
            'labels' => ['Aman', 'Kritis'],
            'datasets' => [
                [
                    'label' => 'Stok',
                    'data' => [
                        max(0, $total - $critical),
                        $critical,
                    ],
                    'backgroundColor' => ['#10b981', '#f43f5e'],
                    'borderWidth' => 0,
                ],
            ],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'cutout' => '62%',
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                ],
            ],
        ];
    }
}
