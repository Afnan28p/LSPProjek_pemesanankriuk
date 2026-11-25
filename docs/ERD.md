# ERD dan kamus data Kriuk

Dokumen ini menjelaskan struktur database `lsp` (MySQL 8) untuk aplikasi Kriuk: diagram relasi, kamus data, alasan keputusan desain, dan contoh query SQL beserta hasil nyatanya. Skema dibuat oleh migration di `database/migrations/`; isi tabel dalam dokumen ini berasal dari data contoh Langkah 13.

Selain tabel aplikasi di bawah, Laravel membuat tabel infrastruktur: `migrations`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, dan `password_reset_tokens`. Tabel itu tidak dibahas di sini.

## 1. Diagram relasi (ERD)

```mermaid
erDiagram
    users {
        bigint id PK
        varchar name
        varchar email UK
        varchar no_hp
        varchar role "admin | pelanggan"
        varchar status_akun "menunggu | diterima | ditolak"
        text catatan_verifikasi
        timestamp diverifikasi_pada
        bigint diverifikasi_oleh FK
        varchar password
    }

    kategori {
        bigint id PK
        varchar nama
        varchar slug UK
        smallint urutan
    }

    menu {
        bigint id PK
        bigint kategori_id FK
        varchar nama
        varchar slug UK
        text deskripsi
        int harga "rupiah"
        varchar gambar
        boolean tersedia
        boolean populer
        timestamp deleted_at "soft delete"
    }

    pesanan {
        bigint id PK
        varchar kode UK "KRK-YYMMDD-XXXX"
        bigint user_id FK
        varchar tipe_layanan "dine_in | take_away"
        varchar catatan
        int total "rupiah"
        varchar status "7 status"
        text alasan_penolakan
        bigint diverifikasi_oleh FK
        timestamp diverifikasi_pada
    }

    detail_pesanan {
        bigint id PK
        bigint pesanan_id FK
        bigint menu_id FK "boleh null"
        varchar nama_menu "snapshot"
        int harga "snapshot"
        smallint jumlah
        int subtotal
    }

    pembayaran {
        bigint id PK
        bigint pesanan_id FK
        varchar metode "transfer_bank | qris | e_wallet"
        int jumlah
        varchar nama_pengirim
        varchar bukti "path di disk private"
        varchar status "menunggu | diterima | ditolak"
        text catatan_admin
        bigint diverifikasi_oleh FK
        timestamp diverifikasi_pada
    }

    pengumuman {
        bigint id PK
        varchar judul
        varchar slug UK
        varchar ringkasan
        text isi
        varchar gambar
        varchar video
        varchar video_url
        timestamp diterbitkan_pada "null = draf"
        bigint user_id FK
    }

    users ||--o{ pesanan : "memesan"
    users ||--o{ pengumuman : "menulis"
    users |o--o{ users : "memverifikasi akun"
    users |o--o{ pesanan : "memverifikasi"
    users |o--o{ pembayaran : "memverifikasi"
    kategori ||--o{ menu : "berisi"
    pesanan ||--|{ detail_pesanan : "terdiri dari"
    menu |o--o{ detail_pesanan : "dipesan sebagai"
    pesanan ||--o{ pembayaran : "dibayar lewat"
```

Cara membaca kardinalitas:

| Relasi | Arti |
|---|---|
| `users \|\|--o{ pesanan` | Satu pesanan pasti milik satu user; satu user boleh punya nol atau banyak pesanan |
| `pesanan \|\|--\|{ detail_pesanan` | Satu pesanan punya minimal satu detail (aplikasi tidak membuat pesanan tanpa detail) |
| `pesanan \|\|--o{ pembayaran` | Satu pesanan boleh punya beberapa pembayaran (upload ulang setelah ditolak) |
| `menu \|o--o{ detail_pesanan` | Detail boleh tidak lagi menunjuk menu (`menu_id` null jika menu dihapus permanen) |
| `users \|o--o{ ...` (memverifikasi) | `diverifikasi_oleh` boleh null: belum diverifikasi, atau adminnya sudah dihapus |

### Aturan hapus (foreign key)

| Kolom | Merujuk ke | Saat induk dihapus | Alasan |
|---|---|---|---|
| `menu.kategori_id` | `kategori` | RESTRICT | Kategori yang masih punya menu tidak boleh hilang |
| `pesanan.user_id` | `users` | RESTRICT | Riwayat transaksi tidak boleh kehilangan pemiliknya |
| `pengumuman.user_id` | `users` | RESTRICT | Penulis pengumuman tidak boleh hilang begitu saja |
| `detail_pesanan.pesanan_id` | `pesanan` | CASCADE | Detail tidak berarti tanpa pesanannya |
| `pembayaran.pesanan_id` | `pesanan` | CASCADE | Pembayaran tidak berarti tanpa pesanannya |
| `detail_pesanan.menu_id` | `menu` | SET NULL | Riwayat tetap utuh lewat snapshot nama dan harga |
| `*.diverifikasi_oleh` (users, pesanan, pembayaran) | `users` | SET NULL | Riwayat tetap ada walau akun admin dihapus |

## 2. Kamus data

Semua tabel memakai `id` bigint unsigned auto increment sebagai primary key, dan `created_at` / `updated_at` (timestamp, boleh null) dari Eloquent, kecuali dinyatakan lain. Uang disimpan sebagai integer rupiah (tanpa desimal).

### users

Tabel bawaan Laravel yang diperluas oleh migration `add_kolom_kriuk_to_users_table`. Model: `App\Models\User`.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | Tidak | Primary key |
| `name` | varchar(255) | Tidak | Nama lengkap |
| `email` | varchar(255) | Tidak | Unik. Dipakai untuk masuk |
| `no_hp` | varchar(20) | Tidak | Nomor HP pelanggan |
| `role` | varchar(255) | Tidak | `admin` atau `pelanggan` (enum `Role`). Default `pelanggan`. Indexed |
| `status_akun` | varchar(255) | Tidak | `menunggu`, `diterima`, atau `ditolak` (enum `StatusAkun`). Default `menunggu`. Indexed |
| `catatan_verifikasi` | text | Ya | Alasan admin menolak pendaftaran |
| `diverifikasi_pada` | timestamp | Ya | Waktu admin menerima atau menolak pendaftaran |
| `diverifikasi_oleh` | bigint unsigned | Ya | FK ke `users.id` (admin yang memverifikasi) |
| `email_verified_at` | timestamp | Ya | Bawaan Laravel (belum dipakai) |
| `password` | varchar(255) | Tidak | Hash bcrypt, tidak pernah disimpan polos |
| `remember_token` | varchar(100) | Ya | Bawaan Laravel |

### kategori

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | Tidak | Primary key |
| `nama` | varchar(255) | Tidak | Nama kategori, misalnya "Ayam goreng" |
| `slug` | varchar(255) | Tidak | Unik. Dibuat otomatis dari nama |
| `urutan` | smallint unsigned | Tidak | Urutan tampil di katalog (kecil lebih dulu). Default 0 |

### menu

Model: `App\Models\Menu` (memakai `SoftDeletes`).

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | Tidak | Primary key |
| `kategori_id` | bigint unsigned | Tidak | FK ke `kategori.id` (RESTRICT) |
| `nama` | varchar(255) | Tidak | Nama menu |
| `slug` | varchar(255) | Tidak | Unik. Dibuat otomatis dari nama |
| `deskripsi` | text | Tidak | Deskripsi singkat dan faktual |
| `harga` | int unsigned | Tidak | Harga dalam rupiah |
| `gambar` | varchar(255) | Ya | Path di disk publik, misalnya `menu/kriuk-burger-pedas.jpg`. Null atau file hilang: tampil placeholder |
| `tersedia` | tinyint(1) | Tidak | `1` bisa dipesan, `0` tampil "Habis". Default 1. Indexed |
| `populer` | tinyint(1) | Tidak | Menandai menu populer. Default 0 |
| `deleted_at` | timestamp | Ya | Terisi bila menu dihapus (soft delete) |

### pesanan

Model: `App\Models\Pesanan`.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | Tidak | Primary key |
| `kode` | varchar(255) | Tidak | Unik. Format `KRK-YYMMDD-XXXX`, dibuat otomatis oleh model |
| `user_id` | bigint unsigned | Tidak | FK ke `users.id` (RESTRICT). Pelanggan pemilik pesanan |
| `tipe_layanan` | varchar(255) | Tidak | `dine_in` atau `take_away` (enum `TipeLayanan`) |
| `catatan` | varchar(255) | Ya | Catatan pelanggan, misalnya "Tanpa sambal" |
| `total` | int unsigned | Tidak | Total rupiah. Harus sama dengan jumlah `subtotal` semua detailnya |
| `status` | varchar(255) | Tidak | Salah satu dari 7 status (enum `StatusPesanan`, lihat `docs/ALUR-STATUS.md`). Indexed |
| `alasan_penolakan` | text | Ya | Alasan bila pesanan ditolak admin |
| `diverifikasi_oleh` | bigint unsigned | Ya | FK ke `users.id` (SET NULL). Admin yang menerima atau menolak |
| `diverifikasi_pada` | timestamp | Ya | Waktu verifikasi |

### detail_pesanan

Model: `App\Models\DetailPesanan`.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | Tidak | Primary key |
| `pesanan_id` | bigint unsigned | Tidak | FK ke `pesanan.id` (CASCADE) |
| `menu_id` | bigint unsigned | Ya | FK ke `menu.id` (SET NULL). Boleh null jika menu dihapus permanen |
| `nama_menu` | varchar(255) | Tidak | Snapshot nama menu saat checkout |
| `harga` | int unsigned | Tidak | Snapshot harga satuan saat checkout |
| `jumlah` | smallint unsigned | Tidak | Banyaknya. Batas 1 sampai 20 per item divalidasi di aplikasi (dibuat di Langkah 21) |
| `subtotal` | int unsigned | Tidak | `harga` x `jumlah` |

### pembayaran

Model: `App\Models\Pembayaran`.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | Tidak | Primary key |
| `pesanan_id` | bigint unsigned | Tidak | FK ke `pesanan.id` (CASCADE) |
| `metode` | varchar(255) | Tidak | `transfer_bank`, `qris`, atau `e_wallet` (enum `MetodePembayaran`) |
| `jumlah` | int unsigned | Tidak | Jumlah yang dibayar pelanggan. Bisa berbeda dari `pesanan.total` |
| `nama_pengirim` | varchar(255) | Tidak | Nama pengirim sesuai bukti |
| `bukti` | varchar(255) | Tidak | Path file di disk private, misalnya `bukti-pembayaran/<uuid>.jpg` |
| `status` | varchar(255) | Tidak | `menunggu`, `diterima`, atau `ditolak` (enum `StatusPembayaran`). Default `menunggu`. Indexed |
| `catatan_admin` | text | Ya | Alasan admin menolak pembayaran |
| `diverifikasi_oleh` | bigint unsigned | Ya | FK ke `users.id` (SET NULL) |
| `diverifikasi_pada` | timestamp | Ya | Waktu verifikasi |

### pengumuman

Model: `App\Models\Pengumuman`.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | Tidak | Primary key |
| `judul` | varchar(255) | Tidak | Judul pengumuman |
| `slug` | varchar(255) | Tidak | Unik. Dibuat otomatis dari judul |
| `ringkasan` | varchar(255) | Tidak | Ringkasan untuk daftar |
| `isi` | text | Tidak | Isi lengkap (teks biasa, dirender dengan escaping) |
| `gambar` | varchar(255) | Ya | Path gambar di disk publik |
| `video` | varchar(255) | Ya | Path file video unggahan di disk publik |
| `video_url` | varchar(255) | Ya | Tautan YouTube (ditampilkan sebagai embed youtube-nocookie) |
| `diterbitkan_pada` | timestamp | Ya | Null berarti draf. Terisi dan sudah lewat berarti terbit. Indexed |
| `user_id` | bigint unsigned | Tidak | FK ke `users.id` (RESTRICT). Penulis (admin) |

## 3. Keputusan desain

### Snapshot nama dan harga di `detail_pesanan`

Saat checkout, nama dan harga menu disalin ke `detail_pesanan.nama_menu` dan `detail_pesanan.harga`, bukan dibaca lewat relasi ke `menu`. Alasannya: harga dan nama menu bisa berubah atau menu bisa dihapus. Jika riwayat pesanan membaca harga dari tabel `menu`, pesanan bulan lalu ikut berubah nilainya, `total` tidak lagi sama dengan jumlah rinciannya, dan laporan pendapatan jadi salah. Dengan snapshot, `total = jumlah subtotal` selalu benar sepanjang waktu. `menu_id` tetap disimpan (boleh null) supaya admin masih bisa menelusuri ke menu asalnya selama menu itu ada. Saat fitur checkout dibuat (Langkah 22), harga yang disalin selalu diambil dari database, bukan dari data yang dikirim browser.

### `softDeletes` di `menu`

Menu yang pernah dipesan tidak boleh benar-benar dihapus, karena `detail_pesanan.menu_id` menunjuk ke sana dan admin perlu bisa melihat dan memulihkannya. Soft delete (`deleted_at`) menyembunyikan menu dari katalog tanpa menghilangkan barisnya: riwayat aman, penghapusan tidak sengaja bisa dipulihkan, dan slug lama tetap "terpakai" sehingga tidak bentrok saat membuat menu baru dengan nama sama. Kategori tidak memakai soft delete karena `RESTRICT` sudah mencegah kategori berisi menu terhapus. Pesanan juga tidak boleh dihapus; yang berubah hanya statusnya (`dibatalkan` atau `ditolak`).

### Status disimpan sebagai string, dipetakan ke enum PHP

Kolom `status`, `role`, `metode`, dan `tipe_layanan` bertipe `varchar`, bukan `ENUM` MySQL. Daftar nilai yang sah dan aturan perpindahannya ada di kode (`app/Enums`), di satu tempat yang bisa diuji dengan unit test. Dengan `ENUM` MySQL, menambah atau mengubah status berarti `ALTER TABLE` pada tabel yang berisi data, urutan nilainya ikut tersimpan di skema, dan aturan transisi tetap harus ditulis di PHP juga, jadi ada dua sumber kebenaran. Dengan string, database tetap sederhana dan portabel (test memakai SQLite), sedangkan Eloquent `casts()` mengubah string menjadi enum saat dibaca. Konsekuensinya database sendiri tidak menolak nilai yang salah; perlindungannya ada di enum dan validasi aplikasi.

### Bukti pembayaran di disk private

Bukti transfer berisi data sensitif (nama, nominal, kadang nomor rekening). Disk `public` dilayani langsung oleh web server lewat symlink `public/storage`, sehingga siapa pun yang tahu atau menebak URL-nya bisa membuka file. Bukti disimpan di disk `local` (`storage/app/private/bukti-pembayaran`) yang tidak bisa diakses lewat URL. Rencananya (Langkah 24), file hanya ditampilkan lewat route yang memeriksa otorisasi (pemilik pesanan atau admin). Kolom `pembayaran.bukti` hanya menyimpan path, dan nama file diacak (UUID) agar tidak bisa ditebak. Foto menu dan gambar pengumuman sebaliknya memang publik, sehingga ada di disk `public`.

### Index yang dibuat dan alasannya

| Index | Kolom | Dipakai oleh | Alasan |
|---|---|---|---|
| Unique | `users.email` | Login | Satu email satu akun; pencarian cepat saat masuk |
| Unique | `kategori.slug`, `menu.slug`, `pengumuman.slug` | URL `/menu/{slug}`, `/pengumuman/{slug}` | Pencarian berdasarkan slug dan jaminan tidak ada slug ganda |
| Unique | `pesanan.kode` | Pelanggan membuka `/pesanan/{kode}`, pembuat kode | Mencegah kode ganda (penjaga akhir untuk kode otomatis) |
| Index | `users.role` | Memeriksa admin atau pelanggan | Penyaringan berdasarkan peran |
| Index | `users.status_akun` | Daftar akun menunggu verifikasi (admin) | Tab "Menunggu" di halaman verifikasi akun |
| Index | `menu.tersedia` | Katalog hanya menu yang bisa dipesan | Penyaringan `tersedia = 1` pada setiap tampilan katalog |
| Index | `pesanan.status` | Tab status di halaman admin, dashboard | Penyaringan pesanan per status |
| Composite | `pesanan (user_id, status)` | "Pesanan saya" per tab (Aktif, Selesai, dst.) | Satu index melayani "milik user ini dengan status ini"; juga melayani pencarian `user_id` saja karena kolom pertamanya `user_id` |
| Index | `pembayaran.status` | Tab "Menunggu" di verifikasi pembayaran | Penyaringan pembayaran per status |
| Index | `pengumuman.diterbitkan_pada` | Daftar pengumuman terbit, urut terbaru | Penyaringan terbit dan pengurutan waktu |
| Foreign key | `*_id`, `diverifikasi_oleh` | JOIN antar tabel | MySQL otomatis membuat index untuk kolom foreign key |

Bukti bahwa index composite dipakai (`EXPLAIN SELECT id FROM pesanan WHERE user_id = 2 AND status = 'selesai'`): MySQL memilih `pesanan_user_id_status_index` dengan `type = ref` dan `Extra = Using index`, artinya data dibaca langsung dari index tanpa membaca baris tabel. Catatan jujur: pada data contoh yang hanya berisi puluhan baris, index kolom bernilai sedikit seperti `tersedia`, `role`, dan `status_akun` belum terasa manfaatnya (MySQL tetap bisa memilih memindai tabel karena lebih murah). Index itu disiapkan untuk data yang bertumbuh, dan biayanya kecil.

## 4. Contoh query SQL

Semua query dijalankan terhadap database `lsp` pada 25 November 2026 dengan data contoh Langkah 13 (1 pelanggan aktif dengan 8 pesanan). Hasilnya di bawah adalah keluaran nyata, bukan perkiraan.

### Query 1. Daftar pesanan beserta nama pelanggan (JOIN)

Dasar halaman admin "Pesanan": satu baris per pesanan dengan data pelanggannya.

```sql
SELECT p.kode, u.name AS pelanggan, p.tipe_layanan, p.status, p.total,
       DATE_FORMAT(p.created_at, '%Y-%m-%d %H:%i') AS dibuat
FROM pesanan p
JOIN users u ON u.id = p.user_id
ORDER BY p.created_at DESC;
```

| kode | pelanggan | tipe_layanan | status | total | dibuat |
|---|---|---|---|---:|---|
| KRK-261125-0003 | Budi Santoso | dine_in | menunggu_verifikasi | 45000 | 2026-11-25 12:47 |
| KRK-261125-0002 | Budi Santoso | take_away | menunggu_pembayaran | 52000 | 2026-11-25 12:07 |
| KRK-261125-0001 | Budi Santoso | take_away | menunggu_konfirmasi_pembayaran | 42000 | 2026-11-25 10:07 |
| KRK-261124-0001 | Budi Santoso | dine_in | diproses | 50000 | 2026-11-24 11:30 |
| KRK-261123-0001 | Budi Santoso | take_away | ditolak | 42000 | 2026-11-23 13:20 |
| KRK-261122-0001 | Budi Santoso | dine_in | dibatalkan | 28000 | 2026-11-22 19:05 |
| KRK-261121-0001 | Budi Santoso | take_away | selesai | 92000 | 2026-11-21 18:40 |
| KRK-261119-0001 | Budi Santoso | dine_in | selesai | 60000 | 2026-11-19 12:15 |

### Query 2. Memeriksa total pesanan terhadap rinciannya (JOIN + GROUP BY + SUM)

Membuktikan bahwa `pesanan.total` sama dengan jumlah `subtotal` detailnya. Kolom `selisih` harus 0 di setiap baris; baris dengan selisih bukan 0 menandakan data rusak.

```sql
SELECT p.kode, p.total,
       SUM(d.subtotal)             AS jumlah_subtotal,
       p.total - SUM(d.subtotal)   AS selisih,
       COUNT(d.id)                 AS baris_detail
FROM pesanan p
JOIN detail_pesanan d ON d.pesanan_id = p.id
GROUP BY p.id, p.kode, p.total
ORDER BY p.kode;
```

| kode | total | jumlah_subtotal | selisih | baris_detail |
|---|---:|---:|---:|---:|
| KRK-261119-0001 | 60000 | 60000 | 0 | 2 |
| KRK-261121-0001 | 92000 | 92000 | 0 | 2 |
| KRK-261122-0001 | 28000 | 28000 | 0 | 1 |
| KRK-261123-0001 | 42000 | 42000 | 0 | 2 |
| KRK-261124-0001 | 50000 | 50000 | 0 | 2 |
| KRK-261125-0001 | 42000 | 42000 | 0 | 1 |
| KRK-261125-0002 | 52000 | 52000 | 0 | 2 |
| KRK-261125-0003 | 45000 | 45000 | 0 | 2 |

### Query 3. Menu terlaris (JOIN + WHERE + GROUP BY + ORDER BY + LIMIT)

Dasar tabel "5 menu terlaris" di dashboard admin. Hanya pesanan yang sudah dibayar (`diproses` dan `selesai`) yang dihitung. Pengelompokan memakai nama snapshot di `detail_pesanan`, jadi hasilnya tetap benar walau menu kemudian diganti nama atau dihapus.

```sql
SELECT d.nama_menu, SUM(d.jumlah) AS terjual, SUM(d.subtotal) AS omzet
FROM detail_pesanan d
JOIN pesanan p ON p.id = d.pesanan_id
WHERE p.status IN ('diproses', 'selesai')
GROUP BY d.menu_id, d.nama_menu
ORDER BY terjual DESC, omzet DESC
LIMIT 5;
```

| nama_menu | terjual | omzet |
|---|---:|---:|
| Kriuk Burger Pedas | 2 | 52000 |
| Paket Kriuk Hemat 1 (nasi + ayam + es teh) | 2 | 50000 |
| Es Kopi Susu Gula Aren | 2 | 40000 |
| Paket Kriuk Hemat 2 (nasi + 2 ayam + es teh) | 1 | 35000 |
| Sundae Cokelat | 1 | 15000 |

### Query 4. Pendapatan per hari (fungsi tanggal + agregasi)

Dasar grafik "Pendapatan 7 hari terakhir" di dashboard. Hanya pesanan `diproses` dan `selesai` yang dihitung sebagai pendapatan.

```sql
SELECT DATE(p.created_at) AS tanggal,
       COUNT(*)           AS jumlah_pesanan,
       SUM(p.total)       AS pendapatan
FROM pesanan p
WHERE p.status IN ('diproses', 'selesai')
GROUP BY DATE(p.created_at)
ORDER BY tanggal;
```

| tanggal | jumlah_pesanan | pendapatan |
|---|---:|---:|
| 2026-11-19 | 1 | 60000 |
| 2026-11-21 | 1 | 92000 |
| 2026-11-24 | 1 | 50000 |

Hari tanpa pendapatan (misalnya 2026-11-20) tidak muncul. Untuk grafik, hari yang kosong diisi nol di sisi aplikasi.

### Query 5. Jumlah pembayaran dibanding total pesanan (JOIN + selisih bertanda)

Dasar halaman admin "Verifikasi pembayaran": admin perlu melihat apakah jumlah yang dibayar sama dengan total pesanan. Pesanan `KRK-261125-0001` punya dua pembayaran: yang pertama kurang Rp 2.000 dan ditolak, yang kedua sesuai dan menunggu verifikasi.

```sql
SELECT b.id, p.kode, b.metode,
       b.jumlah AS jumlah_bayar,
       p.total  AS total_pesanan,
       CAST(b.jumlah AS SIGNED) - CAST(p.total AS SIGNED) AS selisih,
       b.status
FROM pembayaran b
JOIN pesanan p ON p.id = b.pesanan_id
ORDER BY b.id;
```

| id | kode | metode | jumlah_bayar | total_pesanan | selisih | status |
|---:|---|---|---:|---:|---:|---|
| 1 | KRK-261119-0001 | qris | 60000 | 60000 | 0 | diterima |
| 2 | KRK-261121-0001 | transfer_bank | 92000 | 92000 | 0 | diterima |
| 3 | KRK-261124-0001 | e_wallet | 50000 | 50000 | 0 | diterima |
| 4 | KRK-261125-0001 | transfer_bank | 40000 | 42000 | -2000 | ditolak |
| 5 | KRK-261125-0001 | transfer_bank | 42000 | 42000 | 0 | menunggu |

**Jebakan `UNSIGNED`:** kolom uang bertipe `int unsigned`. Di MySQL, `b.jumlah - p.total` yang hasilnya negatif menghasilkan error `BIGINT UNSIGNED value is out of range` (diuji saat menyusun query ini). Karena itu kedua kolom diubah ke `SIGNED` dengan `CAST` sebelum dikurangi. Penjumlahan (`SUM`) tidak terkena masalah ini.
