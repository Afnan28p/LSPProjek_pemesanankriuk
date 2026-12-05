# Panduan deploy (hosting gratis)

Database tetap MySQL. Aplikasi Laravel di server terhubung langsung ke MySQL milik hosting lewat `.env`; tidak ada "API database" di antaranya. API di `/api/...` (lihat [FIREBASE.md](FIREBASE.md)) hanya jendela baca-saja untuk data publik.

## Status verifikasi

Panduan ini sudah ditulis dari sisi aplikasi (yang bisa diuji di komputer ini). Bagian yang bergantung pada penyedia **belum dicoba**, karena butuh akun penyedia milik pemilik proyek:

- Halaman Wasmer dan ApexWeave menyebut hosting Laravel gratis dengan MySQL terkelola dan deploy lewat GitHub, tetapi tidak menjelaskan cara menjalankan `php artisan`, versi PHP, atau apakah penyimpanan berkas persisten. Ikuti dokumentasi resmi penyedia untuk bagian itu.
- Batas paket gratis berubah-ubah. Cek halaman harga penyedia sebelum memakainya.

## Alamat online

- Situs: https://lspprojek-pemesanankriuk.wasmer.app
- API: https://lspprojek-pemesanankriuk.wasmer.app/api

Hasil tes langsung ke situs ini: `/api/menu`, `/api/kategori`, `/api/pengumuman` menjawab 200; `/api/pesanan` dan `/api/admin/ringkasan` tanpa token menjawab 401; `/api/auth/masuk` dengan akun palsu menjawab 422 berpesan Bahasa Indonesia; halaman `/` menjawab 200. Pengecekan ulang dari komputer pengembang (6 Desember 2026) cocok untuk `/`, `/api/menu`, `/api/kategori`, `/api/pengumuman`, `/api/pesanan` (401), dan halaman 404.

## Yang sudah disiapkan di aplikasi

- `php artisan db:seed` di lingkungan produksi **hanya mengisi kategori dan menu**. Akun contoh (kata sandi `password`) dan pesanan palsu tidak dibuat. Di produksi perintah ini meminta `--force`.
- `php artisan kriyuk:buat-admin <email>` membuat akun admin dengan kata sandi yang diketik langsung (minimal 10 karakter, tidak tampil di layar).

## Hosting tanpa terminal (Wasmer)

Wasmer menjalankan `php artisan migrate` sendiri setelah tiap deploy, tanpa `--force` dan tanpa terminal. Di `APP_ENV=production` Laravel lalu menunggu jawaban "yes" yang tidak pernah datang (log: "APPLICATION IN PRODUCTION. Are you sure...") dan tabel tidak terbentuk. Karena itu ada mode opt-in `PRODUKSI_OTOMATIS=true` (`config/produksi.php`):

- `migrate` tidak menanyakan konfirmasi (`app/Console/Commands/MigrasiOtomatis.php`).
- Setelah `migrate` sukses, `app/Support/IsiAwalProduksi.php` mengisi kategori dan menu bila tabel kategori masih kosong, dan membuat satu admin dari `ADMIN_EMAIL` dan `ADMIN_PASSWORD` bila belum ada admin. Aman diulang; tidak menimpa data.

Tambahkan tiga variabel ini di dashboard hosting (simpan `ADMIN_PASSWORD` sebagai secret, minimal 10 karakter; setelah admin terbentuk boleh dihapus):

```
PRODUKSI_OTOMATIS=true
ADMIN_EMAIL=emailanda@contoh.com
ADMIN_PASSWORD=<kata sandi kuat>
```

Tanpa flag itu, perilaku `migrate` sama dengan bawaan Laravel (tetap meminta konfirmasi di produksi).

## Database MySQL Wasmer

Database dibuat dari tab **Databases** aplikasi di dashboard Wasmer (region `fr-roub1`). Wasmer menyuntikkan `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USERNAME`, `DB_PASSWORD` secara otomatis; `config/database.php` membaca `DB_NAME` bila `DB_DATABASE` kosong. Server memakai TLS dengan CA privat, jadi tambahkan `DB_SSL=true` (TLS tanpa verifikasi rantai sertifikat). Variabel lain yang diisi di tab **Environment Variables**: `APP_NAME`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `APP_LOCALE=id`, `LOG_CHANNEL=stderr`, `DB_CONNECTION=mysql`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=log`, `FIREBASE_CERMIN=false`, `PRODUKSI_OTOMATIS=true`, ditambah `APP_KEY`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` (tandai **Sensitive**).

## Isi `.env` produksi

```
APP_NAME=Kriyuk
APP_ENV=production
APP_DEBUG=false
APP_KEY=            # php artisan key:generate --show, tempel hasilnya
APP_URL=https://alamat-situs-anda
APP_LOCALE=id

LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=            # dari penyedia
DB_PORT=3306
DB_DATABASE=        # dari penyedia
DB_USERNAME=        # dari penyedia
DB_PASSWORD=        # dari penyedia

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local

FIREBASE_CERMIN=false
```

`APP_DEBUG=false` wajib: bila `true`, halaman galat membocorkan isi `.env` dan jalur server ke pengunjung. Jangan pernah memasukkan `.env` atau kunci Firebase ke Git.

## Urutan perintah di server

Bila penyedia memberi akses terminal atau kolom "build/release command", jalankan berurutan:

```
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan kriyuk:buat-admin emailanda@contoh.com --nama="Nama Anda"
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Catatan:

- `npm run build` menghasilkan `public/build` (CSS dan JS). Folder itu ada di `.gitignore`, jadi penyedia harus menjalankan build sendiri. Bila penyedia tidak punya Node, build di komputer sendiri lalu keluarkan `/public/build` dari `.gitignore` agar ikut ter-commit.
- `db:seed` hanya perlu sekali. Foto menu contoh disalin ke `storage/app/public/menu` oleh `MenuSeeder`, jadi `storage:link` harus sudah dijalankan agar foto tampil.
- Pengumuman tidak ikut di-seed di produksi (butuh akun admin contoh). Tambahkan lewat halaman admin setelah login.

## Penyimpanan berkas

Bukti pembayaran disimpan di `storage/app/private` dan foto menu/pengumuman di `storage/app/public`. Pada penyedia yang disknya sementara (container yang dibangun ulang tiap deploy), berkas upload bisa **hilang** saat deploy ulang. Pastikan penyedia memberi volume persisten, atau pindahkan disk ke penyimpanan objek (S3 atau sejenisnya) sebelum dipakai sungguhan. Untuk demo asesmen, ini cukup diketahui dan dicatat sebagai keterbatasan.

## Cek setelah deploy

1. Buka `/` dan `/menu`: foto menu tampil, CSS termuat.
2. Login di `/masuk` dengan admin yang baru dibuat; buka `/admin`.
3. Daftar akun pelanggan baru, setujui dari admin, lalu coba pesan sampai unggah bukti.
4. Pastikan `/api/menu` mengembalikan JSON dan `/halaman-tidak-ada` menampilkan halaman 404 buatan sendiri, bukan jejak galat.

## Cadangan bila deploy gagal

Siapkan demo lokal (Laragon) untuk asesmen. Hosting gratis bisa lambat, tidur, atau berhenti sewaktu-waktu.
