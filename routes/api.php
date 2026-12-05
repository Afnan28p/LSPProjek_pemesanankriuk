<?php

use App\Http\Controllers\Api\KategoriController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\PengumumanController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API JSON (baca saja, tanpa login)
|--------------------------------------------------------------------------
| Prefiks /api dipasang di bootstrap/app.php. Hanya data publik yang keluar: menu, kategori, dan pengumuman yang sudah
| terbit. Pesanan, pembayaran, dan akun sengaja tidak punya API karena datanya pribadi dan perlu login.
*/
Route::middleware('throttle:60,1')->name('api.')->group(function () {
    Route::get('/kategori', [KategoriController::class, 'index'])->name('kategori.index');

    Route::get('/menu', [MenuController::class, 'index'])->name('menu.index');
    Route::get('/menu/{slug}', [MenuController::class, 'show'])->name('menu.show');

    Route::get('/pengumuman', [PengumumanController::class, 'index'])->name('pengumuman.index');
    Route::get('/pengumuman/{slug}', [PengumumanController::class, 'show'])->name('pengumuman.show');
});
