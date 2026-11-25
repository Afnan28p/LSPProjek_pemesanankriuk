<?php

namespace App\Support;

use App\Enums\StatusPesanan;
use App\Enums\TipeLayanan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Mengubah keranjang menjadi pesanan. Seluruh pembuatan (pesanan + detail) ada dalam satu transaksi: kalau satu
 * langkah gagal, tidak ada pesanan setengah jadi. Keranjang baru dikosongkan setelah transaksi berhasil.
 *
 * Yang dipakai dari keranjang hanya id menu dan jumlah. Nama, harga, dan ketersediaan dibaca ulang dari tabel menu
 * (dengan kunci baris) di dalam transaksi, sehingga total tidak pernah bergantung pada data dari browser.
 */
class BuatPesanan
{
    /** @throws CheckoutException bila keranjang kosong atau ada menu yang tidak tersedia */
    public function jalankan(User $user, Keranjang $keranjang, TipeLayanan $tipe, ?string $catatan): Pesanan
    {
        $isi = $keranjang->items();

        // Menu yang habis atau terhapus sudah dikeluarkan dari keranjang oleh items(). Pesanan ditolak (bukan dibuat
        // dengan sisa menu) supaya pelanggan melihat sendiri apa yang berubah sebelum memutuskan lanjut.
        if ($keranjang->pesan() !== []) {
            throw new CheckoutException(implode(' ', $keranjang->pesan()).' Periksa pesananmu lagi.');
        }

        if ($isi->isEmpty()) {
            throw new CheckoutException('Keranjangmu masih kosong.');
        }

        $pesanan = DB::transaction(function () use ($user, $isi, $tipe, $catatan) {
            // Baca ulang dan kunci baris menu: harga dan ketersediaan di sini yang berlaku.
            $menu = Menu::query()
                ->whereIn('id', $isi->map(fn (BarisKeranjang $b) => $b->menu->id))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $detail = [];
            $total = 0;

            foreach ($isi as $baris) {
                $m = $menu->get($baris->menu->id);

                if ($m === null || ! $m->tersedia) {
                    throw new CheckoutException(($m?->nama ?? 'Satu menu').' sudah tidak tersedia. Periksa pesananmu lagi.');
                }

                $subtotal = $m->harga * $baris->jumlah;
                $total += $subtotal;

                // Snapshot: nama dan harga disalin, jadi pesanan lama tidak berubah bila menu diedit atau dihapus.
                $detail[] = [
                    'menu_id' => $m->id,
                    'nama_menu' => $m->nama,
                    'harga' => $m->harga,
                    'jumlah' => $baris->jumlah,
                    'subtotal' => $subtotal,
                ];
            }

            $pesanan = Pesanan::create([
                'user_id' => $user->id,
                'tipe_layanan' => $tipe,
                'catatan' => filled($catatan) ? $catatan : null,
                'total' => $total,
                'status' => StatusPesanan::MenungguVerifikasi,
            ]);

            $pesanan->detail()->createMany($detail);

            return $pesanan;
        });

        $keranjang->kosongkan();

        return $pesanan;
    }
}
