<?php

namespace App\Enums;

/** Status pendaftaran akun pelanggan; admin memverifikasi (terima atau tolak). */
enum StatusAkun: string
{
    case Menunggu = 'menunggu';
    case Diterima = 'diterima';
    case Ditolak = 'ditolak';

    /**
     * Penjelasan untuk akun yang belum bisa dipakai masuk, atau null bila akunnya diterima.
     * Dipakai oleh form login dan middleware akun.diterima supaya kalimatnya selalu sama.
     */
    public function pesanTidakBisaMasuk(): ?string
    {
        return match ($this) {
            self::Menunggu => 'Akunmu masih menunggu verifikasi admin, jadi belum bisa dipakai untuk masuk.',
            self::Ditolak => 'Pendaftaran akunmu ditolak, jadi akun ini tidak bisa dipakai untuk masuk.',
            self::Diterima => null,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu verifikasi',
            self::Diterima => 'Diterima',
            self::Ditolak => 'Ditolak',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Menunggu => 'warning',
            self::Diterima => 'success',
            self::Ditolak => 'destructive',
        };
    }
}
