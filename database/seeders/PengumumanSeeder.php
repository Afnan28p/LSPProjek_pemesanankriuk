<?php

namespace Database\Seeders;

use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Database\Seeder;

class PengumumanSeeder extends Seeder
{
    public function run(): void
    {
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
            [
                'judul' => 'Paket Kriyuk Hemat kini lebih hemat',
                'gambar' => 'images/promo/promo-rice-bowl-sambal-matah.png',
                'ringkasan' => 'Paket nasi, ayam, dan es teh turun harga selama bulan Desember.',
                'isi' => "Paket Kriyuk Hemat 1 berisi nasi, ayam goreng, dan es teh dengan harga lebih murah sampai akhir Desember 2026.

Pesan lewat halaman menu, lalu tunggu konfirmasi dari admin.",
                'diterbitkan_pada' => now()->subDays(11),
            ],
            [
                'judul' => 'Burger Pedas kembali ke menu',
                'gambar' => 'images/promo/promo-libur-akhir-tahun.png',
                'ringkasan' => 'Burger Pedas yang sempat habis kini tersedia lagi setiap hari.',
                'isi' => "Burger Pedas kembali dengan saus sambal yang sedikit lebih pedas dari sebelumnya.

Tersedia setiap hari selama jam buka, dan bisa dipesan lewat halaman menu.",
                'diterbitkan_pada' => now()->subDays(10),
            ],
            [
                'judul' => 'Pemeliharaan sistem Minggu dini hari',
                'gambar' => 'images/promo/promo-qris.png',
                'ringkasan' => 'Pemesanan dihentikan sementara pukul 01.00 sampai 03.00 WIB.',
                'isi' => "Kami memperbarui sistem pada Minggu dini hari. Selama pemeliharaan, pemesanan dan unggah bukti pembayaran tidak dapat dilakukan.

Pesanan yang sudah masuk tetap diproses seperti biasa.",
                'diterbitkan_pada' => now()->subDays(9),
            ],
            [
                'judul' => 'Es Teh Jumbo untuk pembelian paket',
                'gambar' => 'images/promo/promo-rice-bowl-sambal-matah.png',
                'ringkasan' => 'Tambah Rp 3.000 untuk mengganti es teh dengan ukuran jumbo.',
                'isi' => "Setiap pembelian paket bisa diganti dengan Es Teh Jumbo cukup dengan menambah Rp 3.000.

Berlaku untuk semua paket, setiap hari.",
                'diterbitkan_pada' => now()->subDays(8),
            ],
            [
                'judul' => 'Batas waktu unggah bukti pembayaran',
                'gambar' => 'images/promo/promo-libur-akhir-tahun.png',
                'ringkasan' => 'Bukti pembayaran diunggah paling lambat 24 jam setelah pesanan diterima.',
                'isi' => "Setelah pesanan diterima admin, unggah bukti pembayaran paling lambat 24 jam. Lewat dari itu pesanan dapat dibatalkan.

Format yang diterima: JPG atau PNG, maksimal 2 MB.",
                'diterbitkan_pada' => now()->subDays(7),
            ],
            [
                'judul' => 'Kentang Goreng porsi besar',
                'gambar' => 'images/promo/promo-qris.png',
                'ringkasan' => 'Porsi besar kini tersedia dengan tambahan Rp 5.000.',
                'isi' => "Kentang Goreng kini punya pilihan porsi besar, cocok untuk dinikmati berdua.

Pilih ukurannya saat memesan lewat halaman menu.",
                'diterbitkan_pada' => now()->subDays(6),
            ],
            [
                'judul' => 'Pesan lebih awal untuk acara kantor',
                'gambar' => 'images/promo/promo-rice-bowl-sambal-matah.png',
                'ringkasan' => 'Pemesanan banyak porsi sebaiknya dilakukan sehari sebelumnya.',
                'isi' => "Untuk pesanan lebih dari 20 porsi, mohon pesan sehari sebelumnya agar dapur sempat menyiapkan.

Cantumkan jam pengambilan pada catatan pesanan.",
                'diterbitkan_pada' => now()->subDays(5),
            ],
            [
                'judul' => 'Gerai tutup lebih awal hari Jumat',
                'gambar' => 'images/promo/promo-libur-akhir-tahun.png',
                'ringkasan' => 'Gerai tutup pukul 20.00 WIB pada Jumat ini karena perawatan dapur.',
                'isi' => "Pada Jumat ini gerai tutup lebih awal, pukul 20.00 WIB, karena perawatan peralatan dapur.

Pesanan terakhir diterima pukul 19.30 WIB.",
                'diterbitkan_pada' => now()->subDays(4),
            ],
            [
                'judul' => 'Sundae Stroberi tersedia lagi',
                'gambar' => 'images/promo/promo-qris.png',
                'ringkasan' => 'Sundae Stroberi kembali hadir untuk penutup santapan Anda.',
                'isi' => "Sundae Stroberi berisi es krim vanila dengan saus stroberi, Rp 15.000 per cup.

Tersedia selama persediaan masih ada.",
                'diterbitkan_pada' => now()->subDays(3),
            ],
            [
                // Draf kedua: hanya terlihat oleh admin.
                'judul' => 'Rencana program poin langganan',
                'ringkasan' => 'Kami sedang merancang program poin untuk pelanggan tetap.',
                'isi' => "Program poin masih dalam tahap rancangan. Aturan pengumpulan dan penukaran poin akan diumumkan setelah siap.",
                'diterbitkan_pada' => null,
            ],
        ];

        // Dilewati per judul (bukan per tabel) supaya aman dijalankan ulang dan bisa menambah data tanpa mengosongkan tabel.
        foreach ($daftar as $data) {
            if (Pengumuman::where('judul', $data['judul'])->exists()) {
                continue;
            }

            Pengumuman::create($data + ['user_id' => $admin->id]);
        }
    }
}
