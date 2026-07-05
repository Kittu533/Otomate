<?php

namespace Tests\Feature;

use App\Filament\Resources\FinanceTransactions\Pages\CreateFinanceTransaction;
use App\Filament\Resources\Transactions\Pages\ListTransactions;
use App\Filament\Widgets\AdminTrendChartWidget;
use App\Models\Customer;
use App\Models\Kendaraan;
use App\Models\Service;
use App\Filament\Widgets\FinanceRecapWidget;
use App\Models\Transaction;
use App\Models\User;
use App\Services\AdminTrendService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FinanceManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_income_transaction_with_audit_log(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        Livewire::test(CreateFinanceTransaction::class)
            ->fillForm([
                'tipe' => 'pemasukan',
                'nominal' => 250000,
                'keterangan' => 'Jual aksesoris',
                'tanggal' => now()->toDateString(),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $transaction = Transaction::query()->firstOrFail();

        $this->assertSame('pemasukan', $transaction->tipe);
        $this->assertNull($transaction->service_id);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'transaction.created',
            'subject_type' => 'Transaction',
            'subject_id' => $transaction->id,
        ]);
    }

    public function test_admin_can_create_expense_transaction(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        Livewire::test(CreateFinanceTransaction::class)
            ->fillForm([
                'tipe' => 'pengeluaran',
                'nominal' => 100000,
                'keterangan' => 'Beli alat kebersihan',
                'tanggal' => now()->toDateString(),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('transactions', [
            'tipe' => 'pengeluaran',
            'nominal' => 100000,
            'approval_status' => 'approved',
        ]);
    }

    public function test_large_expense_transaction_is_pending_owner_approval(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        Livewire::test(CreateFinanceTransaction::class)
            ->fillForm([
                'tipe' => 'pengeluaran',
                'nominal' => 600000,
                'keterangan' => 'Beli kompresor baru',
                'tanggal' => now()->toDateString(),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $transaction = Transaction::query()->firstOrFail();

        $this->assertSame('pending', $transaction->approval_status);
        $this->assertNull($transaction->approved_by);
        $this->assertNull($transaction->approved_at);
    }

    public function test_owner_can_approve_pending_expense_transaction(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $transaction = Transaction::create([
            'tipe' => 'pengeluaran',
            'nominal' => 600000,
            'keterangan' => 'Beli kompresor baru',
            'tanggal' => now()->toDateString(),
            'approval_status' => 'pending',
        ]);

        $this->actingAs($owner);

        Livewire::test(ListTransactions::class)
            ->callTableAction('approve_expense', $transaction)
            ->assertHasNoFormErrors();

        $transaction->refresh();

        $this->assertSame('approved', $transaction->approval_status);
        $this->assertSame($owner->id, $transaction->approved_by);
        $this->assertNotNull($transaction->approved_at);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $owner->id,
            'action' => 'transaction.approved',
            'subject_type' => 'Transaction',
            'subject_id' => $transaction->id,
        ]);
    }

    public function test_owner_can_reject_pending_expense_transaction(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $transaction = Transaction::create([
            'tipe' => 'pengeluaran',
            'nominal' => 600000,
            'keterangan' => 'Beli kompresor baru',
            'tanggal' => now()->toDateString(),
            'approval_status' => 'pending',
        ]);

        $this->actingAs($owner);

        Livewire::test(ListTransactions::class)
            ->callTableAction('reject_expense', $transaction, [
                'approval_reason' => 'Tunda sampai bulan depan',
            ])
            ->assertHasNoFormErrors();

        $transaction->refresh();

        $this->assertSame('rejected', $transaction->approval_status);
        $this->assertSame($owner->id, $transaction->approved_by);
        $this->assertSame('Tunda sampai bulan depan', $transaction->approval_reason);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $owner->id,
            'action' => 'transaction.rejected',
            'subject_type' => 'Transaction',
            'subject_id' => $transaction->id,
        ]);
    }

    public function test_finance_recap_excludes_voided_transactions(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 500000,
            'keterangan' => 'Pendapatan valid',
            'tanggal' => now()->toDateString(),
            'created_by' => $admin->id,
        ]);

        Transaction::create([
            'tipe' => 'pengeluaran',
            'nominal' => 150000,
            'keterangan' => 'Pengeluaran valid',
            'tanggal' => now()->toDateString(),
            'created_by' => $admin->id,
            'approval_status' => 'approved',
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 1000000,
            'keterangan' => 'Pendapatan void',
            'tanggal' => now()->toDateString(),
            'created_by' => $admin->id,
            'is_void' => true,
            'voided_by' => $admin->id,
            'void_reason' => 'Salah catat',
            'voided_at' => now(),
        ]);

        Transaction::create([
            'tipe' => 'pengeluaran',
            'nominal' => 600000,
            'keterangan' => 'Pengeluaran pending',
            'tanggal' => now()->toDateString(),
            'created_by' => $admin->id,
            'approval_status' => 'pending',
        ]);

        $this->actingAs($admin);

        Livewire::test(FinanceRecapWidget::class)
            ->assertSee('Rp 500.000')
            ->assertSee('Rp 150.000')
            ->assertSee('Rp 350.000')
            ->assertSee('Rp 600.000')
            ->assertSee('Transaksi Dibatalkan')
            ->assertDontSee('Rp 1.000.000');
    }

    public function test_admin_trend_service_builds_finance_summary_from_non_service_transactions(): void
    {
        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 700000,
            'keterangan' => 'Jual sparepart',
            'tanggal' => today()->toDateString(),
        ]);

        Transaction::create([
            'tipe' => 'pengeluaran',
            'nominal' => 250000,
            'keterangan' => 'Beli alat',
            'tanggal' => today()->toDateString(),
            'approval_status' => 'approved',
        ]);

        Transaction::create([
            'tipe' => 'pengeluaran',
            'nominal' => 900000,
            'keterangan' => 'Pengeluaran pending',
            'tanggal' => today()->toDateString(),
            'approval_status' => 'pending',
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 1000000,
            'keterangan' => 'Voided',
            'tanggal' => today()->toDateString(),
            'is_void' => true,
        ]);

        $customerUser = User::factory()->create([
            'role' => 'customer',
            'is_active' => true,
        ]);
        $customer = Customer::create([
            'user_id' => $customerUser->id,
            'name' => $customerUser->name,
            'phone' => '081234567890',
            'address' => 'Jl. Bengkel 1',
        ]);
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);
        $kendaraan = Kendaraan::create([
            'customer_id' => $customer->id,
            'jenis' => 'motor',
            'merk' => 'Honda',
            'model' => 'Beat',
            'plat_nomor' => 'B 1234 CD',
            'tahun' => 2024,
            'odometer_terakhir' => 1000,
        ]);
        $service = Service::create([
            'kendaraan_id' => $kendaraan->id,
            'mekanik_id' => $mekanik->id,
            'tanggal' => today()->toDateString(),
            'keluhan' => 'Servis rutin',
            'status' => 'selesai',
            'total_biaya' => 500000,
        ]);

        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => 500000,
            'keterangan' => 'Transaksi servis',
            'tanggal' => today()->toDateString(),
            'service_id' => $service->id,
        ]);

        $report = app(AdminTrendService::class)->getReport();
        $todayRow = collect($report['rows'])
            ->firstWhere('date_label', today()->translatedFormat('d M'));

        $this->assertNotNull($todayRow);
        $this->assertSame(700000.0, $todayRow['income']);
        $this->assertSame(250000.0, $todayRow['approved_expense']);
        $this->assertSame(900000.0, $todayRow['pending_expense']);
        $this->assertSame(450000.0, $todayRow['net']);
        $this->assertSame(3, $todayRow['valid_count']);
        $this->assertSame(1, $todayRow['void_count']);
    }

    public function test_admin_trend_chart_widget_renders_for_admin(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        Livewire::test(AdminTrendChartWidget::class)
            ->assertSee('Tren Keuangan')
            ->set('filter', 'monthly_6')
            ->assertSet('filter', 'monthly_6');
    }

    public function test_owner_cannot_access_finance_management_resource(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->get('/admin/finance-transactions')
            ->assertForbidden();
    }
}
