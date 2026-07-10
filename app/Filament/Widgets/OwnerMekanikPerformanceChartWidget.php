<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class OwnerMekanikPerformanceChartWidget extends ChartWidget
{
    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = 'full';

    protected ?string $maxHeight = '22rem';

    public static function canView(): bool
    {
        return auth()->user()?->role === 'owner';
    }

    public function getHeading(): ?string
    {
        return 'Performa Mekanik';
    }

    public function getDescription(): ?string
    {
        return 'Pendapatan dan volume servis per mekanik.';
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $rows = User::query()
            ->where('users.role', 'mekanik')
            ->where('users.is_active', true)
            ->leftJoin('services', 'services.mekanik_id', '=', 'users.id')
            ->leftJoin('transactions', function ($join): void {
                $join->on('transactions.service_id', '=', 'services.id')
                    ->where('transactions.tipe', 'pemasukan')
                    ->where('transactions.is_void', false);
            })
            ->selectRaw('users.name, count(distinct services.id) as service_count, coalesce(sum(transactions.nominal), 0) as revenue')
            ->groupBy('users.id', 'users.name')
            ->havingRaw('count(distinct services.id) > 0 or coalesce(sum(transactions.nominal), 0) > 0')
            ->orderByDesc('revenue')
            ->limit(8)
            ->get();

        return [
            'labels' => $rows->pluck('name')->all(),
            'datasets' => [
                [
                    'label' => 'Pendapatan',
                    'data' => $rows->pluck('revenue')->map(fn ($value): float => (float) $value)->all(),
                    'backgroundColor' => '#f59e0b',
                    'borderRadius' => 10,
                    'borderSkipped' => false,
                    'yAxisID' => 'amount',
                ],
                [
                    'type' => 'line',
                    'label' => 'Servis',
                    'data' => $rows->pluck('service_count')->map(fn ($value): int => (int) $value)->all(),
                    'borderColor' => '#38bdf8',
                    'backgroundColor' => 'rgba(56, 189, 248, 0.16)',
                    'pointBackgroundColor' => '#38bdf8',
                    'tension' => 0.35,
                    'yAxisID' => 'count',
                ],
            ],
        ];
    }

    protected function getOptions(): array | RawJs | null
    {
        return RawJs::make(<<<'JS'
            {
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        labels: {
                            usePointStyle: true,
                        },
                    },
                    tooltip: {
                        callbacks: {
                            label(context) {
                                const value = Number(context.raw || 0);
                                const formatted = new Intl.NumberFormat('id-ID').format(value);

                                if (context.dataset.yAxisID === 'amount') {
                                    return `${context.dataset.label}: Rp ${formatted}`;
                                }

                                return `${context.dataset.label}: ${formatted} servis`;
                            },
                        },
                    },
                },
                scales: {
                    amount: {
                        type: 'linear',
                        position: 'left',
                        beginAtZero: true,
                        ticks: {
                            callback(value) {
                                return `Rp ${new Intl.NumberFormat('id-ID').format(value)}`;
                            },
                        },
                    },
                    count: {
                        type: 'linear',
                        position: 'right',
                        beginAtZero: true,
                        grid: {
                            drawOnChartArea: false,
                        },
                        ticks: {
                            precision: 0,
                        },
                    },
                    x: {
                        grid: {
                            display: false,
                        },
                    },
                },
            }
        JS);
    }
}
