<?php

use App\Http\Middleware\CatatWaktuRespons;
use App\Http\Middleware\HeaderKeamanan;
use App\Http\Middleware\PastikanAkunDiterima;
use App\Http\Middleware\PastikanRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Support\AlertGalat;
use App\Support\AsalAman;
use App\Support\GalatKoneksi;
use App\Support\PesanGalat;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Nama pendek untuk dipakai di routes/web.php: ->middleware('role:admin'), ->middleware('akun.diterima').
        $middleware->alias([
            'role' => PastikanRole::class,
            'akun.diterima' => PastikanAkunDiterima::class,
        ]);

        // Tamu yang membuka halaman terproteksi dikirim ke /masuk dengan pesan. Alamat tujuannya diingat
        // Laravel (url.intended), sehingga setelah login pelanggan kembali ke halaman itu.
        $middleware->redirectGuestsTo(function () {
            session()->flash('info', 'Masuk dulu untuk melanjutkan.');

            return route('login');
        });

        // Mencatat durasi tiap permintaan web (setelah respons dikirim) untuk halaman Kesehatan sistem.
        $middleware->web(append: [CatatWaktuRespons::class]);

        // Header keamanan pada SEMUA respons, termasuk 404 untuk alamat yang tidak punya rute (grup web tidak berjalan di sana).
        $middleware->append(HeaderKeamanan::class);

        // Pengguna yang sudah login dan membuka halaman khusus tamu (/masuk, /daftar) dikirim ke halaman utamanya.
        $middleware->redirectUsersTo(fn () => auth()->user()?->isAdmin() ? route('admin.dashboard') : route('menu'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Semua permintaan ke /api/* dijawab JSON berbahasa Indonesia, termasuk yang lupa mengirim header Accept: application/json.
        $json = fn (Request $request) => $request->is('api/*') || $request->expectsJson();

        $exceptions->shouldRenderJsonWhen($json);

        // Alert notification: setiap exception serius yang di-report (404, validasi, login, dan galat HTTP di bawah 500 tidak
        // termasuk) juga ditulis ke channel log alert, dihitung untuk banner admin, dan diemailkan dengan pembatasan.
        $exceptions->report(fn (Throwable $e) => app(AlertGalat::class)->laporkan($e));

        // 1. Database tidak bisa dihubungi (MySQL mati, kredensial salah, koneksi putus): halaman 503 khusus tanpa stack
        //    trace dan tanpa detail koneksi. Kesalahan query biasa (bukan koneksi) tetap diproses seperti biasa.
        $exceptions->render(function (QueryException|PDOException $e, Request $request) use ($json) {
            if (! GalatKoneksi::karena($e)) {
                return null;
            }

            return $json($request)
                ? response()->json(['message' => 'Database tidak dapat dihubungi. Coba lagi beberapa saat lagi.'], 503)
                : response()->view('errors.database', [], 503);
        });

        // 2. Unggahan melebihi post_max_size: PHP membuang seluruh isian, dan galat ini muncul sebelum session aktif.
        //    Pengguna dikembalikan ke form asal dengan toast yang jelas (lewat parameter URL, lihat x-toast).
        $exceptions->render(function (PostTooLargeException $e, Request $request) use ($json) {
            if ($json($request)) {
                return response()->json(['message' => PesanGalat::UNGGAHAN_TERLALU_BESAR], 413);
            }

            // Kembali ke halaman form asal (header Referer), tetapi hanya bila masih di situs ini (bukan pengalihan terbuka).
            $asal = AsalAman::url($request, url('/'));

            return redirect()->to($asal.(str_contains($asal, '?') ? '&' : '?').'galat=unggahan-terlalu-besar');
        });

        // 3. Permintaan JSON (fetch dari browser): selalu {message} berbahasa Indonesia, tanpa teks Inggris bawaan framework
        //    dan tanpa stack trace. Wrapper fetch di resources/js/http.js menampilkannya sebagai toast. Galat validasi (422
        //    dengan daftar errors) dibiarkan karena bentuknya sudah dipakai klien.
        $exceptions->render(function (Throwable $e, Request $request) use ($json) {
            if (! $json($request) || $e instanceof ValidationException) {
                return null;
            }

            // Pesan bawaan framework berbahasa Inggris tidak ditampilkan. Pesan khusus dari kode kita (abort(422, '...')) dipertahankan.
            $bawaan = ['', 'This action is unauthorized.', 'Forbidden', 'Not Found', 'Server Error', 'Too Many Requests', 'Unauthenticated.', 'CSRF token mismatch.', 'Page Expired', 'Too Many Attempts.'];

            [$status, $pesan] = match (true) {
                $e instanceof AuthenticationException => [401, PesanGalat::untukStatus(401)],
                $e instanceof AuthorizationException => [403, PesanGalat::untukStatus(403)],
                $e instanceof ModelNotFoundException => [404, PesanGalat::untukStatus(404)],
                $e instanceof TokenMismatchException => [419, PesanGalat::untukStatus(419)],
                $e instanceof HttpExceptionInterface => [$e->getStatusCode(), in_array($e->getStatusCode(), [404, 405, 419], true) || in_array($e->getMessage(), $bawaan, true) ? PesanGalat::untukStatus($e->getStatusCode()) : $e->getMessage()],
                default => [500, PesanGalat::untukStatus(500)],
            };

            return response()->json(['message' => $pesan], $status, $e instanceof HttpExceptionInterface ? $e->getHeaders() : []);
        });
    })->create();
