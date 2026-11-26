<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Menu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $kategori = Kategori::pluck('id', 'slug');
        $daftarFoto = [];

        foreach ($this->menu() as [$slugKategori, $nama, $deskripsi, $harga, $populer, $tersedia]) {
            $slug = Str::slug($nama);

            // withTrashed: menu yang sudah di-soft-delete tetap ditemukan lewat slug-nya, bukan dibuat ganda.
            Menu::withTrashed()->updateOrCreate(['slug' => $slug], [
                'kategori_id' => $kategori[$slugKategori],
                'nama' => $nama,
                'deskripsi' => $deskripsi,
                'harga' => $harga,
                'gambar' => "menu/{$slug}.jpg",
                'tersedia' => $tersedia,
                'populer' => $populer,
            ]);

            $daftarFoto[] = [$slug, $nama];
            $this->salinFoto($slug);
        }

        $this->tulisDaftarFoto($daftarFoto);
    }

    /**
     * storage/app/public tidak ikut Git, jadi foto contoh disimpan di database/seeders/foto-menu (sumbernya di
     * docs/KREDIT-GAMBAR.md) dan disalin saat seeding. Foto yang sudah diganti admin tidak ditimpa.
     */
    private function salinFoto(string $slug): void
    {
        $sumber = database_path("seeders/foto-menu/{$slug}.jpg");
        $disk = Storage::disk('public');

        if (is_file($sumber) && ! $disk->exists("menu/{$slug}.jpg")) {
            $disk->put("menu/{$slug}.jpg", file_get_contents($sumber));
        }
    }

    /** Foto belum ada: gambar_url bernilai null dan halaman memakai kotak placeholder sampai file diisi. */
    private function tulisDaftarFoto(array $daftar): void
    {
        $baris = [
            'DAFTAR FOTO MENU KRIYUK',
            '',
            'Isi folder ini dengan foto menu. Nama file harus persis seperti di bawah.',
            '- Format JPG, rasio 4:3 (misalnya 1200 x 900 px), ukuran di bawah 2 MB.',
            '- Selama file belum ada, aplikasi menampilkan kotak placeholder berisi inisial menu.',
            '- File ini dibuat ulang setiap menjalankan: php artisan db:seed',
            '',
            'NAMA FILE  =>  MENU',
        ];

        foreach ($daftar as [$slug, $nama]) {
            $baris[] = "{$slug}.jpg  =>  {$nama}";
        }

        Storage::disk('public')->put('menu/DAFTAR-FOTO.txt', implode(PHP_EOL, $baris).PHP_EOL);
    }

    /**
     * [slug kategori, nama, deskripsi, harga (Rp), populer, tersedia]
     * Dua menu sengaja tidak tersedia untuk menguji tampilan "Habis".
     */
    private function menu(): array
    {
        return [
            // Ayam goreng
            ['ayam-goreng', 'Ayam Kriyuk Original 2 pcs', 'Dua potong ayam goreng tepung dengan bumbu original.', 28000, true, true],
            ['ayam-goreng', 'Ayam Kriyuk Pedas 2 pcs', 'Dua potong ayam goreng tepung dengan lapisan bumbu cabai.', 29000, false, true],
            ['ayam-goreng', 'Sayap Kriyuk 6 pcs', 'Enam potong sayap ayam goreng tepung dengan bumbu original.', 32000, false, true],

            // Burger
            ['burger', 'Kriyuk Burger Original', 'Roti burger dengan fillet ayam goreng tepung, selada, dan saus mayones.', 24000, true, true],
            ['burger', 'Kriyuk Burger Pedas', 'Roti burger dengan fillet ayam goreng tepung, selada, dan saus sambal.', 26000, true, true],
            ['burger', 'Double Kriyuk Burger', 'Roti burger dengan dua fillet ayam goreng tepung, keju, selada, dan saus mayones.', 38000, false, true],

            // Paket hemat
            ['paket-hemat', 'Paket Kriyuk Hemat 1 (nasi + ayam + es teh)', 'Satu potong ayam goreng tepung, nasi putih, dan es teh manis.', 25000, true, true],
            ['paket-hemat', 'Paket Kriyuk Hemat 2 (nasi + 2 ayam + es teh)', 'Dua potong ayam goreng tepung, nasi putih, dan es teh manis.', 35000, false, true],
            ['paket-hemat', 'Paket Burger Kriyuk (burger + kentang + es teh)', 'Kriyuk Burger Original, kentang goreng, dan es teh manis.', 42000, false, true],
            ['paket-hemat', 'Paket Keluarga Kriyuk (8 ayam + 4 nasi)', 'Delapan potong ayam goreng tepung dan empat porsi nasi putih untuk berbagi.', 65000, false, true],

            // Rice bowl
            ['rice-bowl', 'Rice Bowl Ayam Sambal Matah', 'Nasi putih dengan potongan ayam goreng tepung dan sambal matah.', 27000, true, true],
            ['rice-bowl', 'Rice Bowl Ayam Teriyaki', 'Nasi putih dengan potongan ayam goreng tepung dan saus teriyaki.', 27000, false, true],
            ['rice-bowl', 'Rice Bowl Ayam Saus Lada Hitam', 'Nasi putih dengan potongan ayam goreng tepung dan saus lada hitam.', 28000, false, false],

            // Minuman
            ['minuman', 'Es Teh Manis', 'Teh manis dingin dalam gelas 350 ml.', 10000, false, true],
            ['minuman', 'Es Kopi Susu Gula Aren', 'Espresso, susu, dan gula aren dengan es batu dalam gelas 350 ml.', 20000, true, true],
            ['minuman', 'Es Lemon Tea', 'Teh dingin dengan perasan lemon dalam gelas 350 ml.', 14000, false, true],

            // Dessert
            ['dessert', 'Sundae Cokelat', 'Es krim vanila dengan saus cokelat.', 15000, false, true],
            ['dessert', 'Sundae Stroberi', 'Es krim vanila dengan saus stroberi.', 15000, false, false],
            ['dessert', 'Pie Apel Goreng', 'Pie berisi selai apel dan kayu manis, digoreng renyah.', 12000, false, true],
        ];
    }
}
