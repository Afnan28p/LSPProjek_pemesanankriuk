# API Kriyuk

REST API JSON untuk semua use case Kriyuk: data publik (menu, kategori, pengumuman), akun (daftar, cek status, masuk dengan token), pelanggan (pesan, status, batal, konfirmasi pembayaran), dan admin (verifikasi akun, pesanan, pembayaran, serta CRUD pengumuman, menu, dan kategori).

- Base URL online (Wasmer): `https://lspprojek-pemesanankriuk.wasmer.app/api`
- Base URL lokal: `http://localhost:8000/api`
- Semua respons JSON, pesan dalam Bahasa Indonesia.
- Koleksi Postman: [`docs/postman/Kriyuk-API.postman_collection.json`](postman/Kriyuk-API.postman_collection.json) + environment [`Kriyuk-Lokal`](postman/Kriyuk-Lokal.postman_environment.json) atau [`Kriyuk-Wasmer`](postman/Kriyuk-Wasmer.postman_environment.json). Di server online tidak ada akun contoh: isi `email_admin` dan `password_admin` dengan admin yang dibuat lewat `ADMIN_EMAIL` dan `ADMIN_PASSWORD`.
- Kode: `routes/api.php`, `app/Http/Controllers/Api/**`, `app/Http/Resources/**`. Test: `tests/Feature/Api/**`.

## Prinsip

API **tidak menulis ulang aturan bisnis**. Controller API memanggil class dan Form Request yang sama dengan versi web, jadi web dan API selalu berperilaku sama:

| Aturan | Dipakai bersama |
|---|---|
| Total pesanan dari harga di database, bukan dari request | `App\Support\Keranjang` + `App\Support\BuatPesanan` |
| Pembayaran: jumlah harus = total, bukti di disk private | `App\Http\Requests\BayarRequest`, `App\Support\BayarPesanan` |
| Admin bersamaan tidak saling timpa (`lockForUpdate`) | `UbahStatusPesanan`, `VerifikasiPembayaran`, `VerifikasiAkun` |
| Transisi status sah | `App\Enums\StatusPesanan::bisaBerubahKe()` |
| Siapa boleh melihat/membayar/membatalkan | `PesananPolicy`, `PembayaranPolicy` |
| Validasi isian dan pesan galat | Form Request yang sama (`DaftarRequest`, `MasukRequest`, `TolakPesananRequest`, `StoreMenuRequest`, ...) |

## Autentikasi

Memakai **Laravel Sanctum** (paket resmi Laravel) dengan token Bearer.

1. `POST /api/auth/masuk` dengan email dan kata sandi → mendapat `token`.
2. Kirim token di setiap permintaan berikutnya:
   ```
   Authorization: Bearer 3|cCxxxxxxxxxxxxxxxx
   Accept: application/json
   ```
3. `POST /api/auth/keluar` mencabut token itu.

Keamanan token:
- Yang disimpan di database (tabel `personal_access_tokens`) hanya **hash SHA-256** token, bukan token aslinya. Token asli hanya terlihat sekali, saat login.
- Token **kedaluwarsa setelah 7 hari** (`SANCTUM_EXPIRATION` dalam menit, di `config/sanctum.php`).
- Akun berstatus `menunggu` atau `ditolak` tidak mendapat token. Bila akun ditolak setelah sempat login, token yang dipakainya **langsung dicabut** pada permintaan berikutnya (middleware `akun.diterima`).
- Ganti kata sandi mencabut token di perangkat lain.
- API hanya menerima token, bukan cookie sesi web (`'guard' => []` di `config/sanctum.php`). Karena tidak memakai cookie, serangan CSRF tidak berlaku untuk API.
- Peran dipisah dengan middleware `role:pelanggan` dan `role:admin` (sama dengan web).

## Kode status

| Kode | Arti | Contoh |
|---|---|---|
| 200 | Berhasil | Data, atau hasil aksi |
| 201 | Data baru dibuat | Daftar akun, pesanan baru, pembayaran, menu/pengumuman/kategori baru |
| 401 | Belum masuk, token salah, atau token kedaluwarsa | Tanpa header Authorization |
| 403 | Tidak berhak | Pelanggan membuka `/api/admin/*`, membuka pesanan orang lain, akun menunggu mencoba masuk |
| 404 | Data tidak ditemukan | Kode pesanan salah, menu terhapus |
| 409 | Konflik status | Pesanan sudah diproses admin lain, bayar saat status bukan menunggu pembayaran, hapus kategori yang masih punya menu |
| 422 | Isian tidak valid | Daftar galat per kolom di `errors` |
| 429 | Terlalu banyak permintaan | Lihat batas di bawah |
| 503 | Database tidak dapat dihubungi | |

Bentuk galat:

```json
{
    "message": "Email atau kata sandi tidak sesuai dengan data kami.",
    "errors": { "email": ["Email atau kata sandi tidak sesuai dengan data kami."] }
}
```

Batas permintaan (per menit): publik 60 per IP; daftar/cek status/masuk 10 per IP (plus login gagal 5 per email + IP); dengan token 120 per pengguna; buat pesanan dan kirim pembayaran masing-masing 10 per pengguna.

Daftar memakai paginasi bawaan Laravel: `data`, `links`, `meta` (`meta.total`, `meta.last_page`, ...). Pindah halaman dengan `?page=2`.

## Endpoint

### 1. Publik (tanpa token)

| Method | URL | Keterangan |
|---|---|---|
| GET | `/kategori` | Semua kategori dengan `jumlah_menu` |
| GET | `/menu` | Query: `kategori` (slug), `q`, `tersedia` (1/0), `urutan` (`populer`, `termurah`, `termahal`), `per_halaman` (1–50) |
| GET | `/menu/{slug}` | Detail menu |
| GET | `/pengumuman` | Pengumuman terbit. Query: `q`, `per_halaman` |
| GET | `/pengumuman/{slug}` | Detail (dengan `isi`). Draf → 404 |

### 2. Akun (tanpa token)

**POST `/auth/daftar`** → 201, akun berstatus `menunggu`, tanpa token.

```json
{ "name": "Rina Pelanggan", "email": "rina@contoh.com", "no_hp": "081234567890",
  "password": "rahasia123", "password_confirmation": "rahasia123" }
```

**POST `/auth/status-pendaftaran`** → status akun. Email DAN nomor HP harus cocok; bila tidak, 404 dengan pesan netral (tidak membocorkan email mana yang terdaftar).

```json
{ "email": "rina@contoh.com", "no_hp": "081234567890" }
```

**POST `/auth/masuk`** → token. `perangkat` opsional (label token, misalnya "Postman").

```json
{ "email": "budi@kriuk.test", "password": "password", "perangkat": "Postman" }
```

Respons:

```json
{
  "message": "Berhasil masuk.",
  "token": "3|cCxxxxxxxxxxxxxxxx",
  "tipe_token": "Bearer",
  "kedaluwarsa_pada": "2026-12-12T23:07:51+07:00",
  "user": {
    "id": 2, "nama": "Budi Santoso", "email": "budi@kriuk.test", "no_hp": "081234567801",
    "role": { "nilai": "pelanggan", "label": "Pelanggan" },
    "status_akun": { "nilai": "diterima", "label": "Diterima", "tone": "success" },
    "catatan_verifikasi": null, "didaftar_pada": "...", "diverifikasi_pada": "..."
  }
}
```

Akun menunggu/ditolak → 403 `{ "message": "Akunmu masih menunggu verifikasi admin, ...", "status_akun": "menunggu" }`.

### 3. Semua pengguna yang masuk (token)

| Method | URL | Keterangan |
|---|---|---|
| GET | `/auth/saya` | Profil akun yang sedang masuk |
| POST | `/auth/keluar` | Mencabut token yang dipakai |
| GET | `/pembayaran/{id}/bukti` | File gambar bukti. Hanya pemilik pesanan atau admin |

### 4. Pelanggan (token, role pelanggan)

| Method | URL | Keterangan |
|---|---|---|
| GET | `/pesanan` | Pesanan sendiri. Query `status`: `aktif`, `selesai`, `ditolak` |
| POST | `/pesanan` | Buat pesanan (lihat di bawah) |
| GET | `/pesanan/{kode}` | Detail, rincian menu, pembayaran terbaru |
| GET | `/pesanan/{kode}/status` | Ringan, untuk polling status |
| POST | `/pesanan/{kode}/batal` | Hanya saat menunggu verifikasi atau menunggu pembayaran, selain itu 409 |
| POST | `/pesanan/{kode}/pembayaran` | Konfirmasi pembayaran, `multipart/form-data` |
| PATCH | `/akun` | Ubah `name`, `no_hp` |
| PUT | `/akun/kata-sandi` | `current_password`, `password`, `password_confirmation` |

**POST `/pesanan`**: hanya `menu_id` dan `jumlah` yang dipakai. Kolom `harga` atau `total` yang ikut dikirim diabaikan; total dihitung dari tabel menu. Jumlah per menu 1–20 (menu yang sama di dua baris dijumlahkan), maksimal 30 baris. `tipe_layanan`: `dine_in` atau `take_away`.

```json
{ "tipe_layanan": "take_away", "catatan": "Tanpa sambal",
  "item": [ { "menu_id": 1, "jumlah": 2 }, { "menu_id": 14, "jumlah": 1 } ] }
```

Header opsional `Idempotency-Key: <teks unik>`: bila permintaan yang sama terkirim dua kali (misalnya koneksi putus sebelum jawaban diterima), permintaan kedua mengembalikan pesanan yang sudah dibuat (200), bukan membuat pesanan baru.

Respons 201 (dipotong):

```json
{
  "data": {
    "kode": "KRK-261205-0005",
    "status": { "nilai": "menunggu_verifikasi", "label": "Menunggu verifikasi", "tone": "warning", "final": false },
    "tipe_layanan": { "nilai": "take_away", "label": "Bawa pulang" },
    "total": 66000, "total_format": "Rp 66.000",
    "bisa_dibayar": false, "bisa_dibatalkan": true,
    "detail": [
      { "menu_id": 1, "nama_menu": "Ayam Kriyuk Original 2 pcs", "harga": 28000, "jumlah": 2, "subtotal": 56000, "subtotal_format": "Rp 56.000" },
      { "menu_id": 14, "nama_menu": "Es Teh Manis", "harga": 10000, "jumlah": 1, "subtotal": 10000, "subtotal_format": "Rp 10.000" }
    ],
    "pembayaran_terbaru": null
  },
  "message": "Pesanan KRK-261205-0005 terkirim. Tunggu konfirmasi admin."
}
```

**POST `/pesanan/{kode}/pembayaran`** (form-data): `metode` (`transfer_bank`, `qris`, `e_wallet`), `nama_pengirim`, `jumlah` (harus sama dengan total; "Rp 66.000" juga dibaca 66000), `bukti` (file JPG/PNG/WebP, maks 2 MB). Status pesanan menjadi `menunggu_konfirmasi_pembayaran`. Respons memuat `bukti_url`, bukan lokasi file di server.

### 5. Admin (token, role admin), prefiks `/admin`

| Method | URL | Keterangan |
|---|---|---|
| GET | `/admin/ringkasan` | Angka dashboard (query SQL `DashboardQuery`) |
| GET | `/admin/akun` | Query `status`: `menunggu` (bawaan), `diterima`, `ditolak`, `semua`; `q` |
| POST | `/admin/akun/{id}/terima` | |
| POST | `/admin/akun/{id}/tolak` | Body `alasan` (wajib, 5–500 karakter) |
| GET | `/admin/pesanan` | Query `status`: `menunggu_verifikasi` (bawaan), `menunggu_pembayaran`, `menunggu_konfirmasi_pembayaran`, `diproses`, `selesai`, `ditolak`, `semua`; `q`; `dari`, `sampai` (YYYY-MM-DD) |
| GET | `/admin/pesanan/{kode}` | Detail + data pelanggan |
| POST | `/admin/pesanan/{kode}/terima` | Menunggu verifikasi → menunggu pembayaran |
| POST | `/admin/pesanan/{kode}/tolak` | Body `alasan` |
| POST | `/admin/pesanan/{kode}/selesai` | Diproses → selesai |
| GET | `/admin/pembayaran` | Query `status`: `menunggu` (bawaan), `diterima`, `ditolak`; `q` |
| GET | `/admin/pembayaran/{id}` | |
| POST | `/admin/pembayaran/{id}/terima` | Pesanan → diproses |
| POST | `/admin/pembayaran/{id}/tolak` | Body `catatan`. Pesanan kembali → menunggu pembayaran |
| GET | `/admin/pengumuman` | Semua termasuk draf; `status`: `draf`, `dijadwalkan`, `terbit` |
| POST | `/admin/pengumuman` | form-data: `judul`, `ringkasan`, `isi`, `aksi` (`terbit`/`draf`), `gambar`, `video` (MP4) atau `video_url` (YouTube) |
| GET | `/admin/pengumuman/{id}` | |
| PUT | `/admin/pengumuman/{id}` | Sama dengan tambah, plus `hapus_gambar`, `hapus_video` |
| DELETE | `/admin/pengumuman/{id}` | File gambar/video ikut dihapus |
| GET | `/admin/menu` | Query `q`, `kategori_id`, `terhapus=1` |
| POST | `/admin/menu` | form-data: `kategori_id`, `nama`, `deskripsi`, `harga`, `gambar`, `tersedia`, `populer` |
| PUT | `/admin/menu/{id}` | Plus `hapus_gambar` |
| DELETE | `/admin/menu/{id}` | Soft delete (riwayat pesanan aman karena snapshot) |
| POST | `/admin/menu/{id}/pulihkan` | |
| PATCH | `/admin/menu/{id}/status` | `tersedia` dan/atau `populer` (true/false) |
| POST | `/admin/kategori` | `nama`, `urutan` |
| PUT | `/admin/kategori/{id}` | |
| DELETE | `/admin/kategori/{id}` | 409 bila masih punya menu (termasuk yang terhapus) |

**Ubah dengan file:** PHP tidak membaca `multipart/form-data` pada PUT asli. Kirim **POST** dengan field tambahan `_method=PUT` (cara bawaan Laravel). Tanpa file, PUT JSON biasa juga bisa.

**Admin bersamaan:** bila dua admin memproses data yang sama, admin kedua mendapat **409** (misalnya "Pembayaran ini sudah diverifikasi admin lain."), bukan menimpa keputusan admin pertama.

## Alur lengkap untuk demo

1. Pelanggan: `POST /auth/daftar` → 201 (menunggu).
2. Pelanggan: `POST /auth/masuk` → 403 (belum diverifikasi).
3. Admin: `POST /auth/masuk` → token admin. `GET /admin/akun` → `POST /admin/akun/{id}/terima`.
4. Pelanggan: `POST /auth/masuk` → token. `GET /menu` → `POST /pesanan`.
5. Admin: `POST /admin/pesanan/{kode}/terima`.
6. Pelanggan: `POST /pesanan/{kode}/pembayaran` (form-data dengan file).
7. Admin: `GET /pembayaran/{id}/bukti` → `POST /admin/pembayaran/{id}/terima` → `POST /admin/pesanan/{kode}/selesai`.
8. Pelanggan: `GET /pesanan/{kode}/status` → `selesai`. `POST /auth/keluar`.

Alur ini sudah dijalankan lewat HTTP sungguhan (server lokal + data seeder) dan semua langkahnya berhasil. Lihat juga test `tests/Feature/Api/ApiPesananTest.php` dan `ApiAdminTest.php`.

## Pemetaan use case soal ke endpoint

| Aktor | Use case | Endpoint |
|---|---|---|
| Pelanggan | Melakukan pendaftaran akun | `POST /auth/daftar` |
| Pelanggan | Melihat status pendaftaran akun | `POST /auth/status-pendaftaran` |
| Pelanggan, Admin | Login | `POST /auth/masuk` |
| Pelanggan | Memesan menu | `GET /menu`, `POST /pesanan` |
| Pelanggan | Melihat status pesanan | `GET /pesanan`, `GET /pesanan/{kode}`, `GET /pesanan/{kode}/status` |
| Pelanggan | Konfirmasi pembayaran | `POST /pesanan/{kode}/pembayaran` |
| Pelanggan | Melihat pengumuman | `GET /pengumuman`, `GET /pengumuman/{slug}` |
| Admin | Verifikasi pendaftaran akun | `POST /admin/akun/{id}/terima`, `/tolak` |
| Admin | Verifikasi pesanan | `POST /admin/pesanan/{kode}/terima`, `/tolak`, `/selesai` |
| Admin | Verifikasi pembayaran | `POST /admin/pembayaran/{id}/terima`, `/tolak` |
| Admin | Kelola pengumuman (CRUD) | `/admin/pengumuman` |

## Memasang di komputer lain

Paket Sanctum dicatat di `composer.json` dan `composer.lock`, dan migration tabel token ada di `database/migrations`. Setelah `composer install` cukup jalankan `php artisan migrate`. **Jangan** jalankan `php artisan install:api` atau `vendor:publish` untuk Sanctum: konfigurasi dan migration-nya sudah ada, dan menjalankannya lagi akan membuat migration ganda.

## Di Wasmer Edge

API ikut aplikasi Laravel yang sama, jadi tidak perlu deploy terpisah. Yang perlu dipastikan:

- `composer.json`/`composer.lock` sudah memuat `laravel/sanctum` sebelum `wasmer deploy`.
- Tabel `personal_access_tokens` terbentuk oleh `php artisan migrate` (lihat mode `PRODUKSI_OTOMATIS` di [DEPLOY.md](DEPLOY.md)).
- Base URL di Postman diganti ke `https://<nama-app>.wasmer.app/api` (environment baru, atau ubah `base_url`).
- File bukti pembayaran dan gambar upload disimpan di disk aplikasi; pastikan penyimpanannya persisten di Wasmer (volume), sebagaimana dicatat di DEPLOY.md.
