<?php

namespace Database\Factories;

use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pengumuman>
 */
class PengumumanFactory extends Factory
{
    /** Judul => [ringkasan, isi]. Teks nyata, bukan lorem ipsum. */
    private const CONTOH = [
        'Jam buka akhir pekan diperpanjang' => [
            'Mulai akhir pekan ini Kriyuk buka satu jam lebih lama.',
            "Mulai Sabtu dan Minggu, Kriyuk buka sampai pukul 23.00 WIB.\nPesanan terakhir diterima pukul 22.30 WIB.",
        ],
        'Menu baru: Sundae Stroberi' => [
            'Sundae Stroberi kini tersedia di semua gerai.',
            "Sundae Stroberi berisi es krim vanila dengan saus stroberi.\nHarganya Rp 15.000 per cup.",
        ],
        'Pembayaran QRIS sudah bisa dipakai' => [
            'Selain transfer bank, kini tersedia pembayaran lewat QRIS.',
            "Pilih QRIS di halaman pembayaran, pindai kode, lalu unggah bukti pembayarannya.\nPesanan diproses setelah pembayaran diverifikasi admin.",
        ],
    ];

    public function definition(): array
    {
        $judul = fake()->randomElement(array_keys(self::CONTOH));
        [$ringkasan, $isi] = self::CONTOH[$judul];

        return [
            'judul' => $judul,
            'ringkasan' => $ringkasan,
            'isi' => $isi,
            'diterbitkan_pada' => now()->subDay(),
            'user_id' => User::factory()->admin(),
        ];
    }

    /** Draf: belum terbit (diterbitkan_pada kosong). */
    public function draf(): static
    {
        return $this->state(fn () => ['diterbitkan_pada' => null]);
    }
}
