# Skalabilitas Kriuk

Dokumen ini memisahkan dengan jelas **yang sudah diterapkan** dan **yang direncanakan** bila lalu lintas naik. Tidak ada klaim kemampuan di luar yang diukur: pengukuran nyata ada di [AUDIT.md](AUDIT.md).

Gambaran beban: satu restoran dengan puluhan sampai ratusan pesanan per hari. Pengukuran memakai 20.000 pesanan sintetis (sudah dihapus) pada MySQL lokal, `php artisan serve` satu proses.

## 1. Yang sudah diterapkan

| Teknik | Wujud di Kriuk | Manfaat | Bukti |
|---|---|---|---|
| Indeks database | `pesanan(status)`, `pesanan(user_id, status)`, `pesanan(status, created_at)`, `pesanan(created_at)`, `pesanan(user_id, created_at)`, `pembayaran(status, created_at)`, `kode` unik, `menu(tersedia)` | Filter antrean dan urutan terbaru tidak memindai seluruh tabel | EXPLAIN di [AUDIT.md](AUDIT.md): tab Semua dari 19.578 baris dibaca menjadi 10; filesort hilang |
| Query sargable | Filter tanggal memakai `created_at >= ? AND created_at < ?`, bukan `DATE(created_at)` | Indeks tetap terpakai | `AuditKeamananTest::test_filter_tanggal_admin_...` |
| Pagination | Semua daftar (menu, pesanan, pembayaran, akun, pengumuman) | Memori dan waktu respons tidak naik seiring data | 8 pemanggil `paginate` |
| Eager loading | `with()`/`load()` di semua daftar; `preventLazyLoading` aktif di non-produksi | Jumlah query tetap (4 sampai 9 per halaman) walau data bertambah | Tabel performa di [AUDIT.md](AUDIT.md); N+1 gagal di test |
| Snapshot data | `detail_pesanan` menyimpan `nama_menu` dan `harga` saat checkout | Riwayat tidak berubah bila menu diubah, dan menu bisa dihapus lembut tanpa merusak laporan; laporan tidak perlu join ke harga terkini | [ERD.md](ERD.md) |
| Total tersimpan | `pesanan.total` terhitung saat checkout | Dashboard dan daftar tidak menjumlahkan detail tiap tampil | `DashboardQuery` |
| SQL agregat di database | Statistik dashboard ditulis sebagai SQL mentah ber-binding | Agregasi di MySQL, bukan di PHP | `app/Queries/DashboardQuery.php` |
| Transaksi dan kunci baris | Operasi multi-tabel dalam transaksi; `lockForUpdate()` saat mengubah status atau membayar | Konsisten saat banyak permintaan bersamaan (dua admin menekan tombol yang sama) | `Pesanan.php`, `BayarPesanan.php`; diuji di MySQL asli |
| Rate limit | `throttle` pada login, daftar, checkout, bayar, keranjang, polling | Melindungi dari lonjakan dan penyalahgunaan | Langkah 35 |
| Polling ringan | Status pesanan 30 per menit per pengguna, antrean admin 60 per menit, hanya mengembalikan angka | Pembaruan "real-time" tanpa WebSocket | `pesanan.status`, `admin.menunggu` |
| Aset statis | Vite menghasilkan berkas ber-hash; font dan ikon lokal | Dapat di-cache lama oleh peramban | `npm run build` |
| Cache konfigurasi | `php artisan optimize` (config, route, view) | Memangkas waktu boot tiap permintaan | [CUTOVER.md](CUTOVER.md) |
| Pemantauan | Halaman Kesehatan sistem, pencatat waktu respons, alert galat | Tahu kapan perlu meningkatkan kapasitas | Langkah 32 dan 33 |

Pengukuran yang menjadi dasar (data 20.000 pesanan, tanpa opcache): halaman admin 120 sampai 160 ms, halaman publik 40 sampai 125 ms. Dengan opcache dan server produksi angkanya lebih kecil.

## 2. Batas saat ini

| Komponen | Pengaturan sekarang | Batasnya |
|---|---|---|
| Web | Satu proses PHP (`artisan serve`) atau satu server | Satu permintaan lambat menahan yang lain pada `artisan serve`; PHP-FPM mengatasinya |
| Session | Driver `database` | Tiap permintaan menulis ke MySQL; membebani database saat trafik tinggi |
| Cache | Driver `database` | Sama; juga dipakai rate limit |
| Queue | Driver `database` (aplikasi belum memakai antrean untuk pekerjaan berat) | Email alert saat ini langsung terkirim lewat log |
| Berkas | Disk lokal (`storage/app`) | Terikat satu server; tidak bisa dibagi antar server |
| Database | Satu MySQL | Satu titik kegagalan; semua tulis dan baca ke satu server |
| Dashboard | Dihitung ulang tiap dibuka | Agregasi "menu terlaris" sekitar 55 ms pada ~2.300 pesanan per 7 hari |
| Pencarian menu | `LIKE` pada nama dan deskripsi | Tidak memakai indeks bila diawali wildcard; cukup untuk puluhan menu |

## 3. Rencana bila trafik naik

Urutkan menurut biaya terhadap manfaat; kerjakan satu per satu dan ukur setelah tiap langkah.

| Tahap | Pemicu | Tindakan | Catatan |
|---|---|---|---|
| 1. Tuning dasar | Waktu respons naik | Aktifkan opcache, PHP-FPM, `php artisan optimize`, MySQL `innodb_buffer_pool_size` memadai | Hampir tanpa perubahan kode |
| 2. Cache hasil mahal | Dashboard lambat | `Cache::remember` 30 sampai 60 detik untuk menu terlaris dan grafik 7 hari; hapus saat ada pesanan baru bila perlu angka tepat | Kompromi: data tertunda beberapa detik |
| 3. Redis | Session dan cache membebani MySQL | `SESSION_DRIVER=redis`, `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`; rate limiter ikut ke Redis | Cukup ubah `.env` dan pasang ekstensi; kode tidak berubah |
| 4. Queue worker | Email dan tugas lambat | Pindahkan email alert dan pembuatan thumbnail ke antrean (`ShouldQueue`), jalankan `php artisan queue:work` di bawah Supervisor | Perlu pemantauan `failed_jobs` |
| 5. Object storage | Lebih dari satu server, atau berkas besar | Disk `s3` (S3 atau yang kompatibel) untuk foto, video, dan bukti; bukti tetap private dengan URL bertanda tangan sementara | Ubah `FILESYSTEM_DISK` dan route bukti agar memakai `Storage::temporaryUrl` |
| 6. CDN | Aset dan gambar menyedot bandwidth | CDN di depan `public/build`, foto, dan video | Berkas Vite sudah ber-hash |
| 7. Pisahkan baca dan tulis | Database menjadi leher botol | Replika baca MySQL (`read` dan `write` di `config/database.php`); laporan dashboard ke replika | Waspadai jeda replikasi pada halaman "baru saja dibuat" |
| 8. Horizontal scaling | Satu server tak cukup | Beberapa server aplikasi di belakang load balancer; syarat: session dan cache di Redis, berkas di object storage, `APP_KEY` sama, dan tidak ada state di disk lokal | Jadwal (scheduler) dijalankan di satu server saja |
| 9. Pencarian | Menu ratusan, pencarian lambat | Indeks FULLTEXT MySQL atau layanan pencarian | Hanya bila terukur lambat |
| 10. Pemantauan eksternal | Operasi serius | APM atau pemantau uptime, agregasi log terpusat | Melengkapi halaman Kesehatan sistem |

### Hal yang perlu dijaga agar aplikasi mudah diskalakan

- Jangan menyimpan state di memori proses atau disk lokal selain `storage/app` (sudah lewat `Storage`).
- Operasi yang harus unik tetap memakai kunci database atau `Cache::add` atomik (sudah dipakai untuk token checkout); di lingkungan multi-server cache harus bersama (Redis).
- Setiap query baru di daftar wajib punya indeks yang terbukti dipakai (`EXPLAIN`) dan eager loading.
- `env()` hanya di berkas config agar `config:cache` aman.

## 4. Kapan perlu bertindak

| Gejala | Lihat | Tindakan |
|---|---|---|
| Rata-rata respons di atas 500 ms secara konsisten | `/admin/kesehatan` kartu Waktu respons | Tahap 1, lalu 2 |
| CPU MySQL tinggi, session lambat | `SHOW PROCESSLIST`, tabel `sessions` membesar | Tahap 3 |
| Disk hampir penuh | Kartu Disk | Tahap 5, atau bersihkan berkas yatim |
| Antrean email atau job menumpuk | Tabel `jobs`, `failed_jobs` | Tahap 4 |
| Waktu tunggu saat jam makan siang | Log akses | Tahap 1, 3, lalu 8 |
