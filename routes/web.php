<?php

use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\StatusPendaftaranController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'beranda')->name('beranda');

// Pendaftaran akun pelanggan dan pengecekan status pendaftaran (dapat dibuka tanpa login).
Route::get('/daftar', [PendaftaranController::class, 'create'])->name('daftar');
Route::post('/daftar', [PendaftaranController::class, 'store'])->name('daftar.simpan');

Route::get('/status-pendaftaran', [StatusPendaftaranController::class, 'show'])->name('status-pendaftaran');
// Dibatasi 10 percobaan per menit per alamat IP supaya tidak bisa dipakai menebak kombinasi email dan nomor HP.
Route::post('/status-pendaftaran', [StatusPendaftaranController::class, 'cek'])
    ->middleware('throttle:10,1')
    ->name('status-pendaftaran.cek');

// Halaman uji sistem desain: hanya didaftarkan di lingkungan lokal, jadi di produksi menghasilkan 404.
if (app()->environment('local')) {
    Route::view('/_desain', 'desain')->name('desain');
    Route::view('/_desain/admin', 'desain-admin');
    Route::view('/_desain/auth', 'desain-auth');
}
