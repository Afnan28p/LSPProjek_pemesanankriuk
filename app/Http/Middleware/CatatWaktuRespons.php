<?php

namespace App\Http\Middleware;

use App\Support\PencatatWaktu;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mencatat durasi setiap permintaan web untuk halaman Kesehatan sistem. Waktu mulai diambil dari awal permintaan PHP
 * (REQUEST_TIME_FLOAT), dan pencatatan dilakukan di terminate() yaitu SETELAH respons dikirim ke browser, sehingga
 * pencatatan itu sendiri tidak memperlambat halaman yang dilihat pengguna.
 */
class CatatWaktuRespons
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $respons): void
    {
        // Pengecekan kesehatan dan permintaan segar-ulang otomatis halaman Kesehatan tidak dihitung agar rata-rata tetap bermakna.
        if ($request->is('admin/kesehatan*') && $request->boolean('partial')) {
            return;
        }

        $mulai = $request->server('REQUEST_TIME_FLOAT') ?: (defined('LARAVEL_START') ? LARAVEL_START : null);

        if (! $mulai) {
            return;
        }

        PencatatWaktu::catat((microtime(true) - $mulai) * 1000, $request->method(), '/'.ltrim($request->path(), '/'), $respons->getStatusCode());
    }
}
