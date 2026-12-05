<?php

use App\Http\Controllers\Api\Admin\AkunController as AdminAkunController;
use App\Http\Controllers\Api\Admin\KategoriController as AdminKategoriController;
use App\Http\Controllers\Api\Admin\MenuController as AdminMenuController;
use App\Http\Controllers\Api\Admin\PembayaranController as AdminPembayaranController;
use App\Http\Controllers\Api\Admin\PengumumanController as AdminPengumumanController;
use App\Http\Controllers\Api\Admin\PesananController as AdminPesananController;
use App\Http\Controllers\Api\Admin\RingkasanController;
use App\Http\Controllers\Api\AkunController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\KategoriController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\PembayaranController;
use App\Http\Controllers\Api\PengumumanController;
use App\Http\Controllers\Api\PesananController;
use App\Http\Controllers\PembayaranController as WebPembayaranController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API JSON Kriyuk (prefiks /api dipasang di bootstrap/app.php)
|--------------------------------------------------------------------------
| 1. Publik, baca saja, tanpa login: menu, kategori, pengumuman yang sudah terbit.
| 2. Akun tanpa token: daftar, cek status pendaftaran, masuk (mendapat token).
| 3. Dengan token (header Authorization: Bearer <token>): pelanggan dan admin, dipisah oleh middleware role.
|
| Semua aturan bisnis (harga dari database, transisi status, kunci baris untuk admin bersamaan, file bukti di disk
| private) dipakai bersama dengan versi web lewat class di app/Support dan Form Request yang sama.
| Dokumentasi lengkap: docs/API.md. Koleksi Postman: docs/postman/.
*/
// Setiap throttle diberi prefiks (argumen ketiga): tanpa prefiks, semua throttle untuk IP/pengguna yang sama berbagi
// satu penghitung, sehingga membuka menu bisa menghabiskan jatah login dan throttle bertingkat terhitung dua kali.
Route::name('api.')->group(function () {
    // 1. Publik.
    Route::middleware('throttle:60,1,publik')->group(function () {
        Route::get('/kategori', [KategoriController::class, 'index'])->name('kategori.index');

        Route::get('/menu', [MenuController::class, 'index'])->name('menu.index');
        Route::get('/menu/{slug}', [MenuController::class, 'show'])->name('menu.show');

        Route::get('/pengumuman', [PengumumanController::class, 'index'])->name('pengumuman.index');
        Route::get('/pengumuman/{slug}', [PengumumanController::class, 'show'])->name('pengumuman.show');
    });

    // 2. Akun tanpa token. Batas 10 permintaan per menit per IP; login juga punya batas 5 gagal per menit per email + IP.
    Route::middleware('throttle:10,1,auth')->prefix('auth')->name('auth.')->group(function () {
        Route::post('/daftar', [AuthController::class, 'daftar'])->name('daftar');
        Route::post('/status-pendaftaran', [AuthController::class, 'statusPendaftaran'])->name('status-pendaftaran');
        Route::post('/masuk', [AuthController::class, 'masuk'])->name('masuk');
    });

    // 3. Dengan token. akun.diterima mencabut token akun yang ditolak setelah sempat masuk.
    Route::middleware(['auth:sanctum', 'akun.diterima', 'throttle:120,1,token'])->group(function () {
        Route::get('/auth/saya', [AuthController::class, 'saya'])->name('auth.saya');
        Route::post('/auth/keluar', [AuthController::class, 'keluar'])->name('auth.keluar');

        // File bukti: dilihat pemilik pesanan DAN admin (PembayaranPolicy), jadi di luar grup role. Controller web dipakai ulang.
        Route::get('/pembayaran/{pembayaran}/bukti', [WebPembayaranController::class, 'bukti'])->whereNumber('pembayaran')->name('pembayaran.bukti');

        // 3a. Pelanggan.
        Route::middleware('role:pelanggan')->group(function () {
            Route::patch('/akun', [AkunController::class, 'perbaruiProfil'])->name('akun.profil');
            Route::put('/akun/kata-sandi', [AkunController::class, 'gantiKataSandi'])->name('akun.kata-sandi');

            Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
            Route::post('/pesanan', [PesananController::class, 'store'])->middleware('throttle:10,1,buat-pesanan')->name('pesanan.store');
            Route::get('/pesanan/{pesanan:kode}', [PesananController::class, 'show'])->name('pesanan.show');
            Route::get('/pesanan/{pesanan:kode}/status', [PesananController::class, 'status'])->name('pesanan.status');
            Route::post('/pesanan/{pesanan:kode}/batal', [PesananController::class, 'batal'])->name('pesanan.batal');
            Route::post('/pesanan/{pesanan:kode}/pembayaran', [PembayaranController::class, 'store'])->middleware('throttle:10,1,bayar')->name('pesanan.pembayaran');
        });

        // 3b. Admin.
        Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
            Route::get('/ringkasan', RingkasanController::class)->name('ringkasan');

            Route::get('/akun', [AdminAkunController::class, 'index'])->name('akun.index');
            Route::post('/akun/{user}/terima', [AdminAkunController::class, 'terima'])->whereNumber('user')->name('akun.terima');
            Route::post('/akun/{user}/tolak', [AdminAkunController::class, 'tolak'])->whereNumber('user')->name('akun.tolak');

            Route::get('/pesanan', [AdminPesananController::class, 'index'])->name('pesanan.index');
            Route::get('/pesanan/{pesanan:kode}', [AdminPesananController::class, 'show'])->name('pesanan.show');
            Route::post('/pesanan/{pesanan:kode}/terima', [AdminPesananController::class, 'terima'])->name('pesanan.terima');
            Route::post('/pesanan/{pesanan:kode}/tolak', [AdminPesananController::class, 'tolak'])->name('pesanan.tolak');
            Route::post('/pesanan/{pesanan:kode}/selesai', [AdminPesananController::class, 'selesai'])->name('pesanan.selesai');

            Route::get('/pembayaran', [AdminPembayaranController::class, 'index'])->name('pembayaran.index');
            Route::get('/pembayaran/{pembayaran}', [AdminPembayaranController::class, 'show'])->whereNumber('pembayaran')->name('pembayaran.show');
            Route::post('/pembayaran/{pembayaran}/terima', [AdminPembayaranController::class, 'terima'])->whereNumber('pembayaran')->name('pembayaran.terima');
            Route::post('/pembayaran/{pembayaran}/tolak', [AdminPembayaranController::class, 'tolak'])->whereNumber('pembayaran')->name('pembayaran.tolak');

            // Ubah dengan file: kirim POST multipart/form-data berisi _method=PUT (PHP tidak membaca multipart pada PUT asli).
            Route::apiResource('pengumuman', AdminPengumumanController::class)->whereNumber('pengumuman');

            Route::apiResource('menu', AdminMenuController::class)->except('show')->whereNumber('menu');
            Route::post('/menu/{menu}/pulihkan', [AdminMenuController::class, 'pulihkan'])->withTrashed()->whereNumber('menu')->name('menu.pulihkan');
            Route::patch('/menu/{menu}/status', [AdminMenuController::class, 'status'])->whereNumber('menu')->name('menu.status');

            Route::post('/kategori', [AdminKategoriController::class, 'store'])->name('kategori.store');
            Route::put('/kategori/{kategori}', [AdminKategoriController::class, 'update'])->whereNumber('kategori')->name('kategori.update');
            Route::delete('/kategori/{kategori}', [AdminKategoriController::class, 'destroy'])->whereNumber('kategori')->name('kategori.destroy');
        });
    });
});
