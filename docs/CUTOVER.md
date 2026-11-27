# Rencana cutover: pemindahan ke lingkungan produksi atau demo

Dokumen ini menjelaskan cara memindahkan Kriuk dari komputer pengembangan (Laragon) ke server produksi atau server demo, termasuk cadangan, verifikasi, dan rencana kembali (rollback). Perintah memakai bash; di Windows jalankan di terminal Laragon atau Git Bash.

| Butir | Lingkungan pengembangan (sekarang) | Produksi atau demo |
|---|---|---|
| `APP_ENV` | `local` | `production` |
| `APP_DEBUG` | `true` | `false` |
| Debugbar | Aktif (`require-dev`) | Tidak terpasang (`--no-dev`) |
| Halaman `/_desain*`, `/_uji-error` | Ada | 404 (hanya di `local`) |
| Cache konfigurasi, rute, tampilan | Tidak | Ya |
| HTTPS | Tidak | Ya (`SESSION_SECURE_COOKIE=true`) |

## 1. Sebelum cutover (persiapan)

- [ ] Seluruh test lulus: `php artisan test`; build aset berhasil: `npm run build`.
- [ ] Commit terakhir ditandai dan di-push (`git tag v1.0.0`); catat hash commit yang akan dirilis.
- [ ] Server target siap: PHP 8.3 dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `ctype`, `gd`, `intl`, `zip`; Composer 2; MySQL 8; web server (Nginx atau Apache) dengan document root ke folder `public/`.
- [ ] Batas unggah PHP cukup: `upload_max_filesize` dan `post_max_size` minimal 25 MB (video pengumuman maksimal 20 MB).
- [ ] Database kosong di server target dibuat beserta pengguna khusus (bukan `root`) dengan kata sandi kuat.
- [ ] Berkas `.env` produksi disiapkan (lihat bagian 3), **tidak** disalin dari `.env` pengembangan; jangan di-commit.
- [ ] Sertifikat HTTPS terpasang.
- [ ] Jadwal cutover diumumkan; tentukan jam sepi dan penanggung jawab.
- [ ] Rencana rollback (bagian 6) dibaca semua yang terlibat.

### Cadangan sebelum perubahan (bila server target sudah berisi aplikasi atau data)

```bash
mkdir -p backup
mysqldump -u root -p --single-transaction --routines --triggers lsp > backup/lsp-$(date +%Y%m%d-%H%M).sql
tar -czf backup/storage-$(date +%Y%m%d-%H%M).tar.gz storage/app
cp .env backup/env-$(date +%Y%m%d-%H%M).bak
```

Di Windows/Laragon, `mysqldump` ada di `C:\laragon\bin\mysql\<versi>\bin\`. Simpan cadangan di luar folder aplikasi, dan uji bahwa berkas `.sql` bisa dibaca (`head backup/lsp-*.sql`).

## 2. Saat cutover (langkah berurutan)

1. **Hentikan lalu lintas** (opsional): `php artisan down --retry=60`.
2. **Ambil kode** dengan versi yang ditandai:
   ```bash
   git fetch --tags
   git checkout v1.0.0
   ```
3. **Pasang dependensi produksi** (tanpa paket `require-dev` seperti Debugbar dan PHPUnit):
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci
   npm run build
   ```
4. **Konfigurasi `.env` produksi** (bagian 3), lalu `php artisan key:generate` hanya untuk instalasi baru (jangan ganti `APP_KEY` pada instalasi yang sudah berjalan: sesi dan data terenkripsi menjadi tidak terbaca).
5. **Database**:
   - Instalasi baru: `php artisan migrate --force` lalu (hanya untuk demo) `php artisan db:seed --force`.
   - Pembaruan: `php artisan migrate --force` (migration hanya menambah; periksa `php artisan migrate:status` lebih dulu).
   - **Jangan** menjalankan `migrate:fresh`, `migrate:reset`, atau `db:wipe` di produksi.
6. **Penyimpanan berkas**: `php artisan storage:link`; pastikan `storage/` dan `bootstrap/cache/` dapat ditulis oleh pengguna web server. Bukti pembayaran ada di `storage/app/private` dan tidak boleh bisa diakses langsung dari web.
7. **Optimasi** (setelah `.env` final):
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
   Cara singkat yang setara: `php artisan optimize`. Konfigurasi di-cache, jadi `env()` hanya boleh dipakai di berkas `config/`.
8. **Aktifkan kembali**: `php artisan up`.

## 3. Konfigurasi `.env` produksi

```dotenv
APP_NAME=Kriuk
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.example
APP_KEY=            # dibuat php artisan key:generate pada instalasi baru

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=lsp
DB_USERNAME=pengguna_khusus
DB_PASSWORD=kata_sandi_kuat

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
LOG_LEVEL=warning

MAIL_MAILER=smtp   # atau tetap log untuk demo
```

Kunci: `APP_ENV=production` dan `APP_DEBUG=false` (jika tidak, halaman Kesehatan sistem memperingatkan dan detail galat bisa bocor ke pengunjung). Ganti data tujuan pembayaran contoh di `config/pembayaran.php` dengan data sebenarnya bila dipakai sungguhan.

## 4. Smoke test setelah cutover

Jalankan berurutan; berhenti dan pertimbangkan rollback bila ada yang gagal.

- [ ] `curl -I https://domain-anda.example/up` membalas 200.
- [ ] Beranda, `/menu`, dan `/pengumuman` terbuka; gambar dan font tampil (aset `public/build` termuat).
- [ ] `/_desain` membalas 404 (membuktikan lingkungan bukan `local`).
- [ ] Respons membawa header `X-Content-Type-Options`, dan `Strict-Transport-Security` di HTTPS.
- [ ] Login admin berhasil; dashboard, `/admin/kesehatan` berstatus Baik atau Peringatan wajar, dan **tidak** ada peringatan `APP_DEBUG`.
- [ ] Alur singkat: daftar akun uji, admin menerima, pesan satu menu, admin menerima pesanan, unggah bukti, admin menerima pembayaran, pesanan menjadi Diproses (lihat [UAT.md](UAT.md) UAT-01 sampai UAT-16).
- [ ] Bukti pembayaran terbuka lewat halaman admin tetapi tidak lewat URL langsung ke `storage/app/private`.
- [ ] Halaman tidak ada membalas 404 khusus tanpa stack trace.
- [ ] `storage/logs/laravel.log` tidak berisi galat baru.
- [ ] Hapus akun dan pesanan uji, atau tandai sebagai data uji.

## 5. Sesudah cutover

- [ ] Pantau `/admin/kesehatan` dan `storage/logs/` selama 24 jam pertama (`php artisan pail`).
- [ ] Jadwalkan cadangan harian `mysqldump` dan cadangan `storage/app` (cron atau Task Scheduler).
- [ ] Ganti kata sandi akun demo (`password`) atau hapus akun demo bila ini produksi sungguhan.
- [ ] Catat versi (hash commit, tanggal, penanggung jawab) di [LOG-PENGERJAAN.md](LOG-PENGERJAAN.md) atau catatan rilis.
- [ ] Simpan cadangan sebelum cutover minimal 7 hari.

## 6. Rencana rollback

Pemicu rollback: smoke test gagal pada butir login, pemesanan, atau pembayaran; galat 500 berulang; atau data rusak.

| Situasi | Tindakan |
|---|---|
| Kode bermasalah, database belum berubah | `php artisan down`; `git checkout <tag-sebelumnya>`; `composer install --no-dev --optimize-autoloader`; `npm ci && npm run build`; `php artisan optimize:clear` lalu `optimize`; `php artisan up` |
| Migration bermasalah | `php artisan migrate:rollback --step=1 --force` (setiap migration punya `down()`), atau pulihkan cadangan database seperti di bawah |
| Data rusak atau hilang | Pulihkan: `mysql -u root -p lsp < backup/lsp-<waktu>.sql`, lalu ekstrak `storage-<waktu>.tar.gz` ke tempat semula |
| Konfigurasi salah | Kembalikan `.env` dari `backup/env-<waktu>.bak`, lalu `php artisan config:clear` dan `config:cache` |

Setelah rollback: jalankan lagi smoke test, catat penyebab dan waktu kejadian, dan perbaiki sebelum mencoba cutover berikutnya. Pemulihan database mengembalikan data ke saat cadangan dibuat, jadi pesanan yang masuk sesudahnya hilang; karena itu lakukan cutover pada jam sepi dan tahan lalu lintas dengan `php artisan down`.
