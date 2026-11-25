<?php

namespace App\Policies;

use App\Models\Pembayaran;
use App\Models\User;

/**
 * Bukti pembayaran berisi data pribadi (nama, nominal, kadang nomor rekening), jadi hanya pemilik pesanan dan admin
 * (yang memverifikasi) yang boleh melihatnya. Pelanggan lain tidak, walau menebak ID pembayarannya.
 */
class PembayaranPolicy
{
    public function lihatBukti(User $user, Pembayaran $pembayaran): bool
    {
        return $user->isAdmin() || $pembayaran->pesanan->user_id === $user->id;
    }
}
