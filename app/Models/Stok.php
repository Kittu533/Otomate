<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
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

    public function scopeCritical(Builder $query): Builder
    {
        return $query
            ->whereColumn('jumlah', '<=', 'minimum_threshold')
            ->whereHas('product', fn (Builder $productQuery): Builder => $productQuery->where('tipe', 'barang'));
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StokMovement::class, 'stok_id');
    }
}
