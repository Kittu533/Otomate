<?php

namespace App\Services;

use App\Models\PurchaseOrder;
use App\Models\Stok;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseOrderService
{
    public function receive(PurchaseOrder $purchaseOrder, StokService $stokService): PurchaseOrder
    {
        if ($purchaseOrder->status === 'received') {
            throw ValidationException::withMessages([
                'status' => 'Purchase order sudah diterima.',
            ]);
        }

        if ($purchaseOrder->status === 'cancelled') {
            throw ValidationException::withMessages([
                'status' => 'Purchase order yang dibatalkan tidak bisa diterima.',
            ]);
        }

        return DB::transaction(function () use ($purchaseOrder, $stokService): PurchaseOrder {
            $purchaseOrder->loadMissing('items.product');

            foreach ($purchaseOrder->items as $item) {
                if ($item->product->tipe !== 'barang') {
                    throw ValidationException::withMessages([
                        'product_id' => 'Purchase order hanya berlaku untuk product tipe barang.',
                    ]);
                }

                $stok = Stok::firstOrCreate(
                    ['product_id' => $item->product_id],
                    [
                        'jumlah' => 0,
                        'satuan' => $item->product->satuan,
                        'minimum_threshold' => 0,
                    ],
                );

                $stok->loadMissing('product');

                $stokService->adjust($stok, $item->qty, 'in', 'purchase_order.received');
            }

            $purchaseOrder->update([
                'status' => 'received',
                'received_by' => auth()->id(),
                'received_at' => now(),
            ]);

            return $purchaseOrder->fresh('items.product', 'supplier');
        });
    }

    public function cancel(PurchaseOrder $purchaseOrder): PurchaseOrder
    {
        if ($purchaseOrder->status === 'received') {
            throw ValidationException::withMessages([
                'status' => 'Purchase order yang sudah diterima tidak bisa dibatalkan.',
            ]);
        }

        if ($purchaseOrder->status === 'cancelled') {
            return $purchaseOrder;
        }

        $purchaseOrder->update([
            'status' => 'cancelled',
        ]);

        return $purchaseOrder->fresh();
    }
}
