<?php

use App\Http\Middleware\PastikanAkunDiterima;
use App\Http\Middleware\PastikanRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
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

        // Pengguna yang sudah login dan membuka halaman khusus tamu (/masuk, /daftar) dikirim ke halaman utamanya.
        $middleware->redirectUsersTo(fn () => auth()->user()?->isAdmin() ? route('admin.dashboard') : route('menu'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
