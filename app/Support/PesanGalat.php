<?php

namespace App\Support;

/** Pesan galat berbahasa Indonesia untuk respons JSON (dibaca fetch wrapper di browser dan ditampilkan sebagai toast). */
class PesanGalat
{
    private const PER_STATUS = [
        400 => 'Permintaan tidak dimengerti. Muat ulang halaman, lalu coba lagi.',
        401 => 'Kamu perlu masuk dulu untuk melanjutkan.',
        403 => 'Kamu tidak punya akses untuk melakukan ini.',
        404 => 'Data yang kamu cari tidak ditemukan.',
        405 => 'Cara permintaan ini tidak diizinkan.',
        413 => 'File yang dikirim terlalu besar.',
        419 => 'Sesi halaman ini sudah habis. Muat ulang halaman, lalu coba lagi.',
        422 => 'Data yang dikirim belum sesuai. Periksa isianmu.',
        429 => 'Terlalu banyak permintaan. Tunggu sebentar, lalu coba lagi.',
        500 => 'Terjadi kesalahan di server. Coba lagi sebentar lagi.',
        503 => 'Layanan sedang tidak tersedia. Coba lagi beberapa saat lagi.',
    ];

    public const UNGGAHAN_TERLALU_BESAR = 'File yang kamu unggah terlalu besar sehingga ditolak server. Perkecil ukurannya (gambar maksimal 2 MB, video maksimal 20 MB), lalu coba lagi.';

    public static function untukStatus(int $status): string
    {
        return self::PER_STATUS[$status] ?? ($status >= 500 ? self::PER_STATUS[500] : 'Permintaan tidak bisa diproses.');
    }
}
