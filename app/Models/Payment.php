<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payment extends Model
{
    public $timestamps = false;

    public static function settledStatuses(): array
    {
        return ['lunas', 'paid'];
    }

    public static function manualMethods(): array
    {
        return ['cash', 'transfer', 'qris_statis'];
    }

    public static function digitalMethods(): array
    {
        return ['qris_dinamis', 'virtual_account'];
    }

    public static function allMethods(): array
    {
        return [...static::manualMethods(), ...static::digitalMethods()];
    }

    public static function recordableStatuses(): array
    {
        return ['lunas', 'pending', 'paid', 'expired', 'failed'];
    }

    public static function syncableStatuses(): array
    {
        return ['paid', 'expired', 'failed'];
    }

    protected $fillable = [
        'service_id',
        'metode',
        'provider',
        'reference',
        'jumlah',
        'tanggal',
        'status',
        'sync_status',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'tanggal' => 'date',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function transaction(): HasOne
    {
        return $this->hasOne(Transaction::class);
    }

    public function isDigitalMethod(): bool
    {
        return in_array($this->metode, static::digitalMethods(), true);
    }

    public function isSettled(): bool
    {
        return in_array($this->status, static::settledStatuses(), true);
    }
}
