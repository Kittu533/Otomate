<?php

namespace App\Filament\Widgets;

use App\Models\ServiceBooking;
use App\Support\UiLabel;
use Filament\Widgets\ChartWidget;

class AdminBookingStatusChartWidget extends ChartWidget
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
        return 'Status Booking Pelanggan';
    }

    public function getDescription(): ?string
    {
        return 'Ringkasan booking yang perlu dipantau admin.';
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $statuses = [
            'requested',
            'confirmed',
            'assigned',
            'checked_in',
            'inspection',
            'in_progress',
            'ready_for_pickup',
            'done',
            'rejected',
        ];
        $counts = ServiceBooking::query()
            ->selectRaw('status, count(*) as total')
            ->whereIn('status', $statuses)
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'labels' => collect($statuses)
                ->map(fn (string $status): string => UiLabel::bookingStatus($status))
                ->all(),
            'datasets' => [
                [
                    'label' => 'Booking',
                    'data' => collect($statuses)
                        ->map(fn (string $status): int => (int) ($counts[$status] ?? 0))
                        ->all(),
                    'backgroundColor' => '#f59e0b',
                    'borderRadius' => 10,
                    'borderSkipped' => false,
                ],
            ],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => [
                        'precision' => 0,
                    ],
                ],
                'x' => [
                    'grid' => [
                        'display' => false,
                    ],
                ],
            ],
        ];
    }
}
