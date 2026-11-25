<?php

namespace App\Support;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Admin menerima atau menolak bukti pembayaran. Dua tabel berubah bersamaan (pembayaran dan pesanan), jadi
 * semuanya dalam satu DB::transaction: tidak ada keadaan "pembayaran diterima tetapi pesanan belum diproses".
 *
 * Perlindungan untuk admin yang bekerja bersamaan sama dengan UbahStatusPesanan: baris dikunci dengan
 * lockForUpdate() dan statusnya dibaca ulang sebelum diubah. Urutan kunci selalu pembayaran dulu, lalu pesanan,
 * supaya dua transaksi tidak saling menunggu (deadlock).
 */
class VerifikasiPembayaran
{
    /** Terima: pembayaran menjadi diterima dan pesanan menjadi diproses. @return bool false bila sudah diproses admin lain */
    public function terima(Pembayaran $pembayaran, User $admin): bool
    {
        return $this->ubah($pembayaran, $admin, StatusPembayaran::Diterima, StatusPesanan::Diproses, null);
    }

    /** Tolak: pembayaran menjadi ditolak (dengan catatan) dan pesanan kembali ke menunggu_pembayaran agar pelanggan mengunggah ulang. */
    public function tolak(Pembayaran $pembayaran, User $admin, string $catatan): bool
    {
        return $this->ubah($pembayaran, $admin, StatusPembayaran::Ditolak, StatusPesanan::MenungguPembayaran, $catatan);
    }

    private function ubah(Pembayaran $pembayaran, User $admin, StatusPembayaran $hasil, StatusPesanan $statusPesanan, ?string $catatan): bool
    {
        return DB::transaction(function () use ($pembayaran, $admin, $hasil, $statusPesanan, $catatan) {
            $bayar = Pembayaran::query()->lockForUpdate()->findOrFail($pembayaran->id);
            $pesanan = Pesanan::query()->lockForUpdate()->findOrFail($bayar->pesanan_id);

            // Pembayaran harus masih menunggu, pesanan masih menunggu konfirmasi, dan perpindahannya sah menurut enum.
            $boleh = $bayar->status === StatusPembayaran::Menunggu
                && $pesanan->status === StatusPesanan::MenungguKonfirmasiPembayaran
                && $pesanan->status->bisaBerubahKe($statusPesanan);

            if ($boleh) {
                $bayar->update([
                    'status' => $hasil,
                    'catatan_admin' => $catatan,
                    'diverifikasi_oleh' => $admin->getKey(),
                    'diverifikasi_pada' => now(),
                ]);
                $pesanan->update(['status' => $statusPesanan]);
            }

            $pembayaran->setRawAttributes($bayar->getAttributes(), true);

            return $boleh;
        });
    }
}
