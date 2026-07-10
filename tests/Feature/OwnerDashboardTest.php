<?php

namespace Tests\Feature;

use App\Filament\Widgets\LowStockAlertWidget;
use App\Filament\Widgets\MekanikPerformanceWidget;
use App\Filament\Widgets\OwnerRevenueWidget;
use App\Filament\Widgets\OwnerTrendChartWidget;
use App\Filament\Widgets\OwnerTrendWidget;
use App\Models\Customer;
use App\Models\Kendaraan;
use App\Models\Service;
use App\Models\Kategori;
use App\Models\Product;
use App\Models\Stok;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OwnerDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_revenue_widget_with_void_excluded(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 300000,
            'keterangan' => 'Hari ini 1',
            'tanggal' => now()->toDateString(),
            'created_by' => $owner->id,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 200000,
            'keterangan' => 'Hari ini 2',
            'tanggal' => now()->toDateString(),
            'created_by' => $owner->id,
        ]);

        Transaction::create([
            'tipe' => 'pengeluaran',
            'nominal' => 100000,
            'keterangan' => 'Beban',
            'tanggal' => now()->toDateString(),
            'created_by' => $owner->id,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 999999,
            'keterangan' => 'Dibatalkan',
            'tanggal' => now()->toDateString(),
            'created_by' => $owner->id,
            'is_void' => true,
            'voided_by' => $owner->id,
            'void_reason' => 'Salah catat',
            'voided_at' => now(),
        ]);

        $this->actingAs($owner);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Dashboard owner hari ini')
            ->assertSee('Pendapatan Hari Ini')
            ->assertSee('Rp 500.000')
            ->assertSee('Total Margin')
            ->assertSee('Kesehatan Stok Barang')
            ->assertDontSee('999.999');

        Livewire::test(OwnerRevenueWidget::class)
            ->assertSee('Rp 500.000')
            ->assertSee('Rp 100.000')
            ->assertSee('Rp 400.000');
    }

    public function test_owner_can_view_margin_stats_from_service_detail_snapshots(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $kategori = Kategori::create([
            'name' => 'Sparepart',
            'tipe' => 'produk',
        ]);

        $barang = Product::create([
            'kategori_id' => $kategori->id,
            'name' => 'Oli Mesin',
            'harga' => 75000,
            'satuan' => 'botol',
            'tipe' => 'barang',
        ]);

        $service = $this->makeOwnerService($mekanik, 'done', 200000);

        \App\Models\ServiceDetail::create([
            'service_id' => $service->id,
            'product_id' => $barang->id,
            'qty' => 2,
            'harga_satuan' => 75000,
            'subtotal' => 150000,
            'hpp_snapshot' => 40000,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 200000,
            'keterangan' => 'TX-MARGIN',
            'tanggal' => now()->toDateString(),
            'service_id' => $service->id,
            'created_by' => $mekanik->id,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 999999,
            'keterangan' => 'TX-VOID-MARGIN',
            'tanggal' => now()->toDateString(),
            'service_id' => $service->id,
            'created_by' => $mekanik->id,
            'is_void' => true,
            'voided_by' => $owner->id,
            'void_reason' => 'Salah catat',
            'voided_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Total HPP Barang')
            ->assertSee('Rp 80.000')
            ->assertSee('Total Margin')
            ->assertSee('Rp 120.000');

        Livewire::test(OwnerRevenueWidget::class)
            ->assertSee('Rp 80.000')
            ->assertSee('Rp 120.000')
            ->assertDontSee('999.999');
    }

    public function test_owner_can_view_mekanik_performance_widget_with_voided_income_excluded(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $mekanikA = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
            'name' => 'Mekanik A',
        ]);

        $mekanikB = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
            'name' => 'Mekanik B',
        ]);

        $serviceA1 = $this->makeOwnerService($mekanikA, 'done', 100000);
        $serviceA2 = $this->makeOwnerService($mekanikA, 'in_progress', 50000);
        $serviceB1 = $this->makeOwnerService($mekanikB, 'done', 200000);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 100000,
            'keterangan' => 'TX-A1',
            'tanggal' => now()->toDateString(),
            'service_id' => $serviceA1->id,
            'created_by' => $mekanikA->id,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 50000,
            'keterangan' => 'TX-A2',
            'tanggal' => now()->toDateString(),
            'service_id' => $serviceA2->id,
            'created_by' => $mekanikA->id,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 200000,
            'keterangan' => 'TX-B1',
            'tanggal' => now()->toDateString(),
            'service_id' => $serviceB1->id,
            'created_by' => $mekanikB->id,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 999999,
            'keterangan' => 'TX-VOID',
            'tanggal' => now()->toDateString(),
            'service_id' => $serviceA1->id,
            'created_by' => $mekanikA->id,
            'is_void' => true,
            'voided_by' => $owner->id,
            'void_reason' => 'Salah catat',
            'voided_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Performa Mekanik')
            ->assertSee('Mekanik A')
            ->assertSee('Mekanik B');

        Livewire::test(MekanikPerformanceWidget::class)
            ->assertSee('Mekanik A')
            ->assertSee('2 servis')
            ->assertSee('1 selesai')
            ->assertSee('Rp 150.000')
            ->assertSee('Rp 75.000')
            ->assertSee('Unduh XLSX')
            ->assertSee('Mekanik B')
            ->assertSee('1 servis')
            ->assertSee('1 selesai')
            ->assertSee('Rp 200.000')
            ->assertDontSee('999.999');
    }

    public function test_owner_can_filter_mekanik_performance_widget_by_date_range(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
            'name' => 'Mekanik A',
        ]);

        $oldService = $this->makeOwnerService($mekanik, 'done', 100000);
        $oldService->update(['tanggal' => now()->subDays(5)->toDateString()]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 100000,
            'keterangan' => 'TX-OLD',
            'tanggal' => $oldService->tanggal,
            'service_id' => $oldService->id,
            'created_by' => $mekanik->id,
        ]);

        $todayService = $this->makeOwnerService($mekanik, 'done', 150000);
        $todayService->update(['tanggal' => now()->toDateString()]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 150000,
            'keterangan' => 'TX-TODAY',
            'tanggal' => $todayService->tanggal,
            'service_id' => $todayService->id,
            'created_by' => $mekanik->id,
        ]);

        $this->actingAs($owner);

        Livewire::test(MekanikPerformanceWidget::class)
            ->set('dateFrom', now()->toDateString())
            ->set('dateTo', now()->toDateString())
            ->assertSee('Mekanik A')
            ->assertSee('1 servis')
            ->assertSee('1 selesai')
            ->assertSee('150.000')
            ->assertDontSee('100.000');
    }

    public function test_owner_can_view_7_day_trend_widget_with_voided_income_excluded(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $kategori = Kategori::create([
            'name' => 'Sparepart',
            'tipe' => 'produk',
        ]);

        $barang = Product::create([
            'kategori_id' => $kategori->id,
            'name' => 'Oli Mesin',
            'harga' => 75000,
            'satuan' => 'botol',
            'tipe' => 'barang',
        ]);

        $serviceA = $this->makeOwnerService($mekanik, 'done', 200000);
        $serviceA->update(['tanggal' => now()->subDay()->toDateString()]);

        \App\Models\ServiceDetail::create([
            'service_id' => $serviceA->id,
            'product_id' => $barang->id,
            'qty' => 2,
            'harga_satuan' => 75000,
            'hpp_snapshot' => 40000,
            'subtotal' => 150000,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 200000,
            'keterangan' => 'TX-A',
            'tanggal' => now()->subDay()->toDateString(),
            'service_id' => $serviceA->id,
            'created_by' => $mekanik->id,
        ]);

        $serviceB = $this->makeOwnerService($mekanik, 'done', 150000);
        $serviceB->update(['tanggal' => now()->toDateString()]);

        \App\Models\ServiceDetail::create([
            'service_id' => $serviceB->id,
            'product_id' => $barang->id,
            'qty' => 1,
            'harga_satuan' => 75000,
            'hpp_snapshot' => 50000,
            'subtotal' => 75000,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 150000,
            'keterangan' => 'TX-B',
            'tanggal' => now()->toDateString(),
            'service_id' => $serviceB->id,
            'created_by' => $mekanik->id,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 999999,
            'keterangan' => 'TX-VOID-TREND',
            'tanggal' => now()->toDateString(),
            'service_id' => $serviceB->id,
            'created_by' => $mekanik->id,
            'is_void' => true,
            'voided_by' => $owner->id,
            'void_reason' => 'Salah catat',
            'voided_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Tren 7 Hari')
            ->assertSee('Performa Mekanik')
            ->assertSee('Kesehatan Stok Barang');

        Livewire::test(OwnerTrendWidget::class)
            ->assertSee('Tren 7 Hari')
            ->assertSee('200.000')
            ->assertSee('150.000')
            ->assertSee('120.000')
            ->assertSee('100.000')
            ->assertSee('Unduh XLSX')
            ->assertSee('1 servis')
            ->assertDontSee('999.999');
    }

    public function test_owner_can_view_trend_chart_widget_with_period_filters(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Tren 7 Hari')
            ->assertSee('7 Hari')
            ->assertSee('30 Hari')
            ->assertSee('12 Minggu')
            ->assertSee('6 Bulan');

        Livewire::test(OwnerTrendChartWidget::class)
            ->assertSee('Tren 7 Hari')
            ->assertSee('7 Hari')
            ->set('filter', 'monthly_6')
            ->assertSet('filter', 'monthly_6');
    }

    public function test_owner_trend_chart_widget_can_show_selected_point_details(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
            'name' => 'Mekanik Hero',
        ]);

        $kategori = Kategori::create([
            'name' => 'Jasa & Sparepart',
            'tipe' => 'produk',
        ]);

        $product = Product::create([
            'kategori_id' => $kategori->id,
            'name' => 'Tune Up',
            'harga' => 180000,
            'satuan' => 'paket',
            'tipe' => 'barang',
        ]);

        $service = $this->makeOwnerService($mekanik, 'done', 180000);
        $service->update(['tanggal' => now()->toDateString()]);

        \App\Models\ServiceDetail::create([
            'service_id' => $service->id,
            'product_id' => $product->id,
            'qty' => 1,
            'harga_satuan' => 180000,
            'hpp_snapshot' => 60000,
            'subtotal' => 180000,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 180000,
            'keterangan' => 'TX-HERO',
            'tanggal' => $service->tanggal,
            'service_id' => $service->id,
            'created_by' => $mekanik->id,
        ]);

        $this->actingAs($owner);

        Livewire::test(OwnerTrendChartWidget::class)
            ->call('selectPoint', 6)
            ->assertSee('Detail Periode')
            ->assertSee('Rp 180.000')
            ->assertSee('Rp 120.000')
            ->assertSee('1 transaksi')
            ->assertSee('Rata-rata Tiket')
            ->assertSee('Top Mekanik')
            ->assertSee('Mekanik Hero')
            ->assertSee('Top Layanan')
            ->assertSee('Tune Up');
    }

    public function test_owner_trend_widget_can_switch_to_6_month_aggregation(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $kategori = Kategori::create([
            'name' => 'Sparepart',
            'tipe' => 'produk',
        ]);

        $barang = Product::create([
            'kategori_id' => $kategori->id,
            'name' => 'Oli Mesin',
            'harga' => 75000,
            'satuan' => 'botol',
            'tipe' => 'barang',
        ]);

        $serviceLastMonth = $this->makeOwnerService($mekanik, 'done', 200000);
        $serviceLastMonth->update(['tanggal' => now()->subMonth()->startOfMonth()->addDays(2)->toDateString()]);

        \App\Models\ServiceDetail::create([
            'service_id' => $serviceLastMonth->id,
            'product_id' => $barang->id,
            'qty' => 2,
            'harga_satuan' => 75000,
            'hpp_snapshot' => 40000,
            'subtotal' => 150000,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 200000,
            'keterangan' => 'TX-LAST-MONTH',
            'tanggal' => $serviceLastMonth->tanggal,
            'service_id' => $serviceLastMonth->id,
            'created_by' => $mekanik->id,
        ]);

        $serviceThisMonth = $this->makeOwnerService($mekanik, 'done', 150000);
        $serviceThisMonth->update(['tanggal' => now()->startOfMonth()->addDays(1)->toDateString()]);

        \App\Models\ServiceDetail::create([
            'service_id' => $serviceThisMonth->id,
            'product_id' => $barang->id,
            'qty' => 1,
            'harga_satuan' => 75000,
            'hpp_snapshot' => 50000,
            'subtotal' => 75000,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 150000,
            'keterangan' => 'TX-THIS-MONTH',
            'tanggal' => $serviceThisMonth->tanggal,
            'service_id' => $serviceThisMonth->id,
            'created_by' => $mekanik->id,
        ]);

        $this->actingAs($owner);

        Livewire::test(OwnerTrendWidget::class)
            ->set('period', 'monthly_6')
            ->assertSee('Tren 6 Bulan')
            ->assertSee(now()->subMonth()->translatedFormat('M Y'))
            ->assertSee(now()->translatedFormat('M Y'))
            ->assertSee('200.000')
            ->assertSee('150.000')
            ->assertSee('120.000')
            ->assertSee('100.000');
    }

    public function test_owner_trend_widget_can_switch_to_12_week_aggregation(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $kategori = Kategori::create([
            'name' => 'Sparepart',
            'tipe' => 'produk',
        ]);

        $barang = Product::create([
            'kategori_id' => $kategori->id,
            'name' => 'Oli Mesin',
            'harga' => 75000,
            'satuan' => 'botol',
            'tipe' => 'barang',
        ]);

        $serviceWeekA = $this->makeOwnerService($mekanik, 'done', 100000);
        $serviceWeekA->update(['tanggal' => now()->subDays(2)->toDateString()]);

        \App\Models\ServiceDetail::create([
            'service_id' => $serviceWeekA->id,
            'product_id' => $barang->id,
            'qty' => 1,
            'harga_satuan' => 75000,
            'hpp_snapshot' => 30000,
            'subtotal' => 75000,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 100000,
            'keterangan' => 'TX-WEEK-A',
            'tanggal' => $serviceWeekA->tanggal,
            'service_id' => $serviceWeekA->id,
            'created_by' => $mekanik->id,
        ]);

        $serviceWeekB = $this->makeOwnerService($mekanik, 'done', 200000);
        $serviceWeekB->update(['tanggal' => now()->subDay()->toDateString()]);

        \App\Models\ServiceDetail::create([
            'service_id' => $serviceWeekB->id,
            'product_id' => $barang->id,
            'qty' => 2,
            'harga_satuan' => 75000,
            'hpp_snapshot' => 40000,
            'subtotal' => 150000,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 200000,
            'keterangan' => 'TX-WEEK-B',
            'tanggal' => $serviceWeekB->tanggal,
            'service_id' => $serviceWeekB->id,
            'created_by' => $mekanik->id,
        ]);

        $serviceLastWeek = $this->makeOwnerService($mekanik, 'done', 150000);
        $serviceLastWeek->update(['tanggal' => now()->subWeek()->startOfWeek()->addDays(1)->toDateString()]);

        \App\Models\ServiceDetail::create([
            'service_id' => $serviceLastWeek->id,
            'product_id' => $barang->id,
            'qty' => 1,
            'harga_satuan' => 75000,
            'hpp_snapshot' => 50000,
            'subtotal' => 75000,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 150000,
            'keterangan' => 'TX-LAST-WEEK',
            'tanggal' => $serviceLastWeek->tanggal,
            'service_id' => $serviceLastWeek->id,
            'created_by' => $mekanik->id,
        ]);

        $this->actingAs($owner);

        Livewire::test(OwnerTrendWidget::class)
            ->set('period', 'weekly_12')
            ->assertSee('Tren 12 Minggu')
            ->assertSee('300.000')
            ->assertSee('150.000')
            ->assertSee('2 servis')
            ->assertSee('1 servis');
    }

    public function test_owner_trend_widget_can_filter_custom_date_range(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $serviceYesterday = $this->makeOwnerService($mekanik, 'done', 200000);
        $serviceYesterday->update(['tanggal' => now()->subDay()->toDateString()]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 200000,
            'keterangan' => 'TX-YESTERDAY',
            'tanggal' => $serviceYesterday->tanggal,
            'service_id' => $serviceYesterday->id,
            'created_by' => $mekanik->id,
        ]);

        $serviceToday = $this->makeOwnerService($mekanik, 'done', 150000);
        $serviceToday->update(['tanggal' => now()->toDateString()]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 150000,
            'keterangan' => 'TX-TODAY',
            'tanggal' => $serviceToday->tanggal,
            'service_id' => $serviceToday->id,
            'created_by' => $mekanik->id,
        ]);

        $this->actingAs($owner);

        Livewire::test(OwnerTrendWidget::class)
            ->set('dateFrom', now()->toDateString())
            ->set('dateTo', now()->toDateString())
            ->assertSee('150.000')
            ->assertSee(now()->toDateString())
            ->assertDontSee('200.000')
            ->assertDontSee(now()->subDay()->toDateString());
    }

    public function test_admin_can_access_dashboard_but_not_owner_widget(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Operasional bengkel hari ini')
            ->assertSee('Distribusi Status Servis')
            ->assertSee('Status Booking Pelanggan')
            ->assertDontSee('Pendapatan Hari Ini')
            ->assertSee('Stok Kritis');
    }

    public function test_mekanik_cannot_access_owner_dashboard(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $this->actingAs($mekanik)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_owner_and_admin_can_view_low_stock_widget_with_barang_only(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kategori = Kategori::create([
            'name' => 'Sparepart',
            'tipe' => 'produk',
        ]);

        $criticalBarang = Product::create([
            'kategori_id' => $kategori->id,
            'name' => 'Oli Mesin',
            'harga' => 75000,
            'satuan' => 'botol',
            'tipe' => 'barang',
        ]);

        $normalBarang = Product::create([
            'kategori_id' => $kategori->id,
            'name' => 'Kampas Rem',
            'harga' => 50000,
            'satuan' => 'pcs',
            'tipe' => 'barang',
        ]);

        $jasa = Product::create([
            'kategori_id' => $kategori->id,
            'name' => 'Tune Up',
            'harga' => 125000,
            'satuan' => 'paket',
            'tipe' => 'jasa',
        ]);

        Stok::create([
            'product_id' => $criticalBarang->id,
            'jumlah' => 2,
            'satuan' => 'botol',
            'minimum_threshold' => 2,
        ]);

        Stok::create([
            'product_id' => $normalBarang->id,
            'jumlah' => 5,
            'satuan' => 'pcs',
            'minimum_threshold' => 2,
        ]);

        Stok::create([
            'product_id' => $jasa->id,
            'jumlah' => 0,
            'satuan' => 'paket',
            'minimum_threshold' => 0,
        ]);

        $this->actingAs($owner)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Stok Kritis')
            ->assertSee('1')
            ->assertSee('Oli Mesin')
            ->assertDontSee('Kampas Rem');

        Livewire::actingAs($admin)
            ->test(LowStockAlertWidget::class)
            ->assertSee('Stok Kritis')
            ->assertSee('1')
            ->assertSee('Oli Mesin')
            ->assertDontSee('Kampas Rem')
            ->assertDontSee('Tune Up');
    }

    private function makeOwnerService(User $mekanik, string $operationalStatus, int $totalBiaya): Service
    {
        $customer = Customer::create([
            'name' => 'Budi',
            'phone' => fake()->numerify('08##########'),
            'address' => 'Jl. Bengkel 1',
        ]);

        $kendaraan = Kendaraan::create([
            'customer_id' => $customer->id,
            'jenis' => 'motor',
            'merk' => 'Honda',
            'model' => 'Beat',
            'plat_nomor' => fake()->bothify('B #### ??'),
            'tahun' => 2024,
            'odometer_terakhir' => 1200,
        ]);

        return Service::create([
            'kendaraan_id' => $kendaraan->id,
            'mekanik_id' => $mekanik->id,
            'assigned_mekanik_id' => $mekanik->id,
            'tanggal' => now()->toDateString(),
            'keluhan' => 'Test',
            'status' => 'submitted',
            'operational_status' => $operationalStatus,
            'odometer_saat_service' => 1500,
            'total_biaya' => $totalBiaya,
        ]);
    }
}
