<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\KategoriController as AdminKategoriController;
use App\Http\Controllers\Admin\KesehatanController;
use App\Http\Controllers\Admin\MenuController as AdminMenuController;
use App\Http\Controllers\Admin\PengumumanController as AdminPengumumanController;
use App\Http\Controllers\Admin\VerifikasiAkunController;
use App\Http\Controllers\Admin\VerifikasiPembayaranController;
use App\Http\Controllers\Admin\VerifikasiPesananController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\KeranjangController;
use App\Http\Controllers\MasukController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\StatusPendaftaranController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1. Publik: siapa saja boleh membuka (tamu maupun yang sudah login)
|--------------------------------------------------------------------------
*/
Route::get('/', [BerandaController::class, 'index'])->name('beranda');

// Katalog menu dengan filter kategori, pencarian, dan urutan.
Route::get('/menu', [MenuController::class, 'index'])->name('menu');

// Keranjang belanja (berbasis session, jadi tamu pun bisa mengisi; login baru diwajibkan saat checkout).
Route::get('/keranjang', [KeranjangController::class, 'show'])->name('keranjang');
Route::post('/keranjang/tambah', [KeranjangController::class, 'tambah'])->middleware('throttle:120,1')->name('keranjang.tambah');
Route::patch('/keranjang/{menuId}', [KeranjangController::class, 'ubah'])->whereNumber('menuId')->middleware('throttle:120,1')->name('keranjang.ubah');
Route::delete('/keranjang/{menuId}', [KeranjangController::class, 'hapus'])->whereNumber('menuId')->middleware('throttle:120,1')->name('keranjang.hapus');

// Pengumuman untuk umum: hanya yang sudah terbit. Draf dan yang terjadwal menghasilkan 404.
Route::get('/pengumuman', [PengumumanController::class, 'index'])->name('pengumuman.index');
Route::get('/pengumuman/{slug}', [PengumumanController::class, 'show'])->name('pengumuman.show');

// Cek status pendaftaran: butuh email dan nomor HP yang cocok.
Route::get('/status-pendaftaran', [StatusPendaftaranController::class, 'show'])->name('status-pendaftaran');
// Dibatasi 10 percobaan per menit per alamat IP supaya tidak bisa dipakai menebak kombinasi email dan nomor HP.
Route::post('/status-pendaftaran', [StatusPendaftaranController::class, 'cek'])
    ->middleware('throttle:10,1')
    ->name('status-pendaftaran.cek');

/*
|--------------------------------------------------------------------------
| 2. Tamu: hanya untuk yang belum login
|--------------------------------------------------------------------------
| Yang sudah login diarahkan ke halaman utamanya (diatur di bootstrap/app.php).
*/
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [MasukController::class, 'create'])->name('login');
    Route::post('/masuk', [MasukController::class, 'store'])->name('login.proses');

    Route::get('/daftar', [PendaftaranController::class, 'create'])->name('daftar');
    // Dibatasi 10 pendaftaran per menit per alamat IP: mencegah pendaftaran massal dan penebakan email yang sudah terdaftar.
    Route::post('/daftar', [PendaftaranController::class, 'store'])->middleware('throttle:10,1')->name('daftar.simpan');
});

// Keluar harus POST (bukan GET) agar tidak bisa dipicu oleh tautan atau gambar di situs lain.
// Hanya "auth": akun yang belum diterima pun harus tetap bisa keluar.
Route::post('/keluar', [MasukController::class, 'destroy'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| 3. Pelanggan: login + akun diterima + role pelanggan
|--------------------------------------------------------------------------
| Urutan middleware penting: auth (tamu ke /masuk) -> akun.diterima (akun yang dibatalkan dikeluarkan)
| -> role (salah role = 403).
*/
Route::middleware(['auth', 'akun.diterima', 'role:pelanggan'])->group(function () {
    Route::get('/akun', [AkunController::class, 'show'])->name('akun');
    Route::patch('/akun', [AkunController::class, 'perbaruiProfil'])->name('akun.profil');
    Route::put('/akun/kata-sandi', [AkunController::class, 'gantiKataSandi'])->name('akun.kata-sandi');

    // Checkout: tamu diarahkan ke /masuk lalu kembali ke sini (url.intended).
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
    Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.simpan');

    // Dicari lewat kolom kode (KRK-...), bukan id. Kepemilikan diperiksa oleh PesananPolicy.
    Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
    Route::get('/pesanan/{pesanan:kode}', [PesananController::class, 'show'])->name('pesanan.show');
    // Dipanggil JavaScript setiap 10 detik dari halaman detail (polling); dibatasi supaya tab yang terlupa terbuka tidak membanjiri server.
    Route::get('/pesanan/{pesanan:kode}/status', [PesananController::class, 'status'])->middleware('throttle:30,1')->name('pesanan.status');
    Route::post('/pesanan/{pesanan:kode}/batal', [PesananController::class, 'batal'])->name('pesanan.batal');

    // Konfirmasi pembayaran: hanya saat status menunggu_pembayaran (dicek di controller, Form Request, dan transaksi).
    Route::get('/pesanan/{pesanan:kode}/bayar', [PembayaranController::class, 'create'])->name('pesanan.bayar');
    Route::post('/pesanan/{pesanan:kode}/bayar', [PembayaranController::class, 'store'])->middleware('throttle:10,1')->name('pesanan.bayar.simpan');
});

/*
|--------------------------------------------------------------------------
| 3b. Login + akun diterima, tanpa batasan role
|--------------------------------------------------------------------------
| Bukti pembayaran dilihat pemilik pesanan DAN admin, jadi rutenya tidak boleh di grup role:pelanggan.
| Siapa yang boleh ditentukan PembayaranPolicy (bukan role), dan file hanya bisa diakses lewat rute ini.
*/
Route::middleware(['auth', 'akun.diterima'])->group(function () {
    Route::get('/pembayaran/{pembayaran}/bukti', [PembayaranController::class, 'bukti'])->whereNumber('pembayaran')->name('pembayaran.bukti');
});

/*
|--------------------------------------------------------------------------
| 4. Admin: login + akun diterima + role admin
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'akun.diterima', 'role:admin'])->prefix('admin')->group(function () {
    // Dashboard: angka dari DashboardQuery (SQL mentah). Endpoint menunggu dipakai polling 15 detik untuk badge sidebar.
    Route::get('/', [DashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/menunggu', [DashboardController::class, 'menunggu'])->middleware('throttle:60,1')->name('admin.menunggu');

    // Verifikasi pendaftaran akun pelanggan.
    Route::get('/akun', [VerifikasiAkunController::class, 'index'])->name('admin.akun.index');
    Route::post('/akun/{user}/terima', [VerifikasiAkunController::class, 'terima'])->name('admin.akun.terima');
    Route::post('/akun/{user}/tolak', [VerifikasiAkunController::class, 'tolak'])->name('admin.akun.tolak');

    // Verifikasi pesanan: daftar, detail, dan aksi terima, tolak, tandai selesai (dicari lewat kolom kode).
    Route::get('/pesanan', [VerifikasiPesananController::class, 'index'])->name('admin.pesanan.index');
    Route::get('/pesanan/{pesanan:kode}', [VerifikasiPesananController::class, 'show'])->name('admin.pesanan.show');
    Route::post('/pesanan/{pesanan:kode}/terima', [VerifikasiPesananController::class, 'terima'])->name('admin.pesanan.terima');
    Route::post('/pesanan/{pesanan:kode}/tolak', [VerifikasiPesananController::class, 'tolak'])->name('admin.pesanan.tolak');
    Route::post('/pesanan/{pesanan:kode}/selesai', [VerifikasiPesananController::class, 'selesai'])->name('admin.pesanan.selesai');

    // Kelola pengumuman (CRUD). Tanpa halaman show terpisah: pratinjau publik ada di /pengumuman/{slug}.
    Route::resource('pengumuman', AdminPengumumanController::class)->except('show')->whereNumber('pengumuman')
        ->names('admin.pengumuman');

    // Kesehatan sistem (pemantauan resource). ?partial=1 mengembalikan hanya isinya untuk auto-refresh.
    Route::get('/kesehatan', [KesehatanController::class, 'index'])->name('admin.kesehatan');

    // Kelola menu: CRUD (hapus = soft delete), pulihkan, dan toggle cepat tersedia atau populer (JSON).
    Route::resource('menu', AdminMenuController::class)->except('show')->whereNumber('menu')->names('admin.menu');
    Route::post('/menu/{menu}/pulihkan', [AdminMenuController::class, 'pulihkan'])->withTrashed()->whereNumber('menu')->name('admin.menu.pulihkan');
    Route::patch('/menu/{menu}/toggle', [AdminMenuController::class, 'toggle'])->whereNumber('menu')->name('admin.menu.toggle');

    // Kategori dikelola dari halaman menu (modal), tanpa halaman sendiri.
    Route::post('/kategori', [AdminKategoriController::class, 'store'])->name('admin.kategori.store');
    Route::put('/kategori/{kategori}', [AdminKategoriController::class, 'update'])->whereNumber('kategori')->name('admin.kategori.update');
    Route::delete('/kategori/{kategori}', [AdminKategoriController::class, 'destroy'])->whereNumber('kategori')->name('admin.kategori.destroy');

    // Verifikasi pembayaran: terima (pesanan diproses) atau tolak (pesanan kembali menunggu pembayaran).
    Route::get('/pembayaran', [VerifikasiPembayaranController::class, 'index'])->name('admin.pembayaran.index');
    Route::get('/pembayaran/{pembayaran}', [VerifikasiPembayaranController::class, 'show'])->whereNumber('pembayaran')->name('admin.pembayaran.show');
    Route::post('/pembayaran/{pembayaran}/terima', [VerifikasiPembayaranController::class, 'terima'])->whereNumber('pembayaran')->name('admin.pembayaran.terima');
    Route::post('/pembayaran/{pembayaran}/tolak', [VerifikasiPembayaranController::class, 'tolak'])->whereNumber('pembayaran')->name('admin.pembayaran.tolak');
});

/*
|--------------------------------------------------------------------------
| Halaman uji sistem desain
|--------------------------------------------------------------------------
| Hanya didaftarkan di lingkungan lokal, jadi di produksi menghasilkan 404.
*/
if (app()->environment('local')) {
    Route::view('/_desain', 'desain')->name('desain');
    Route::view('/_desain/admin', 'desain-admin');
    Route::view('/_desain/auth', 'desain-auth');

    // Memicu exception buatan untuk demo alert (hanya lokal dan hanya admin): /_uji-error. Hasilnya halaman 500, satu baris di
    // storage/logs/alert-*.log, banner merah di halaman admin, dan (paling banyak tiap 10 menit) satu email ke log.
    Route::get('/_uji-error', fn () => throw new RuntimeException('Error buatan untuk uji alert (/_uji-error)'))
        ->middleware(['auth', 'akun.diterima', 'role:admin'])->name('uji-error');

    // Pratinjau halaman error: /_galat/404, /_galat/419, /_galat/500, dst. (hanya lokal).
    Route::get('/_galat/{kode}', fn (int $kode) => abort($kode))->whereNumber('kode');
}
