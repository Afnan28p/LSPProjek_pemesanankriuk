# Prompt untuk Claude Desktop: mengisi Form Pengumpulan Bukti

Cara pakai: buka chat baru di Claude Desktop, lampirkan PDF "Form Pengumpulan Bukti - Proyek Singkat Web Developer", lalu salin SEMUA teks di antara dua garis `=====` di bawah ini sebagai pesan pertama. Setelah itu lampirkan gambar bagian demi bagian sesuai permintaan Claude (aturan Claude Desktop: sekitar 20 berkas per chat, jadi prompt ini dirancang bekerja per bagian).

Semua gambar ada di folder:

```
C:\Perkuliahan Afnan\Semester 7\LSP\Pelatihan\docs\screenshots\bukti\
```

Catatan kejujuran untuk Anda sebelum mengumpulkan:
- Gambar yang memiliki bilah alamat di atasnya (halaman web, phpMyAdmin, GitHub) adalah tangkapan layar halaman asli yang dibungkus bingkai peramban buatan; URL di bilah itu adalah URL asli yang dibuka saat pengambilan.
- Gambar berlatar gelap berjudul "Terminal - keluaran perintah asli" dan gambar kode `KODE-*` adalah render ulang dari keluaran perintah dan isi berkas yang sebenarnya, bukan tangkapan jendela terminal/editor Anda. Bila asesor mensyaratkan jendela terminal asli, jalankan ulang perintahnya sendiri dan ambil screenshot (perintahnya tertulis di judul tiap gambar dan di README bagian Instalasi).
- Gambar GitHub (D1 sampai D3) diambil sebelum 2 commit terbaru di-push; ambil ulang setelah push agar riwayat commit dan README sama dengan lokal.

=====  SALIN MULAI DARI SINI  =====

Kamu adalah asisten saya untuk mengisi dokumen "Form Pengumpulan Bukti - Penilaian Proyek Singkat, Skema Pengembang Web (Web Developer)" (PDF terlampir, 21 halaman, Bagian A sampai D). Saya asesi (peserta uji kompetensi LSP). Dokumen ini akan saya serahkan ke asesor dan menjadi bahan tanya jawab saat demonstrasi, jadi semua isi harus benar, bisa saya jelaskan sendiri, dan hanya berdasarkan fakta proyek di bawah.

## 1. Yang harus kamu hasilkan

Untuk setiap butir pada form (A.1 sampai D.3), hasilkan:
1. **Penjelasan asesi**: 2 sampai 5 kalimat, sudut pandang orang pertama ("Saya ..."), Bahasa Indonesia yang wajar dan lugas, dengan istilah teknis yang saya pahami. Menjawab persis perintah di kotak "Penjelasan asesi" pada form untuk butir itu.
2. **Urutan gambar** yang ditempel di kotak screenshot: nama berkas, urutan, dan satu baris keterangan gambar.
3. **Bahan tanya jawab**: 2 sampai 3 pertanyaan yang mungkin diajukan asesor untuk butir itu beserta jawaban singkat saya (1 sampai 2 kalimat), supaya saya siap saat demonstrasi.

Di akhir, rakit semuanya menjadi satu berkas Word (.docx) yang mengikuti struktur form (judul bagian, kode butir A.1 dan seterusnya, identitas di halaman 1), dengan penjelasan sudah terisi dan di tiap kotak screenshot tertulis nama-nama gambar yang harus ditempel (atau gambarnya langsung disisipkan bila sudah saya lampirkan di chat ini). Nama berkas: `Bukti_<NIM>_AfnanPutraYulianto_Case17.docx`. NIM belum kamu ketahui: tanyakan kepada saya sebelum membuat berkas akhir.

## 2. Cara kerja bertahap

Kerjakan per bagian dalam urutan A, B, C (C-1 sampai C-4), lalu D. Di awal tiap bagian, sebutkan gambar apa saja yang perlu saya lampirkan (nama berkas di tabel pada bagian 4). Setelah saya melampirkan gambarnya:
- lihat isi gambar dan pastikan sesuai dengan butir yang diminta; bila ada gambar yang tidak cocok, kosong, atau tidak terbaca, katakan terus terang dan minta saya mengganti;
- tulis penjelasan yang merujuk pada hal yang benar-benar terlihat di gambar (nama tabel, URL, pesan yang tampil, status);
- jangan lanjut ke bagian berikutnya sebelum saya bilang "lanjut".

Jangan menanyakan hal yang sudah ada di prompt ini. Tanyakan hanya: NIM, nama asesor, dan tanggal uji (bila saya ingin mengisinya sekarang).

## 3. Aturan penulisan (wajib)

- Hanya pakai fakta di bagian 5. Bila ada hal yang tidak tercantum, katakan "tidak ada di data yang saya berikan" dan jangan mengarang nama file, angka, fitur, atau versi.
- Jangan membuat penjelasan terdengar seperti iklan atau tulisan AI: tanpa pembuka basa-basi, tanpa kata "canggih", "solid", "robust", "seamless", "komprehensif", tanpa daftar bertingkat di dalam kotak penjelasan, tanpa emoji.
- Setiap penjelasan harus menyebut sesuatu yang konkret dari proyek saya (nama tabel, kolom, file, route, atau pesan yang tampil).
- Bahasa Indonesia baku tetapi tidak kaku; istilah teknis boleh tetap Inggris (route, controller, migration, middleware, foreign key).
- Bila sebuah butir meminta "jelaskan alur", urutkan dengan tanda panah satu baris, misalnya: route -> controller -> Form Request -> model -> database.
- Panjang penjelasan tidak lebih dari 5 kalimat; bahan tanya jawab ditulis terpisah di bawahnya.

## 4. Identitas halaman 1

| Kolom | Isi |
|---|---|
| Nama Asesi | Afnan Putra Yulianto |
| Nomor & Judul Studi Kasus | Case 17 - Pemesanan Menu Restoran |
| Nama Asesor | (tanyakan saya; boleh dikosongkan) |
| Tanggal Uji | (tanyakan saya; boleh dikosongkan) |
| URL Repository GitHub | https://github.com/Afnan28p/LSPProjek_pemesanankriuk (public) |

## 5. Pemetaan butir form ke gambar

Semua nama berkas berakhiran `.png` dan ada di `docs\screenshots\bukti\`. "Utama" wajib ditempel sesuai urutan; "Tambahan" hanya bila ada ruang atau saya butuh cadangan saat tanya jawab.

### Bagian A. Database (phpMyAdmin, database `lsp`)

| Butir | Utama (urut) | Tambahan |
|---|---|---|
| A.1 Daftar tabel | `A1-daftar-tabel-database-lsp` | - |
| A.2 Struktur tabel ke-1: `pengumuman` | `A2-struktur-tabel-pengumuman` | - |
| A.3 Struktur tabel ke-2: `pesanan` | `A3-struktur-tabel-pesanan` | `A-extra-detail_pesanan-struktur-tabel-detail_pesanan` |
| A.4 Struktur tabel ke-3: `pembayaran` | `A4-struktur-tabel-pembayaran` | `A-extra-users-struktur-tabel-users`, `A-extra-menu-struktur-tabel-menu`, `A-extra-kategori-struktur-tabel-kategori` |
| A.5 Relasi antar tabel | `A5-relasi-designer`, `A5-extra-relation-view-pesanan`, `A5-extra-relation-view-pembayaran` | `A5-extra-relation-view-pengumuman`, `A5-extra-relation-view-menu`, `A5-extra-relation-view-detail_pesanan` |

### Bagian B. Framework dan library

| Butir | Utama (urut) | Tambahan |
|---|---|---|
| B.1 Daftar framework dan library | `B1-a-composer-json-require`, `B1-b-package-json-dependencies`, `B1-c-versi-framework-dan-library-terminal` | - |
| B.2 Instalasi dan menjalankan | `B2-a-terminal-clone-dan-composer-install`, `B2-b-terminal-env-key-migrate-seed-storage-link`, `B2-c-terminal-npm-install-build-dan-serve`, `B2-d-halaman-awal-aplikasi-berjalan-hasil-instalasi-bersih` | `B2-e-halaman-menu-hasil-instalasi-bersih` |

Catatan B.2: pemasangan dilakukan dari nol pada folder bersih `C:\kriyuk-instal\kriyuk` (hasil clone repo), dengan database baru `lsp_instal_uji2` supaya database `lsp` saya tidak tersentuh, dan dijalankan di port 8001. Perintahnya mengikuti README bagian Instalasi.

### Bagian C. Fungsionalitas

| Butir | Utama (urut) | Tambahan |
|---|---|---|
| C.1 Otentikasi (login) | `C1-a-halaman-masuk`, `C1-b-halaman-daftar`, `C1-d-form-login-terisi`, `C1-e-login-berhasil-dashboard-admin`, `C1-c-login-gagal` | `KODE-C1-login-hash-dan-session`, `KODE-C1-login-cek-password-hash` |
| C.2 Otorisasi | `C2-a-menu-admin-kelola-menu`, `C2-b-beranda-pelanggan-budi`, `C2-c-pesanan-saya-pelanggan`, `C2-d-pelanggan-ditolak-403-admin`, `KODE-C2-middleware-role` | `C2-e-tabel-users-kolom-role-dan-status-akun-phpmyadmin`, `KODE-C2-alias-middleware-bootstrap`, `KODE-C2-route-grup-admin`, `KODE-C2-route-grup-admin-2` |
| C.3 Read daftar pengumuman | `C3-a-admin-pengumuman-halaman-1-paginasi`, `C3-b-admin-pengumuman-halaman-2-paginasi` | `C3-c-publik-pengumuman-halaman-1-paginasi`, `C3-d-publik-pengumuman-halaman-2-paginasi`, `C3-e-admin-kelola-menu-halaman-1-paginasi` |
| C.4 Create | `C4-b-form-tambah-pengumuman-terisi`, `C4-c-pesan-sukses-dan-data-baru-di-daftar`, `C4-d-data-baru-di-tabel-pengumuman-phpmyadmin` | `C4-a-form-tambah-pengumuman-kosong`, `KODE-C4-route-resource-pengumuman`, `KODE-C4-controller-store-update-destroy-pengumuman`, `KODE-C4-form-request-validasi-pengumuman` |
| C.5 Update | `C5-a-form-ubah-data-lama`, `C5-b-form-ubah-data-sudah-diedit`, `C5-c-pesan-sukses-data-berubah-di-daftar`, `C5-d-data-berubah-di-tabel-pengumuman-phpmyadmin` | - |
| C.6 Delete | `C6-a-konfirmasi-hapus-pengumuman`, `C6-b-pesan-sukses-dan-daftar-setelah-hapus`, `C6-c-tabel-pengumuman-setelah-hapus-phpmyadmin` | - |
| C.7 Pengajuan pembayaran oleh pelanggan | `C7-c-form-konfirmasi-pembayaran-kosong`, `C7-d-form-konfirmasi-pembayaran-terisi-bukti-diunggah`, `C7-f-status-pembayaran-menunggu-verifikasi-sisi-pelanggan` | `C7-a-keranjang-pelanggan`, `C7-b-checkout-terisi`, `C7-e-status-awal-pesanan-menunggu-verifikasi`, `KODE-C9-bukti-pembayaran-disk-private-dan-policy` |
| C.8 Verifikasi admin (terima/tolak) | `C8-d-admin-daftar-pembayaran-menunggu`, `C8-e-admin-detail-pembayaran-tombol-terima-tolak`, `C8-f-konfirmasi-terima-pembayaran`, `C8-g-pesan-hasil-pembayaran-diterima`, `C8-h-form-tolak-pembayaran-dengan-catatan`, `C8-i-pesan-hasil-pembayaran-ditolak` | `C8-a-admin-detail-pesanan-tombol-terima-tolak`, `C8-b-konfirmasi-terima-pesanan`, `C8-c-pesan-hasil-pesanan-diterima`, `KODE-C8-verifikasi-pembayaran-transaksi` |
| C.9 Hasil verifikasi | `C9-a-status-terbaru-sisi-pelanggan-diterima`, `C9-b-status-pembayaran-ditolak-beserta-catatan-sisi-pelanggan`, `C9-c-kolom-status-tabel-pesanan-phpmyadmin`, `C9-d-kolom-status-tabel-pembayaran-phpmyadmin` | `C7-g-pesanan-2-pembayaran-menunggu` |
| C.10 Alert saat bermasalah | `C10-a-validasi-form-pengumuman-kosong`, `C10-b-validasi-form-pembayaran-nama-dan-bukti-kosong`, `C10-e-banner-alert-error-24-jam-di-admin`, `C10-d-halaman-500-error-aplikasi` | `C10-c-halaman-404`, `C10-f-halaman-kesehatan-sistem-daftar-error` |
| C.11 Multimedia | `C11-a-pengumuman-dengan-video-youtube-dan-gambar`, `C11-b-beranda-banner-dan-gambar-promo`, `C11-c-daftar-menu-halaman-1-paginasi` | `C11-d-daftar-menu-halaman-2-paginasi` |

### Bagian D. Repositori dan dokumentasi

| Butir | Utama (urut) | Tambahan |
|---|---|---|
| D.1 Remote repository | `D1-a-halaman-utama-repository-github` | - |
| D.2 Riwayat commit | `D2-a-riwayat-commit-github-halaman-commits`, `D2-b-git-log-oneline-terminal` | - |
| D.3 README.md | `D3-a-readme-bagian-awal-dan-logo`, `D3-b-readme-spesifikasi-dan-teknologi`, `D3-c-readme-dependensi`, `D3-d-readme-instalasi` | `D3-e-readme-akun-demo` |

Catatan data: pengumuman berjumlah 14 (12 terbit, 2 draf) supaya paginasi terlihat: halaman publik 6 per halaman (2 halaman), halaman admin 10 per halaman (2 halaman). Menu berjumlah 19 (12 per halaman publik, 2 halaman). Pada C.4 sampai C.6 saya menambah pengumuman "Diskon Makan Bareng Akhir Tahun", mengubahnya, lalu menghapusnya, sehingga jumlah kembali 14. Pada C.7 sampai C.9 dipakai dua pesanan uji atas nama akun demo Budi (`KRK-261203-0002` pembayaran diterima, `KRK-261203-0003` pembayaran ditolak). Bukti transfer yang diunggah adalah gambar contoh bertuliskan "CONTOH BUKTI (data uji aplikasi)".

## 6. Fakta proyek (satu-satunya sumber kebenaran)

### Identitas dan teknologi
- Aplikasi: **Kriyuk**, pemesanan menu restoran cepat saji. Studi kasus Case 17, Pemesanan Menu Restoran. Repo: https://github.com/Afnan28p/LSPProjek_pemesanankriuk (public, branch `main`, 72 commit lokal; pesan commit berformat `<tipe>(L<nomor>): <ringkasan>` seperti `feat(L38-fix3): ...`; pengerjaan per langkah L1 sampai L40, redesain R1 dan R2, perbaikan bernama `...-fixN`; catatan tiap langkah ada di `docs/LOG-PENGERJAAN.md`).
- Versi terpasang: PHP 8.3.37, Laravel Framework 13.44.1, MySQL 8.0.30 (Laragon), Node.js 24.11.1, npm 11.6.2, Composer 2.7.4, Vite 8.3.8, Tailwind CSS 4.3.5, Alpine.js 3.17.5, PHPUnit 12.5.45.
- Framework PHP: Laravel (Blade untuk tampilan). Framework CSS: Tailwind CSS v4. Interaksi kecil: Alpine.js. Otentikasi ditulis manual (Auth facade, Hash, session), tanpa Breeze/Jetstream/Fortify/Inertia/Livewire.
- Library composer (runtime): `laravel/framework` 13.44.1, `laravel/tinker` 3.2.0. Dev: `barryvdh/laravel-debugbar` 4.4.5 (melihat query dan waktu, hanya lokal), `phpunit/phpunit` 12.5.45, `fakerphp/faker` 1.24.1, `mockery/mockery` 1.6.15, `nunomaduro/collision` 8.9.6, `laravel/pail` 1.3.0, `laravel/pint` 1.32.3, `laravel/pao` 1.1.6.
- Library npm: runtime `alpinejs` 3.17.5 (keranjang, modal, toast, menu, polling status), `lucide-static` 1.79.0 (ikon SVG), `@fontsource-variable/geist` dan `geist-mono` 5.3.0 dan `@fontsource/lilita-one` 5.3.0 (font lokal, tanpa CDN). Dev: `vite` 8.3.8, `laravel-vite-plugin` 3.2.1, `tailwindcss` 4.3.5, `@tailwindcss/vite` 4.3.5, `concurrently` 10.0.7.
- Pengujian: 733 test otomatis (test fitur dan unit), memakai SQLite di memori; aplikasi memakai MySQL.

### Database `lsp` (MySQL, dibuat lewat migration; ada 15 tabel, 7 tabel aplikasi)
Tabel aplikasi dan fungsinya:
- `users`: akun admin dan pelanggan (kolom `role` admin/pelanggan, `status_akun` menunggu/diterima/ditolak, `no_hp`, `catatan_verifikasi`, `diverifikasi_pada`, `diverifikasi_oleh`).
- `kategori`: kategori menu (nama, slug unik, urutan).
- `menu`: menu makanan dan minuman (`kategori_id`, nama, slug, deskripsi, `harga` int unsigned, `gambar`, `tersedia`, `populer`, `deleted_at` untuk soft delete).
- `pesanan`: pesanan pelanggan (`kode` unik seperti `KRK-261203-0002`, `user_id`, `tipe_layanan`, `catatan`, `total` int unsigned, `status`, `alasan_penolakan`, `diverifikasi_oleh`, `diverifikasi_pada`).
- `detail_pesanan`: isi pesanan (`pesanan_id`, `menu_id` nullable, `nama_menu`, `harga`, `jumlah`, `subtotal`); nama dan harga disalin saat pesan agar riwayat tidak berubah bila menu diubah.
- `pembayaran`: konfirmasi pembayaran (`pesanan_id`, `metode`, `jumlah`, `nama_pengirim`, `bukti` berisi path file, `status` default `menunggu`, `catatan_admin`, `diverifikasi_oleh`, `diverifikasi_pada`).
- `pengumuman`: pengumuman (`judul`, `slug` unik, `ringkasan` varchar 255, `isi` text, `gambar`, `video`, `video_url`, `diterbitkan_pada` nullable (null berarti draf), `user_id` penulis).
Tabel bawaan Laravel: `cache`, `cache_locks`, `failed_jobs`, `jobs`, `job_batches`, `migrations`, `password_reset_tokens`, `sessions` (session disimpan di database).

Primary key semua tabel aplikasi: kolom `id` bigint unsigned auto increment. Alasan tipe data: uang disimpan integer rupiah (tanpa desimal, menghindari galat pembulatan; tampil "Rp 25.000" lewat helper); status disimpan `varchar` lalu dipetakan ke PHP enum di `app/Enums` (mudah ditambah tanpa mengubah skema); teks panjang `text`; waktu `timestamp`; `tinyint(1)` untuk boolean; slug dan kode unik memakai unique index.

Foreign key (sesuai `information_schema` MySQL, semua InnoDB):
- `menu.kategori_id` -> `kategori.id`
- `pesanan.user_id` -> `users.id` (ON DELETE RESTRICT); `pesanan.diverifikasi_oleh` -> `users.id` (ON DELETE SET NULL)
- `detail_pesanan.pesanan_id` -> `pesanan.id`; `detail_pesanan.menu_id` -> `menu.id`
- `pembayaran.pesanan_id` -> `pesanan.id`; `pembayaran.diverifikasi_oleh` -> `users.id`
- `pengumuman.user_id` -> `users.id`
- `users.diverifikasi_oleh` -> `users.id` (relasi ke diri sendiri: admin yang memverifikasi akun)
Jenis relasi: kategori 1-N menu; users 1-N pesanan; pesanan 1-N detail_pesanan; menu 1-N detail_pesanan; pesanan 1-N pembayaran (satu pesanan bisa punya beberapa pembayaran karena pembayaran yang ditolak diunggah ulang); users 1-N pengumuman. Hubungan menu dan pesanan bersifat many-to-many yang dipecah lewat tabel `detail_pesanan`.
Ada juga index tambahan untuk performa (migration `tambah_index_performa`), misalnya pada `pesanan(user_id, status)`, `pesanan(status)`, `pesanan(created_at)`.

### Otentikasi (C.1)
- Halaman `/masuk` (GET form, POST proses) dan `/daftar`. Pendaftaran membuat akun berstatus `menunggu`; admin harus menerima dulu.
- Alur login: route `POST /masuk` -> `MasukController@store` -> `MasukRequest` (validasi email wajib dan format, password wajib; pembatasan 5 percobaan per 60 detik lewat RateLimiter) -> `Hash::check` terhadap password bcrypt di tabel `users` (kolom `password` memakai cast `hashed`, jadi tersimpan sebagai hash, bukan teks asli) -> bila benar dan akun berstatus diterima, `Auth::login()` lalu `session()->regenerate()` untuk mencegah session fixation. Admin diarahkan ke `/admin`, pelanggan ke halaman yang dituju atau `/menu`.
- Email atau kata sandi salah menampilkan pesan yang sama ("Email atau kata sandi tidak sesuai dengan data kami") agar tidak membocorkan email mana yang terdaftar. Akun yang belum diterima atau ditolak tidak mendapat sesi login.
- Logout lewat `POST /keluar` (form + CSRF): sesi di-invalidate dan token CSRF diganti.
- Akun demo (password semuanya `password`): `admin@kriuk.test` (admin), `budi@kriuk.test` (pelanggan diterima), `sari@kriuk.test` (pelanggan), `andi@kriuk.test` (pelanggan ditolak).

### Otorisasi (C.2)
- Dua peran: `admin` dan `pelanggan` (enum `App\Enums\Role`).
- Middleware `auth` (tamu dikirim ke `/masuk`), `akun.diterima` (`PastikanAkunDiterima`: akun yang statusnya bukan diterima dikeluarkan), dan `role:` (`PastikanRole`, alias didaftarkan di `bootstrap/app.php`). Grup rute pelanggan: `['auth', 'akun.diterima', 'role:pelanggan']`; grup rute admin: `['auth', 'akun.diterima', 'role:admin']` dengan prefiks `/admin`.
- Pelanggan yang membuka `/admin` atau `/admin/pengumuman` mendapat halaman 403 "Akses ditolak - Halaman ini hanya untuk admin" (status HTTP 403, bukan redirect). Admin memiliki menu samping berbeda (Dashboard, Akun, Pesanan, Pembayaran, Menu, Pengumuman, Kesehatan sistem) dari pelanggan (Menu, Promo, Pengumuman, Pesanan saya, keranjang).
- Bukti pembayaran hanya bisa dilihat pemilik pesanan atau admin lewat route `GET /pembayaran/{id}/bukti` yang dicek `Gate`/`PembayaranPolicy` (`lihatBukti`); file ada di disk private `storage/app/private`, tidak punya URL publik.

### CRUD Pengumuman (C.3 sampai C.6), modul admin
- Route: `Route::resource('pengumuman', AdminPengumumanController::class)->except('show')` di dalam grup admin, nama route `admin.pengumuman.*` (index, create, store, edit, update, destroy).
- Daftar (Read): `Admin\PengumumanController@index`, urut terbaru, dipaginasi 10 per halaman dengan `paginate()->withQueryString()`, ada pencarian judul. Kolom yang tampil: judul + tanggal, status (Terbit/Draf), media (Gambar/video), aksi Ubah/Hapus/Lihat. Data dari tabel `pengumuman` (penulis dari relasi `users`). Halaman publik `/pengumuman` hanya menampilkan yang sudah terbit (scope `terbit()`: `diterbitkan_pada` tidak null dan sudah lewat), 6 per halaman.
- Create: form `/admin/pengumuman/create` (judul, ringkasan, isi, gambar opsional, file video MP4 atau tautan YouTube opsional, pilihan "Terbitkan sekarang" atau "Simpan sebagai draf"). Alur: `POST /admin/pengumuman` -> `StorePengumumanRequest` (turunan `SimpanPengumumanRequest`; aturan: judul wajib 5-150 karakter, ringkasan wajib 10-255, isi wajib 20-5000, gambar jpg/jpeg/png/webp maksimal 2 MB dengan cek mime ganda, video mp4 maksimal 20 MB, tautan harus youtube.com atau youtu.be, tidak boleh mengisi file video dan tautan sekaligus) -> `Admin\PengumumanController@store` -> kelas `App\Support\SimpanPengumuman` (menyimpan file ke disk `public` dan baris ke model `Pengumuman`, slug dibuat otomatis dari judul) -> redirect ke daftar dengan toast sukses `Pengumuman "..." ditambahkan (terbit).`
- Update: `GET /admin/pengumuman/{id}/edit` memuat model lewat route model binding dan mengisi form dengan data lama (gambar saat ini tampil, bisa dihapus atau diganti); `PUT /admin/pengumuman/{id}` -> `UpdatePengumumanRequest` -> `SimpanPengumuman` -> toast `... diperbarui (terbit).`
- Delete: tombol Hapus membuka modal konfirmasi "Hapus pengumuman ini?" (gambar dan video ikut terhapus permanen), tombol "Ya, hapus" mengirim form `DELETE /admin/pengumuman/{id}` dengan token CSRF (`@method('DELETE')` dan `@csrf`), lalu `SimpanPengumuman::hapus()` dan toast `Pengumuman "..." dihapus.`
- Perlindungan: semua route di balik `auth`, `akun.diterima`, `role:admin`; CSRF pada semua form; output Blade di-escape (isi pengumuman ditampilkan sebagai teks, kode HTML tidak diproses).
- Contoh yang dilakukan pada pengujian bukti: tambah "Diskon Makan Bareng Akhir Tahun" (gambar `promo-qris.png`), ubah judul menjadi "... (diperpanjang)" dan ringkasan menjadi promo diperpanjang sampai 5 Januari 2027, lalu hapus. Jumlah pengumuman: 14 sebelum, 15 sesudah tambah dan ubah, 14 sesudah hapus.

### Proses verifikasi Pembayaran (C.7 sampai C.9)
Alur status pesanan (enum `StatusPesanan`, hanya 8 perpindahan sah, selebihnya ditolak): `menunggu_verifikasi` -> (admin terima) `menunggu_pembayaran` -> (pelanggan unggah bukti) `menunggu_konfirmasi_pembayaran` -> (admin terima pembayaran) `diproses` -> (admin tandai selesai) `selesai`. Cabang: admin menolak pesanan -> `ditolak`; pelanggan membatalkan sebelum membayar -> `dibatalkan`; admin menolak pembayaran -> kembali ke `menunggu_pembayaran` agar pelanggan mengunggah ulang. Status pembayaran (enum `StatusPembayaran`): `menunggu`, `diterima`, `ditolak`.
- Pengajuan pelanggan (C.7): pelanggan memasukkan menu ke keranjang (session), checkout (pilih makan di tempat atau bawa pulang, catatan) sehingga terbentuk `pesanan` berstatus `menunggu_verifikasi` beserta `detail_pesanan` (dibuat dalam transaksi oleh `BuatPesanan`). Setelah admin menerima pesanan, pelanggan membuka `/pesanan/{kode}/bayar`, memilih metode (transfer bank, QRIS, e-wallet), mengisi nama pengirim, jumlah (harus sama dengan total), dan mengunggah bukti (jpg/jpeg/png/webp, maksimal 2 MB; `BayarRequest`). Alur: `POST /pesanan/{kode}/bayar` -> `BayarRequest` -> `PembayaranController@store` -> `BayarPesanan` -> baris baru di `pembayaran` berstatus `menunggu`, file disimpan di disk private `storage/app/private/bukti-pembayaran/...`, pesanan menjadi `menunggu_konfirmasi_pembayaran`. Di sisi pelanggan tampil toast "Bukti pembayaran terkirim. Admin akan memeriksanya." dan badge "Menunggu konfirmasi pembayaran" serta "Menunggu verifikasi".
- Verifikasi admin (C.8): halaman `/admin/pembayaran` memiliki tab Menunggu/Diterima/Ditolak dengan jumlahnya, pencarian, tombol Terima, Tolak, Periksa. Halaman detail `/admin/pembayaran/{id}` menampilkan bukti, metode, nama pengirim, jumlah dibayar dibanding total, dan data pesanan. Terima: modal konfirmasi "Ya, terima" -> `POST /admin/pembayaran/{id}/terima` -> `VerifikasiPembayaran::terima` -> toast "Pembayaran pesanan KRK-... diterima. Pesanan sekarang diproses." Tolak: modal dengan kolom "Catatan penolakan" wajib (`TolakPembayaranRequest`) -> `VerifikasiPembayaran::tolak`. Keduanya dalam satu `DB::transaction` yang mengunci baris pembayaran dan pesanan (`lockForUpdate`) dan memeriksa ulang status, sehingga dua admin tidak bisa memproses hal yang sama dua kali dan tidak ada keadaan setengah berubah.
- Perubahan di database (C.9): pembayaran diterima -> `pembayaran.status` = `diterima`, `diverifikasi_oleh` = id admin, `diverifikasi_pada` terisi, dan `pesanan.status` = `diproses`. Pembayaran ditolak -> `pembayaran.status` = `ditolak`, `catatan_admin` terisi, dan `pesanan.status` kembali `menunggu_pembayaran`. Pelanggan melihat hasilnya di `/pesanan/{kode}` (linimasa, badge status, halaman diperbarui otomatis lewat polling) dan pada form pembayaran tampil catatan penolakan di atas form unggah ulang. Tombol notifikasi peramban bersifat opsional.
- Data bukti: pesanan `KRK-261203-0002` pembayaran `Rp 80.000` diterima oleh Admin Kriuk, pesanan menjadi Diproses; pesanan `KRK-261203-0003` pembayaran ditolak dengan catatan "Foto bukti kurang jelas, mohon unggah ulang bukti transfer."

### Alert saat aplikasi bermasalah (C.10)
- Validasi form: setiap form memakai Form Request dengan pesan Bahasa Indonesia; pesan tampil dalam kotak merah "Ada N isian yang perlu diperbaiki" berisi daftar yang bisa diklik, dan di bawah tiap kolom. Contoh pada bukti: form tambah pengumuman dikirim kosong menghasilkan "Judul wajib diisi.", "Ringkasan wajib diisi.", "Isi pengumuman wajib diisi."; form pembayaran tanpa nama pengirim dan tanpa bukti ditolak; login gagal menampilkan "Email atau kata sandi tidak sesuai dengan data kami."
- Toast sukses/gagal untuk setiap aksi (komponen Alpine `window.toast`).
- Halaman error khusus (403, 404, 419, 429, 500, 503 saat database mati) tanpa stack trace, ber-Bahasa Indonesia. Galat serius (exception yang di-report) ditulis satu baris ke log khusus `storage/logs/alert-<tanggal>.log` (channel `alert`, simpan 14 hari) dan memunculkan banner merah "Terjadi N error dalam 24 jam terakhir - lihat Kesehatan sistem" di semua halaman admin; email peringatan dibatasi paling banyak tiap 10 menit. Halaman `/admin/kesehatan` menampilkan status database, disk, waktu respons, dan peringatan konfigurasi. Untuk demo ada route lokal `/_uji-error` (hanya admin, hanya lingkungan local) yang melempar RuntimeException buatan; hasilnya halaman 500 dan banner. Setelah screenshot, baris log uji itu saya hapus supaya banner tidak menempel di dashboard.

### Multimedia (C.11)
- Gambar menu: kolom `menu.gambar` berisi path di disk `public` (`storage/app/public/menu`) dan ditampilkan lewat `php artisan storage:link` (URL `/storage/...`), 19 menu berfoto, kartu bergambar dengan `loading="lazy"`.
- Gambar pengumuman: diunggah admin (jpg/png/webp maks 2 MB) ke disk `public`; gambar bawaan seeder ada di `public/images/promo/` (jalur `images/...`); gambar banner beranda tersedia dalam WebP dan JPG.
- Video: dua cara pada pengumuman, unggah MP4 (maks 20 MB, tampil dengan elemen `<video controls>`) atau tautan YouTube yang divalidasi lalu disematkan lewat `youtube-nocookie.com/embed/<id>` (contoh: pengumuman "Jam buka selama libur akhir tahun" memuat gambar dan video YouTube).
- Logo memakai `<picture>` WebP dengan cadangan PNG (versi terang dan gelap). Ikon memakai SVG Lucide, bukan emoji. Font Geist dan Lilita One dilayani lokal.

### Paginasi (bila ditanya)
`paginate()->withQueryString()` pada semua daftar: pengumuman publik 6 per halaman, menu publik 12, pesanan pelanggan 10, serta daftar admin (pengumuman, menu, akun, pesanan, pembayaran) 10 per halaman. Tampilan paginasi memakai view kustom `resources/views/pagination` ("Menampilkan 1 sampai 10 dari 14 hasil", tombol Sebelumnya, nomor halaman, Berikutnya). Daftar memakai eager loading (`with`) agar tidak ada N+1.

### Instalasi (B.2), ringkas dari README
1. `git clone <url> kriyuk` lalu `cd kriyuk`
2. Buat database kosong `lsp` (`mysql -u root -e "CREATE DATABASE lsp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"`)
3. `composer install`, `copy .env.example .env`, `php artisan key:generate`
4. Periksa `.env` (bawaan cocok dengan Laragon: MySQL 127.0.0.1:3306, database `lsp`, user `root`, tanpa password)
5. `php artisan migrate --seed` (membuat tabel dan data demo), `php artisan storage:link`
6. `npm install`, `npm run build`
7. Buka lewat Laragon (`http://kriuk.test`) atau `php artisan serve` lalu `http://127.0.0.1:8000`
Kebutuhan: PHP 8.3+ (ekstensi pdo_mysql, mbstring, openssl, fileinfo, ctype, gd, intl, zip), Composer 2, MySQL 8, Node 20+, Git.

### Repositori dan dokumentasi (Bagian D)
- Repo GitHub public `Afnan28p/LSPProjek_pemesanankriuk`, branch `main`, lisensi MIT, 1 kontributor. Struktur: `app`, `bootstrap`, `config`, `database`, `docs`, `lang`, `public`, `resources`, `routes`, `storage`, `tests`, `.env.example`.
- Pengelolaan perubahan: satu commit per langkah kerja (72 commit sejak 25 November 2026), pesan commit Bahasa Indonesia berformat `<tipe>(L<nomor>): <ringkasan>` dengan tipe feat, fix, style, refactor, test, docs, chore; perbaikan di tengah langkah diberi sufiks `-fixN`; satu branch `main`; catatan tiap langkah (tujuan, perintah, file, hasil test, commit) di `docs/LOG-PENGERJAAN.md`. Push ke GitHub hanya setelah saya setujui.
- README.md memuat: logo dan ringkasan proyek, tabel pengembang dan teknologi, daftar isi, screenshot (pelanggan, ponsel, admin), fitur per aktor, ruang lingkup soal, spesifikasi dan versi, dependensi dan alasan pemakaiannya (composer dan npm), kebutuhan sistem, langkah instalasi (Laragon dan `php artisan serve`), perintah berguna, akun demo, struktur folder, skema database, alur status pesanan, daftar route, cara menjalankan test, keamanan dan penanganan error, daftar dokumentasi lain (ERD, alur status, audit, UAT, pengujian, panduan pengguna, dll di `docs/`), lisensi dan kredit.

### Fitur lengkap (bila ditanya cakupan)
Pelanggan: daftar akun, lihat status pendaftaran, login, pesan menu, lihat status pesanan, konfirmasi pembayaran (upload bukti), lihat pengumuman. Admin: login, verifikasi pendaftaran akun, verifikasi pesanan, verifikasi pembayaran, kelola pengumuman (tambah/ubah/hapus), ditambah kelola menu (CRUD), dashboard ringkasan, kesehatan sistem.

## 7. Format jawabanmu untuk tiap butir

```
### <kode butir> <judul butir>
Gambar (urut):
1. <nama berkas> - <keterangan satu baris>
2. ...

Penjelasan asesi:
<2 sampai 5 kalimat>

Bahan tanya jawab:
- T: ...  J: ...
- T: ...  J: ...
```

## 8. Mulai sekarang

Balas singkat: (a) konfirmasi bahwa kamu sudah membaca form PDF dan semua fakta di atas, (b) tanyakan NIM saya, (c) sebutkan gambar yang perlu saya lampirkan untuk Bagian A (A.1 sampai A.5, total 5 gambar utama), lalu tunggu lampiran saya.

=====  SALIN SAMPAI SINI  =====
