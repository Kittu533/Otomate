<?php

namespace App\Filament\Widgets;

use App\Services\OwnerTrendService;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class OwnerTrendChartWidget extends ChartWidget
{
    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = 'full';

    protected string $view = 'filament.widgets.owner-trend-chart-widget';

    protected ?string $maxHeight = '26rem';

    public ?string $filter = 'daily_7';

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public ?int $selectedPointIndex = null;

    protected ?array $reportCache = null;

    protected ?string $reportCacheKey = null;

    public static function canView(): bool
    {
        return auth()->user()?->role === 'owner';
    }

    public function mount(): void
    {
        parent::mount();

        $this->syncSelectedPointIndex();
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

    public function getHeading(): ?string
    {
        return $this->getReport()['heading'];
    }

    public function getDescription(): ?string
    {
        return $this->getReport()['description'];
    }

    protected function getData(): array
    {
        $report = $this->getReport();

        return [
            'labels' => collect($report['rows'])->pluck('date_label')->all(),
            'ownerDetails' => $report['rows'],
            'datasets' => [
                [
                    'label' => 'Pendapatan',
                    'data' => collect($report['rows'])->pluck('revenue')->all(),
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.16)',
                    'pointBackgroundColor' => '#f59e0b',
                    'pointHoverRadius' => 6,
                    'pointRadius' => 4,
                    'tension' => 0.35,
                    'fill' => true,
                    'yAxisID' => 'amount',
                ],
                [
                    'label' => 'Margin',
                    'data' => collect($report['rows'])->pluck('margin')->all(),
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.12)',
                    'pointBackgroundColor' => '#10b981',
                    'pointHoverRadius' => 6,
                    'pointRadius' => 4,
                    'tension' => 0.35,
                    'fill' => true,
                    'yAxisID' => 'amount',
                ],
                [
                    'type' => 'bar',
                    'label' => 'Volume Servis',
                    'data' => collect($report['rows'])->pluck('volume')->all(),
                    'borderRadius' => 8,
                    'borderSkipped' => false,
                    'backgroundColor' => 'rgba(14, 165, 233, 0.7)',
                    'hoverBackgroundColor' => 'rgba(14, 165, 233, 0.9)',
                    'yAxisID' => 'volume',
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
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        labels: {
                            usePointStyle: true,
                        },
                    },
                    tooltip: {
                        callbacks: {
                            label(context) {
                                const formatter = new Intl.NumberFormat('id-ID');
                                const raw = Number(context.raw || 0);

                                if (context.dataset.yAxisID === 'amount') {
                                    return `${context.dataset.label}: Rp ${formatter.format(raw)}`;
                                }

                                return `${context.dataset.label}: ${formatter.format(raw)} servis`;
                            },
                            afterBody(items) {
                                const item = items?.[0];
                                const detail = item?.chart?.data?.ownerDetails?.[item.dataIndex];

                                if (! detail) {
                                    return [];
                                }

                                const formatter = new Intl.NumberFormat('id-ID');

                                return [
                                    `Jumlah transaksi: ${detail.transaction_count}`,
                                    `Rata-rata tiket: Rp ${formatter.format(Number(detail.average_ticket || 0))}`,
                                    `Top Mekanik: ${detail.top_mekanik_label}`,
                                    `Top Layanan: ${detail.top_service_label}`,
                                ];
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
                    volume: {
                        type: 'linear',
                        position: 'right',
                        beginAtZero: true,
                        grace: 1,
                        grid: {
                            drawOnChartArea: false,
                        },
                        ticks: {
                            callback(value) {
                                return `${new Intl.NumberFormat('id-ID').format(value)} servis`;
                            },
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

    public function updatedFilter(): void
    {
        $this->resetTrendState();
    }

    public function updatedDateFrom(): void
    {
        $this->resetTrendState();
    }

    public function updatedDateTo(): void
    {
        $this->resetTrendState();
    }

    public function selectPoint(int $index): void
    {
        $lastIndex = count($this->getReport()['rows']) - 1;

        $this->selectedPointIndex = max(0, min($index, $lastIndex));
    }

    public function resetDateRange(): void
    {
        $this->dateFrom = null;
        $this->dateTo = null;

        $this->resetTrendState();
    }

    public function getSelectedPointProperty(): ?array
    {
        $rows = $this->getReport()['rows'];

        if ($rows === []) {
            return null;
        }

        $index = $this->selectedPointIndex ?? array_key_last($rows);

        return $rows[$index] ?? end($rows);
    }

    public function getExportQueryProperty(): array
    {
        return array_filter([
            'period' => $this->filter ?: 'daily_7',
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
        ]);
    }

    public function getSelectedPointHistoryUrlProperty(): string
    {
        $selectedPoint = $this->selectedPoint;

        if (! $selectedPoint) {
            return url('/admin/owner-transaction-history');
        }

        return url('/admin/owner-transaction-history?' . http_build_query([
            'date_from' => $selectedPoint['start_date'],
            'date_to' => $selectedPoint['end_date'],
            'type' => 'pemasukan',
        ]));
    }

    protected function getReport(): array
    {
        $cacheKey = implode('|', [
            $this->filter ?: 'daily_7',
            $this->dateFrom ?: '-',
            $this->dateTo ?: '-',
        ]);

        if ($this->reportCacheKey === $cacheKey && $this->reportCache !== null) {
            return $this->reportCache;
        }

        $this->reportCacheKey = $cacheKey;
        $this->reportCache = app(OwnerTrendService::class)->getReport(
            $this->filter ?: 'daily_7',
            $this->dateFrom,
            $this->dateTo,
        );

        return $this->reportCache;
    }

    private function resetTrendState(): void
    {
        $this->cachedData = null;
        $this->reportCache = null;
        $this->reportCacheKey = null;

        $this->syncSelectedPointIndex();
    }

    private function syncSelectedPointIndex(): void
    {
        $rows = $this->getReport()['rows'];

        $this->selectedPointIndex = $rows === [] ? null : array_key_last($rows);
    }
}
