<?php

namespace App\Filament\Widgets;

use App\Services\OwnerTrendService;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class OwnerTrendChartWidget extends ChartWidget
{
    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = 'full';

    protected ?string $heading = 'Grafik Tren Bisnis';

    protected ?string $description = 'Visual revenue, margin, dan volume service berdasarkan periode yang dipilih.';

    public static function canView(): bool
    {
        return auth()->user()?->role === 'owner';
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getFilters(): ?array
    {
        return [
            'daily_7' => '7 Hari',
            'daily_30' => '30 Hari',
            'weekly_12' => '12 Minggu',
            'monthly_6' => '6 Bulan',
        ];
    }

    protected function getData(): array
    {
        $report = app(OwnerTrendService::class)->getReport($this->filter ?: 'daily_7');

        return [
            'labels' => collect($report['rows'])->pluck('date_label')->all(),
            'datasets' => [
                [
                    'label' => 'Revenue',
                    'data' => collect($report['rows'])->pluck('revenue')->all(),
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.12)',
                    'tension' => 0.35,
                    'fill' => false,
                    'yAxisID' => 'amount',
                ],
                [
                    'label' => 'Margin',
                    'data' => collect($report['rows'])->pluck('margin')->all(),
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.12)',
                    'tension' => 0.35,
                    'fill' => false,
                    'yAxisID' => 'amount',
                ],
                [
                    'label' => 'Volume Service',
                    'data' => collect($report['rows'])->pluck('volume')->all(),
                    'borderColor' => '#0ea5e9',
                    'backgroundColor' => 'rgba(14, 165, 233, 0.18)',
                    'tension' => 0.35,
                    'fill' => false,
                    'yAxisID' => 'volume',
                ],
            ],
        ];
    }

    protected function getOptions(): array | RawJs | null
    {
        return [
            'interaction' => [
                'mode' => 'index',
                'intersect' => false,
            ],
            'scales' => [
                'amount' => [
                    'type' => 'linear',
                    'position' => 'left',
                    'beginAtZero' => true,
                ],
                'volume' => [
                    'type' => 'linear',
                    'position' => 'right',
                    'beginAtZero' => true,
                    'grid' => [
                        'drawOnChartArea' => false,
                    ],
                ],
            ],
        ];
    }
}
