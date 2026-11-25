<?php

namespace App\Support;

use App\Enums\MetodePembayaran;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Mencatat konfirmasi pembayaran: menyimpan bukti, membuat pembayaran berstatus menunggu, dan memindahkan pesanan
 * ke menunggu_konfirmasi_pembayaran. Semuanya dalam satu transaksi.
 *
 * Status pesanan dibaca ulang dengan kunci baris di dalam transaksi, jadi dua kiriman bersamaan (klik ganda) atau
 * pesanan yang baru saja dibatalkan tidak menghasilkan pembayaran ganda. File bukti disimpan di disk "local"
 * (storage/app/private), bukan folder publik, dan dihapus lagi bila transaksi gagal.
 */
class BayarPesanan
{
    public const FOLDER = 'bukti-pembayaran';

    /** @throws PembayaranException bila status pesanan sudah tidak menunggu pembayaran atau jumlah tidak sama dengan total */
    public function jalankan(Pesanan $pesanan, MetodePembayaran $metode, string $namaPengirim, int $jumlah, UploadedFile $bukti): Pembayaran
    {
        $path = null;

        try {
            return DB::transaction(function () use ($pesanan, $metode, $namaPengirim, $jumlah, $bukti, &$path) {
                $terkini = Pesanan::query()->lockForUpdate()->findOrFail($pesanan->id);

                if (! $terkini->bisaDibayar()) {
                    throw new PembayaranException('Pesanan ini sudah tidak menunggu pembayaran ('.$terkini->status->label().').');
                }

                // Pemeriksaan kedua (yang pertama di Form Request): total pesanan tidak boleh bergantung pada input.
                if ($jumlah !== $terkini->total) {
                    throw new PembayaranException('Jumlah pembayaran harus sama dengan total pesanan '.rupiah($terkini->total).'.');
                }

                // store() memberi nama acak, jadi nama asli file dari pengguna tidak pernah dipakai.
                $path = $bukti->store(self::FOLDER, 'local');

                $pembayaran = $terkini->pembayaran()->create([
                    'metode' => $metode,
                    'jumlah' => $jumlah,
                    'nama_pengirim' => $namaPengirim,
                    'bukti' => $path,
                    'status' => StatusPembayaran::Menunggu,
                ]);

                $terkini->update(['status' => StatusPesanan::MenungguKonfirmasiPembayaran]);

                return $pembayaran;
            });
        } catch (Throwable $e) {
            // Transaksi dibatalkan: jangan tinggalkan file yatim di disk.
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }

            throw $e;
        }
    }
}
