<h1 align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="public/images/brand/kriyuk-logo-lengkap-gelap.png">
    <img src="public/images/brand/kriyuk-logo-lengkap.png" alt="Kriyuk" width="220">
  </picture>
</h1>

Aplikasi web pemesanan menu restoran cepat saji. Pelanggan mendaftar, memesan, membayar dengan mengunggah bukti, dan memantau status pesanannya; admin memverifikasi akun, pesanan, dan pembayaran, serta mengelola menu dan pengumuman.

Proyek ini dibuat untuk **uji kompetensi LSP skema Pengembang Web (Web Developer)**, Case 17: **Pemesanan Menu Restoran**.

| | |
|---|---|
| Pengembang | Afnan Putra Yulianto |
| Framework | Laravel 13 (PHP 8.3) |
| Database | MySQL 8, database `lsp` |
| Tampilan | Blade, Tailwind CSS 4, Alpine.js |

## Daftar isi

1. [Screenshot](#screenshot)
2. [Fitur per aktor](#fitur-per-aktor)
3. [Spesifikasi dan teknologi](#spesifikasi-dan-teknologi)
4. [Dependensi dan alasan pemakaiannya](#dependensi-dan-alasan-pemakaiannya)
5. [Kebutuhan sistem](#kebutuhan-sistem)
6. [Instalasi](#instalasi)
7. [Akun demo](#akun-demo)
8. [Struktur folder penting](#struktur-folder-penting)
9. [Database](#database)
10. [Alur status pesanan](#alur-status-pesanan)
11. [Route utama](#route-utama)
12. [Testing](#testing)
13. [Keamanan, penanganan error, dan monitoring](#keamanan-penanganan-error-dan-monitoring)
14. [Dokumentasi lain dan riwayat pengerjaan](#dokumentasi-lain-dan-riwayat-pengerjaan)
15. [Lisensi dan kredit](#lisensi-dan-kredit)

## Screenshot

Diambil dari aplikasi yang berjalan dengan data demo seeder: desktop 1280 x 800 px dan ponsel 390 x 844 px, tema terang kecuali disebut lain. Semua berkas ada di [`docs/screenshots/`](docs/screenshots/).

### Pelanggan

<table>
  <tr>
    <td width="50%" valign="top"><img src="docs/screenshots/beranda-light.png" alt="Beranda Kriyuk tema terang"><br><sub><b>Beranda</b>: banner promo, header dengan tombol "Pesan sekarang"</sub></td>
    <td width="50%" valign="top"><img src="docs/screenshots/beranda-dark.png" alt="Beranda Kriyuk tema gelap"><br><sub><b>Beranda, tema gelap</b>: wordmark putih, latar coklat</sub></td>
  </tr>
  <tr>
    <td width="50%" valign="top"><img src="docs/screenshots/promo.png" alt="Section promo menarik"><br><sub><b>Promo menarik</b>: kartu bergambar dari pengumuman</sub></td>
    <td width="50%" valign="top"><img src="docs/screenshots/menu.png" alt="Halaman daftar menu"><br><sub><b>Menu</b>: chip kategori lengket, kartu dengan tombol Tambah</sub></td>
  </tr>
  <tr>
    <td width="50%" valign="top"><img src="docs/screenshots/keranjang.png" alt="Halaman keranjang"><br><sub><b>Keranjang</b>: stepper jumlah dan total dari server</sub></td>
    <td width="50%" valign="top"><img src="docs/screenshots/checkout.png" alt="Halaman checkout"><br><sub><b>Checkout</b>: tipe layanan, catatan, ringkasan pesanan</sub></td>
  </tr>
  <tr>
    <td width="50%" valign="top"><img src="docs/screenshots/detail-pesanan.png" alt="Detail pesanan dengan linimasa status"><br><sub><b>Detail pesanan</b>: tahapan status yang diperbarui otomatis</sub></td>
    <td width="50%" valign="top"><img src="docs/screenshots/pembayaran.png" alt="Form konfirmasi pembayaran"><br><sub><b>Konfirmasi pembayaran</b>: metode, tujuan bayar, unggah bukti</sub></td>
  </tr>
  <tr>
    <td width="50%" valign="top"><img src="docs/screenshots/pesanan-saya.png" alt="Daftar pesanan pelanggan"><br><sub><b>Pesanan saya</b>: tab aktif, selesai, ditolak/dibatalkan</sub></td>
    <td width="50%" valign="top"><img src="docs/screenshots/pengumuman.png" alt="Halaman pengumuman"><br><sub><b>Pengumuman</b>: kartu yang sama dengan section promo</sub></td>
  </tr>
  <tr>
    <td width="50%" valign="top"><img src="docs/screenshots/masuk.png" alt="Halaman masuk"><br><sub><b>Masuk</b>: logo lengkap di atas form</sub></td>
    <td width="50%" valign="top"><img src="docs/screenshots/status-pendaftaran.png" alt="Hasil cek status pendaftaran"><br><sub><b>Cek status pendaftaran</b>: akun ditolak beserta alasannya</sub></td>
  </tr>
</table>

### Tampilan ponsel

<table>
  <tr>
    <td width="33%" valign="top"><img src="docs/screenshots/mobile-beranda.png" alt="Beranda di ponsel"><br><sub><b>Beranda</b> dengan navigasi bawah</sub></td>
    <td width="33%" valign="top"><img src="docs/screenshots/mobile-menu.png" alt="Halaman menu di ponsel"><br><sub><b>Menu</b> dua kolom</sub></td>
    <td width="33%" valign="top"><img src="docs/screenshots/mobile-detail-menu.png" alt="Popup detail menu di ponsel"><br><sub><b>Detail menu</b> sebagai bottom sheet</sub></td>
  </tr>
</table>

### Admin

<table>
  <tr>
    <td width="50%" valign="top"><img src="docs/screenshots/dashboard-admin.png" alt="Dashboard admin"><br><sub><b>Dashboard</b>: ringkasan hari ini, menu terlaris, grafik 7 hari</sub></td>
    <td width="50%" valign="top"><img src="docs/screenshots/admin-verifikasi-pesanan.png" alt="Daftar verifikasi pesanan"><br><sub><b>Verifikasi pesanan</b>: tab status, pencarian, filter tanggal</sub></td>
  </tr>
  <tr>
    <td width="50%" valign="top"><img src="docs/screenshots/verifikasi-pembayaran.png" alt="Detail verifikasi pembayaran"><br><sub><b>Verifikasi pembayaran</b>: bukti, nominal, dan status pesanan</sub></td>
    <td width="50%" valign="top"><img src="docs/screenshots/admin-verifikasi-akun.png" alt="Daftar verifikasi akun"><br><sub><b>Verifikasi akun</b>: terima atau tolak pendaftar</sub></td>
  </tr>
  <tr>
    <td width="50%" valign="top"><img src="docs/screenshots/admin-menu.png" alt="Kelola menu"><br><sub><b>Kelola menu</b>: sakelar tersedia dan populer</sub></td>
    <td width="50%" valign="top"><img src="docs/screenshots/admin-pengumuman.png" alt="Kelola pengumuman"><br><sub><b>Kelola pengumuman</b>: terbit, draf, gambar dan video</sub></td>
  </tr>
  <tr>
    <td width="50%" valign="top"><img src="docs/screenshots/kesehatan-sistem.png" alt="Halaman kesehatan sistem"><br><sub><b>Kesehatan sistem</b>: database, disk, waktu respons</sub></td>
    <td width="50%" valign="top"><img src="docs/screenshots/daftar.png" alt="Form daftar akun"><br><sub><b>Daftar akun</b> (sisi pelanggan)</sub></td>
  </tr>
</table>

Tangkapan layar bukti pengerjaan tiap langkah (S1 sampai S3) disimpan terpisah di `docs/screenshots/proses/`.

## Fitur per aktor

### Pelanggan

- [x] Mendaftar akun (menunggu verifikasi admin)
- [x] Melihat status pendaftaran akun (menunggu, diterima, atau ditolak beserta alasannya)
- [x] Login dan logout, dengan pembatasan percobaan login
- [x] Memesan menu: cari dan filter kategori, keranjang (tambah, ubah jumlah, hapus), checkout dengan tipe layanan dan catatan
- [x] Melihat status pesanan dengan pembaruan otomatis, dan membatalkan pesanan sebelum membayar
- [x] Konfirmasi pembayaran dengan mengunggah bukti (JPG, PNG, atau WEBP, maksimal 2 MB), termasuk unggah ulang bila ditolak
- [x] Melihat pengumuman (teks, gambar, dan video MP4 atau tautan YouTube)
- [x] Mengubah profil dan kata sandi

### Admin

- [x] Login
- [x] Verifikasi pendaftaran akun: terima atau tolak (alasan wajib)
- [x] Verifikasi pesanan: terima atau tolak (alasan wajib), menandai selesai
- [x] Verifikasi pembayaran: periksa bukti, terima atau tolak (catatan wajib)
- [x] Kelola pengumuman: tambah, ubah, hapus (dengan gambar atau video)
- [x] Kelola menu dan kategori (CRUD, foto, tersedia/habis, populer, hapus dan pulihkan)
- [x] Dashboard ringkasan: pesanan dan pendapatan hari ini, antrean verifikasi, menu terlaris, grafik 7 hari
- [x] Kesehatan sistem: status database, disk, waktu respons, dan peringatan konfigurasi

### Ruang lingkup soal

| Butir | Pemenuhan |
|---|---|
| Framework Laravel | Laravel 13.44 |
| Database MySQL minimal 3 tabel | 7 tabel aplikasi: `users`, `kategori`, `menu`, `pesanan`, `detail_pesanan`, `pembayaran`, `pengumuman` |
| Framework CSS | Tailwind CSS 4 |
| Library eksternal | Alpine.js, Lucide, Geist, Debugbar, dan lainnya (lihat tabel dependensi) |
| Otentikasi dan otorisasi | Auth manual (session, hash bcrypt), middleware `auth`, `akun.diterima`, `role`, serta Policy |
| CRUD | Menu, kategori, pengumuman, dan keranjang |
| Alert saat aplikasi bermasalah | Halaman error khusus, toast, banner alert admin, dan log alert |
| Multimedia | Gambar (menu, pengumuman, bukti) dan video (pengumuman) |
| GitHub | Repositori Git dengan riwayat commit per langkah |
| README | Dokumen ini |

## Spesifikasi dan teknologi

Versi di bawah diambil dari `composer.lock` dan `package-lock.json` (versi yang benar-benar terpasang), serta dari lingkungan pengembangan.

| Komponen | Versi |
|---|---|
| PHP | 8.3.37 (syarat `^8.3`) |
| Laravel Framework | 13.44.1 |
| MySQL | 8.0.30 (Laragon) |
| Node.js / npm | 24.11.1 / 11.6.2 |
| Vite | 8.3.8 |
| Tailwind CSS | 4.3.5 |
| Alpine.js | 3.17.5 |
| PHPUnit | 12.5.45 |
| Pengujian | SQLite di memori (test), MySQL (aplikasi) |

Ciri teknis: otentikasi manual (tanpa Breeze, Jetstream, Fortify, Inertia, atau Livewire); status disimpan sebagai string dan dipetakan ke PHP enum; uang disimpan sebagai integer rupiah; transaksi database untuk operasi multi-tabel; bukti pembayaran di disk private; font dan ikon dilayani lokal (tanpa CDN).

## Dependensi dan alasan pemakaiannya

### Composer (PHP)

| Paket | Versi terpasang | Jenis | Alasan |
|---|---|---|---|
| `laravel/framework` | 13.44.1 | runtime | Framework utama: routing, Eloquent, migration, validasi, session, Blade |
| `laravel/tinker` | 3.2.0 | runtime | REPL untuk memeriksa data dan model saat pengembangan |
| `barryvdh/laravel-debugbar` | 4.4.5 | dev | Menampilkan query SQL, waktu, dan session untuk mencari N+1 dan bug; hanya aktif bila `APP_ENV=local` dan `APP_DEBUG=true` |
| `phpunit/phpunit` | 12.5.45 | dev | Menjalankan seluruh test otomatis |
| `fakerphp/faker` | 1.24.1 | dev | Data palsu untuk factory dan test |
| `mockery/mockery` | 1.6.15 | dev | Tiruan objek (mock) pada test |
| `nunomaduro/collision` | 8.9.6 | dev | Tampilan galat yang mudah dibaca di terminal |
| `laravel/pail` | 1.3.0 | dev | Membaca log aplikasi langsung di terminal (`php artisan pail`) |
| `laravel/pint` | 1.32.3 | dev | Perapi gaya kode PHP |
| `laravel/pao` | 1.1.6 | dev | Keluaran alat uji PHP yang ringkas (bawaan kerangka Laravel) |

### npm (front-end)

| Paket | Versi terpasang | Jenis | Alasan |
|---|---|---|---|
| `vite` | 8.3.8 | dev | Build dan dev server aset front-end |
| `laravel-vite-plugin` | 3.2.1 | dev | Menghubungkan Vite dengan Blade (`@vite`) |
| `tailwindcss` | 4.3.5 | dev | Framework CSS utility-first untuk seluruh tampilan |
| `@tailwindcss/vite` | 4.3.5 | dev | Plugin Tailwind untuk Vite |
| `concurrently` | 10.0.7 | dev | Menjalankan beberapa proses sekaligus (skrip `dev`) |
| `alpinejs` | 3.17.5 | runtime | Interaksi kecil: keranjang, modal, toast, menu, polling status |
| `lucide-static` | 1.79.0 | runtime | Ikon SVG (dipakai lewat komponen `x-icon`, bukan emoji) |
| `@fontsource-variable/geist` | 5.3.0 | runtime | Font Geist Sans, dilayani lokal |
| `@fontsource-variable/geist-mono` | 5.3.0 | runtime | Font Geist Mono untuk angka dan kode |
| `@laravel/multiplex` | 0.4.5 | opsional | Bawaan kerangka Laravel; tidak dipakai aplikasi |

Tidak ada dependensi yang ditambahkan tanpa alasan; paket tambahan di luar bawaan kerangka Laravel adalah Debugbar, Alpine.js, Lucide, dan font Geist.

## Kebutuhan sistem

- PHP 8.3 atau lebih baru dengan ekstensi: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `ctype`, `gd`, `intl`, `zip`
- Composer 2
- MySQL 8 (atau MariaDB setara)
- Node.js 20 atau lebih baru dan npm (untuk build aset; dikembangkan dengan Node 24)
- Git
- Peramban modern (Chrome, Edge, atau Firefox terbaru)
- Disarankan Laragon (Windows) yang sudah memuat PHP, MySQL, dan Composer

## Instalasi

### A. Dengan Laragon (disarankan)

1. Pasang Laragon Full, lalu jalankan: klik **Start All** (Apache atau Nginx dan MySQL harus hidup).
2. Taruh proyek di folder `www` Laragon, misalnya:
   ```bash
   cd C:\laragon\www
   git clone https://github.com/Afnan28p/LSPProjek_pemesanankriuk.git kriyuk
   cd kriyuk
   ```
3. Buat database kosong bernama `lsp`: klik kanan ikon Laragon, **Database**, **HeidiSQL**, buat database baru `lsp` (collation `utf8mb4_unicode_ci`). Atau lewat terminal Laragon:
   ```bash
   mysql -u root -e "CREATE DATABASE lsp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   ```
4. Pasang dependensi PHP dan salin berkas konfigurasi:
   ```bash
   composer install
   copy .env.example .env
   php artisan key:generate
   ```
5. Periksa `.env`. Nilai bawaan sudah cocok dengan Laragon (MySQL `127.0.0.1:3306`, database `lsp`, pengguna `root`, tanpa kata sandi). Ubah `DB_PASSWORD` bila MySQL Anda memakai kata sandi, dan `APP_URL` bila memakai virtual host.
6. Buat tabel dan isi data demo:
   ```bash
   php artisan migrate --seed
   ```
7. Tautkan penyimpanan publik (foto menu dan gambar pengumuman):
   ```bash
   php artisan storage:link
   ```
8. Pasang dependensi front-end dan bangun aset:
   ```bash
   npm install
   npm run build
   ```
9. Buka aplikasi di `http://kriuk.test` (Laragon membuat virtual host otomatis dari nama folder; jalankan ulang **Start All** bila belum aktif), atau gunakan cara B di bawah.

Untuk pengembangan dengan penyegaran otomatis, jalankan `npm run dev` di terminal terpisah (menggantikan `npm run build`).

### B. Alternatif: `php artisan serve`

Setelah langkah 3 sampai 8 di atas (proyek boleh berada di folder mana saja):

```bash
php artisan serve
```

Buka `http://127.0.0.1:8000`. Port lain: `php artisan serve --port=8001`.

### Perintah yang berguna

| Perintah | Fungsi |
|---|---|
| `php artisan migrate:fresh --seed` | Membangun ulang database dari nol dengan data demo. **Menghapus seluruh data**; hanya untuk lingkungan lokal |
| `php artisan db:seed` | Mengisi ulang data demo |
| `php artisan test` | Menjalankan seluruh test |
| `php artisan optimize:clear` | Membersihkan cache konfigurasi, rute, dan tampilan |
| `php artisan pail` | Memantau log aplikasi |
| `php artisan kriyuk:panaskan` | Membaca semua berkas PHP sekali setelah komputer menyala, agar kunjungan pertama tiap halaman tidak lambat (lihat di bawah) |

### Kinerja di Windows

Di Windows, kunjungan pertama ke tiap halaman setelah komputer dinyalakan bisa 3 sampai 5 detik: Windows Defender memindai setiap berkas PHP (sekitar 8.600 berkas) saat pertama dibuka. Setelah itu halaman terbuka dalam 0,1 sampai 0,3 detik. Dua cara mengatasinya:

1. **Kecualikan folder proyek dan Laragon dari Windows Defender** (paling ampuh, sekali saja). Buka PowerShell **sebagai Administrator**, lalu jalankan (sesuaikan path proyek bila berbeda):
   ```powershell
   Add-MpPreference -ExclusionPath "C:\Perkuliahan Afnan\Semester 7\LSP\Pelatihan", "C:\laragon"
   ```
   Atau lewat Windows Security: Virus & threat protection, Manage settings, Exclusions, Add an exclusion, Folder.
2. **Panaskan setelah menyalakan komputer** (tanpa mengubah pengaturan keamanan): `php artisan kriyuk:panaskan`. Saat berkas belum dipindai, perintah ini butuh beberapa menit; setelahnya sekitar 3 detik.

Pengaturan PHP yang dipakai: OPcache aktif dengan `opcache.revalidate_freq=2` di `php.ini` Laragon (perubahan kode terlihat paling lama 2 detik).

### Catatan produksi

Di server sebenarnya wajib `APP_ENV=production` dan `APP_DEBUG=false` (juga `SESSION_SECURE_COOKIE=true` bila memakai HTTPS), pasang dependensi dengan `composer install --no-dev --optimize-autoloader`, lalu jalankan `php artisan optimize`. Batas unggahan PHP (`upload_max_filesize` dan `post_max_size`) perlu minimal 25 MB bila video pengumuman (MP4, maksimal 20 MB) diunggah.

## Akun demo

Dibuat oleh seeder. Kata sandi semua akun: `password`. Hanya untuk demo lokal.

| Email | Peran | Status akun | Kegunaan |
|---|---|---|---|
| `admin@kriuk.test` | Admin | Diterima | Semua fitur admin |
| `budi@kriuk.test` | Pelanggan | Diterima | Punya 8 pesanan contoh dengan berbagai status |
| `sari@kriuk.test` | Pelanggan | Menunggu verifikasi | Mencoba login akun yang belum diterima |
| `andi@kriuk.test` | Pelanggan | Ditolak | Mencoba login akun ditolak dan melihat alasannya |

Data contoh lain: 6 kategori, 19 menu, 8 pesanan (satu per status utama), 5 pembayaran, dan 4 pengumuman. Skenario pengujian oleh pengguna ada di [docs/UAT.md](docs/UAT.md).

## Struktur folder penting

```text
app/
  Enums/            Status dan peran sebagai PHP enum (StatusPesanan, StatusAkun, ...)
  Http/
    Controllers/    Controller tipis; subfolder Admin/ untuk fitur admin
    Middleware/     PastikanRole, PastikanAkunDiterima, HeaderKeamanan, CatatWaktuRespons
    Requests/       Validasi lewat Form Request
  Models/           Eloquent: User, Kategori, Menu, Pesanan, DetailPesanan, Pembayaran, Pengumuman
  Policies/         Otorisasi per model
  Queries/          Query SQL dashboard (DashboardQuery)
  Support/          Aturan bisnis kecil: Keranjang, BuatPesanan, UbahStatusPesanan, BayarPesanan, KesehatanSistem, AlertGalat, ...
bootstrap/app.php   Middleware global dan penanganan exception
config/             Konfigurasi (pembayaran.php, kesehatan.php, dan bawaan Laravel)
database/
  migrations/       Skema tabel
  factories/        Pabrik data untuk test
  seeders/          Data demo
docs/               Dokumentasi: ERD, ALUR-STATUS, DESAIN, PENGUJIAN, DEBUGGING, AUDIT, UAT, LOG-PENGERJAAN
resources/
  css/ js/          Tailwind dan Alpine
  views/            Blade: components/ (komponen x-*), layouts, halaman pelanggan dan admin/
routes/web.php      Seluruh route aplikasi
storage/app/private Bukti pembayaran (tidak bisa diakses langsung dari web)
tests/              Feature dan Unit test
```

## Database

Database `lsp` (MySQL 8) memiliki tujuh tabel aplikasi, semuanya dibuat lewat migration. Tabel `users` memakai tabel bawaan Laravel yang diperluas dengan kolom Kriyuk.

| Tabel | Isi | Relasi utama |
|---|---|---|
| `users` | Akun admin dan pelanggan: peran, status akun, no. HP, catatan verifikasi | Satu pengguna punya banyak `pesanan` |
| `kategori` | Kategori menu (Ayam goreng, Burger, ...) | Satu kategori punya banyak `menu` |
| `menu` | Menu: nama, slug, harga (integer rupiah), foto, tersedia, populer; `softDeletes` | Milik satu `kategori` |
| `pesanan` | Pesanan: kode `KRK-...`, tipe layanan, status, total, catatan | Milik `users`; punya banyak `detail_pesanan` dan `pembayaran` |
| `detail_pesanan` | Rincian item dengan snapshot nama dan harga saat dipesan | Milik `pesanan` dan `menu` |
| `pembayaran` | Bukti pembayaran: metode, pengirim, jumlah, berkas bukti, status, catatan admin | Milik `pesanan` |
| `pengumuman` | Pengumuman: judul, slug, isi, gambar, video | Dibuat oleh `users` (admin) |

Diagram relasi, kamus data tiap kolom, keputusan desain, dan contoh query SQL (JOIN, GROUP BY) ada di [docs/ERD.md](docs/ERD.md).

## Alur status pesanan

```mermaid
stateDiagram-v2
    [*] --> menunggu_verifikasi: Pelanggan checkout

    menunggu_verifikasi --> menunggu_pembayaran: Admin menerima pesanan
    menunggu_verifikasi --> ditolak: Admin menolak pesanan
    menunggu_verifikasi --> dibatalkan: Pelanggan membatalkan

    menunggu_pembayaran --> menunggu_konfirmasi_pembayaran: Pelanggan upload bukti
    menunggu_pembayaran --> dibatalkan: Pelanggan membatalkan

    menunggu_konfirmasi_pembayaran --> diproses: Admin menerima pembayaran
    menunggu_konfirmasi_pembayaran --> menunggu_pembayaran: Admin menolak pembayaran (upload ulang)

    diproses --> selesai: Admin menandai selesai

    ditolak --> [*]
    dibatalkan --> [*]
    selesai --> [*]
```

Hanya delapan transisi di atas yang sah; yang lain ditolak oleh `StatusPesanan::bisaBerubahKe()`. Penjelasan lengkap tiap status ada di [docs/ALUR-STATUS.md](docs/ALUR-STATUS.md).

## Route utama

Semua route di bawah ini berada di grup `web` (session dan perlindungan CSRF); API JSON ada di bagian terpisah di bawahnya. Middleware di tabel adalah tambahan di atasnya. Daftar lengkap: `php artisan route:list`.

### Publik dan tamu

| Method | URI | Nama | Middleware | Keterangan |
|---|---|---|---|---|
| GET | `/` | `beranda` | - | Beranda dan menu populer |
| GET | `/menu` | `menu` | - | Daftar menu, cari, filter kategori, urutkan |
| GET | `/keranjang` | `keranjang` | - | Keranjang belanja |
| POST, PATCH, DELETE | `/keranjang/tambah`, `/keranjang/{menuId}` | `keranjang.*` | `throttle:120,1` | Tambah, ubah, hapus item |
| GET | `/pengumuman`, `/pengumuman/{slug}` | `pengumuman.*` | - | Daftar dan detail pengumuman |
| GET, POST | `/daftar` | `daftar`, `daftar.simpan` | `guest`, `throttle:10,1` (POST) | Pendaftaran akun |
| GET, POST | `/masuk` | `login`, `login.proses` | `guest` | Login (dibatasi 5 gagal per menit) |
| GET, POST | `/status-pendaftaran` | `status-pendaftaran*` | `throttle:10,1` (POST) | Cek status pendaftaran akun |
| POST | `/keluar` | `logout` | `auth` | Logout |

### Pelanggan (`auth`, `akun.diterima`, `role:pelanggan`)

| Method | URI | Nama | Keterangan |
|---|---|---|---|
| GET, POST | `/checkout` | `checkout`, `checkout.simpan` | Membuat pesanan (POST dibatasi `throttle:10,1`) |
| GET | `/pesanan` | `pesanan.index` | Daftar pesanan sendiri (tab aktif, selesai, ditolak) |
| GET | `/pesanan/{kode}` | `pesanan.show` | Detail dan tahapan status |
| GET | `/pesanan/{kode}/status` | `pesanan.status` | Data status untuk polling (JSON, `throttle:30,1`) |
| POST | `/pesanan/{kode}/batal` | `pesanan.batal` | Membatalkan pesanan |
| GET, POST | `/pesanan/{kode}/bayar` | `pesanan.bayar`, `pesanan.bayar.simpan` | Form dan unggah bukti (POST `throttle:10,1`) |
| GET, PATCH, PUT | `/akun`, `/akun/kata-sandi` | `akun*` | Profil dan kata sandi |
| GET | `/pembayaran/{id}/bukti` | `pembayaran.bukti` | Bukti pembayaran (`auth`, `akun.diterima`; hanya pemilik atau admin) |

### Admin (`auth`, `akun.diterima`, `role:admin`, prefiks `/admin`)

| Method | URI | Nama | Keterangan |
|---|---|---|---|
| GET | `/admin` | `admin.dashboard` | Dashboard ringkasan |
| GET | `/admin/menunggu` | `admin.menunggu` | Jumlah antrean (JSON, polling, `throttle:60,1`) |
| GET | `/admin/akun` | `admin.akun.index` | Daftar pendaftaran akun |
| POST | `/admin/akun/{user}/terima`, `/tolak` | `admin.akun.*` | Verifikasi akun |
| GET | `/admin/pesanan`, `/admin/pesanan/{kode}` | `admin.pesanan.*` | Daftar dan detail pesanan |
| POST | `/admin/pesanan/{kode}/terima`, `/tolak`, `/selesai` | `admin.pesanan.*` | Verifikasi dan penyelesaian pesanan |
| GET | `/admin/pembayaran`, `/admin/pembayaran/{id}` | `admin.pembayaran.*` | Daftar dan detail pembayaran |
| POST | `/admin/pembayaran/{id}/terima`, `/tolak` | `admin.pembayaran.*` | Verifikasi pembayaran |
| Resource | `/admin/menu` (+ `/{menu}/pulihkan`, `/{menu}/toggle`) | `admin.menu.*` | CRUD menu |
| POST, PUT, DELETE | `/admin/kategori`, `/admin/kategori/{kategori}` | `admin.kategori.*` | Kelola kategori |
| Resource | `/admin/pengumuman` | `admin.pengumuman.*` | CRUD pengumuman |
| GET | `/admin/kesehatan` | `admin.kesehatan` | Kesehatan sistem |

Hanya pada `APP_ENV=local` tersedia halaman uji `/_desain*` dan `/_uji-error`; di lingkungan lain keduanya 404.

### API JSON (REST, token Sanctum)

Situs dan API online (Wasmer): <https://lspprojek-pemesanankriuk.wasmer.app> dan <https://lspprojek-pemesanankriuk.wasmer.app/api> (contoh: `/api/menu`, `/api/kategori`, `/api/pengumuman`). Database online memakai MySQL milik Wasmer; tidak ada akun contoh di sana.

Didaftarkan di `routes/api.php` (prefiks `/api`). Semua use case punya endpoint: data publik tanpa login, akun (daftar, cek status, masuk), pelanggan, dan admin dengan token Bearer dari Laravel Sanctum. Aturan bisnisnya dipakai bersama dengan versi web (class di `app/Support` dan Form Request yang sama). Referensi lengkap, contoh request/response, dan kode status ada di [docs/API.md](docs/API.md); koleksi Postman siap impor ada di `docs/postman/`.

| Kelompok | Contoh endpoint | Akses |
|---|---|---|
| Publik | `GET /api/menu`, `/api/kategori`, `/api/pengumuman` | Tanpa login, 60/menit |
| Akun | `POST /api/auth/daftar`, `/api/auth/status-pendaftaran`, `/api/auth/masuk` | Tanpa login, 10/menit |
| Pelanggan | `GET/POST /api/pesanan`, `GET /api/pesanan/{kode}/status`, `POST /api/pesanan/{kode}/pembayaran` | Token, role pelanggan |
| Admin | `/api/admin/akun`, `/api/admin/pesanan`, `/api/admin/pembayaran`, CRUD `/api/admin/pengumuman`, `/api/admin/menu`, `/api/admin/kategori` | Token, role admin |

Token disimpan sebagai hash, kedaluwarsa 7 hari, dan dicabut otomatis bila akun ditolak. Konflik (misalnya dua admin memproses pesanan yang sama) dijawab 409, bukan ditimpa.

## Testing

```bash
php artisan test                          # seluruh test
php artisan test --filter=AlurLengkapTest # satu kelas
```

| Besaran | Nilai |
|---|---|
| Jumlah test | 758 (3 dilewati) |
| Assertion | 3.373 |
| Hasil | semua lulus |
| Lingkungan | PHPUnit 12, SQLite di memori (`RefreshDatabase`), `Storage::fake()` dan `Mail::fake()` |

Test mencakup tiap use case pelanggan dan admin, alur dua aktor dari pendaftaran sampai pesanan selesai, matriks hak akses, validasi upload, dan pemeriksaan keamanan. Tabel kaitan use case dengan test ada di [docs/PENGUJIAN.md](docs/PENGUJIAN.md); pengujian manual oleh pengguna ada di [docs/UAT.md](docs/UAT.md). Cakupan baris kode tidak diukur karena Xdebug dan PCOV tidak terpasang di PHP Laragon ini.

## Keamanan, penanganan error, dan monitoring

- **Alert saat bermasalah:** halaman error khusus (403, 404, 419, 429, 500, dan 503 saat database mati) tanpa stack trace; pesan galat dalam Bahasa Indonesia untuk permintaan JSON; toast untuk setiap aksi; banner alert merah di area admin; exception serius ditulis ke log `alert` dan diemailkan dengan pembatasan.
- **Kesehatan sistem:** `/admin/kesehatan` menampilkan status database, disk, waktu respons, dan peringatan konfigurasi (misalnya `APP_DEBUG=true` di production).
- **Debugging:** `laravel.log`, Debugbar (hanya lokal), `preventLazyLoading` untuk mendeteksi N+1, tinker; panduan dan contoh kasus nyata ada di [docs/DEBUGGING.md](docs/DEBUGGING.md).
- **Keamanan:** hash bcrypt, perlindungan CSRF, escape output Blade, query ber-binding, validasi mime dan ukuran upload, bukti pembayaran di disk private, rate limit, header keamanan, dan perlindungan pengalihan terbuka. Hasil audit ada di [docs/AUDIT.md](docs/AUDIT.md).

## Dokumentasi lain dan riwayat pengerjaan

| Dokumen | Isi |
|---|---|
| [docs/ERD.md](docs/ERD.md) | Diagram relasi, kamus data, query SQL |
| [docs/ALUR-STATUS.md](docs/ALUR-STATUS.md) | Alur status pesanan |
| [docs/DESAIN.md](docs/DESAIN.md) | Sistem desain, komponen Blade, aksesibilitas |
| [docs/PENGUJIAN.md](docs/PENGUJIAN.md) | Kaitan use case dengan test |
| [docs/DEBUGGING.md](docs/DEBUGGING.md) | Penanganan error dan perangkat debugging |
| [docs/AUDIT.md](docs/AUDIT.md) | Audit keamanan, performa, dan tampilan |
| [docs/UAT.md](docs/UAT.md) | Skenario pengujian oleh pengguna |
| [docs/DEPLOY.md](docs/DEPLOY.md) | Persiapan produksi dan deploy ke hosting gratis |
| [docs/API.md](docs/API.md) | API REST lengkap: autentikasi token, endpoint pelanggan dan admin, kode status, alur demo, koleksi Postman |
| [docs/FIREBASE.md](docs/FIREBASE.md) | Cermin Cloud Firestore untuk data publik (cara mengaktifkan, aturan, keterbatasan) |
| [docs/LOG-PENGERJAAN.md](docs/LOG-PENGERJAAN.md) | Riwayat pengerjaan per langkah: tujuan, perintah, file, hasil verifikasi, commit |

Proyek dikerjakan bertahap, satu langkah per commit dengan format `<tipe>(L<nomor>): <ringkasan>`; riwayat lengkapnya ada di `git log` dan [docs/LOG-PENGERJAAN.md](docs/LOG-PENGERJAAN.md).

## Lisensi dan kredit

Kriyuk dirilis dengan lisensi **MIT** (lihat berkas [LICENSE](LICENSE)). Kerangka Laravel juga berlisensi MIT.

Kredit:

- Inspirasi desain visual (token warna, tipografi, gaya garis dan kolom): [chanhdai.com](https://chanhdai.com) karya Chánh Đại, lisensi MIT. Hanya dipakai sebagai acuan gaya; kode dan komponen Kriyuk ditulis sendiri.
- Aturan kerja AI "ponytail" (lisensi MIT) dipakai sebagai pedoman cara kerja asisten AI selama pengembangan.
- Foto menu dan poster hero: [Wikimedia Commons](https://commons.wikimedia.org) (CC0, domain publik, CC BY, dan CC BY-SA); pembuat dan lisensi tiap foto ada di [docs/KREDIT-GAMBAR.md](docs/KREDIT-GAMBAR.md). Foto hanya ilustrasi demo.
- Font [Geist](https://vercel.com/font) (SIL OFL) dan ikon [Lucide](https://lucide.dev) (ISC), dilayani lokal lewat npm.
- [Laravel](https://laravel.com), [Tailwind CSS](https://tailwindcss.com), dan [Alpine.js](https://alpinejs.dev).
