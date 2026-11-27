<?php

namespace Database\Seeders;

use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Database\Seeder;

class PengumumanSeeder extends Seeder
{
    public function run(): void
    {
        if (Pengumuman::exists()) {
            $this->command?->info('Pengumuman contoh sudah ada, dilewati.');

            return;
        }

        $admin = User::where('email', 'admin@kriuk.test')->firstOrFail();

        $daftar = [
            [
                'judul' => 'Menu baru: Rice Bowl Ayam Sambal Matah',
                // Gambar bawaan di public/images/promo (bukan storage), lihat Pengumuman::gambarUrl().
                'gambar' => 'images/promo/promo-rice-bowl-sambal-matah.png',
                'ringkasan' => 'Nasi, ayam goreng tepung, dan sambal matah kini hadir dalam satu mangkuk.',
                'isi' => "Rice Bowl Ayam Sambal Matah berisi nasi putih, potongan ayam goreng tepung, dan sambal matah segar.\n\nHarganya Rp 27.000 per porsi dan tersedia setiap hari selama jam buka. Pesan lewat halaman menu, lalu tunggu konfirmasi dari admin.",
                'diterbitkan_pada' => now()->subDays(5),
            ],
            [
                // Contoh pengumuman dengan video YouTube (tautan contoh).
                'judul' => 'Jam buka selama libur akhir tahun',
                // Gambar bawaan di public/images/promo (bukan storage), lihat Pengumuman::gambarUrl().
                'gambar' => 'images/promo/promo-libur-akhir-tahun.png',
                'ringkasan' => 'Jadwal buka Kriyuk pada 24 Desember 2026 sampai 2 Januari 2027.',
                'isi' => "Selama libur akhir tahun, Kriyuk buka setiap hari pukul 10.00 sampai 22.00 WIB.\n\nPada 25 Desember 2026 dan 1 Januari 2027 kami buka mulai pukul 12.00 WIB. Pesanan terakhir diterima 30 menit sebelum tutup.",
                'video_url' => 'https://www.youtube.com/watch?v=jNQXAC9IVRw',
                'diterbitkan_pada' => now()->subDays(2),
            ],
            [
                'judul' => 'Pembayaran QRIS sudah bisa dipakai',
                // Gambar bawaan di public/images/promo (bukan storage), lihat Pengumuman::gambarUrl().
                'gambar' => 'images/promo/promo-qris.png',
                'ringkasan' => 'Selain transfer bank dan e-wallet, kini tersedia pembayaran lewat QRIS.',
                'isi' => "Pada halaman pembayaran, pilih metode QRIS, pindai kode yang tampil, lalu unggah bukti pembayarannya.\n\nPesanan akan diproses setelah admin memverifikasi pembayaran Anda.",
                'diterbitkan_pada' => now()->subDay(),
            ],
            [
                // Draf: belum terbit, hanya terlihat oleh admin.
                'judul' => 'Rencana layanan antar ke rumah',
                'ringkasan' => 'Kami sedang menyiapkan layanan antar untuk area sekitar gerai.',
                'isi' => "Layanan antar masih dalam tahap persiapan. Informasi area, ongkos kirim, dan jadwal peluncuran akan kami umumkan setelah semuanya siap.",
                'diterbitkan_pada' => null,
            ],
        ];

        foreach ($daftar as $data) {
            Pengumuman::create($data + ['user_id' => $admin->id]);
        }
    }
}
