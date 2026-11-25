<?php

namespace App\Policies;

use App\Models\Pesanan;
use App\Models\User;

/**
 * Siapa boleh melakukan apa pada sebuah pesanan. Ditemukan otomatis oleh Laravel (App\Policies\{Model}Policy).
 *
 * Policy ini hanya menjawab "siapa", bukan "kapan". Apakah status pesanan masih mengizinkan pembayaran atau
 * pembatalan diperiksa terpisah lewat StatusPesanan::bisaBerubahKe() di tempat aksinya dijalankan.
 *
 * Sengaja tidak ada Gate::before yang meloloskan admin untuk segalanya: admin boleh MELIHAT semua pesanan,
 * tetapi tidak boleh membayar atau membatalkan atas nama pelanggan.
 */
class PesananPolicy
{
    /** Pemilik, atau admin (untuk verifikasi). */
    public function view(User $user, Pesanan $pesanan): bool
    {
        return $user->isAdmin() || $this->pemilik($user, $pesanan);
    }

    /** Hanya pemilik yang mengunggah bukti pembayaran. */
    public function bayar(User $user, Pesanan $pesanan): bool
    {
        return $this->pemilik($user, $pesanan);
    }

    /** Hanya pemilik yang membatalkan pesanannya. */
    public function batal(User $user, Pesanan $pesanan): bool
    {
        return $this->pemilik($user, $pesanan);
    }

    private function pemilik(User $user, Pesanan $pesanan): bool
    {
        return $pesanan->user_id === $user->id;
    }
}
