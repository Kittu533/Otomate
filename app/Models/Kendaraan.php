<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kendaraan extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'customer_id',
        'jenis',
        'merk',
        'model',
        'plat_nomor',
        'tahun',
        'odometer_terakhir',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'odometer_terakhir' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }
}
