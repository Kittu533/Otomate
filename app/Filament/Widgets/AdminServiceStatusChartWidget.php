<?php

namespace App\Filament\Widgets;

use App\Models\Service;
use App\Support\UiLabel;
use Filament\Widgets\ChartWidget;

class AdminServiceStatusChartWidget extends ChartWidget
{
    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = 1;

    protected ?string $maxHeight = '18rem';

    public static function canView(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    public function getHeading(): ?string
    {
        return 'Distribusi Status Servis';
    }

    public function getDescription(): ?string
    {
        return 'Posisi unit dari antri sampai selesai.';
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $statuses = Service::operationalWorkflow();
        $counts = Service::query()
            ->selectRaw('operational_status, count(*) as total')
            ->whereIn('operational_status', $statuses)
            ->groupBy('operational_status')
            ->pluck('total', 'operational_status');

        return [
            'labels' => collect($statuses)
                ->map(fn (string $status): string => UiLabel::serviceStatus($status))
                ->all(),
            'datasets' => [
                [
                    'label' => 'Servis',
                    'data' => collect($statuses)
                        ->map(fn (string $status): int => (int) ($counts[$status] ?? 0))
                        ->all(),
                    'backgroundColor' => [
                        '#94a3b8',
                        '#38bdf8',
                        '#818cf8',
                        '#f59e0b',
                        '#10b981',
                        '#22c55e',
                    ],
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
