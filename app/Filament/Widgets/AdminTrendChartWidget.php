<?php

namespace App\Filament\Widgets;

use App\Services\AdminTrendService;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class AdminTrendChartWidget extends ChartWidget
{
    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = 'full';

    protected ?string $maxHeight = '24rem';

    public ?string $filter = 'daily_7';

    public static function canView(): bool
    {
        return auth()->user()?->role === 'admin';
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
            'adminDetails' => $report['rows'],
            'datasets' => [
                [
                    'label' => 'Pemasukan',
                    'data' => collect($report['rows'])->pluck('income')->all(),
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.16)',
                    'pointBackgroundColor' => '#f59e0b',
                    'pointRadius' => 4,
                    'pointHoverRadius' => 6,
                    'fill' => true,
                    'tension' => 0.35,
                    'yAxisID' => 'amount',
                ],
                [
                    'label' => 'Pengeluaran Disetujui',
                    'data' => collect($report['rows'])->pluck('approved_expense')->all(),
                    'borderColor' => '#f43f5e',
                    'backgroundColor' => 'rgba(244, 63, 94, 0.10)',
                    'pointBackgroundColor' => '#f43f5e',
                    'pointRadius' => 4,
                    'pointHoverRadius' => 6,
                    'fill' => true,
                    'tension' => 0.35,
                    'yAxisID' => 'amount',
                ],
                [
                    'label' => 'Saldo Bersih',
                    'data' => collect($report['rows'])->pluck('net')->all(),
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.12)',
                    'pointBackgroundColor' => '#10b981',
                    'pointRadius' => 4,
                    'pointHoverRadius' => 6,
                    'fill' => true,
                    'tension' => 0.35,
                    'yAxisID' => 'amount',
                ],
                [
                    'type' => 'bar',
                    'label' => 'Transaksi Valid',
                    'data' => collect($report['rows'])->pluck('valid_count')->all(),
                    'backgroundColor' => 'rgba(56, 189, 248, 0.7)',
                    'hoverBackgroundColor' => 'rgba(56, 189, 248, 0.92)',
                    'borderRadius' => 10,
                    'borderSkipped' => false,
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
                                const raw = Number(context.raw || 0);
                                const formatted = new Intl.NumberFormat('id-ID').format(raw);

                                if (context.dataset.yAxisID === 'amount') {
                                    return `${context.dataset.label}: Rp ${formatted}`;
                                }

                                return `${context.dataset.label}: ${formatted} transaksi`;
                            },
                            afterBody(items) {
                                const item = items?.[0];
                                const detail = item?.chart?.data?.adminDetails?.[item.dataIndex];

                                if (! detail) {
                                    return [];
                                }

                                const formatCurrency = (value) => `Rp ${new Intl.NumberFormat('id-ID').format(Number(value || 0))}`;

                                return [
                                    `Pengeluaran pending: ${formatCurrency(detail.pending_expense)}`,
                                    `Saldo bersih: ${formatCurrency(detail.net)}`,
                                    `Transaksi pending: ${new Intl.NumberFormat('id-ID').format(Number(detail.pending_count || 0))}`,
                                    `Transaksi void: ${new Intl.NumberFormat('id-ID').format(Number(detail.void_count || 0))}`,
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
                    count: {
                        type: 'linear',
                        position: 'right',
                        beginAtZero: true,
                        grace: 1,
                        grid: {
                            drawOnChartArea: false,
                        },
                        ticks: {
                            callback(value) {
                                return `${new Intl.NumberFormat('id-ID').format(value)} trx`;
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

    private function getReport(): array
    {
        return app(AdminTrendService::class)->getReport($this->filter ?: 'daily_7');
    }
}
