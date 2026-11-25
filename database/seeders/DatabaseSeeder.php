<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Data contoh untuk demo. Aman dijalankan berulang: user, kategori, dan menu memakai updateOrCreate,
 * sedangkan pesanan dan pengumuman dilewati bila sudah ada.
 *
 * Catatan: seeder ini TIDAK memakai WithoutModelEvents (bawaan Laravel). Slug otomatis dan kode pesanan
 * dibuat lewat event model, jadi event itu harus tetap aktif saat seeding.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            KategoriSeeder::class,
            MenuSeeder::class,
            PesananSeeder::class,
            PengumumanSeeder::class,
        ]);
    }
}
