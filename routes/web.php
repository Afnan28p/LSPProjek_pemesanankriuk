<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'beranda')->name('beranda');

// Halaman uji sistem desain: hanya didaftarkan di lingkungan lokal, jadi di produksi menghasilkan 404.
if (app()->environment('local')) {
    Route::view('/_desain', 'desain')->name('desain');
    Route::view('/_desain/admin', 'desain-admin');
    Route::view('/_desain/auth', 'desain-auth');
}
