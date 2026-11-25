<?php

namespace Database\Seeders;

use App\Models\Kategori;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class KategoriSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Ayam goreng', 'Burger', 'Paket hemat', 'Rice bowl', 'Minuman', 'Dessert'] as $urutan => $nama) {
            Kategori::updateOrCreate(
                ['slug' => Str::slug($nama)],
                ['nama' => $nama, 'urutan' => $urutan + 1],
            );
        }
    }
}
