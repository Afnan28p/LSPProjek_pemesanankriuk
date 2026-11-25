<?php

namespace App\Support;

use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Token sekali pakai untuk form checkout, supaya klik ganda atau kirim ulang tidak membuat dua pesanan.
 *
 * Dua lapis:
 * 1. Token disimpan di session dan diambil (pull) saat form dikirim: kiriman kedua tidak menemukan token lagi.
 * 2. Dua kiriman yang tiba nyaris bersamaan bisa sama-sama membaca token dari session, karena session belum
 *    sempat ditulis ulang. Karena itu token juga "dihabiskan" lewat Cache::add(), yang atomik: hanya satu
 *    permintaan yang berhasil menambahkannya.
 */
class TokenCheckout
{
    private const KUNCI = 'checkout_token';

    /** Token untuk form yang akan ditampilkan. Dipakai ulang bila sudah ada, jadi memuat ulang halaman tidak merusak form. */
    public static function terbitkan(Session $session): string
    {
        if (! is_string($session->get(self::KUNCI))) {
            $session->put(self::KUNCI, Str::random(40));
        }

        return $session->get(self::KUNCI);
    }

    /** true tepat satu kali untuk token yang benar; setelah itu token tidak berlaku lagi. */
    public static function pakai(Session $session, mixed $kiriman): bool
    {
        $tersimpan = $session->pull(self::KUNCI);

        if (! is_string($tersimpan) || ! is_string($kiriman) || ! hash_equals($tersimpan, $kiriman)) {
            return false;
        }

        return Cache::add('checkout-terpakai:'.hash('sha256', $tersimpan), true, now()->addHour());
    }
}
