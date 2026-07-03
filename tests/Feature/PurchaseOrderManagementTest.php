<?php

namespace Tests\Feature;

use App\Filament\Resources\PurchaseOrders\Pages\CreatePurchaseOrder;
use App\Filament\Resources\PurchaseOrders\Pages\ListPurchaseOrders;
use App\Models\AuditLog;
use App\Models\Kategori;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Stok;
use App\Models\StokMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PurchaseOrderManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_purchase_order_with_items_and_audit_log(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $supplier = Supplier::create([
            'name' => 'PT Supplier Oli',
            'is_active' => true,
        ]);

        $product = $this->makeProduct([
            'name' => 'Oli Mesin',
            'tipe' => 'barang',
        ]);

        $this->actingAs($admin);

        Livewire::test(CreatePurchaseOrder::class)
            ->fillForm([
                'supplier_id' => $supplier->id,
                'tanggal' => now()->toDateString(),
                'status' => 'draft',
                'notes' => 'PO awal',
                'items' => [
                    [
                        'product_id' => $product->id,
                        'qty' => 4,
                        'harga_beli' => 50000,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $purchaseOrder = PurchaseOrder::query()->with('items')->firstOrFail();

        $this->assertSame($supplier->id, $purchaseOrder->supplier_id);
        $this->assertSame('draft', $purchaseOrder->status);
        $this->assertCount(1, $purchaseOrder->items);
        $this->assertSame($product->id, $purchaseOrder->items[0]->product_id);
        $this->assertSame(4, $purchaseOrder->items[0]->qty);
        $this->assertSame('50000.00', (string) $purchaseOrder->items[0]->harga_beli);

        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'purchase_order.created',
            'subject_type' => 'PurchaseOrder',
            'subject_id' => $purchaseOrder->id,
        ]);
    }

    public function test_admin_can_receive_purchase_order_and_stock_increases(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        [$purchaseOrder, $stok] = $this->makePurchaseOrder();

        $this->actingAs($admin);

        Livewire::test(ListPurchaseOrders::class)
            ->callTableAction('receive', $purchaseOrder)
            ->assertHasNoFormErrors();

        $purchaseOrder->refresh();
        $stok->refresh();

        $this->assertSame('received', $purchaseOrder->status);
        $this->assertSame(9, $stok->jumlah);
        $this->assertDatabaseHas('stok_movements', [
            'stok_id' => $stok->id,
            'product_id' => $stok->product_id,
            'qty' => 4,
            'direction' => 'in',
            'reason' => 'purchase_order.received',
            'created_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'purchase_order.received',
            'subject_type' => 'PurchaseOrder',
            'subject_id' => $purchaseOrder->id,
        ]);
    }

    public function test_admin_can_cancel_purchase_order_without_stock_change(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        [$purchaseOrder, $stok] = $this->makePurchaseOrder();

        $this->actingAs($admin);

        Livewire::test(ListPurchaseOrders::class)
            ->callTableAction('cancel', $purchaseOrder)
            ->assertHasNoFormErrors();

        $purchaseOrder->refresh();
        $stok->refresh();

        $this->assertSame('cancelled', $purchaseOrder->status);
        $this->assertSame(5, $stok->jumlah);
        $this->assertDatabaseCount('stok_movements', 0);
    }

    public function test_jasa_product_cannot_be_added_to_purchase_order(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $supplier = Supplier::create([
            'name' => 'PT Supplier Jasa',
            'is_active' => true,
        ]);

        $jasa = $this->makeProduct([
            'name' => 'Tune Up',
            'tipe' => 'jasa',
        ]);

        $this->actingAs($admin);

        Livewire::test(CreatePurchaseOrder::class)
            ->fillForm([
                'supplier_id' => $supplier->id,
                'tanggal' => now()->toDateString(),
                'status' => 'draft',
                'items' => [
                    [
                        'product_id' => $jasa->id,
                        'qty' => 1,
                        'harga_beli' => 10000,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasFormErrors([
                'items.0.product_id',
            ]);
    }

    public function test_owner_cannot_access_purchase_order_resource(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->get('/admin/purchase-orders')
            ->assertForbidden();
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

    /**
     * @return array{0: PurchaseOrder, 1: Stok}
     */
    private function makePurchaseOrder(): array
    {
        $supplier = Supplier::create([
            'name' => 'PT Supplier Oli',
            'is_active' => true,
        ]);

        $product = $this->makeProduct([
            'name' => 'Oli Mesin',
            'tipe' => 'barang',
        ]);

        $stok = Stok::create([
            'product_id' => $product->id,
            'jumlah' => 5,
            'satuan' => 'botol',
            'minimum_threshold' => 2,
        ]);

        $purchaseOrder = PurchaseOrder::create([
            'supplier_id' => $supplier->id,
            'tanggal' => now()->toDateString(),
            'status' => 'ordered',
            'notes' => 'PO restock',
        ]);

        $purchaseOrder->items()->create([
            'product_id' => $product->id,
            'qty' => 4,
            'harga_beli' => 50000,
        ]);

        return [$purchaseOrder, $stok];
    }
}
