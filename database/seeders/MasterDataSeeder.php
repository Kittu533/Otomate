<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Product;
use App\Models\Stok;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $kategoriJasa = Kategori::updateOrCreate(
            ['name' => 'Jasa Service'],
            ['tipe' => 'jasa'],
        );

        $kategoriProduk = Kategori::updateOrCreate(
            ['name' => 'Sparepart'],
            ['tipe' => 'produk'],
        );

        Product::updateOrCreate(
            ['kategori_id' => $kategoriJasa->id, 'name' => 'Tune Up'],
            ['harga' => 125000, 'satuan' => 'paket', 'tipe' => 'jasa'],
        );

        $oli = Product::updateOrCreate(
            ['kategori_id' => $kategoriProduk->id, 'name' => 'Oli Mesin'],
            ['harga' => 75000, 'satuan' => 'botol', 'tipe' => 'barang'],
        );

        Product::updateOrCreate(
            ['kategori_id' => $kategoriProduk->id, 'name' => 'Busi'],
            ['harga' => 35000, 'satuan' => 'pcs', 'tipe' => 'barang'],
        );

        Stok::updateOrCreate(
            ['product_id' => $oli->id],
            ['jumlah' => 20, 'satuan' => 'botol', 'minimum_threshold' => 3],
        );
    }
}
