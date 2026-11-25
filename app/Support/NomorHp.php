<?php

namespace App\Support;

/**
 * Menyeragamkan penulisan nomor HP Indonesia sebelum divalidasi dan disimpan.
 *
 * Pengguna menulis nomor dengan banyak gaya: "0812 3456 7890", "0812-3456-7890", "+62 812 3456 7890".
 * Semuanya diubah menjadi bentuk lokal "081234567890". Dengan begitu satu nomor selalu tersimpan dalam
 * satu bentuk, dan pencocokan nomor di halaman cek status tidak gagal hanya karena beda gaya penulisan.
 */
class NomorHp
{
    public static function normalisasi(mixed $nilai): string
    {
        $nomor = preg_replace('/[\s\-.()]+/', '', trim((string) $nilai));

        if (str_starts_with($nomor, '+62')) {
            $nomor = '0'.substr($nomor, 3);
        }

        return $nomor;
    }
}
