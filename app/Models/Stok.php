<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stok extends Model
{
    public const CREATED_AT = null;

    protected $fillable = [
        'product_id',
        'jumlah',
        'satuan',
        'minimum_threshold',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'minimum_threshold' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StokMovement::class, 'stok_id');
    }
}
