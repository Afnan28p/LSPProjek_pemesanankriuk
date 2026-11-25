<?php

use App\Http\Controllers\MasukController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\StatusPendaftaranController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'beranda')->name('beranda');

// Daftar menu: dapat dibuka tanpa login. Isi sebenarnya dibuat di Langkah 20.
Route::view('/menu', 'menu-placeholder')->name('menu');

// Hanya untuk tamu: yang sudah login diarahkan ke halaman utamanya (diatur di bootstrap/app.php).
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [MasukController::class, 'create'])->name('login');
    Route::post('/masuk', [MasukController::class, 'store'])->name('login.proses');

    Route::get('/daftar', [PendaftaranController::class, 'create'])->name('daftar');
    Route::post('/daftar', [PendaftaranController::class, 'store'])->name('daftar.simpan');
});

// Cek status pendaftaran dapat dibuka siapa saja (butuh email dan nomor HP yang cocok).
Route::get('/status-pendaftaran', [StatusPendaftaranController::class, 'show'])->name('status-pendaftaran');
// Dibatasi 10 percobaan per menit per alamat IP supaya tidak bisa dipakai menebak kombinasi email dan nomor HP.
Route::post('/status-pendaftaran', [StatusPendaftaranController::class, 'cek'])
    ->middleware('throttle:10,1')
    ->name('status-pendaftaran.cek');

// Keluar harus POST (bukan GET) agar tidak bisa dipicu oleh tautan atau gambar di situs lain.
Route::post('/keluar', [MasukController::class, 'destroy'])->middleware('auth')->name('logout');

// Dashboard admin sementara. Pemeriksaan role di sini hanya penjaga sederhana; di Langkah 17 diganti middleware role:admin.
Route::get('/admin', function () {
    abort_unless(auth()->user()->isAdmin(), 403);

    return view('admin.dashboard-placeholder');
})->middleware('auth')->name('admin.dashboard');

// Halaman uji sistem desain: hanya didaftarkan di lingkungan lokal, jadi di produksi menghasilkan 404.
if (app()->environment('local')) {
    Route::view('/_desain', 'desain')->name('desain');
    Route::view('/_desain/admin', 'desain-admin');
    Route::view('/_desain/auth', 'desain-auth');
}
