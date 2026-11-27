# Manajemen proyek Kriuk

Ringkasan cara proyek direncanakan, dikerjakan, dijaga mutunya, dan dikelola di Git. Rincian tiap langkah ada di [LOG-PENGERJAAN.md](LOG-PENGERJAAN.md).

## 1. Ruang lingkup

**Tujuan:** aplikasi web pemesanan menu restoran cepat saji untuk uji kompetensi LSP skema Pengembang Web, Case 17 (Pemesanan Menu Restoran), yang bisa didemokan dan dipertanggungjawabkan kodenya oleh pemiliknya.

**Dalam ruang lingkup**

| Aktor | Use case |
|---|---|
| Pelanggan | Daftar akun; melihat status pendaftaran; login; memesan menu; melihat status pesanan; konfirmasi pembayaran (upload bukti); melihat pengumuman |
| Admin | Login; verifikasi pendaftaran akun; verifikasi pesanan; verifikasi pembayaran; kelola pengumuman (tambah, ubah, hapus) |
| Tambahan | Kelola menu dan kategori (CRUD), dashboard ringkasan, kesehatan sistem |

Butir wajib dari soal: Laravel; MySQL minimal 3 tabel; framework CSS (Tailwind); library eksternal bila perlu; otentikasi dan otorisasi; CRUD; alert saat aplikasi bermasalah; multimedia (gambar dan video); GitHub; README.md.

**Di luar ruang lingkup:** integrasi gateway pembayaran sungguhan, pengiriman email atau notifikasi ke pelanggan, aplikasi seluler, banyak cabang restoran, laporan keuangan, multi-bahasa. Beberapa dibahas sebagai rencana di [SKALABILITAS.md](SKALABILITAS.md) dan [ANALISIS-DAMPAK.md](ANALISIS-DAMPAK.md).

**Batasan dan asumsi:** teknologi dikunci (Laravel, Blade, Vite, Tailwind v4, Alpine.js, MySQL di Laragon, otentikasi manual tanpa paket otentikasi); satu pengembang; semua UI dan istilah domain berbahasa Indonesia; kode harus sederhana agar mudah dijelaskan; aturan keselamatan kerja (tanpa `migrate:fresh` tanpa izin, tanpa push tanpa izin, tanpa dependensi baru tanpa alasan).

**Kriteria selesai:** semua use case berjalan, seluruh test lulus, audit keamanan, performa, dan tampilan selesai, dokumentasi lengkap, dan data demo dapat dibangun ulang dari nol.

## 2. Struktur pemecahan pekerjaan (WBS) per fase

Pekerjaan dibagi menjadi fase A sampai J; tiap langkah bernomor, dikerjakan satu per satu, dan menghasilkan satu commit.

| Fase | Langkah | Paket pekerjaan | Hasil utama |
|---|---|---|---|
| A. Persiapan | 0.1 sampai 0.3 | Folder proyek, aturan kerja AI, repositori referensi desain | Lingkungan siap (manual, di luar repositori) |
| B. Fondasi | 1 sampai 5 | Cek lingkungan; proyek Laravel; koneksi database `lsp`; lokalisasi Indonesia dan storage; Git, CLAUDE.md, log | Proyek berjalan, `docs/LOG-PENGERJAAN.md` |
| C. Sistem desain | 6 sampai 9 | Token warna dan font Geist; komponen Blade dasar; layout, navigasi, toast, modal; halaman katalog desain dan review | `docs/DESAIN.md`, komponen `x-*` |
| D. Database | 10 sampai 14 | Enum status; migration 7 tabel; model dan relasi; seeder dan factory; ERD dan kamus data | `docs/ERD.md`, data demo |
| E. Otentikasi dan otorisasi | 15 sampai 18 | Daftar dan cek status; login dan logout; middleware, policy, profil; admin verifikasi akun | Akses berperan |
| F. Sisi pelanggan | 19 sampai 25 | Beranda dengan video; katalog menu; keranjang; checkout; pesanan saya dan status real-time; konfirmasi pembayaran; pengumuman | Alur pemesanan lengkap |
| G. Sisi admin | 26 sampai 30 | Dashboard SQL; verifikasi pesanan; verifikasi pembayaran; CRUD pengumuman; CRUD menu dan kategori | Panel admin |
| H. Alert dan monitoring | 31 sampai 33 | Halaman error dan exception; alert notification admin; kesehatan sistem dan debugging | `docs/DEBUGGING.md` |
| I. Kualitas | 34 sampai 37 | Test seluruh use case; audit keamanan dan performa; audit tampilan; dokumen UAT | `docs/PENGUJIAN.md`, `docs/AUDIT.md`, `docs/UAT.md` |
| J. Dokumentasi dan rilis | 38 sampai 41 | README; dokumen pendukung; push ke GitHub; bahan demo dan tanya-jawab | `README.md`, dokumen ini dan sejenisnya |

## 3. Timeline

Seluruh pengerjaan kode berlangsung pada **25 November 2026** (jam WIB, berdasarkan waktu commit), dari commit pertama 12:15 sampai commit Langkah 38 pukul 22:25; langkah 39 sampai 41 menyusul. Fase A dilakukan manual sebelum commit pertama.

| Fase | Langkah | Jumlah commit | Mulai (commit pertama) | Selesai (commit terakhir) |
|---|---|---|---|---|
| A. Persiapan | 0.1 sampai 0.3 | 0 (manual) | - | - |
| B. Fondasi | 1 sampai 5 | 2 | 12:15 | 12:15 |
| C. Sistem desain | 6 sampai 9 | 4 | 12:20 | 12:51 |
| D. Database | 10 sampai 14 | 5 | 12:54 | 13:17 |
| E. Otentikasi | 15 sampai 18 | 4 | 13:32 | 14:16 |
| F. Pelanggan | 19 sampai 25 | 7 | 14:25 | 15:41 |
| G. Admin | 26 sampai 30 | 5 | 15:54 | 19:59 |
| H. Alert dan monitoring | 31 sampai 33 | 3 | 20:16 | 20:46 |
| I. Kualitas | 34 sampai 37 | 4 | 20:58 | 22:20 |
| J. Rilis | 38 sampai 41 | 1 (sejauh ini) | 22:25 | berlanjut |

Catatan: langkah 2 sampai 4 digabung dalam satu commit karena kecil; langkah 1 hanya pengecekan dan tidak menghasilkan perubahan. Ada jeda antara 15:54 dan 19:23 (sebelum Langkah 27).

## 4. Manajemen kualitas

| Praktik | Penerapan | Bukti |
|---|---|---|
| Pengujian otomatis | PHPUnit 12 dengan SQLite di memori; test per fitur ditulis bersama fitur; di akhir tiap langkah `php artisan test` wajib lulus | 727 test, 3.267 assertion, 0 gagal ([PENGUJIAN.md](PENGUJIAN.md)) |
| Pemetaan use case ke test | Tabel 8 use case pelanggan dan 8 admin dengan nama test; dua pemeriksaan struktural (middleware admin, CSRF) | `tests/Feature/AlurLengkapTest.php` |
| Build front-end | `npm run build` wajib berhasil bila ada perubahan tampilan | Log tiap langkah |
| Review desain | Katalog `/_desain`, kontras AA dihitung dari warna terrender, penjelajahan keyboard | [DESAIN.md](DESAIN.md) bagian review |
| Audit keamanan | 10 aspek (mass assignment, middleware, CSRF, XSS, SQL injection, upload, file private, rate limit, debug, hashing) dengan perbaikan dan test | [AUDIT.md](AUDIT.md) bagian 1; `AuditKeamananTest` |
| Audit performa | Jumlah query dan waktu 13 halaman, EXPLAIN, indeks | [AUDIT.md](AUDIT.md) bagian 2 |
| Audit tampilan | 30 halaman x 3 lebar x 2 tema: overflow, target sentuh, kontras, fokus | [AUDIT.md](AUDIT.md) bagian 4 |
| Pengujian pengguna | Dokumen UAT berisi 23 skenario dan 12 skenario negatif | [UAT.md](UAT.md) |
| Uji di lingkungan nyata | Fitur yang bergantung MySQL (kunci baris, MySQL mati) dan tampilan diuji di browser (Chrome headless) terhadap database `lsp` | Catatan Langkah 27, 31, 33, 36 |
| Konvensi kode | Controller tipis, validasi di Form Request, aturan bisnis di kelas kecil, transaksi untuk multi-tabel, eager loading dan pagination di semua daftar, komentar hanya untuk "kenapa" | CLAUDE.md |
| Pengelolaan risiko | Larangan `migrate:fresh`, push, dan dependensi baru tanpa izin; `migrate:fresh` pada Langkah 37 dijalankan hanya setelah izin tertulis | CLAUDE.md, log Langkah 37 |
| Definisi selesai tiap langkah | Test dan build lulus, entri log, commit berformat, laporan lima bagian | Format di CLAUDE.md |

Siklus tiap langkah: baca ruang lingkup langkah, kerjakan hanya langkah itu, uji, catat di log, commit, laporkan (termasuk yang sengaja tidak dikerjakan). Bug yang ditemukan di tengah langkah dicatat sebagai sub-langkah (misalnya `L21-fix1`).

## 5. Penggunaan Git

**Aturan:** satu commit per langkah (kecuali sub-langkah perbaikan), cabang `main`, pesan `<tipe>(L<nomor>): <ringkasan Bahasa Indonesia>` dengan tipe `feat`, `fix`, `style`, `refactor`, `test`, `docs`, `chore`; tanpa emoji; push hanya dengan izin; berkas rahasia (`.env`) dan hasil build tidak di-commit.

Total 35 commit sampai Langkah 38 (diambil dari `git log`).

### Ringkasan `git log` per fase

| Fase | Commit (hash: pesan) |
|---|---|
| B | `18be317` chore(L2-L4): proyek Laravel, koneksi database lsp, dan lokalisasi Indonesia; `3211d92` docs(L5): CLAUDE.md, gitignore, dan log pengerjaan |
| C | `9f73989` style(L6): token desain, font Geist, dan utility CSS; `aa73805` style(L7): komponen Blade dasar; `74f0580` style(L8): layout, navigasi, toast, dan modal; `3366f18` style(L9): review dan perbaikan sistem desain |
| D | `34c8df4` feat(L10): enum status dan aturan transisi pesanan; `340d96d` feat(L11): migration tabel aplikasi; `fab6aeb` feat(L12): model Eloquent dan relasi; `be1be25` feat(L13): seeder dan factory data contoh; `14ae0e6` docs(L14): ERD dan kamus data |
| E | `8f4630c` feat(L15): pendaftaran akun dan cek status pendaftaran; `bbb3875` feat(L16): login dan logout; `6e0a490` feat(L17): middleware role, policy, dan profil; `6a8d622` feat(L18): admin verifikasi pendaftaran akun |
| F | `d37014c` feat(L19): beranda dengan video hero; `bc7189b` feat(L20): katalog menu dengan filter dan pencarian; `e86406e` feat(L21): keranjang belanja; `b8382d7` feat(L22): checkout dan pembuatan pesanan; `56d0f46` feat(L23): pesanan saya dan status real-time; `113829e` feat(L24): konfirmasi pembayaran dengan upload bukti; `ad36d7a` feat(L25): halaman pengumuman |
| G | `4a27d58` feat(L26): dashboard admin dengan query SQL; `fe28a3c` feat(L27): admin verifikasi pesanan; `9436ad8` feat(L28): admin verifikasi pembayaran; `3d7a0bd` feat(L29): CRUD pengumuman dengan gambar dan video; `cc6cbb2` feat(L30): CRUD menu dan kategori |
| H | `ddd7b02` feat(L31): halaman error dan penanganan exception; `aa6e21d` feat(L32): alert notification untuk admin; `56ee5ea` feat(L33): kesehatan sistem dan perangkat debugging |
| I | `bd9ec7a` test(L34): cakupan test semua use case; `db29a55` fix(L35): perbaikan hasil audit keamanan dan performa; `d63e438` style(L36): perbaikan hasil audit tampilan; `94fba64` docs(L37): dokumen UAT |
| J | `a1b2360` docs(L38): README lengkap; commit Langkah 39 (dokumen ini) |

### Komposisi commit menurut tipe

Hitung ulang kapan saja dengan:

```bash
git log --format=%s | cut -d'(' -f1 | sort | uniq -c | sort -rn
git log --oneline --reverse
```

Tipe yang dipakai: `feat` untuk fitur, `style` untuk tampilan dan sistem desain, `docs` untuk dokumentasi, `test` untuk pengujian, `fix` untuk perbaikan hasil audit, `chore` untuk persiapan proyek.

## 6. Dokumen proyek

| Dokumen | Fungsi |
|---|---|
| [README.md](../README.md) | Gambaran, instalasi, spesifikasi |
| [LOG-PENGERJAAN.md](LOG-PENGERJAAN.md) | Catatan setiap langkah |
| [ERD.md](ERD.md), [ALUR-STATUS.md](ALUR-STATUS.md) | Desain data dan alur |
| [DESAIN.md](DESAIN.md) | Sistem desain |
| [PENGUJIAN.md](PENGUJIAN.md), [UAT.md](UAT.md), [AUDIT.md](AUDIT.md) | Kualitas |
| [DEBUGGING.md](DEBUGGING.md) | Penanganan error dan debugging |
| [PANDUAN-PENGGUNA.md](PANDUAN-PENGGUNA.md) | Petunjuk pengguna |
| [CUTOVER.md](CUTOVER.md) | Rencana pemindahan ke produksi |
| [ANALISIS-DAMPAK.md](ANALISIS-DAMPAK.md), [SKALABILITAS.md](SKALABILITAS.md) | Perubahan dan pertumbuhan |
| [PEMETAAN-UNIT-KOMPETENSI.md](PEMETAAN-UNIT-KOMPETENSI.md) | Bukti terhadap unit kompetensi |
