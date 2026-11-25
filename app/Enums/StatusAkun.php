<?php

namespace App\Enums;

/** Status pendaftaran akun pelanggan; admin memverifikasi (terima atau tolak). */
enum StatusAkun: string
{
    case Menunggu = 'menunggu';
    case Diterima = 'diterima';
    case Ditolak = 'ditolak';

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
