<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Service;
use App\Models\Stok;
use App\Models\StokMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StokService
{
    public function validateAvailability(Product $product, int $qty): void
    {
        if ($product->tipe !== 'barang') {
            throw ValidationException::withMessages([
                'product_id' => 'Stok hanya berlaku untuk product tipe barang.',
            ]);
        }

        $stok = $product->stok;

        if (! $stok || $stok->jumlah < $qty) {
            throw ValidationException::withMessages([
                'qty' => 'Stok tidak mencukupi.',
            ]);
        }
    }

    public function deduct(Product $product, int $qty, string $reason = 'service.used'): Stok
    {
        $this->validateAvailability($product, $qty);

        return $this->adjust($product->stok()->firstOrFail(), $qty, 'out', $reason);
    }

    public function rollbackForService(Service $service, string $reason = 'service.rollback'): void
    {
        $service->loadMissing('serviceDetails.product');

        foreach ($service->serviceDetails as $detail) {
            if ($detail->product->tipe !== 'barang') {
                continue;
            }

            $this->adjust($detail->product->stok()->firstOrFail(), $detail->qty, 'in', $reason);
        }
    }

    public function adjust(Stok $stok, int $qty, string $direction, string $reason): Stok
    {
        if ($qty < 1) {
            throw ValidationException::withMessages([
                'qty' => 'Jumlah minimal 1.',
            ]);
        }

        if (! in_array($direction, ['in', 'out'], true)) {
            throw ValidationException::withMessages([
                'direction' => 'Direction tidak valid.',
            ]);
        }

        if ($stok->product->tipe !== 'barang') {
            throw ValidationException::withMessages([
                'product_id' => 'Stok hanya berlaku untuk product tipe barang.',
            ]);
        }

        return DB::transaction(function () use ($stok, $qty, $direction, $reason): Stok {
            $stok->refresh();

            $nextJumlah = $direction === 'in'
                ? $stok->jumlah + $qty
                : $stok->jumlah - $qty;

            if ($nextJumlah < 0) {
                throw ValidationException::withMessages([
                    'qty' => 'Stok tidak boleh negatif.',
                ]);
            }

            $stok->update(['jumlah' => $nextJumlah]);

            StokMovement::create([
                'stok_id' => $stok->id,
                'product_id' => $stok->product_id,
                'qty' => $qty,
                'direction' => $direction,
                'reason' => $reason,
                'created_by' => auth()->id(),
            ]);

            return $stok->fresh();
        });
    }
}
