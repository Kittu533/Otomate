<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\AuditLog;
use App\Models\Kategori;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_product_with_audit_log(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kategori = Kategori::create([
            'name' => 'Oli',
            'tipe' => 'produk',
        ]);

        $this->actingAs($admin);

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'kategori_id' => $kategori->id,
                'name' => 'Oli Mesin',
                'harga' => 75000,
                'satuan' => 'botol',
                'tipe' => 'barang',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $product = Product::query()->where('name', 'Oli Mesin')->firstOrFail();

        $this->assertSame($kategori->id, $product->kategori_id);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'product.created',
            'subject_type' => 'Product',
            'subject_id' => $product->id,
        ]);
    }

    public function test_negative_price_is_rejected(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kategori = Kategori::create([
            'name' => 'Jasa Umum',
            'tipe' => 'jasa',
        ]);

        $this->actingAs($admin);

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'kategori_id' => $kategori->id,
                'name' => 'Tune Up',
                'harga' => -1,
                'satuan' => 'paket',
                'tipe' => 'jasa',
            ])
            ->call('create')
            ->assertHasFormErrors([
                'harga' => 'min',
            ]);
    }

    public function test_duplicate_product_name_in_same_kategori_is_rejected(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kategori = Kategori::create([
            'name' => 'Oli',
            'tipe' => 'produk',
        ]);

        Product::create([
            'kategori_id' => $kategori->id,
            'name' => 'Oli Mesin',
            'harga' => 75000,
            'satuan' => 'botol',
            'tipe' => 'barang',
        ]);

        $this->actingAs($admin);

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'kategori_id' => $kategori->id,
                'name' => 'Oli Mesin',
                'harga' => 80000,
                'satuan' => 'botol',
                'tipe' => 'barang',
            ])
            ->call('create')
            ->assertHasFormErrors([
                'name' => 'unique',
            ]);
    }

    public function test_same_product_name_in_different_kategori_is_allowed(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kategoriA = Kategori::create([
            'name' => 'Oli',
            'tipe' => 'produk',
        ]);

        $kategoriB = Kategori::create([
            'name' => 'Servis',
            'tipe' => 'jasa',
        ]);

        Product::create([
            'kategori_id' => $kategoriA->id,
            'name' => 'Paket Hemat',
            'harga' => 75000,
            'satuan' => 'paket',
            'tipe' => 'barang',
        ]);

        $this->actingAs($admin);

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'kategori_id' => $kategoriB->id,
                'name' => 'Paket Hemat',
                'harga' => 120000,
                'satuan' => 'paket',
                'tipe' => 'jasa',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('products', [
            'kategori_id' => $kategoriB->id,
            'name' => 'Paket Hemat',
        ]);
    }

    public function test_admin_can_update_and_delete_product_with_audit_logs(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kategori = Kategori::create([
            'name' => 'Oli',
            'tipe' => 'produk',
        ]);

        $product = Product::create([
            'kategori_id' => $kategori->id,
            'name' => 'Oli Mesin',
            'harga' => 75000,
            'satuan' => 'botol',
            'tipe' => 'barang',
        ]);

        $this->actingAs($admin);

        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->fillForm([
                'kategori_id' => $kategori->id,
                'name' => 'Oli Premium',
                'harga' => 90000,
                'satuan' => 'botol',
                'tipe' => 'barang',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $product->refresh();

        $this->assertSame('Oli Premium', $product->name);

        Livewire::test(ListProducts::class)
            ->callTableAction('delete', $product);

        $this->assertModelMissing($product);

        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'product.updated',
            'subject_type' => 'Product',
            'subject_id' => $product->id,
        ]);

        $deletedAudit = AuditLog::query()
            ->where('action', 'product.deleted')
            ->where('subject_id', $product->id)
            ->firstOrFail();

        $this->assertSame('Oli Premium', $deletedAudit->before_data['name']);
        $this->assertSame('90000.00', (string) $deletedAudit->before_data['harga']);
    }

    public function test_owner_cannot_access_product_resource(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->get('/admin/products')
            ->assertForbidden();
    }
}
