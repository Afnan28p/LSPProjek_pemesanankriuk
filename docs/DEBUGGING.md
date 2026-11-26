# Panduan debugging Kriuk

Panduan ini untuk pemilik proyek: apa yang dilakukan saat sesuatu tidak jalan, alat apa yang tersedia, dan tiga contoh bug nyata
yang pernah muncul di aplikasi ini (dan ditemukan dengan alat di bawah). Semua perintah dijalankan dari folder proyek.

## Urutan kerja yang disarankan

1. **Ulangi masalahnya** dan catat persis langkahnya (URL, akun, isian). Bug yang tidak bisa diulang tidak bisa diperbaiki.
2. **Lihat pesan galatnya**: di layar (mode debug), di `storage/logs/laravel.log`, dan di halaman Kesehatan sistem (`/admin/kesehatan`).
3. **Persempit**: apakah galat ada di rute, controller, query, atau view? Debugbar dan `route:list` membantu menjawabnya.
4. **Buat test yang gagal** untuk bug itu sebelum memperbaikinya, supaya bug yang sama tidak kembali.
5. Perbaiki, jalankan `php artisan test`, dan hapus kode debug sementara (`dd()`, `dump()`).

## 1. Membaca `storage/logs/laravel.log`

Setiap exception yang tidak tertangani ditulis ke `storage/logs/laravel.log` (channel `single`, lihat `LOG_STACK` di `.env`).
Entri paling baru ada di **bawah**. Cara cepat melihatnya:

```bash
tail -n 80 storage/logs/laravel.log          # 80 baris terakhir
php artisan pail                              # mengikuti log secara langsung (Ctrl+C untuk berhenti)
```

Satu entri berbentuk:

```
[2026-11-25 10:12:03] local.ERROR: Call to a member function name() on null {"userId":2,"exception":"[object] (Error(code: 0): Call to a member function name() on null at C:\\...\\app\\Http\\Controllers\\Admin\\X.php:42)
[stacktrace]
#0 C:\\...\\vendor\\laravel\\framework\\...
#1 C:\\...\\app\\Http\\Controllers\\Admin\\X.php(42): ...
```

Cara membacanya:

- **Baris pertama** = apa yang salah (`Call to a member function name() on null`) dan **di file mana** (`X.php:42`).
- **Stack trace** = urutan pemanggilan. Cari baris pertama yang berada di `app/` (kode kita), bukan di `vendor/` (framework).
  Itu tempat mulai memeriksa.
- `local.ERROR` = lingkungan (`local`) dan level (`ERROR`). Level lain: `DEBUG`, `INFO`, `WARNING`, `CRITICAL`.
- Untuk galat serius ada juga catatan satu baris di `storage/logs/alert-TANGGAL.log` (URL, id pengguna, pesan singkat) dan angkanya
  tampil sebagai banner merah di halaman admin. Dua puluh baris terakhirnya juga tampil di `/admin/kesehatan`.

Mengosongkan log supaya mudah dibaca saat mengulang bug: hapus isi berkasnya (`> storage/logs/laravel.log`) lalu ulangi langkah bug.

## 2. Debugbar (`barryvdh/laravel-debugbar`)

Bilah di bagian bawah halaman yang menampilkan apa yang terjadi pada permintaan itu. Aktif **hanya** bila `APP_ENV=local` **dan**
`APP_DEBUG=true` (lihat `config/debugbar.php`). Paketnya ada di `require-dev`, jadi tidak ikut terpasang di server produksi
(`composer install --no-dev`): debugbar menampilkan query SQL, session, dan konfigurasi, sehingga tidak boleh ada di produksi.
Sejak perbaikan performa (R1-fix1) debugbar **mati secara bawaan** lewat `DEBUGBAR_ENABLED=false` di `.env`, karena membuat tiap halaman sekitar dua kali lebih lambat. Untuk mendemokan atau mencari masalah, ubah menjadi `DEBUGBAR_ENABLED=true`, lalu kembalikan ke `false`.

Tab yang paling berguna:

| Tab | Untuk apa |
|---|---|
| **Queries** | Daftar semua query SQL beserta waktunya. Cari query yang **berulang puluhan kali** (tanda N+1), query yang lambat (angka ms besar), dan query yang tidak seharusnya ada. Ada tombol untuk melihat `EXPLAIN`. |
| **Timeline** | Batang waktu: berapa lama bootstrap, routing, query, dan render view. Dipakai untuk menjawab "kenapa halaman ini lambat?". |
| **Models** | Berapa model yang dimuat dari database (jumlah yang besar tanpa alasan = `get()` tanpa pagination). |
| **Views** | View dan komponen Blade yang dirender, beserta data yang dikirim. |
| **Request** | Header, input, dan session permintaan. Berguna untuk memeriksa input form yang dikirim. |
| **Exceptions** | Exception yang terjadi (termasuk yang sudah ditangkap). |

Cara memakainya untuk kecepatan: buka halaman yang lambat, buka tab **Queries**, lihat jumlah dan waktunya, lalu tab
**Timeline** untuk melihat bagian mana yang paling memakan waktu.

## 3. `dd()`, `dump()`, dan `Log::debug()`

```php
dump($pesanan);          // menampilkan isi variabel, kode TETAP berjalan
dd($pesanan->status);    // dump and die: menampilkan lalu menghentikan program di titik itu
logger('pesanan dibuat', ['kode' => $pesanan->kode]);   // menulis ke laravel.log
Log::debug('total dihitung', ['total' => $total]);       // sama, dengan level debug
```

- `dd()` cocok untuk pemeriksaan cepat ("apa isi variabel ini di titik ini?"). Letakkan, muat ulang halaman, baca hasilnya, **hapus lagi**.
- `Log::debug()` cocok bila halaman tidak boleh berhenti (misalnya permintaan fetch/JSON, atau alur dengan redirect): hasilnya dibaca
  di `laravel.log` setelahnya. Jangan menaruh data pribadi (kata sandi, token) ke log.
- Di test, `$this->withoutExceptionHandling()` membuat exception muncul apa adanya (bukan diubah menjadi halaman 500), dan
  `->dump()` pada respons test (`$this->get('/x')->dump()`) mencetak isi respons.
- Jangan tinggalkan `dd()` di kode yang dicommit.

## 4. Tinker: mencoba kode tanpa membuka browser

```bash
php artisan tinker
>>> App\Models\Pesanan::count()
>>> App\Models\Pesanan::with('detail')->where('kode', 'KRK-261125-0001')->first()
>>> App\Models\Menu::onlyTrashed()->pluck('nama')
>>> App\Support\Keranjang::MAKS_PER_MENU
>>> now()->subDays(6)->toDateString()
```

Satu perintah tanpa masuk mode interaktif: `php artisan tinker --execute="echo App\Models\Pesanan::count();"`.
Tinker membaca database yang sama dengan aplikasi (`lsp`), jadi hati-hati dengan `update` dan `delete`.
Tinker juga cara tercepat mengubah data untuk uji manual, misalnya mengganti status pesanan lalu melihat halaman berubah sendiri.

## 5. Memeriksa rute: `php artisan route:list`

```bash
php artisan route:list                         # semua rute
php artisan route:list --path=admin/pesanan    # hanya yang URL-nya memuat admin/pesanan
php artisan route:list --name=pesanan          # berdasarkan nama
php artisan route:list --except-vendor         # tanpa rute bawaan paket
```

Kolomnya: metode HTTP, URL, nama rute, controller@method, dan middleware. Gunakan untuk menjawab: "Kenapa URL ini 404?"
(rutenya tidak ada atau metodenya salah), "Kenapa saya dilempar ke halaman masuk?" (cek middleware `auth`),
"Kenapa 403?" (cek `role:admin` atau policy).

## 6. N+1 dan `preventLazyLoading`

**N+1** = satu query mengambil N baris, lalu **N query tambahan** (satu per baris) untuk mengambil relasinya. Halaman jadi makin
lambat seiring bertambahnya data.

Di `AppServiceProvider` terpasang `Model::preventLazyLoading(! app()->isProduction())`. Di lingkungan lokal dan test, mengakses relasi
yang belum dimuat akan **melempar exception** (`Attempted to lazy load [kategori] on model [App\Models\Menu]...`) sehingga N+1
ketahuan sejak pengembangan, bukan setelah data banyak. Di produksi tidak melempar (lebih baik lambat daripada halaman rusak).

Cara memperbaiki: muat relasinya sekaligus.

```php
Menu::query()->with('kategori')->get();                  // eager loading di query
$pesanan->load(['detail', 'pembayaranTerbaru']);          // untuk model yang sudah ada
Pesanan::query()->withSum('detail as jumlah_item', 'jumlah'); // untuk agregat, tanpa memuat detail
```

Kebiasaan test di proyek ini: bandingkan jumlah query dengan 1 data dan dengan banyak data. Bila sama, tidak ada N+1:

```php
DB::enableQueryLog();
$this->get('/pesanan');
$awal = count(DB::getQueryLog());
// ... tambah data ...
DB::flushQueryLog();
$this->get('/pesanan');
$this->assertSame($awal, count(DB::getQueryLog()));
```

## Tiga contoh bug nyata di aplikasi ini

### Kasus 1: halaman lambat karena N+1 pada relasi pembayaran terbaru

- **Gejala:** (kasus yang mudah terjadi bila lupa memuat relasi) halaman detail atau daftar pesanan melempar `Attempted to lazy load [pembayaranTerbaru] on model [App\Models\Pesanan]` di lingkungan lokal, atau terasa makin lambat saat pesanan bertambah.
- **Penyebab:** view memanggil `$pesanan->pembayaranTerbaru`, padahal controller hanya memuat `detail`. Di produksi tanpa
  `preventLazyLoading` halaman tetap jalan, tetapi untuk **daftar** pesanan akan menjalankan satu query tambahan per pesanan.
- **Cara menemukan:** (1) pesan exception menyebut relasi dan modelnya; (2) debugbar tab **Queries** menunjukkan query
  `select * from pembayaran where pesanan_id = ?` berulang; (3) stack trace di `laravel.log` menunjuk baris view yang memanggil relasi.
- **Perbaikan:** `$pesanan->load(['detail', 'pembayaranTerbaru'])` di controller, ditambah test yang membandingkan jumlah query
  untuk 1 dan banyak pesanan (lihat `PesananSayaTest::test_daftar_dipaginasi_dan_jumlah_query_tetap`).

### Kasus 2: tombol "tidak berfungsi" karena `@js` di dalam atribut komponen Blade

- **Gejala:** tombol di halaman admin tidak melakukan apa-apa; konsol browser (F12, tab Console) menampilkan `Uncaught SyntaxError` atau
  `ReferenceError: ... is not defined` dari Alpine.
- **Penyebab:** directive Blade seperti `@js(...)` **tidak diproses di dalam atribut tag komponen** (`<x-button x-on:click="... @js($x) ...">`).
  Teks `@js(...)` ikut tertulis apa adanya ke HTML, sehingga ekspresi Alpine rusak.
- **Cara menemukan:** (1) tab **Console** menunjukkan galatnya; (2) klik kanan, **View page source**, cari tombolnya, dan terlihat
  `@js(` masih ada di atribut; (3) bandingkan dengan elemen HTML biasa (bukan komponen) yang berfungsi.
- **Perbaikan:** bangun string ekspresinya di PHP (`Js::from(...)`) lalu kirim lewat atribut terikat
  (`:x-on:click="$pilih($u)"`). Pola ini dipakai di halaman verifikasi akun, pesanan, pembayaran, dan menu.

### Kasus 3: halaman admin error 500 karena tanggal tidak valid di URL

- **Gejala:** `/admin/pesanan?dari=2026-13-45` menampilkan halaman 500; pengguna biasa tidak akan mengetik itu, tetapi tautan lama atau
  pengujian manual bisa.
- **Penyebab:** `Carbon::createFromFormat('!Y-m-d', '2026-13-45')` **melempar** `InvalidFormatException` (bukan mengembalikan `false`).
  Kode yang mengira hasilnya `null` ikut meledak.
- **Cara menemukan:** (1) `tail storage/logs/laravel.log` menampilkan `Carbon\Exceptions\InvalidFormatException` dan file
  `VerifikasiPesananController.php`; (2) catatan satu baris di `alert-TANGGAL.log` memuat URL lengkapnya, jadi masukannya langsung
  terlihat; (3) di tinker: `Carbon\Carbon::createFromFormat('!Y-m-d', '2026-13-45')` mengulang galatnya dalam satu detik.
- **Perbaikan:** validasi bentuk dengan regex, bungkus dengan `try/catch`, dan periksa bahwa hasil format sama dengan masukan
  (agar `2026-02-31` yang "meluap" menjadi Maret juga ditolak). Test: `test_tanggal_tidak_valid_diabaikan`.

## Pemantauan, bukan hanya debugging

- `/admin/kesehatan` menampilkan status database (waktu `SELECT 1`, ukuran, jumlah baris per tabel), ruang disk, ukuran `storage`,
  memori PHP, konfigurasi lingkungan (termasuk peringatan bila `APP_DEBUG=true` di production), rata-rata waktu respons 100 permintaan
  terakhir beserta permintaan yang terlambat, dan 20 baris terakhir log alert. Halaman ini diperbarui otomatis tiap 30 detik.
- `/up` adalah health check bawaan Laravel: membalas 200 bila aplikasi hidup, **tanpa** memeriksa database. Cocok untuk monitor
  uptime sederhana; untuk gambaran lengkap pakai `/admin/kesehatan`.

## Kasus tambahan: ditemukan saat membuat halaman Kesehatan sistem

- **Gejala:** kartu Database di `/admin/kesehatan` berstatus "Gagal" (`Pemeriksaan gagal dijalankan: QueryException`) di MySQL asli, padahal test
  (SQLite) hijau semua.
- **Penyebab:** `Schema::getTables()` di MySQL mengembalikan tabel dari **semua database di server itu** (termasuk database proyek lain milik
  pengguna), lalu `COUNT(*)` ke tabel yang tidak ada di database `lsp` melempar exception. SQLite tidak punya perilaku itu, jadi test tidak menangkapnya.
- **Cara menemukan:** uji browser di server asli menunjukkan kartu gagal; di tinker
  `(new App\Support\KesehatanSistem)->periksa()` mengulang masalahnya; `Schema::getTables()` memperlihatkan kolom `schema` yang berbeda-beda.
- **Perbaikan:** lewati tabel yang `schema`-nya bukan database aplikasi. Pelajarannya: test dengan SQLite tidak menggantikan uji di MySQL asli
  untuk kode yang bergantung pada perilaku database tertentu.
- **Bonus:** pemeriksaan `storage:link` memakai `is_dir()` dan `is_link()` yang di PHP Windows ini menjawab `false` untuk tautan yang sebenarnya
  berfungsi; diganti `file_exists()`. Bukti bahwa tautan berfungsi: `http://localhost:8000/storage/menu/DAFTAR-FOTO.txt` membalas 200.
