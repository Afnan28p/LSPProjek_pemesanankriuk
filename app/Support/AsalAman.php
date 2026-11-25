<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Alamat "kembali ke halaman asal" yang aman dari pengalihan terbuka (open redirect). Alamat berasal dari header Referer
 * yang bisa dipalsukan atau berasal dari situs lain, jadi hanya dipakai bila host sama dengan situs ini.
 * Membandingkan host secara tepat, bukan dengan str_starts_with(): "http://situs.test:8000.penyerang.com" tidak boleh lolos
 * hanya karena diawali "http://situs.test:8000".
 */
class AsalAman
{
    public static function url(Request $permintaan, string $cadangan): string
    {
        // Referer dari browser dulu; bila tidak ada, alamat halaman sebelumnya yang dicatat session oleh aplikasi sendiri
        // (sama seperti url()->previous() milik Laravel), lalu keduanya tetap diperiksa hostnya.
        $asal = (string) $permintaan->headers->get('referer');

        if ($asal === '' && $permintaan->hasSession()) {
            $asal = (string) $permintaan->session()->previousUrl();
        }

        if ($asal === '') {
            return $cadangan;
        }

        // Jalur relatif ("/menu", bukan "//penyerang.example") selalu di situs ini.
        if (str_starts_with($asal, '/') && ! str_starts_with($asal, '//') && ! str_contains($asal, '\\')) {
            return url($asal);
        }

        $bagian = parse_url($asal);

        if ($bagian === false || ! isset($bagian['host'], $bagian['scheme']) || ! in_array($bagian['scheme'], ['http', 'https'], true)) {
            return $cadangan;
        }

        // Hanya host yang dibandingkan (bukan port): di balik proxy atau saat APP_URL berbeda port, port tidak bisa diandalkan,
        // dan penyerang tetap tidak bisa mengarahkan ke host lain. Alamat berisi userinfo (user@host) ditolak.
        $sama = strcasecmp($bagian['host'], $permintaan->getHost()) === 0 && ! isset($bagian['user']);

        return $sama ? $asal : $cadangan;
    }
}
