<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kategori extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'name',
        'tipe',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
