# Dokumen UAT (User Acceptance Test) – Kriuk

Dokumen ini dipakai penguji untuk memeriksa bahwa aplikasi memenuhi kebutuhan pengguna, dengan menjalankan tiap skenario langsung di browser. Kolom "Hasil aktual" dan "Status" sengaja dikosongkan untuk diisi penguji saat pengujian. Pengujian otomatis (PHPUnit) ada di `docs/PENGUJIAN.md`; dokumen ini melengkapinya dengan pengujian manual oleh manusia.

## 1. Identitas

| Butir | Isi |
|---|---|
| Nama aplikasi | Kriuk – aplikasi pemesanan menu restoran cepat saji (Case 17: Pemesanan Menu Restoran) |
| Versi (hash commit) | `d63e438` (commit sebelum dokumen ini; hash terbaru lihat `git log -1`) |
| Tanggal pengujian | ____ / ____ / ________ |
| Penguji | (diisi penguji) |
| Peran penguji | (mis. pemilik restoran, kasir, mahasiswa, asesor) |
| Lingkungan server | Laragon (Windows), PHP 8.3, MySQL 8.0 database `lsp`, `php artisan serve` di `http://127.0.0.1:8000` |
| Peramban | (mis. Chrome versi ____ / Firefox versi ____ / Edge versi ____) |
| Perangkat dan lebar layar | (mis. laptop 1366 px, ponsel 375 px) |

### Persiapan sebelum menguji

1. Jalankan Laragon (Apache/Nginx dan MySQL), lalu di folder proyek: `php artisan migrate --seed` (atau gunakan data yang sudah ada), `npm run build`, `php artisan storage:link`, dan `php artisan serve`.
2. Siapkan dua berkas uji di komputer penguji: `bukti-valid.jpg` (foto atau tangkapan layar JPG/PNG, di bawah 2 MB) dan `dokumen.pdf` (PDF apa saja).
3. Buka aplikasi di jendela biasa; sebagian skenario memerlukan dua peran sekaligus, jadi pakai satu jendela biasa dan satu jendela samaran (incognito).

### Akun dan data uji bawaan seeder

Kata sandi semua akun: `password`.

| Akun | Peran | Status akun | Keterangan |
|---|---|---|---|
| `admin@kriuk.test` | Admin | Diterima | Mengelola semua verifikasi, menu, pengumuman |
| `budi@kriuk.test` | Pelanggan | Diterima | Punya 8 pesanan contoh dengan berbagai status |
| `sari@kriuk.test` | Pelanggan | Menunggu verifikasi | Belum boleh login |
| `andi@kriuk.test` | Pelanggan | Ditolak | Punya alasan penolakan |

Pesanan contoh milik Budi: `KRK-261119-0001` (selesai), `KRK-261121-0001` (selesai), `KRK-261122-0001` (dibatalkan), `KRK-261123-0001` (ditolak), `KRK-261124-0001` (diproses), `KRK-261125-0001` (menunggu konfirmasi pembayaran), `KRK-261125-0002` (menunggu pembayaran, total Rp 52.000), `KRK-261125-0003` (menunggu verifikasi). Data: 19 menu, 4 pengumuman.

Skenario yang mengubah data (mendaftar, memesan, menerima, menolak, menghapus) sebaiknya dijalankan berurutan sesuai ID karena beberapa memakai hasil skenario sebelumnya (ditandai kolom "Prasyarat" pada langkah).

## 2. Skenario per use case

Cara membaca: tiap langkah dijalankan berurutan. "Hasil yang diharapkan" adalah patokan lulus. Isi "Hasil aktual" dengan apa yang benar-benar terlihat, lalu "Status" dengan Lulus atau Gagal.

### 2.1 Pelanggan

| ID | Aktor | Use case | Langkah | Data uji | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|---|---|---|
| UAT-01 | Pelanggan (tamu) | Daftar akun | 1. Buka `/daftar`. 2. Isi seluruh kolom. 3. Klik Daftar. | Nama `Rina Marlina`, email `rina@contoh.test`, no. HP `081234567890`, kata sandi `rahasia123` (dua kali) | Diarahkan ke halaman cek status pendaftaran dengan pesan akun menunggu verifikasi admin; tidak otomatis login | | |
| UAT-02 | Pelanggan (tamu) | Melihat status pendaftaran akun (menunggu) | 1. Buka `/status-pendaftaran`. 2. Isi email dan no. HP akun yang sama dengan saat daftar. | Akun `sari@kriuk.test` (HP `081234567802`) atau akun Rina dari UAT-01 | Status "Menunggu verifikasi" tampil, tanpa bisa masuk | | |
| UAT-03 | Pelanggan (tamu) | Melihat status pendaftaran akun (ditolak) | Seperti UAT-02 dengan akun yang ditolak | `andi@kriuk.test`, HP `081234567803` | Status "Ditolak" beserta alasan penolakan (Nomor HP tidak dapat dihubungi...) | | |
| UAT-04 | Pelanggan | Login | 1. Buka `/masuk`. 2. Isi email dan kata sandi. 3. Klik Masuk. | `budi@kriuk.test` / `password` | Masuk dan diarahkan ke daftar menu; nama Budi tampil di header | | |
| UAT-05 | Pelanggan | Memesan menu | 1. Di `/menu` cari menu dengan kolom Cari, atau pilih kategori. 2. Klik Tambah pada dua menu berbeda. 3. Buka keranjang, ubah jumlah salah satu, hapus satu item, tambah lagi. 4. Klik Checkout, pilih tipe layanan, isi catatan, kirim. | Login Budi; catatan `Tanpa sambal` | Keranjang menghitung total benar (format Rp dengan titik ribuan); pesanan terbentuk dengan kode `KRK-...`, status "Menunggu verifikasi"; keranjang kosong sesudahnya; muncul notifikasi sukses | | |
| UAT-06 | Pelanggan | Melihat status pesanan | 1. Buka `/pesanan`. 2. Pindah antar tab (Aktif, Selesai, Ditolak/Dibatalkan). 3. Buka salah satu pesanan. | Login Budi | Daftar hanya memuat pesanan milik Budi sesuai tab; halaman detail menampilkan rincian menu, total, tahapan status, dan aksi yang sesuai status; status menyegarkan sendiri bila admin mengubahnya | | |
| UAT-07 | Pelanggan | Konfirmasi pembayaran (upload bukti) | Prasyarat: pesanan berstatus "Menunggu pembayaran". 1. Buka pesanan `KRK-261125-0002`. 2. Klik Bayar sekarang. 3. Pilih metode, isi nama pengirim, jumlah, unggah bukti. 4. Kirim. | Login Budi; metode bebas; nama `Budi Santoso`; jumlah `52000`; berkas `bukti-valid.jpg` | Pesan sukses; status pesanan menjadi "Menunggu konfirmasi pembayaran"; pratinjau bukti tampil di halaman pesanan | | |
| UAT-08 | Pelanggan | Melihat pengumuman | 1. Buka `/pengumuman` (tanpa login pun bisa). 2. Klik satu pengumuman. | Salah satu dari 4 pengumuman seeder | Daftar pengumuman terbaru di atas; halaman detail menampilkan isi lengkap (dan gambar atau video bila ada) | | |
| UAT-09 | Pelanggan | Mengelola akun sendiri (pelengkap) | 1. Buka menu Akun. 2. Ubah nama, lalu ganti kata sandi (kata sandi lama benar). 3. Klik Keluar. | Login Budi | Perubahan tersimpan dengan notifikasi; setelah keluar kembali ke beranda dan halaman terproteksi menolak akses | | |

### 2.2 Admin

| ID | Aktor | Use case | Langkah | Data uji | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|---|---|---|
| UAT-10 | Admin | Login | Buka `/masuk`, isi akun admin, klik Masuk | `admin@kriuk.test` / `password` | Masuk dan diarahkan ke `/admin` (dashboard), bukan ke daftar menu pelanggan | | |
| UAT-11 | Admin | Dashboard ringkasan | Buka `/admin` | Data seeder | Kartu pesanan hari ini, pendapatan hari ini, dan jumlah yang menunggu verifikasi (akun, pesanan, pembayaran) tampil; menu terlaris dan grafik 7 hari tampil; angka "menunggu" ikut berubah tanpa memuat ulang halaman | | |
| UAT-12 | Admin | Verifikasi pendaftaran akun: terima | Prasyarat: UAT-01 sudah dilakukan. 1. Buka `/admin/akun`, tab Menunggu. 2. Klik Terima pada akun Rina, konfirmasi. | Akun Rina dari UAT-01 | Akun berpindah ke tab Diterima dengan notifikasi; Rina kini bisa login | | |
| UAT-13 | Admin | Verifikasi pendaftaran akun: tolak | 1. Di tab Menunggu klik Tolak pada akun lain (mis. `sari@kriuk.test`). 2. Biarkan alasan kosong, kirim. 3. Isi alasan, kirim. | Alasan `Nomor HP tidak aktif` | Alasan kosong ditolak dengan ringkasan galat; setelah diisi akun berstatus Ditolak dan alasannya terlihat di `/status-pendaftaran` | | |
| UAT-14 | Admin | Verifikasi pesanan: terima | 1. Buka `/admin/pesanan` (antrean Menunggu verifikasi). 2. Buka pesanan `KRK-261125-0003` atau pesanan baru dari UAT-05. 3. Klik Terima, konfirmasi. | Pesanan dari UAT-05 | Status menjadi "Menunggu pembayaran"; pelanggan melihat tombol Bayar sekarang | | |
| UAT-15 | Admin | Verifikasi pesanan: tolak | 1. Pilih pesanan menunggu verifikasi lain. 2. Klik Tolak, isi alasan, kirim. | Alasan `Rice bowl sedang habis` | Status "Ditolak"; alasan terlihat oleh pelanggan di halaman pesanannya | | |
| UAT-16 | Admin | Verifikasi pembayaran: terima | 1. Buka `/admin/pembayaran`. 2. Buka pembayaran dari UAT-07, lihat bukti (perbesar). 3. Klik Terima, konfirmasi. | Pembayaran `KRK-261125-0002` | Bukti tampil benar; pembayaran Diterima dan pesanan menjadi "Diproses"; pendapatan hari ini di dashboard bertambah | | |
| UAT-17 | Admin | Verifikasi pembayaran: tolak | 1. Buka pembayaran `KRK-261125-0001` (menunggu konfirmasi). 2. Klik Tolak, isi catatan, kirim. 3. Login sebagai Budi, buka pesanan itu. | Catatan `Foto buram, nominal tidak terbaca` | Pesanan kembali "Menunggu pembayaran"; catatan tampil di atas form unggah ulang dan Budi bisa mengunggah bukti lagi | | |
| UAT-18 | Admin | Kelola pengumuman: tambah | 1. `/admin/pengumuman` lalu Tambah. 2. Isi judul, isi, tanggal terbit, unggah gambar (JPG), simpan. | Judul `Promo akhir pekan`, gambar `bukti-valid.jpg` | Notifikasi sukses; pengumuman muncul di daftar admin dan di `/pengumuman` | | |
| UAT-19 | Admin | Kelola pengumuman: ubah | Buka Ubah pada pengumuman UAT-18, ganti judul, simpan | Judul `Promo akhir pekan (diperpanjang)` | Judul baru tampil di daftar admin dan halaman publik | | |
| UAT-20 | Admin | Kelola pengumuman: hapus | Klik Hapus pada pengumuman UAT-18, konfirmasi | - | Pengumuman hilang dari daftar admin dan dari `/pengumuman`; file gambarnya ikut terhapus | | |
| UAT-21 | Admin | Kelola menu (CRUD) | 1. `/admin/menu` lalu Tambah menu: isi nama, kategori, harga, deskripsi, foto. 2. Ubah harga. 3. Matikan sakelar Tersedia. 4. Hapus menu. | Nama `Es Cendol`, harga `12000` | Tiap langkah menampilkan notifikasi; menu muncul di `/menu` pelanggan, harga baru terbaca, saat tidak tersedia diberi label Habis dan tombol Tambah nonaktif, setelah dihapus hilang dari `/menu` | | |
| UAT-22 | Admin | Kesehatan sistem | Buka `/admin/kesehatan` | - | Kartu Database, Penyimpanan/disk, Waktu respons, dan Lingkungan tampil dengan status; halaman menyegarkan sendiri | | |
| UAT-23 | Admin | Keluar | Klik Keluar di header | - | Kembali ke beranda; membuka `/admin` meminta login | | |

## 3. Skenario negatif

Skenario di sini memastikan aplikasi menolak dengan pesan yang jelas dan tidak merusak data atau menampilkan galat teknis.

| ID | Aktor | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|---|---|---|
| UAT-N01 | Pelanggan | Login akun yang masih menunggu verifikasi | Buka `/masuk`, isi email dan kata sandi akun menunggu, klik Masuk | `sari@kriuk.test` / `password` (sebelum diterima/ditolak di UAT-13; bila sudah, daftarkan akun baru) | Tidak masuk; pesan bahwa akun masih menunggu verifikasi admin disertai tautan cek status; tidak ada sesi login | | |
| UAT-N02 | Pelanggan | Login akun ditolak | Seperti di atas dengan akun ditolak | `andi@kriuk.test` / `password` | Tidak masuk; pesan akun ditolak | | |
| UAT-N03 | Pelanggan | Login dengan kata sandi salah berulang | Isi kata sandi salah 6 kali berturut-turut | `budi@kriuk.test` / `salah` | Pesan "email atau kata sandi salah" (tanpa membocorkan mana yang salah); setelah 5 kali gagal dalam semenit muncul pesan terlalu banyak percobaan | | |
| UAT-N04 | Pelanggan | Bayar dengan nominal salah | Pada pesanan menunggu pembayaran, isi jumlah berbeda dari total, unggah bukti valid, kirim | Pesanan `KRK-261125-0002` (total Rp 52.000); jumlah `50000` | Ditolak dengan pesan "Jumlah yang kamu isi (Rp 50.000) tidak sama dengan total pesanan (Rp 52.000)"; ringkasan galat muncul; pembayaran tidak tercatat dan status pesanan tidak berubah | | |
| UAT-N05 | Pelanggan | Membuka area admin | Login sebagai pelanggan, ketik `/admin` di bilah alamat; lalu coba `/admin/pesanan` dan `/admin/menu` | Login Budi | Halaman 403 "tidak punya izin" berbahasa Indonesia; tidak ada data admin yang tampil | | |
| UAT-N06 | Pelanggan | Akses pesanan orang lain | Login sebagai pelanggan kedua yang sudah diterima (mis. Rina setelah UAT-12), ketik alamat pesanan Budi | `/pesanan/KRK-261125-0002` dan `/pesanan/KRK-261125-0002/bayar` | Halaman 403; rincian pesanan dan bukti pembayaran Budi tidak tampil; alamat bukti `/pembayaran/{id}/bukti` milik Budi juga ditolak | | |
| UAT-N07 | Pelanggan | Unggah berkas bukan gambar | Pada form bayar pilih `dokumen.pdf` (atau `.txt`) sebagai bukti | Pesanan menunggu pembayaran; berkas `dokumen.pdf` | Ditolak dengan pesan jenis berkas harus JPG, JPEG, PNG, atau WEBP; tidak ada berkas tersimpan; isian lain tidak hilang | | |
| UAT-N08 | Pelanggan | Unggah gambar terlalu besar | Pilih gambar di atas 2 MB sebagai bukti | Gambar > 2 MB | Ditolak dengan pesan batas ukuran 2 MB, di browser maupun di server | | |
| UAT-N09 | Tamu | Membuka halaman terproteksi tanpa login | Tanpa login buka `/pesanan` dan `/checkout` | - | Diarahkan ke `/masuk` dengan pesan "Masuk dulu untuk melanjutkan"; setelah login kembali ke halaman tujuan | | |
| UAT-N10 | Semua | Alamat tidak ada | Buka `/halaman-tidak-ada` | - | Halaman 404 berbahasa Indonesia dengan tautan kembali, tanpa jejak galat teknis | | |
| UAT-N11 | Semua | Database mati | 1. Di Laragon hentikan MySQL (Stop). 2. Muat ulang `/menu`. 3. Nyalakan kembali MySQL dan muat ulang. | MySQL dihentikan sementara | Halaman 503 "Database tidak dapat dihubungi" tanpa stack trace dan tanpa detail koneksi; setelah MySQL hidup aplikasi normal kembali tanpa perlu langkah lain | | |
| UAT-N12 | Admin | Alert saat aplikasi bermasalah | Setelah UAT-N11 (atau lewat `/_uji-error` di lingkungan lokal) login admin dan buka `/admin` | - | Banner peringatan merah di halaman admin tentang galat terbaru, mengarah ke halaman Kesehatan sistem | | |

## 4. Kesimpulan dan pengesahan

### Rekapitulasi (diisi penguji)

| Kelompok | Jumlah skenario | Lulus | Gagal | Tidak dijalankan |
|---|---|---|---|---|
| Pelanggan (UAT-01 sampai UAT-09) | 9 | | | |
| Admin (UAT-10 sampai UAT-23) | 14 | | | |
| Negatif (UAT-N01 sampai UAT-N12) | 12 | | | |
| **Total** | **35** | | | |

### Temuan dan catatan penguji

| No. | ID skenario | Uraian temuan atau saran | Tingkat (rendah / sedang / tinggi) |
|---|---|---|---|
| 1 | | | |
| 2 | | | |
| 3 | | | |

### Kesimpulan

Berdasarkan pengujian di atas, aplikasi Kriuk dinyatakan (coret yang tidak sesuai):

- [ ] **Diterima**, semua skenario lulus.
- [ ] **Diterima dengan catatan**, ada temuan tingkat rendah yang tidak menghalangi pemakaian.
- [ ] **Belum diterima**, ada skenario gagal yang harus diperbaiki lalu diuji ulang.

Catatan akhir: ________________________________________________________________

### Tanda tangan

| | Penguji | Pengembang |
|---|---|---|
| Nama | | Afnan Putra Yulianto |
| Jabatan / peran | | Pengembang aplikasi |
| Tanggal | | |
| Tanda tangan | | |
