<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Service;
use App\Models\Transaction;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    /**
     * @param  array{metode:string,provider?:string|null,jumlah:int|float|string,status:string}  $data
     */
    public function record(Service $service, array $data): Payment
    {
        if ($service->payments()->exists()) {
            throw ValidationException::withMessages([
                'service_id' => 'Pembayaran untuk servis ini sudah tercatat.',
            ]);
        }

        return DB::transaction(function () use ($service, $data): Payment {
            $isDigital = in_array($data['metode'], Payment::digitalMethods(), true);
            $payment = Payment::create([
                'service_id' => $service->id,
                'metode' => $data['metode'],
                'provider' => $isDigital ? ($data['provider'] ?? null) : null,
                'reference' => $isDigital ? $this->generateReference($service) : null,
                'jumlah' => $data['jumlah'],
                'tanggal' => now()->toDateString(),
                'status' => $isDigital ? 'pending' : $data['status'],
                'sync_status' => $isDigital ? 'pending' : null,
            ]);

            if (! $isDigital) {
                $this->createIncomeTransaction($service, $payment);
            }

            if ($payment->isSettled()) {
                $service->refresh();
                $service->finalizeWhenPaymentSettled();
            }

            return $payment->fresh('service.kendaraan.customer', 'transaction');
        });
    }

    public function sync(Payment $payment, string $status): Payment
    {
        if (! $payment->isDigitalMethod()) {
            throw ValidationException::withMessages([
                'status' => 'Pembayaran manual tidak mendukung sinkronisasi digital.',
            ]);
        }

        if (! in_array($payment->status, ['pending', 'failed'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Pembayaran ini sudah final.',
            ]);
        }

        return DB::transaction(function () use ($payment, $status): Payment {
            $payment->loadMissing('service');

            $payment->update([
                'status' => $status,
                'sync_status' => $status,
            ]);

            if ($status === 'paid' && ! $payment->transaction()->exists()) {
                $this->createIncomeTransaction($payment->service, $payment);
            }

            if ($payment->isSettled()) {
                $payment->service->refresh();
                $payment->service->finalizeWhenPaymentSettled();
            }

            return $payment->fresh(['service.kendaraan.customer', 'transaction']);
        });
    }

    public function void(Transaction $transaction, string $reason, StokService $stokService): Transaction
    {
        if ($transaction->is_void) {
            throw ValidationException::withMessages([
                'void_reason' => 'Transaksi ini sudah dibatalkan.',
            ]);
        }

        return DB::transaction(function () use ($reason, $stokService, $transaction): Transaction {
            $transaction->loadMissing('service.serviceDetails.product');

            $transaction->update([
                'is_void' => true,
                'voided_by' => auth()->id(),
                'void_reason' => $reason,
                'voided_at' => now(),
            ]);

            if ($transaction->service) {
                $stokService->rollbackForService($transaction->service, 'service.rollback');
            }

            return $transaction->fresh(['service', 'payment']);
        });
    }

    private function createIncomeTransaction(Service $service, Payment $payment): void
    {
        Transaction::create([
            'tipe' => 'pemasukan',
            'nominal' => $payment->jumlah,
            'keterangan' => 'Pembayaran servis #' . $service->id,
            'tanggal' => now()->toDateString(),
            'service_id' => $service->id,
            'payment_id' => $payment->id,
            'created_by' => auth()->id(),
        ]);
    }

    private function generateReference(Service $service): string
    {
        return 'PAY-' . $service->id . '-' . Str::upper(Str::random(8));
    }
}
