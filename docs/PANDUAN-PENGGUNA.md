# Panduan pengguna Kriuk

Panduan langkah demi langkah untuk **pelanggan** dan **admin**. Untuk menjalankan aplikasi di komputer sendiri lihat [README.md](../README.md); untuk skenario pengujian oleh pengguna lihat [UAT.md](UAT.md).

Akun contoh (kata sandi semua `password`): admin `admin@kriuk.test`, pelanggan `budi@kriuk.test`.

## Daftar screenshot yang dirujuk

Simpan di `docs/screenshots/`. Sembilan file pertama sama dengan daftar di README; sisanya khusus panduan ini.

| Nama file | Isi |
|---|---|
| `beranda-light.png`, `beranda-dark.png` | Beranda terang dan gelap |
| `menu.png` | Daftar menu |
| `keranjang.png` | Keranjang berisi item |
| `detail-pesanan.png` | Detail pesanan dengan tahapan status |
| `pembayaran.png` | Form konfirmasi pembayaran |
| `dashboard-admin.png` | Dashboard admin |
| `verifikasi-pembayaran.png` | Detail verifikasi pembayaran |
| `kesehatan-sistem.png` | Kesehatan sistem |
| `daftar.png` | Form pendaftaran akun |
| `status-pendaftaran.png` | Hasil cek status pendaftaran |
| `masuk.png` | Halaman login |
| `checkout.png` | Halaman checkout |
| `pesanan-saya.png` | Daftar pesanan dengan tab |
| `pengumuman.png` | Daftar pengumuman |
| `admin-verifikasi-akun.png` | Daftar pendaftaran akun admin |
| `admin-verifikasi-pesanan.png` | Antrean pesanan admin |
| `admin-menu.png` | Kelola menu |
| `admin-pengumuman.png` | Kelola pengumuman |

## Bagian 1. Petunjuk untuk pelanggan

### 1.1 Mendaftar akun

1. Buka halaman utama, klik **Daftar** di kanan atas.
2. Isi nama lengkap, email, nomor HP, dan kata sandi (dua kali). ![Form pendaftaran](screenshots/daftar.png)
3. Klik **Daftar**. Akun belum bisa dipakai: admin harus memverifikasi dulu.
4. Anda dibawa ke halaman cek status pendaftaran dengan keterangan "Menunggu verifikasi".

### 1.2 Melihat status pendaftaran

1. Buka **Cek status pendaftaran** (alamat `/status-pendaftaran`), atau klik tautan dari halaman login.
2. Isi email dan nomor HP yang dipakai saat mendaftar, lalu klik **Cek status**. ![Status pendaftaran](screenshots/status-pendaftaran.png)
3. Hasilnya salah satu dari:
   - **Menunggu verifikasi**: tunggu admin.
   - **Diterima**: Anda bisa login.
   - **Ditolak**: alasan penolakan ditampilkan; daftar ulang dengan data yang benar.

### 1.3 Masuk dan keluar

1. Klik **Masuk**, isi email dan kata sandi, klik **Masuk**. ![Login](screenshots/masuk.png)
2. Bila akun belum diterima atau ditolak, muncul pesan yang menjelaskannya. Setelah 5 kali salah dalam satu menit, tunggu sebentar sebelum mencoba lagi.
3. Untuk keluar, klik nama Anda di kanan atas, lalu **Keluar**.
4. Ikon matahari/bulan di header mengganti tema terang, gelap, atau ikut sistem. ![Beranda terang](screenshots/beranda-light.png) ![Beranda gelap](screenshots/beranda-dark.png)

### 1.4 Memesan menu

1. Buka **Menu**. Cari lewat kolom pencarian, pilih kategori, atau ubah urutan. ![Daftar menu](screenshots/menu.png)
2. Klik **Tambah** pada menu yang diinginkan. Menu berlabel "Habis" tidak bisa ditambahkan. Klik nama menu untuk melihat detailnya.
3. Klik ikon keranjang di header. Ubah jumlah dengan tombol tambah dan kurang, atau hapus item (maksimal 20 per item). ![Keranjang](screenshots/keranjang.png)
4. Periksa total, klik **Checkout**. ![Checkout](screenshots/checkout.png)
5. Pilih tipe layanan (makan di tempat atau dibawa pulang), tulis catatan untuk dapur bila perlu (maksimal 255 karakter), lalu klik tombol pesan.
6. Pesanan dibuat dengan kode `KRK-...` dan status **Menunggu verifikasi**. Keranjang dikosongkan.

### 1.5 Melihat status pesanan

1. Klik **Pesanan saya** (menu akun atau navigasi bawah di ponsel). ![Pesanan saya](screenshots/pesanan-saya.png)
2. Pindah antar tab: **Aktif**, **Selesai**, **Ditolak/Dibatalkan**.
3. Klik kode pesanan untuk melihat detail: item, total, dan tahapan status. Halaman menyegarkan statusnya sendiri. ![Detail pesanan](screenshots/detail-pesanan.png)

| Status | Artinya | Yang bisa Anda lakukan |
|---|---|---|
| Menunggu verifikasi | Admin belum memeriksa pesanan | Menunggu, atau membatalkan |
| Menunggu pembayaran | Pesanan diterima admin | Membayar, atau membatalkan |
| Menunggu konfirmasi pembayaran | Bukti sudah dikirim, diperiksa admin | Menunggu |
| Diproses | Pembayaran diterima, pesanan disiapkan | Menunggu |
| Selesai | Pesanan sudah diterima | - |
| Ditolak | Admin menolak (alasan tampil) | Memesan ulang |
| Dibatalkan | Anda membatalkan | - |

Untuk membatalkan, buka detail pesanan lalu klik **Batalkan pesanan** dan konfirmasi. Pembatalan hanya bisa sebelum bukti pembayaran dikirim.

### 1.6 Membayar (konfirmasi pembayaran)

1. Setelah pesanan berstatus **Menunggu pembayaran**, buka detailnya dan klik **Bayar sekarang**. ![Pembayaran](screenshots/pembayaran.png)
2. Pilih metode (transfer bank, QRIS, atau e-wallet). Tujuan pembayaran (nomor rekening atau kode QR) tampil di halaman.
3. Lakukan pembayaran di aplikasi bank atau dompet digital Anda sesuai total pesanan.
4. Isi nama pengirim dan jumlah yang dibayar. **Jumlah harus sama persis dengan total pesanan.**
5. Unggah bukti berupa foto atau tangkapan layar (JPG, PNG, atau WEBP, maksimal 2 MB). Pratinjau muncul sebelum dikirim.
6. Klik kirim. Status menjadi **Menunggu konfirmasi pembayaran**.
7. Bila admin menolak, catatannya tampil di atas form; perbaiki dan unggah ulang bukti.

### 1.7 Melihat pengumuman

Klik **Pengumuman** di navigasi (tanpa login pun bisa). Pengumuman terbaru ada di atas; klik satu untuk membaca isinya, termasuk gambar atau video. ![Pengumuman](screenshots/pengumuman.png)

### 1.8 Mengubah profil dan kata sandi

Menu akun, **Akun saya**: ubah nama atau nomor HP, atau ganti kata sandi (isi kata sandi lama, lalu yang baru dua kali).

## Bagian 2. Petunjuk untuk admin

Login di halaman yang sama dengan pelanggan; admin langsung dibawa ke dashboard. Sidebar (di ponsel: tombol menu) memuat Dashboard, Akun, Pesanan, Pembayaran, Menu, Pengumuman, dan Kesehatan sistem. Lencana angka di sidebar menunjukkan jumlah yang menunggu dan diperbarui otomatis tiap beberapa detik.

### 2.1 Dashboard

Buka **Dashboard**: pesanan dan pendapatan hari ini, jumlah akun, pesanan, dan pembayaran yang menunggu verifikasi (klik kartu untuk menuju halamannya), menu terlaris, dan grafik pendapatan 7 hari. ![Dashboard admin](screenshots/dashboard-admin.png)

### 2.2 Verifikasi pendaftaran akun

1. Buka **Akun**, tab **Menunggu**. ![Verifikasi akun](screenshots/admin-verifikasi-akun.png)
2. **Terima**: klik Terima dan konfirmasi; pelanggan bisa login.
3. **Tolak**: klik Tolak, tulis alasan (wajib, terlihat oleh pendaftar), kirim.

### 2.3 Verifikasi pesanan

1. Buka **Pesanan**; antrean awal adalah yang menunggu verifikasi. Gunakan tab, pencarian, dan filter tanggal. ![Verifikasi pesanan](screenshots/admin-verifikasi-pesanan.png)
2. Buka satu pesanan untuk memeriksa item dan catatan pelanggan.
3. **Terima**: pesanan menjadi menunggu pembayaran. **Tolak**: tulis alasan (wajib). Pesanan yang sudah dibayar dan diproses ditandai **Selesai** setelah diserahkan.

### 2.4 Verifikasi pembayaran

1. Buka **Pembayaran**, pilih yang menunggu konfirmasi. ![Verifikasi pembayaran](screenshots/verifikasi-pembayaran.png)
2. Periksa bukti (klik gambar untuk memperbesar), nama pengirim, dan jumlah; cocokkan dengan total pesanan.
3. **Terima**: pesanan menjadi diproses dan masuk pendapatan. **Tolak**: tulis catatan (wajib); pelanggan diminta mengunggah ulang.

### 2.5 Kelola pengumuman

1. Buka **Pengumuman**. ![Kelola pengumuman](screenshots/admin-pengumuman.png)
2. **Tambah**: isi judul, ringkasan, isi, tanggal terbit, lalu gambar, video MP4 (maksimal 20 MB), atau tautan YouTube (pilih salah satu), dan simpan.
3. **Ubah**: klik Ubah, edit, simpan. **Hapus**: klik Hapus dan konfirmasi; gambar dan video ikut terhapus.

### 2.6 Kelola menu dan kategori

1. Buka **Menu**. ![Kelola menu](screenshots/admin-menu.png)
2. **Tambah menu**: nama, kategori, harga (rupiah, bilangan bulat), deskripsi, foto.
3. Sakelar **Tersedia** menandai menu habis; sakelar **Populer** menampilkannya di beranda. Keduanya berubah langsung.
4. **Ubah** untuk mengedit; **Hapus** menyembunyikan menu (riwayat pesanan tetap utuh) dan bisa dipulihkan lewat tab terhapus.
5. Kategori dikelola di bagian Kategori pada halaman yang sama (tambah, ubah nama, hapus bila kosong).

### 2.7 Kesehatan sistem dan alert

1. Buka **Kesehatan sistem** untuk melihat status database, ruang disk, waktu respons, dan peringatan konfigurasi. ![Kesehatan sistem](screenshots/kesehatan-sistem.png)
2. Bila aplikasi mengalami galat serius, banner merah muncul di halaman admin dengan tautan ke halaman ini; log alert tersimpan di `storage/logs/alert-*.log`.

## Bagian 3. Bila terjadi masalah

| Yang terlihat | Penyebab dan tindakan |
|---|---|
| "Masuk dulu untuk melanjutkan" | Sesi habis atau belum login; masuk kembali |
| Halaman 403 | Akun tidak berhak membuka halaman itu (mis. pelanggan membuka halaman admin) |
| Halaman 419 | Halaman terlalu lama terbuka; muat ulang lalu ulangi |
| "Terlalu banyak percobaan" (429) | Tunggu sekitar satu menit |
| "Database tidak dapat dihubungi" (503) | Hubungi admin; MySQL belum berjalan |
| Unggahan ditolak | Pastikan berkas JPG, PNG, atau WEBP dan di bawah 2 MB |
