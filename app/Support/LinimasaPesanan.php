<?php

namespace App\Support;

use App\Enums\StatusPesanan;
use App\Enums\StatusPembayaran;
use App\Models\Pesanan;
use Carbon\CarbonInterface;

/**
 * Menyusun langkah-langkah timeline untuk komponen x-steps dari status sebuah pesanan.
 *
 * Jalur normal punya lima langkah. Langkah yang indeksnya lebih kecil dari status sekarang dianggap selesai,
 * yang sama dengan status sekarang "aktif", sisanya "belum". Pesanan yang ditolak atau dibatalkan berhenti di
 * langkah akhir sendiri, bukan melanjutkan ke pembayaran. Relasi pembayaranTerbaru harus sudah dimuat (eager loading).
 */
class LinimasaPesanan
{
    private const JALUR = [
        StatusPesanan::MenungguVerifikasi,
        StatusPesanan::MenungguPembayaran,
        StatusPesanan::MenungguKonfirmasiPembayaran,
        StatusPesanan::Diproses,
        StatusPesanan::Selesai,
    ];

    /** @return array<int, array{judul: string, deskripsi: ?string, waktu: ?string, status: string}> */
    public static function untuk(Pesanan $pesanan): array
    {
        return match ($pesanan->status) {
            StatusPesanan::Ditolak => [
                self::langkah('Pesanan dikirim', null, $pesanan->created_at, 'selesai'),
                self::langkah('Pesanan ditolak', 'Admin tidak bisa memproses pesananmu. Alasannya ada di bawah.', $pesanan->diverifikasi_pada, 'aktif'),
            ],
            StatusPesanan::Dibatalkan => array_values(array_filter([
                self::langkah('Pesanan dikirim', null, $pesanan->created_at, 'selesai'),
                // Hanya ada bila pesanan sempat diterima admin sebelum dibatalkan.
                $pesanan->diverifikasi_pada ? self::langkah('Pesanan diterima admin', null, $pesanan->diverifikasi_pada, 'selesai') : null,
                self::langkah('Pesanan dibatalkan', 'Kamu membatalkan pesanan ini.', $pesanan->updated_at, 'aktif'),
            ])),
            default => self::jalurNormal($pesanan),
        };
    }

    private static function jalurNormal(Pesanan $pesanan): array
    {
        $sekarang = array_search($pesanan->status, self::JALUR, true);
        $selesai = $pesanan->status === StatusPesanan::Selesai;
        $bayar = $pesanan->pembayaranTerbaru;

        // Pembayaran yang ditolak mengembalikan pesanan ke "menunggu pembayaran"; alasannya perlu terlihat di langkah ini.
        $deskripsiBayar = 'Bayar, lalu unggah bukti pembayaran.';

        if ($bayar?->status === StatusPembayaran::Ditolak && $pesanan->status === StatusPesanan::MenungguPembayaran) {
            $deskripsiBayar = 'Bukti pembayaran ditolak'.($bayar->catatan_admin ? ": {$bayar->catatan_admin}" : '.').' Unggah ulang bukti yang benar.';
        }

        $langkah = [
            ['Pesanan dikirim', 'Menunggu verifikasi admin.', $pesanan->created_at],
            ['Pesanan diterima admin', $deskripsiBayar, $pesanan->diverifikasi_pada],
            ['Konfirmasi pembayaran', 'Bukti pembayaran sedang diperiksa admin.', $bayar?->created_at],
            ['Pesanan diproses', 'Pesananmu sedang disiapkan.', $bayar?->diverifikasi_pada],
            ['Pesanan selesai', null, $selesai ? $pesanan->updated_at : null],
        ];

        $hasil = [];

        foreach ($langkah as $i => [$judul, $deskripsi, $waktu]) {
            $status = $selesai || $i < $sekarang ? 'selesai' : ($i === $sekarang ? 'aktif' : 'belum');

            // Deskripsi hanya untuk langkah yang sedang berjalan; langkah selesai cukup menampilkan waktunya.
            $hasil[] = self::langkah($judul, $status === 'aktif' ? $deskripsi : null, $status === 'belum' ? null : $waktu, $status);
        }

        return $hasil;
    }

    private static function langkah(string $judul, ?string $deskripsi, ?CarbonInterface $waktu, string $status): array
    {
        return [
            'judul' => $judul,
            'deskripsi' => $deskripsi,
            'waktu' => $waktu ? $waktu->translatedFormat('j M Y, H.i').' WIB' : null,
            'status' => $status,
        ];
    }
}
