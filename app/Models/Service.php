<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Service extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'kendaraan_id',
        'mekanik_id',
        'assigned_mekanik_id',
        'tanggal',
        'keluhan',
        'status',
        'operational_status',
        'odometer_saat_service',
        'total_biaya',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'odometer_saat_service' => 'integer',
            'total_biaya' => 'decimal:2',
        ];
    }

    public function kendaraan(): BelongsTo
    {
        return $this->belongsTo(Kendaraan::class);
    }

    public function mekanik(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mekanik_id');
    }

    public function assignedMekanik(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_mekanik_id');
    }

    public function serviceDetails(): HasMany
    {
        return $this->hasMany(ServiceDetail::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(ServiceReview::class);
    }

    public function booking(): HasOne
    {
        return $this->hasOne(ServiceBooking::class);
    }
}
