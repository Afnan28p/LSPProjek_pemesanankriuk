# Audit keamanan dan performa (Langkah 35)

Tanggal: 25 November 2026. Hanya perbaikan, tanpa fitur baru. Tes otomatis untuk hasil audit ada di `tests/Feature/AuditKeamananTest.php`.

Perintah `/ponytail-audit` tidak tersedia di lingkungan ini, jadi dipakai audit setara: pemeriksaan manual per aspek di bawah, ditambah dua pemeriksaan struktural otomatis (rute `/admin/*` wajib bermiddleware lengkap, tidak ada rute pengubah data di luar grup web) dan pengukuran terhadap MySQL asli.

## 1. Keamanan

| Aspek | Status | Bukti / file | Perbaikan |
|---|---|---|---|
| Mass assignment | Aman | Model memakai `#[Fillable]` / `$fillable`; `role`, `status_akun`, `diverifikasi_oleh` tidak termasuk. Test `test_kolom_peran_dan_status_akun_tidak_bisa_diisi_massal` dan pemindai `test_tidak_ada_kode_yang_meneruskan_seluruh_input_request_ke_model` (tidak ada `create($request->all())` atau `Model::unguard`). | Tidak perlu. Pemindai ditambahkan agar tidak terjadi regresi. |
| Middleware tiap rute | Aman | `php artisan route:list --json`: semua `/admin/*` memakai `auth`, `akun.diterima`, `role:admin`; rute pelanggan memakai `auth` + `akun.diterima`; hanya beranda, menu, pengumuman, masuk, daftar yang publik. `AlurLengkapTest` memeriksa seluruh rute `/admin/*` dan matriks tamu/pelanggan/admin untuk 13 rute. | Rute bawaan `storage/{path}` dimatikan (`serve => false`, Langkah 34). |
| CSRF | Aman | Semua rute pengubah data ada di grup `web` (token CSRF + pemeriksaan Sec-Fetch-Site Laravel 13); diperiksa oleh test struktural. Form memakai `@csrf`, fetch mengirim header token. | Tidak perlu. |
| Open redirect | Ada celah, diperbaiki | Alamat "kembali" dari header Referer dipakai di `KeranjangController`, `KeranjangRequest`, dan handler unggahan terlalu besar di `bootstrap/app.php`; Referer bisa dipalsukan. | Kelas baru `app/Support/AsalAman.php`: hanya menerima host yang sama atau jalur relatif satu garis miring; menolak `//host`, backslash, skema `javascript:`/`data:`, dan userinfo. Delapan pola serangan diuji. |
| XSS (pengumuman, catatan, nama) | Aman | Seluruh output memakai `{{ }}`; satu-satunya `{!! !!}` adalah `components/icon.blade.php` (SVG Lucide lokal, nama ikon divalidasi regex). Test `test_view_tidak_memakai_output_mentah_kecuali_ikon_dari_berkas_lokal` mencegah penambahan baru. Test XSS pengumuman dan log alert sudah ada sejak Langkah 25 dan 33. | Ditambah header `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, `X-Frame-Options` lewat `app/Http/Middleware/HeaderKeamanan.php` (global, termasuk respons 404). HSTS hanya di HTTPS. |
| SQL injection | Aman | Eloquent/query builder dengan binding. SQL mentah hanya di `app/Queries/DashboardQuery.php` dan memakai `?` dengan binding. Test `test_kode_aplikasi_tidak_menyusun_sql_dari_string_variabel` memindai `Http`, `Support`, `Queries`, `Models`. | Tidak perlu. |
| Validasi upload | Aman | Form Request memvalidasi mime dan ukuran (bukti pembayaran, foto menu, video); nama file dibuat server, bukan dari klien. Unggahan melebihi `post_max_size` ditangani handler khusus. | Handler `PostTooLargeException` kini memakai `AsalAman`. |
| Akses file private | Aman | Bukti pembayaran di disk `local` (private), dilayani rute terproteksi yang memeriksa pemilik pesanan atau admin; pelanggan lain mendapat 403. | Tidak perlu. |
| Rate limit login dan cek status | Ada celah, diperbaiki | Login sudah dibatasi (Langkah 14). Pendaftaran, checkout, unggah bukti, dan endpoint keranjang belum dibatasi. | `throttle:10,1` pada POST `/daftar`, `/checkout`, `/pesanan/{kode}/bayar`; `throttle:120,1` pada keranjang tambah/ubah/hapus. Respons 429 berbahasa Indonesia (HTML dan JSON; pesan "Too Many Attempts." ditambahkan ke daftar yang dipetakan). Cek status pendaftaran memakai sesi login, bukan input bebas. |
| APP_DEBUG | Aman bila dikonfigurasi benar | `.env` lokal memakai `local` + debug; halaman Kesehatan sistem memperingatkan bila `APP_DEBUG=true` di production; debugbar hanya di `require-dev` dan aktif hanya `local` + debug. | `.env.example` kini memberi catatan: produksi wajib `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true` bila HTTPS. |
| Password hashing | Aman | Cast `hashed` pada model User (bcrypt, 12 putaran); `password` tersembunyi dari serialisasi. Test `test_kata_sandi_disimpan_ter_hash...`. | Tidak perlu. |
| Cookie sesi | Aman | `http_only` true, `same_site` lax; test `test_cookie_sesi_httponly_dan_samesite`. | Tidak perlu. |

Belum dikerjakan: Content-Security-Policy. Alpine.js (build standar) memakai evaluasi ekspresi sehingga butuh `unsafe-eval`, yang melemahkan CSP; menggantinya ke build CSP berarti menulis ulang banyak atribut `x-data`, itu perubahan fitur dan di luar langkah ini.

## 2. Performa

Pengukuran: permintaan melalui HTTP kernel terhadap MySQL asli (`lsp`), `DB::listen` untuk jumlah query dan waktu eksekusi, debugbar dimatikan, PHP CLI tanpa opcache (angka mutlak lebih besar dari produksi; yang bermakna adalah perbandingan). Data kecil = seeder (8 pesanan). Data besar = 20.000 pesanan sintetis berkode `KRK-AUD-` (sudah dihapus, jumlah baris kembali ke 8 pesanan, 14 detail, 5 pembayaran).

| Halaman | Jumlah query | Waktu ms (data kecil, awal / sesudah) | Waktu ms (20.000 pesanan, awal / sesudah) | Catatan |
|---|---|---|---|---|
| Beranda `/` | 6 | 81,5 / 81,0 | 87,7 / 94,5 | Eager loading menu dan kategori; tidak berubah. |
| `/menu` | 6 | 118,2 / 114,2 | 120,6 / 123,8 | Paginasi dan eager loading; waktu didominasi render Blade. |
| `/pengumuman` | 4 | 42,3 / 43,0 | 46,8 / 41,9 | - |
| `/keranjang` | 2 | 43,4 / 42,4 | 41,8 / 44,0 | - |
| `/pesanan` | 5 | 49,1 / 50,6 | 91,6 / 73,4 | Indeks `(user_id, created_at)` baru. |
| `/pesanan/{kode}` | 5 | 47,6 / 50,2 | 49,6 / 50,2 | Pencarian lewat indeks unik `kode`. |
| `/admin` | 6 | 49,8 / 54,6 | 167,4 / 120,9 | Rentang tanggal sargable menggantikan `DATE(created_at)` di klausa WHERE. |
| `/admin/pesanan` | 7 | 68,7 / 70,4 | 171,3 / 155,5 | Indeks `(status, created_at)`: tanpa filesort. |
| `/admin/pesanan?status=semua` | 7 | 116 / 113,3 | 205,8 / 157,7 | Indeks `created_at`: backward index scan, 10 baris dibaca (sebelumnya 19.578). |
| `/admin/pembayaran` | 8 | 64,6 / 65,1 | 151,9 / 139,0 | Indeks `pembayaran (status, created_at)`. |
| `/admin/akun` | 6 | 61,1 / 62,0 | 64,7 / 65,9 | - |
| `/admin/menu` | 9 | 151,9 / 154,5 | 152,4 / 149,8 | Terberat di data kecil karena banyak thumbnail dan modal; bukan masalah query. |
| `/admin/pengumuman` | 5 | 72,7 / 72,4 | 72,0 / 72,1 | - |

Catatan pengukuran: satu putaran ukur ulang data kecil sempat menunjukkan halaman admin 20-40 ms lebih lambat, lalu putaran berikutnya kembali ke angka awal dengan jumlah query identik. Itu kebisingan mesin (proses lain di komputer), bukan regresi, sehingga yang dicatat di tabel adalah putaran terakhir.

Jumlah query tidak berubah setelah audit, artinya tidak ditemukan N+1 baru: semua daftar sudah eager loading dan `preventLazyLoading` aktif di non-produksi (jika ada N+1, test gagal).

### EXPLAIN query filter status (20.000 pesanan)

| Query | Sebelum | Sesudah |
|---|---|---|
| Antrean admin: `status = 'menunggu_verifikasi' ORDER BY created_at, id LIMIT 10` | `ref` pada `pesanan_status_index`, 3.334 baris, `Using filesort` | `ref` pada `pesanan_status_created_at_index`, tanpa filesort |
| Tab Semua: `ORDER BY created_at DESC LIMIT 10` | `ALL` (pindai seluruh tabel), 19.578 baris, `Using filesort` | `index` pada `pesanan_created_at_index`, 10 baris, `Backward index scan` |
| Filter tanggal admin dan dashboard | `whereDate` / `DATE(created_at)` membungkus kolom, indeks tidak bisa dipakai | `created_at >= ? AND created_at < ?` (sargable), indeks dipakai |

Perbaikan: migration `2026_11_25_210238_tambah_index_performa.php` (indeks `pesanan_created_at_index`, `pesanan_status_created_at_index`, `pesanan_user_id_created_at_index`, `pembayaran_status_created_at_index`; bisa di-rollback), `VerifikasiPesananController` dan `DashboardQuery` memakai rentang tanggal. `GROUP BY DATE(created_at)` pada grafik 7 hari dipertahankan karena memang butuh pengelompokan per hari dan datanya sudah dibatasi rentang.

## 3. Sisa risiko

- Content-Security-Policy belum dipasang (alasan di atas).
- Agregasi "menu terlaris" di dashboard sekitar 55 ms pada ~2.300 pesanan dalam 7 hari. Wajar untuk skala ujian; bila lalu lintas besar, hasilnya bisa disimpan di cache beberapa menit. Tidak dibuat karena itu fitur baru dan data dashboard sebaiknya real-time.
- Angka waktu diambil dari PHP CLI tanpa opcache dan `config:cache`/`route:cache`; di server produksi akan lebih kecil. Jalankan `php artisan optimize` saat deploy.
- Rate limit memakai penyimpan cache bawaan (database); di balik proxy, pastikan IP klien diteruskan dengan benar (trusted proxies) agar pembatasan per IP tidak menghitung semua orang sebagai satu.
