<?php

namespace App\Enums;

/**
 * Status pesanan beserta aturan perpindahannya. Alur lengkap ada di docs/ALUR-STATUS.md.
 * Semua perubahan status pesanan harus lewat bisaBerubahKe() supaya alur tidak bisa dilompati.
 */
enum StatusPesanan: string
{
    case MenungguVerifikasi = 'menunggu_verifikasi';
    case Ditolak = 'ditolak';
    case MenungguPembayaran = 'menunggu_pembayaran';
    case MenungguKonfirmasiPembayaran = 'menunggu_konfirmasi_pembayaran';
    case Diproses = 'diproses';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::MenungguVerifikasi => 'Menunggu verifikasi',
            self::Ditolak => 'Ditolak',
            self::MenungguPembayaran => 'Menunggu pembayaran',
            self::MenungguKonfirmasiPembayaran => 'Menunggu konfirmasi pembayaran',
            self::Diproses => 'Diproses',
            self::Selesai => 'Selesai',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::MenungguVerifikasi => 'warning',
            self::Ditolak => 'destructive',
            self::MenungguPembayaran => 'info',
            self::MenungguKonfirmasiPembayaran => 'warning',
            self::Diproses => 'info',
            self::Selesai => 'success',
            self::Dibatalkan => 'neutral',
        };
    }

    /** Status yang boleh dituju langsung dari status ini. Daftar kosong berarti status final. */
    public function tujuanSah(): array
    {
        return match ($this) {
            self::MenungguVerifikasi => [self::MenungguPembayaran, self::Ditolak, self::Dibatalkan],
            self::MenungguPembayaran => [self::MenungguKonfirmasiPembayaran, self::Dibatalkan],
            // Kembali ke menunggu_pembayaran terjadi saat pembayaran ditolak, supaya pelanggan bisa upload ulang.
            self::MenungguKonfirmasiPembayaran => [self::Diproses, self::MenungguPembayaran],
            self::Diproses => [self::Selesai],
            self::Ditolak, self::Selesai, self::Dibatalkan => [],
        };
    }

    public function bisaBerubahKe(self $tujuan): bool
    {
        return in_array($tujuan, $this->tujuanSah(), true);
    }

    public function isFinal(): bool
    {
        return $this->tujuanSah() === [];
    }

    /** Pelanggan boleh membatalkan hanya sebelum pembayaran dikirim; aturannya ikut tabel transisi di atas. */
    public function bisaDibatalkan(): bool
    {
        return $this->bisaBerubahKe(self::Dibatalkan);
    }

    /** Pengelompokan untuk tab "Pesanan saya": aktif, selesai, atau ditolak (termasuk dibatalkan). */
    public function kelompok(): string
    {
        return match ($this) {
            self::Selesai => 'selesai',
            self::Ditolak, self::Dibatalkan => 'ditolak',
            default => 'aktif',
        };
    }

    /** @return array<int, string> nilai status satu kelompok tab (untuk whereIn). */
    public static function nilaiKelompok(string $kelompok): array
    {
        return array_values(array_map(
            fn (self $s) => $s->value,
            array_filter(self::cases(), fn (self $s) => $s->kelompok() === $kelompok),
        ));
    }
}
