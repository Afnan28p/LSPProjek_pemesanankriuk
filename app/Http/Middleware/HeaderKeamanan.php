<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan dasar pada semua respons web (hasil audit Langkah 35):
 * - X-Content-Type-Options: nosniff     browser tidak menebak jenis file (mencegah file unggahan dibaca sebagai skrip).
 * - X-Frame-Options: SAMEORIGIN         halaman tidak bisa dibingkai situs lain (clickjacking).
 * - Referrer-Policy                     URL lengkap (yang memuat kode pesanan) tidak dikirim ke situs lain.
 * - Permissions-Policy                  kamera, mikrofon, dan lokasi dimatikan; aplikasi tidak memakainya.
 * - Strict-Transport-Security           hanya bila permintaan lewat HTTPS (tidak berarti apa-apa di HTTP lokal).
 *
 * Content-Security-Policy sengaja belum dipasang: Alpine.js memakai ekspresi di atribut HTML yang membutuhkan
 * "unsafe-eval", sehingga CSP yang ketat akan merusak aplikasi dan CSP yang longgar nilainya kecil.
 */
class HeaderKeamanan
{
    public function handle(Request $request, Closure $next): Response
    {
        $respons = $next($request);

        $respons->headers->set('X-Content-Type-Options', 'nosniff', false);
        $respons->headers->set('X-Frame-Options', 'SAMEORIGIN', false);
        $respons->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $respons->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()', false);

        if ($request->isSecure()) {
            $respons->headers->set('Strict-Transport-Security', 'max-age=31536000', false);
        }

        return $respons;
    }
}
