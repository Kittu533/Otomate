<?php

namespace App\Filament\Pages;

use App\Filament\Resources\FinanceTransactions\FinanceTransactionResource;
use App\Filament\Resources\ServiceBookings\ServiceBookingResource;
use App\Filament\Resources\Services\ServiceResource;
use App\Filament\Resources\Stoks\StokResource;
use App\Filament\Widgets\AdminBookingStatusChartWidget;
use App\Filament\Widgets\AdminServiceStatusChartWidget;
use App\Filament\Widgets\AdminTrendChartWidget;
use App\Filament\Widgets\OwnerMekanikPerformanceChartWidget;
use App\Filament\Widgets\OwnerStockStatusChartWidget;
use App\Filament\Widgets\OwnerTrendChartWidget;
use App\Models\Service;
use App\Models\ServiceBooking;
use App\Models\Stok;
use App\Models\Transaction;
use App\Support\Rupiah;
use BackedEnum;
use Filament\Pages\Dashboard;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;
use Filament\Widgets\WidgetConfiguration;

class AdminDashboard extends Dashboard
{
    protected static bool $isDiscovered = false;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?string $title = 'Dashboard';

    protected string $view = 'filament.pages.admin-dashboard';

    public function getColumns(): int | array
    {
        return [
            'default' => 1,
            'xl' => 2,
        ];
    }

    /**
     * @return array<class-string<Widget> | WidgetConfiguration>
     */
    public function getWidgets(): array
    {
        return match (auth()->user()?->role) {
            'admin' => [
                AdminTrendChartWidget::class,
                AdminServiceStatusChartWidget::class,
                AdminBookingStatusChartWidget::class,
            ],
            'owner' => [
                OwnerTrendChartWidget::class,
                OwnerMekanikPerformanceChartWidget::class,
                OwnerStockStatusChartWidget::class,
            ],
            default => [],
        };
    }

    protected function getViewData(): array
    {
        $role = auth()->user()?->role;

        return [
            'role' => $role,
            'todayLabel' => now()->locale('id')->translatedFormat('l, d F Y'),
            'headline' => $role === 'owner' ? 'Dashboard owner hari ini' : 'Operasional bengkel hari ini',
            'copy' => $role === 'owner'
                ? 'Fokus ke chart utama: pendapatan, margin, performa mekanik, dan kesehatan stok.'
                : 'Fokus ke chart utama: arus keuangan, status servis, dan status booking pelanggan.',
            'summaryCards' => $role === 'owner'
                ? $this->getOwnerSummaryCards()
                : $this->getAdminSummaryCards($role),
        ];
    }

    private function getAdminSummaryCards(?string $role): array
    {
        $transactions = Transaction::query()->where('is_void', false);
        $bookingNeedsResponse = ServiceBooking::query()
            ->where('status', 'requested')
            ->count()
            + ServiceBooking::query()
                ->where('status', 'confirmed')
                ->whereNull('service_id')
                ->count();

        return [
            [
                'label' => 'Kas Hari Ini',
                'value' => Rupiah::format((float) (clone $transactions)
                    ->where('tipe', 'pemasukan')
                    ->whereDate('tanggal', today())
                    ->sum('nominal')),
                'detail' => 'Pemasukan tercatat hari ini',
                'url' => $role === 'admin' ? FinanceTransactionResource::getUrl('index') : null,
            ],
            [
                'label' => 'Booking Respons',
                'value' => number_format($bookingNeedsResponse),
                'detail' => 'Perlu dikonfirmasi atau ditugaskan',
                'url' => $role === 'admin' ? ServiceBookingResource::getUrl('index') : null,
            ],
            [
                'label' => 'Servis Aktif',
                'value' => number_format(Service::query()
                    ->whereIn('operational_status', Service::mekanikOperationalWorkflow())
                    ->count()),
                'detail' => 'Unit masih dalam alur bengkel',
                'url' => $role === 'admin' ? ServiceResource::getUrl('index') : null,
            ],
            [
                'label' => 'Stok Kritis',
                'value' => number_format(Stok::query()->critical()->count()),
                'detail' => 'Barang perlu dicek ulang',
                'url' => $role === 'admin' ? StokResource::getUrl('index') : null,
            ],
        ];
    }

    private function getOwnerSummaryCards(): array
    {
        $transactions = Transaction::query()->where('is_void', false);
        $paidServiceTransactions = (clone $transactions)
            ->where('tipe', 'pemasukan')
            ->whereNotNull('service_id')
            ->with('service.serviceDetails.product')
            ->get();
        $totalHpp = (float) $paidServiceTransactions->sum(function (Transaction $transaction): float {
            return (float) $transaction->service?->serviceDetails
                ->where('product.tipe', 'barang')
                ->sum(fn ($detail): float => (float) $detail->hpp_snapshot * $detail->qty);
        });
        $totalMargin = (float) $paidServiceTransactions->sum(function (Transaction $transaction): float {
            $service = $transaction->service;

            if (! $service) {
                return 0;
            }

            $hpp = (float) $service->serviceDetails
                ->where('product.tipe', 'barang')
                ->sum(fn ($detail): float => (float) $detail->hpp_snapshot * $detail->qty);

            return (float) $service->total_biaya - $hpp;
        });

        return [
            [
                'label' => 'Pendapatan Hari Ini',
                'value' => Rupiah::format((float) (clone $transactions)
                    ->where('tipe', 'pemasukan')
                    ->whereDate('tanggal', today())
                    ->sum('nominal')),
                'detail' => 'Void tidak dihitung',
                'url' => null,
            ],
            [
                'label' => 'Total HPP Barang',
                'value' => Rupiah::format($totalHpp),
                'detail' => 'Biaya barang dari servis',
                'url' => null,
            ],
            [
                'label' => 'Total Margin',
                'value' => Rupiah::format($totalMargin),
                'detail' => 'Selisih servis dan HPP barang',
                'url' => null,
            ],
            [
                'label' => 'Stok Kritis',
                'value' => number_format(Stok::query()->critical()->count()),
                'detail' => 'Barang perlu dicek ulang',
                'url' => null,
            ],
        ];
    }
}
