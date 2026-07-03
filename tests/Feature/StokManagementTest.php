<?php

namespace Tests\Feature;

use App\Filament\Resources\Stoks\Pages\CreateStok;
use App\Filament\Resources\Stoks\Pages\EditStok;
use App\Filament\Resources\Stoks\Pages\ListStoks;
use App\Models\AuditLog;
use App\Models\Kategori;
use App\Models\Product;
use App\Models\Stok;
use App\Models\StokMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StokManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_stok_for_barang_with_audit_log(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $product = $this->makeProduct([
            'name' => 'Oli Mesin',
            'tipe' => 'barang',
        ]);

        $this->actingAs($admin);

        Livewire::test(CreateStok::class)
            ->fillForm([
                'product_id' => $product->id,
                'jumlah' => 10,
                'satuan' => 'botol',
                'minimum_threshold' => 2,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $stok = Stok::query()->where('product_id', $product->id)->firstOrFail();

        $this->assertSame(10, $stok->jumlah);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'stok.created',
            'subject_type' => 'Stok',
            'subject_id' => $stok->id,
        ]);
    }

    public function test_jasa_product_cannot_have_stok(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $product = $this->makeProduct([
            'name' => 'Tune Up',
            'tipe' => 'jasa',
        ]);

        $this->actingAs($admin);

        Livewire::test(CreateStok::class)
            ->fillForm([
                'product_id' => $product->id,
                'jumlah' => 1,
                'satuan' => 'paket',
                'minimum_threshold' => 0,
            ])
            ->call('create')
            ->assertHasFormErrors([
                'product_id',
            ]);
    }

    public function test_admin_can_update_stok_metadata_with_audit_log(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $stok = Stok::create([
            'product_id' => $this->makeProduct(['tipe' => 'barang'])->id,
            'jumlah' => 10,
            'satuan' => 'botol',
            'minimum_threshold' => 2,
        ]);

        $this->actingAs($admin);

        Livewire::test(EditStok::class, ['record' => $stok->id])
            ->fillForm([
                'product_id' => $stok->product_id,
                'jumlah' => 10,
                'satuan' => 'pcs',
                'minimum_threshold' => 4,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $stok->refresh();

        $this->assertSame('pcs', $stok->satuan);
        $this->assertSame(4, $stok->minimum_threshold);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'stok.updated',
            'subject_type' => 'Stok',
            'subject_id' => $stok->id,
        ]);
    }

    public function test_admin_can_adjust_stok_in_and_out_with_movements_and_audit(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $stok = Stok::create([
            'product_id' => $this->makeProduct(['tipe' => 'barang'])->id,
            'jumlah' => 10,
            'satuan' => 'botol',
            'minimum_threshold' => 2,
        ]);

        $this->actingAs($admin);

        Livewire::test(ListStoks::class)
            ->callTableAction('adjust', $stok, [
                'qty' => 5,
                'direction' => 'in',
                'reason' => 'restock awal',
            ])
            ->assertHasNoFormErrors();

        $stok->refresh();
        $this->assertSame(15, $stok->jumlah);

        Livewire::test(ListStoks::class)
            ->callTableAction('adjust', $stok, [
                'qty' => 3,
                'direction' => 'out',
                'reason' => 'barang rusak',
            ])
            ->assertHasNoFormErrors();

        $stok->refresh();
        $this->assertSame(12, $stok->jumlah);

        $this->assertSame(2, StokMovement::query()->where('stok_id', $stok->id)->count());
        $this->assertDatabaseHas('stok_movements', [
            'stok_id' => $stok->id,
            'product_id' => $stok->product_id,
            'qty' => 5,
            'direction' => 'in',
            'reason' => 'restock awal',
            'created_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('stok_movements', [
            'stok_id' => $stok->id,
            'product_id' => $stok->product_id,
            'qty' => 3,
            'direction' => 'out',
            'reason' => 'barang rusak',
            'created_by' => $admin->id,
        ]);

        $this->assertSame(2, AuditLog::query()->where('action', 'stok.adjusted')->where('subject_id', $stok->id)->count());
    }

    public function test_adjust_cannot_make_stok_negative(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $stok = Stok::create([
            'product_id' => $this->makeProduct(['tipe' => 'barang'])->id,
            'jumlah' => 2,
            'satuan' => 'botol',
            'minimum_threshold' => 0,
        ]);

        $this->actingAs($admin);

        Livewire::test(ListStoks::class)
            ->callTableAction('adjust', $stok, [
                'qty' => 3,
                'direction' => 'out',
                'reason' => 'barang hilang',
            ])
            ->assertHasFormErrors([
                'qty',
            ]);

        $stok->refresh();

        $this->assertSame(2, $stok->jumlah);
        $this->assertDatabaseCount('stok_movements', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_owner_cannot_access_stok_resource(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->get('/admin/stoks')
            ->assertForbidden();
    }

    public function test_admin_can_filter_stok_kritis_only(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $critical = Stok::create([
            'product_id' => $this->makeProduct(['name' => 'Oli Mesin', 'tipe' => 'barang'])->id,
            'jumlah' => 2,
            'satuan' => 'botol',
            'minimum_threshold' => 2,
        ]);

        $normal = Stok::create([
            'product_id' => $this->makeProduct(['name' => 'Kampas Rem', 'tipe' => 'barang'])->id,
            'jumlah' => 8,
            'satuan' => 'pcs',
            'minimum_threshold' => 2,
        ]);

        $this->actingAs($admin);

        Livewire::test(ListStoks::class)
            ->filterTable('stok_kritis')
            ->assertCanSeeTableRecords([$critical])
            ->assertCanNotSeeTableRecords([$normal]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeProduct(array $attributes = []): Product
    {
        $kategori = Kategori::create([
            'name' => fake()->unique()->word(),
            'tipe' => 'produk',
        ]);

        return Product::create([
            'kategori_id' => $kategori->id,
            'name' => fake()->unique()->words(2, true),
            'harga' => 75000,
            'satuan' => 'botol',
            'tipe' => 'barang',
            ...$attributes,
        ]);
    }
}
