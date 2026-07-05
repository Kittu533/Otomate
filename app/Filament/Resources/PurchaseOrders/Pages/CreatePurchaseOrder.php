<?php

namespace App\Filament\Resources\PurchaseOrders\Pages;

use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Models\Product;
use App\Services\AuditService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreatePurchaseOrder extends CreateRecord
{
    protected static string $resource = PurchaseOrderResource::class;

    /** @var array<int, array<string, mixed>> */
    private array $items = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->items = $data['items'] ?? [];

        foreach ($this->items as $index => $item) {
            $product = Product::query()->find($item['product_id']);

            if (! $product || $product->tipe !== 'barang') {
                throw ValidationException::withMessages([
                    "items.{$index}.product_id" => 'Pesanan pembelian hanya berlaku untuk produk tipe barang.',
                ]);
            }
        }

        unset($data['items']);

        $data['created_by'] = auth()->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->record->items()->createMany(
            collect($this->items)->map(fn (array $item): array => [
                'product_id' => $item['product_id'],
                'qty' => (int) $item['qty'],
                'harga_beli' => $item['harga_beli'],
            ])->all(),
        );

        $this->record->refresh();

        app(AuditService::class)->record(
            'purchase_order.created',
            $this->record,
            [],
            PurchaseOrderResource::auditData($this->record),
        );
    }
}
