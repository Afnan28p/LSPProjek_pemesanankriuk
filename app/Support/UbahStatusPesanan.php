<?php

namespace App\Support;

use App\Enums\StatusPesanan;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Perubahan status pesanan oleh admin (terima, tolak, tandai selesai) dengan perlindungan untuk admin yang bekerja
 * bersamaan.
 *
 * Masalahnya: dua admin bisa membuka daftar yang sama, lalu menekan tombol untuk pesanan yang sama hampir bersamaan.
 * Objek Pesanan yang dibaca controller (route model binding) dibaca SEBELUM transaksi dan bisa sudah usang. Karena itu:
 * 1. Semuanya dalam DB::transaction, supaya perubahan atomik.
 * 2. lockForUpdate() mengunci baris pesanan sampai transaksi selesai. Admin kedua menunggu di sini, bukan menimpa.
 * 3. Status dibaca ulang SETELAH dikunci dan diperiksa lagi. Hanya admin pertama yang masih menemukan status awal;
 *    admin kedua menemukan status sudah berubah, lalu mendapat false (pesan "sudah diproses admin lain").
 * Tanpa langkah 2 dan 3, kedua admin sama-sama lolos pemeriksaan dan yang terakhir diam-diam menimpa yang pertama
 * (misalnya pesanan yang sudah ditolak menjadi "diterima" lagi).
 */
class UbahStatusPesanan
{
    public function terima(Pesanan $pesanan, User $admin): bool
    {
        return $this->ubah($pesanan, StatusPesanan::MenungguVerifikasi, StatusPesanan::MenungguPembayaran, [
            'diverifikasi_oleh' => $admin->getKey(),
            'diverifikasi_pada' => now(),
        ]);
    }

    public function tolak(Pesanan $pesanan, User $admin, string $alasan): bool
    {
        return $this->ubah($pesanan, StatusPesanan::MenungguVerifikasi, StatusPesanan::Ditolak, [
            'alasan_penolakan' => $alasan,
            'diverifikasi_oleh' => $admin->getKey(),
            'diverifikasi_pada' => now(),
        ]);
    }

    public function selesaikan(Pesanan $pesanan): bool
    {
        return $this->ubah($pesanan, StatusPesanan::Diproses, StatusPesanan::Selesai);
    }

    /**
     * @param  StatusPesanan  $dari  status yang dilihat admin saat menekan tombol; hanya berlaku bila masih sama
     * @param  array<string, mixed>  $tambahan  kolom lain yang ikut diubah
     * @return bool false bila status pesanan sudah berubah (oleh admin lain atau pelanggan) sejak halaman dibuka
     */
    private function ubah(Pesanan $pesanan, StatusPesanan $dari, StatusPesanan $ke, array $tambahan = []): bool
    {
        return DB::transaction(function () use ($pesanan, $dari, $ke, $tambahan) {
            $terkini = Pesanan::query()->lockForUpdate()->findOrFail($pesanan->id);

            // Dua syarat: status masih yang dilihat admin, dan perpindahannya sah menurut aturan di enum. Syarat kedua
            // penting karena bisaBerubahKe() sendiri mengizinkan MenungguPembayaran dari status lain (pembayaran ditolak).
            $boleh = $terkini->status === $dari && $dari->bisaBerubahKe($ke);

            if ($boleh) {
                $terkini->update(['status' => $ke] + $tambahan);
            }

            // Objek pemanggil disegarkan supaya pesan dan redirect memakai data terbaru.
            $pesanan->setRawAttributes($terkini->getAttributes(), true);

            return $boleh;
        });
    }
}
