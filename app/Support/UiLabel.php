<?php

namespace App\Support;

class UiLabel
{
    private const SERVICE_STATUSES = [
        'queued' => 'Antri',
        'checked_in' => 'Check-in',
        'inspection' => 'Inspeksi',
        'in_progress' => 'Dikerjakan',
        'ready_for_pickup' => 'Siap Diambil',
        'done' => 'Selesai',
    ];

    private const BOOKING_STATUSES = [
        'requested' => 'Permintaan Masuk',
        'confirmed' => 'Terkonfirmasi',
        'rejected' => 'Ditolak',
        'assigned' => 'Ditugaskan',
        'checked_in' => 'Check-in',
        'inspection' => 'Inspeksi',
        'in_progress' => 'Dikerjakan',
        'ready_for_pickup' => 'Siap Diambil',
        'done' => 'Selesai',
    ];

    private const PAYMENT_STATUSES = [
        'lunas' => 'Lunas',
        'paid' => 'Berhasil',
        'pending' => 'Menunggu Pembayaran',
        'expired' => 'Kedaluwarsa',
        'failed' => 'Gagal',
    ];

    private const PAYMENT_METHODS = [
        'cash' => 'Tunai',
        'transfer' => 'Transfer Bank',
        'qris_statis' => 'QRIS Statis',
        'qris_dinamis' => 'QRIS Dinamis',
        'virtual_account' => 'Virtual Account',
    ];

    private const TRANSACTION_TYPES = [
        'pemasukan' => 'Pemasukan',
        'pengeluaran' => 'Pengeluaran',
    ];

    public static function serviceStatus(?string $status): string
    {
        return self::SERVICE_STATUSES[$status] ?? self::fallback($status);
    }

    public static function bookingStatus(?string $status): string
    {
        return self::BOOKING_STATUSES[$status] ?? self::fallback($status);
    }

    public static function paymentStatus(?string $status): string
    {
        return self::PAYMENT_STATUSES[$status] ?? self::fallback($status);
    }

    public static function paymentMethod(?string $method): string
    {
        return self::PAYMENT_METHODS[$method] ?? self::fallback($method);
    }

    public static function transactionType(?string $type): string
    {
        return self::TRANSACTION_TYPES[$type] ?? self::fallback($type);
    }

    private static function fallback(?string $value): string
    {
        if (! filled($value)) {
            return '-';
        }

        return str((string) $value)->replace('_', ' ')->title()->value();
    }
}
