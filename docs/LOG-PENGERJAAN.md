# Log pengerjaan aplikasi Kriuk

Dokumen ini mencatat setiap langkah pengerjaan aplikasi Kriuk, aplikasi pemesanan menu restoran cepat saji untuk uji kompetensi LSP skema Pengembang Web (Case 17). Satu entri ditulis per langkah: tujuan, yang dikerjakan, perintah penting, hasil verifikasi, commit, dan screenshot yang perlu diambil. Semua waktu dalam WIB.

## Langkah 1 – Cek lingkungan
- Tanggal: 25 November 2026 (sebelum 11:52 WIB)
- Tujuan: Memastikan Laragon, PHP, Composer, Node, Git, dan MySQL siap untuk proyek Laravel.
- Yang dikerjakan:
  - Cek versi PHP, ekstensi, Composer, Node, npm, Git, dan MySQL, serta akses database `lsp`.
  - Temuan awal: PHP 8.1.10 terlalu rendah untuk Laravel 13 (butuh PHP 8.3+), ekstensi `zip` mati, dan `php`, `composer`, `mysql` belum ada di PATH.
  - Perbaikan: PHP diganti ke 8.3.37, error `libssh2` pada Apache diatasi dengan mengganti `libssh2.dll` Apache, ekstensi `zip` diaktifkan di `php.ini`, Composer diperbarui, Laragon ditambahkan ke PATH.
  - Database `lsp` ternyata kosong (0 tabel), sehingga tidak ada yang perlu diputuskan.
- Perintah penting yang dijalankan: `php -v`, `php -m`, `composer -V`, `node -v`, `npm -v`, `git --version`, `mysql --version`, `SHOW TABLES FROM lsp;`, `composer self-update`
- File dibuat/diubah: di luar proyek: `php.ini` PHP 8.3.37 (`extension=zip`) dan `libssh2.dll` Apache Laragon.
- Hasil verifikasi: PHP 8.3.37, Composer 2.x, Node v24.11.1, npm 11.6.2, Git 2.55, MySQL 8.0.30; ekstensi pdo_mysql, mbstring, openssl, fileinfo, gd, zip, intl aktif; database `lsp` bisa diakses dengan user root tanpa password.
- Commit: tidak ada (belum ada repositori git)
- Catatan & risiko: Composer yang terpakai di PATH adalah 2.7.4 dari ComposerSetup; cukup untuk proyek ini.
- Screenshot: L1-S1-prompt, L1-S2-laporan, L1-S3-log; khusus: tabel hasil cek lingkungan dan `php -v` setelah perbaikan.

## Langkah 2 – Buat proyek Laravel
- Tanggal: 25 November 2026 (sebelum 11:52 WIB)
- Tujuan: Membuat kerangka proyek Laravel dengan Blade, Vite, dan Tailwind CSS v4, tanpa starter kit.
- Yang dikerjakan:
  - Membuat proyek Laravel 13.44.1 di folder kerja ini (bukan di `C:\laragon\www`, jadi `kriuk.test` tidak otomatis tersedia; alamat memakai `http://localhost:8000` lewat `php artisan serve`).
  - Mengubah `.env`: `APP_NAME="Kriuk"` dan `APP_URL=http://localhost:8000`.
  - Menjalankan `npm install` dan `npm run build`.
- Perintah penting yang dijalankan: `composer create-project laravel/laravel .`, `npm install`, `npm run build`, `php artisan about`
- File dibuat/diubah: seluruh kerangka Laravel, `.env`
- Hasil verifikasi: `npm run build` sukses; `php artisan about` menampilkan Laravel 13.44.1, PHP 8.3.37, environment local.
- Commit: chore(L2-L4): proyek Laravel, koneksi database lsp, dan lokalisasi Indonesia (digabung karena sudah tercampur sebelum git dibuat)
- Catatan & risiko: Halaman welcome sempat 500 karena session `database` masih memakai SQLite yang drivernya tidak aktif; teratasi setelah Langkah 3.
- Screenshot: L2-S1-prompt, L2-S2-laporan, L2-S3-log; khusus: A – output `php artisan about`, B – halaman welcome di `http://localhost:8000`, C – struktur folder di Explorer VS Code.

## Langkah 3 – Hubungkan ke database `lsp`
- Tanggal: 25 November 2026 (sebelum 11:52 WIB)
- Tujuan: Menghubungkan aplikasi ke MySQL `lsp` dan membuat tabel bawaan Laravel.
- Yang dikerjakan:
  - Mengubah `.env` dan `.env.example`: `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=lsp`, `DB_USERNAME=root`, `DB_PASSWORD=` (kosong).
  - Memastikan `lsp` kosong sebelum migrasi, lalu menjalankan `php artisan migrate`.
- Perintah penting yang dijalankan: `php artisan db:show`, `php artisan migrate`, `php artisan migrate:status`
- File dibuat/diubah: `.env`, `.env.example`
- Hasil verifikasi: tiga migrasi bawaan berstatus Ran; database `lsp` berisi 9 tabel (`cache`, `cache_locks`, `failed_jobs`, `job_batches`, `jobs`, `migrations`, `password_reset_tokens`, `sessions`, `users`).
- Commit: chore(L2-L4): proyek Laravel, koneksi database lsp, dan lokalisasi Indonesia
- Catatan & risiko: `db:show` di Laravel 13 ini ikut menampilkan tabel database lain (`dbkerupuk`); data di sana tidak disentuh. Perintah destruktif tidak dijalankan.
- Screenshot: L3-S1-prompt, L3-S2-laporan, L3-S3-log; khusus: `php artisan migrate:status` dan daftar tabel `lsp` di phpMyAdmin/HeidiSQL.

## Langkah 4 – Lokalisasi dan penyimpanan file
- Tanggal: 25 November 2026, 11:52 WIB
- Tujuan: Mengatur aplikasi berbahasa Indonesia, berzona waktu Jakarta, dan menyiapkan symlink penyimpanan publik.
- Yang dikerjakan:
  - `.env` dan `.env.example`: `APP_LOCALE=id`, `APP_FAKER_LOCALE=id_ID`; timezone diatur `Asia/Jakarta` di `config/app.php` karena Laravel 13 tidak punya `APP_TIMEZONE`.
  - `php artisan lang:publish`, lalu membuat `lang/id/validation.php`, `auth.php`, `passwords.php`, `pagination.php` beserta terjemahan atribut umum (nama, kata sandi, email, nomor HP).
  - `Carbon::setLocale('id')` di `AppServiceProvider`.
  - `php artisan storage:link`.
- Perintah penting yang dijalankan: `php artisan lang:publish`, `php artisan storage:link`, `php artisan tinker --execute=...`
- File dibuat/diubah: `.env`, `.env.example`, `config/app.php`, `app/Providers/AppServiceProvider.php`, `lang/en/*`, `lang/id/*`
- Hasil verifikasi: tinker menampilkan "email wajib diisi.", "kata sandi harus terdiri dari minimal 8 karakter.", dan tanggal "Rabu, 25 November 2026 11:52".
- Commit: chore(L2-L4): proyek Laravel, koneksi database lsp, dan lokalisasi Indonesia
- Catatan & risiko: pesan validasi diawali huruf kecil karena nama atribut berada di awal kalimat (perilaku standar Laravel).
- Screenshot: L4-S1-prompt, L4-S2-laporan, L4-S3-log; khusus: output tinker (pesan validasi dan tanggal Indonesia).

## Langkah 5 – Git, CLAUDE.md, dan log pengerjaan
- Tanggal: 25 November 2026
- Tujuan: Menyiapkan version control dan aturan kerja proyek.
- Yang dikerjakan:
  - Membuat `docs/`, `docs/screenshots/proses/` (dengan `.gitkeep`), dan dokumen log ini.
  - Menulis ulang `CLAUDE.md` sesuai aturan proyek; baris `@AGENTS.md` ditaruh di paling atas karena `AGENTS.md` ada di root.
  - Menambah `/_referensi` dan `/.claude/settings.local.json` ke `.gitignore`; `.env` dan `*.log` sudah ter-ignore.
  - `git init -b main` dan commit bertahap.
- Perintah penting yang dijalankan: `git init -b main`, `git add`, `git commit`, `git log --oneline`, `git status`
- File dibuat/diubah: `CLAUDE.md`, `.gitignore`, `docs/LOG-PENGERJAAN.md`, `docs/screenshots/proses/.gitkeep`
- Hasil verifikasi: lihat `git log --oneline` dan `git status` (working tree bersih setelah commit).
- Commit: docs(L5): CLAUDE.md, gitignore, dan log pengerjaan
- Catatan & risiko: tidak ada push ke GitHub (dilakukan di langkah terakhir). Perubahan Langkah 3 dan 4 sudah tercampur di working tree sebelum git dibuat, sehingga Langkah 2 sampai 4 digabung dalam satu commit chore(L2-L4).
- Screenshot: L5-S1-prompt, L5-S2-laporan, L5-S3-log; khusus: A – isi `CLAUDE.md` di VS Code, B – output `git log --oneline`, C – preview `docs/LOG-PENGERJAAN.md`.

## Langkah 6 – Token warna, font, dan utility CSS
- Tanggal: 25 November 2026
- Tujuan: Menyiapkan fondasi visual (token warna terang/gelap, font lokal Geist, utility CSS, dark mode) tanpa komponen.
- Yang dikerjakan:
  - Menjalankan perintah Langkah 0.3 (clone repo referensi ke `_referensi/chanhdai.com`, ter-ignore Git) karena belum dikerjakan; hanya `src/styles/globals.css` yang dibaca.
  - Memasang font lokal `@fontsource-variable/geist` dan `@fontsource-variable/geist-mono` (nama paket sesuai prompt).
  - `resources/css/app.css`: token light dan dark (nilai oklch dari acuan), tambahan `--brand`, `--brand-foreground`, `--warning`, pemetaan `@theme inline`, `@custom-variant dark`, utility screen-line, diagonal-stripes, dot-grid, stripe-divider, step, link-underline, code-inline, selection terbalik, dan `prefers-reduced-motion`.
  - Partial `partials/theme-script` yang membaca `localStorage` kunci `tema` dan memasang class `.dark` sebelum render.
  - Halaman welcome diganti halaman uji sementara (swatch token, contoh font, contoh utility, tombol tema).
  - `docs/DESAIN.md` bagian 1: tabel token, aturan aksen brand, tipografi, larangan anti AI slop.
- Perintah penting yang dijalankan: `git clone --depth 1 https://github.com/ncdai/chanhdai.com.git _referensi/chanhdai.com`, `npm i @fontsource-variable/geist @fontsource-variable/geist-mono`, `npm run build`
- File dibuat/diubah: `resources/css/app.css`, `resources/views/welcome.blade.php`, `resources/views/partials/theme-script.blade.php`, `docs/DESAIN.md`, `package.json`, `package-lock.json`
- Hasil verifikasi: `npm run build` sukses; semua utility dan token ada di CSS hasil build; halaman `/` membalas HTTP 200 lewat `php artisan serve`. Tampilan light/dark perlu dicek manual di browser (belum diuji secara visual oleh Claude).
- Commit: style(L6): token desain, font Geist, dan utility CSS
- Catatan & risiko: Dependency baru hanya dua paket font (alasan: font lokal agar bisa offline). `html { overflow-x: clip }` ditambahkan karena garis `screen-line-*` sengaja melebihi lebar layar. Folder `_referensi/` dihapus setelah Fase C selesai. Tidak ada tes PHP yang dijalankan (belum ada test).
- Screenshot: L6-S1-prompt, L6-S2-laporan, L6-S3-log; khusus: A – rencana di plan mode, B – halaman uji token mode light, C – halaman uji token mode dark.

## Langkah 7 – Komponen Blade dasar
- Tanggal: 25 November 2026
- Tujuan: Menyediakan komponen Blade dasar (tombol, badge, formulir, panel, tabel, dsb.), ikon Lucide, helper rupiah, dan Alpine.js, tanpa layout halaman.
- Yang dikerjakan:
  - Membaca hanya `button.tsx`, `panel.tsx`, `input.tsx` dari repo referensi (`badge.tsx` tidak ada; gaya badge diturunkan dari token).
  - Alpine.js dipasang dan diinisialisasi di `resources/js/app.js`.
  - Ikon: `lucide-static` + helper PHP `lucide_icon()` + komponen `x-icon`. Dipilih karena server-side (tanpa JS, tanpa ikon berkedip, tidak menambah bundel JS).
  - `app/helpers.php` (autoload lewat `composer.json` "files"): `rupiah()`, `lucide_icon()`, `field_aria()`; Blade directive `@rupiah` di `AppServiceProvider`.
  - Komponen: `button`, `badge`, `input`, `textarea`, `select`, `label`, `field`, `checkbox`, `radio-card`, `panel`, `card`, `stat`, `empty-state`, `price`, `image-placeholder`, `table` (+ `table.th`, `table.td`), `icon`.
  - Halaman uji: bagian "Komponen" menampilkan semua komponen dan variannya, termasuk contoh error formulir dan uji Alpine.
  - Menambah token `*-text` (success, warning, info, destructive, brand) dan menyesuaikan `--brand` mode dark agar teks lolos kontras AA (hasil hitung: putih di atas brand dark lama hanya 3,83:1; sekarang 4,59:1).
  - `docs/DESAIN.md` bagian 2 (daftar komponen dan contoh pemanggilan) serta pembaruan tabel token.
  - Unit test `RupiahTest`.
- Perintah penting yang dijalankan: `npm i alpinejs lucide-static`, `composer dump-autoload`, `npm run build`, `php artisan test`
- File dibuat/diubah: `app/helpers.php`, `app/Providers/AppServiceProvider.php`, `composer.json`, `package.json`, `package-lock.json`, `resources/js/app.js`, `resources/css/app.css`, `resources/views/components/*`, `resources/views/welcome.blade.php`, `tests/Unit/RupiahTest.php`, `docs/DESAIN.md`
- Hasil verifikasi: `php artisan test` 5 lulus (termasuk 3 tes rupiah); `npm run build` sukses; halaman `/` HTTP 200 dan terender tanpa error (9 ikon SVG, aria-invalid dan aria-describedby tersambung, guard aria-label tombol ikon aktif, nama ikon berisi path traversal ditolak). Tampilan visual light/dark perlu dicek manual di browser.
- Commit: style(L7): komponen Blade dasar
- Catatan & risiko: Dependency baru: `alpinejs` (interaksi kecil) dan `lucide-static` (ikon). Ikon dibaca dari `node_modules` saat runtime, jadi `npm install` harus dijalankan di mesin demo (dicatat untuk README). `x-button` ukuran icon tanpa `aria-label` melempar error hanya saat `APP_DEBUG=true`. Contoh error di halaman uji memakai `view()->share` buatan; halaman itu sementara.
- Screenshot: L7-S1-prompt, L7-S2-laporan, L7-S3-log; khusus: bagian "Komponen" halaman uji (light dan dark), fokus keyboard pada tombol dan radio-card, contoh field dengan pesan error, tabel dengan header menempel.

## Langkah 8 – Layout, navigasi, toast, dan modal
- Tanggal: 25 November 2026
- Tujuan: Membuat tiga layout (app, admin, auth) beserta komponen interaktif toast, modal, steps, dan pemilih tema.
- Yang dikerjakan:
  - Membaca hanya `site-header.tsx` dan `app/(app)/layout.tsx` dari repo referensi (pola header sticky ber-border-x, bottom nav mobile).
  - `layouts.app`: header sticky, wordmark "Kriuk." (titik brand), navigasi, keranjang dengan badge (0), Masuk/Daftar statis, pemilih tema, navigasi bawah mobile, footer.
  - `layouts.admin`: sidebar bergaris tipis dengan badge jumlah, header berisi nama admin dan tombol Keluar (statis), collapsible di mobile.
  - `layouts.auth`: kolom sempit di atas dot-grid samar.
  - `x-toast` (flash session + `window.toast()`), `x-modal` (Alpine + `<dialog>` bawaan, varian konfirmasi), `x-steps`, `x-theme-toggle`, `x-wordmark`; `partials/head`.
  - JS: `resources/js/tema.js` dan `resources/js/toast.js` (Alpine.data dan Alpine.store).
  - Halaman uji dipindah ke `/_desain` (hanya saat `APP_ENV=local`) dengan contoh toast, modal, dan steps; `/_desain/admin` dan `/_desain/auth` untuk memeriksa layout lain. Beranda `/` berisi placeholder "Beranda (dibuat di Langkah 19)".
  - `docs/DESAIN.md` bagian 3 (layout dan pola halaman).
- Perintah penting yang dijalankan: `npm run build`, `php artisan test`, pengujian browser headless (Chrome + puppeteer-core di folder sementara di luar proyek)
- File dibuat/diubah: `resources/views/components/layouts/{app,admin,auth}.blade.php`, `resources/views/components/{toast,modal,steps,theme-toggle,wordmark}.blade.php`, `resources/views/partials/head.blade.php`, `resources/views/{beranda,desain,desain-admin,desain-auth}.blade.php` (welcome dihapus/dipindah), `routes/web.php`, `resources/js/{app,tema,toast}.js`, `resources/css/app.css`, `tests/Feature/LayoutTest.php`, `docs/DESAIN.md`
- Hasil verifikasi: `php artisan test` 11 lulus; `npm run build` sukses; uji browser 70/70 lulus: 4 halaman x 2 lebar (375px dan 1280px) x 2 tema tanpa scroll horizontal dan tanpa error console; toast (tampil, tutup manual, hilang otomatis 5 detik, aria-live), modal (fokus awal di Batal, fokus terkunci, Esc menutup, fokus kembali ke pemicu, tombol lanjut), pemilih tema (tersimpan dan bertahan setelah reload), bottom nav mobile, sidebar admin collapsible.
- Commit: style(L8): layout, navigasi, toast, dan modal
- Catatan & risiko: Dua bug ditemukan dan diperbaiki lewat uji browser: (1) `@js` di dalam atribut tag komponen tidak dikompilasi sehingga error JavaScript; (2) `<body>` belum ber-`x-data` sehingga `x-on:click` di isi halaman tidak jalan. Tautan navigasi (Menu, Pengumuman, Pesanan saya, Masuk, Daftar) mengarah ke halaman yang belum ada (404) sampai langkah berikutnya. Tombol Masuk/Daftar, nama admin, dan Keluar masih statis. Tidak ada dependency baru di proyek (puppeteer-core hanya dipasang di folder sementara di luar proyek untuk pengujian).
- Screenshot: L8-S1-prompt, L8-S2-laporan, L8-S3-log; khusus: `/` di 375px dan 1280px (light dan dark), `/_desain/admin` (desktop dan sidebar terbuka di mobile), `/_desain/auth`, toast di `/_desain`, modal konfirmasi, steps, dan pemilih tema terbuka.

## Langkah 9 – Review dan perbaikan sistem desain
- Tanggal: 25 November 2026
- Tujuan: Mengaudit sistem desain (larangan anti AI slop, kontras, keyboard, kelengkapan dokumen) dan memperbaiki temuan sebelum dipakai fitur.
- Yang dikerjakan:
  - Audit statis seluruh `resources/` (shadow, rounded, gradien, blur, emoji, lorem, font terlarang, kapitalisasi heading) dan audit visual halaman `/_desain`.
  - Audit kontras dari warna yang dirender browser: pasangan token utama (light dan dark) dan pindai ~254 simpul teks di `/_desain`.
  - Audit keyboard: Tab dari awal sampai akhir pada 1280px (light dan dark) dan 375px.
  - Memperbaiki 9 temuan (tabel lengkap di `docs/DESAIN.md` bagian 4): font CDN di `vite.config.js`, badge status mentah di halaman uji, teks pendukung radio-card terpilih, garis kontrol formulir (token `--control`), cincin fokus (token `--ring` light dan `ring-2` opasitas penuh), `x-field` dalam grid (`content-start`), nilai `x-stat` terpecah, demo `x-panel` bersarang, dan copy demo yang hampa.
  - Melengkapi `docs/DESAIN.md`: token `control`, bagian 4 (hasil review, tabel kontras, daftar periksa), dan dokumentasi `x-wordmark` yang sebelumnya belum ada. Tidak ada komponen baru.
- Perintah penting yang dijalankan: `npm run build` (setelah `public/build` dibersihkan), `php artisan test`, audit browser headless (Chrome + puppeteer-core di folder sementara di luar proyek)
- File dibuat/diubah: `vite.config.js`, `resources/css/app.css`, `resources/views/components/{button,input,textarea,select,checkbox,radio-card,field,stat,wordmark,theme-toggle,toast}.blade.php`, `resources/views/components/layouts/{app,admin}.blade.php`, `resources/views/desain.blade.php`, `docs/DESAIN.md`
- Hasil verifikasi: 0 teks di bawah ambang kontras AA di light maupun dark; kontras: foreground/background 19,90 (light) dan 19,06 (dark), muted-foreground/background 4,83 dan 7,59, brand-foreground/brand 4,77 dan 4,59, garis kontrol 3,65 dan 3,30, cincin fokus 4,83 dan 4,12. Keyboard: 46 tab stop, semuanya punya indikator fokus, tanpa loncatan urutan. `php artisan test` 11 lulus; `npm run build` sukses; uji regresi browser 70/70 lulus.
- Commit: style(L9): review dan perbaikan sistem desain
- Catatan & risiko: `--ring` light dan indikator fokus sengaja lebih gelap dari acuan visual demi kontras 3:1. `muted-foreground` di atas `muted` (light) tetap 4,39:1; dicatat sebagai pasangan yang dihindari. Audit hanya mencakup `/_desain` dan layout; halaman fitur diaudit lagi saat dibuat (daftar periksa ada di DESAIN.md bagian 4).
- Screenshot: L9-S1-prompt, L9-S2-laporan, L9-S3-log; khusus: tabel pelanggaran dan tabel kontras di laporan, `/_desain` light dan dark (bagian formulir), fokus keyboard pada input dan radio-card, `docs/DESAIN.md` bagian 4.

## Langkah 10 – Enum status dan aturan transisi pesanan
- Tanggal: 25 November 2026
- Tujuan: Membuat PHP enum untuk semua status dan aturan perpindahan status pesanan, sebelum ada migration.
- Yang dikerjakan:
  - Enum di `app/Enums` (backed string) dengan `label()` Bahasa Indonesia dan `tone()` yang cocok dengan `<x-badge>`: `Role`, `StatusAkun`, `StatusPesanan`, `StatusPembayaran`, `TipeLayanan`, `MetodePembayaran`.
  - `StatusPesanan`: `bisaBerubahKe(self $tujuan)`, `isFinal()`, dan `tujuanSah()` sebagai satu-satunya sumber aturan transisi (8 transisi sah; `ditolak`, `selesai`, `dibatalkan` final).
  - Unit test: seluruh transisi sah lulus, 12 contoh transisi tidak sah ditolak, uji matriks 7 x 7 (tepat 8 sah), status final, label, nilai string database, dan validasi tone untuk semua enum.
  - `docs/ALUR-STATUS.md`: diagram Mermaid `stateDiagram-v2`, tabel penjelasan tiap status, dan aturan penting.
- Perintah penting yang dijalankan: `composer dump-autoload`, `php artisan test`
- File dibuat/diubah: `app/Enums/{Role,StatusAkun,StatusPesanan,StatusPembayaran,TipeLayanan,MetodePembayaran}.php`, `tests/Unit/Enums/{StatusPesananTest,EnumLabelTest}.php`, `docs/ALUR-STATUS.md`
- Hasil verifikasi: `php artisan test` 48 lulus (149 assertion); belum ada migration dan tidak ada perubahan front-end sehingga `npm run build` tidak dijalankan.
- Commit: feat(L10): enum status dan aturan transisi pesanan
- Catatan & risiko: Label `StatusAkun::Menunggu` dan `StatusPembayaran::Menunggu` ditulis "Menunggu verifikasi" agar jelas bagi pelanggan; nilai di database tetap `menunggu`. Pilihan tone (misalnya `menunggu_pembayaran` info, `dibatalkan` neutral) adalah keputusan desain yang bisa diubah di satu tempat. Diagram Mermaid belum dirender di sini; pratinjau lewat VS Code (ekstensi Markdown Preview Mermaid Support) atau GitHub.
- Screenshot: L10-S1-prompt, L10-S2-laporan, L10-S3-log; khusus: isi `app/Enums/StatusPesanan.php`, output `php artisan test` (hasil lulus), dan pratinjau diagram di `docs/ALUR-STATUS.md`.

## Langkah 11 – Migration tabel aplikasi
- Tanggal: 25 November 2026
- Tujuan: Membuat skema database aplikasi lewat migration (tanpa model dan seeder).
- Yang dikerjakan:
  - Sebelum migrate: memastikan `lsp` hanya berisi tabel bawaan (users kosong) dan test memakai SQLite in-memory (tidak menyentuh `lsp`).
  - 7 migration baru, berurutan agar foreign key valid: `add_kolom_kriuk_to_users_table` (no_hp, role, status_akun, catatan_verifikasi, diverifikasi_pada, diverifikasi_oleh), `create_kategori_table`, `create_menu_table` (softDeletes), `create_pesanan_table`, `create_detail_pesanan_table`, `create_pembayaran_table`, `create_pengumuman_table`.
  - Aturan hapus foreign key: kolom `diverifikasi_oleh` di semua tabel `nullOnDelete`; `menu.kategori_id` `restrictOnDelete`; `pesanan.user_id` dan `pengumuman.user_id` `restrictOnDelete`; `detail_pesanan.pesanan_id` dan `pembayaran.pesanan_id` `cascadeOnDelete`; `detail_pesanan.menu_id` `nullOnDelete`.
  - Index: `users.role`, `users.status_akun`, `menu.tersedia`, `pesanan.status`, gabungan `pesanan(user_id, status)`, `pembayaran.status`, `pengumuman.diterbitkan_pada`; unique: `kategori.slug`, `menu.slug`, `pesanan.kode`, `pengumuman.slug`.
- Perintah penting yang dijalankan: `php artisan make:migration ...` (7 kali), `php artisan migrate`, `php artisan migrate:status`, `php artisan db:table pesanan`, query `information_schema` untuk memeriksa FK, kolom, dan index
- File dibuat/diubah: `database/migrations/2026_11_25_1255xx_*.php` (7 file), `docs/LOG-PENGERJAAN.md`
- Hasil verifikasi: batch 2 berisi 7 migration berstatus Ran; tabel `lsp` kini 15 (9 lama + 6 baru, `users` diperluas); aturan FK, kolom `users`, dan index diperiksa langsung di MySQL dan sesuai spesifikasi; `php artisan test` 48 lulus. Tidak ada `migrate:fresh`, `migrate:reset`, `migrate:rollback`, `db:wipe`, atau `DROP`.
- Commit: feat(L11): migration tabel aplikasi
- Catatan & risiko: `users.no_hp` bersifat wajib (not null, tanpa default), jadi factory dan seeder user nanti harus mengisinya. Test memakai SQLite in-memory tetapi ekstensi `pdo_sqlite` belum aktif di PHP Laragon; test yang memakai database (mulai langkah berikutnya) butuh ekstensi itu diaktifkan di `php.ini`. Kolom status disimpan sebagai string (bukan enum MySQL) dan divalidasi lewat PHP enum. Belum ada model dan seeder (Langkah 12).
- Screenshot: L11-S1-prompt, L11-S2-laporan, L11-S3-log; khusus: output `php artisan migrate`, `php artisan migrate:status`, `php artisan db:table pesanan`, dan daftar 15 tabel `lsp` di phpMyAdmin/HeidiSQL.

## Langkah 12 – Model Eloquent dan relasi
- Tanggal: 25 November 2026
- Tujuan: Membuat model Eloquent beserta relasi, scope, accessor, slug otomatis, dan kode pesanan otomatis.
- Yang dikerjakan:
  - Model: `User` (diperluas), `Kategori`, `Menu` (soft delete), `Pesanan`, `DetailPesanan`, `Pembayaran`, `Pengumuman` dengan `$table`, `$fillable`, dan `casts()` ke enum dan datetime.
  - Relasi sesuai spesifikasi: termasuk `Pesanan::detail()`, `pembayaran()`, `pembayaranTerbaru()` (`latestOfMany`), `verifikator()` di User, Pesanan, dan Pembayaran, serta `Pengumuman::penulis()`.
  - Scope `Menu::tersedia()`, `Pengumuman::terbit()` (waktu sudah lewat), `Pesanan::status(StatusPesanan ...$s)`.
  - Accessor `Menu::gambar_url`, `Pengumuman::gambar_url` dan `video_src` (YouTube menjadi URL youtube-nocookie, tautan lain ditolak), `User::isAdmin()` dan `akunDiterima()`.
  - Trait `MembuatSlug` (slug unik dengan akhiran -2, -3; memperhitungkan baris soft-deleted; dibuat ulang saat nama berubah).
  - Kode pesanan `KRK-YYMMDD-XXXX` otomatis. Aman dari bentrok dengan dua lapis: nomor dihitung dari kode terakhir hari itu + 1, dan unique index `kode` menolak duplikat; bila dua pesanan bersamaan mendapat nomor sama, `performInsert()` menghitung ulang dan mencoba lagi (maksimal 5 kali), tanpa mengunci tabel.
  - `Model::preventLazyLoading(! app()->isProduction())` di `AppServiceProvider`.
  - Factory untuk semua model (dibutuhkan test dan seeder berikutnya); `UserFactory` diperbarui dengan `no_hp`, `role`, `status_akun`, serta state `admin()`, `menunggu()`, `ditolak()`.
  - Mengaktifkan ekstensi `pdo_sqlite` dan `sqlite3` di `php.ini` PHP 8.3 agar test database (SQLite in-memory di `phpunit.xml`) bisa berjalan.
- Perintah penting yang dijalankan: `composer dump-autoload`, `php artisan test`, skrip cek MySQL di dalam transaksi yang di-rollback
- File dibuat/diubah: `app/Models/{User,Kategori,Menu,Pesanan,DetailPesanan,Pembayaran,Pengumuman}.php`, `app/Models/Concerns/MembuatSlug.php`, `app/Providers/AppServiceProvider.php`, `database/factories/*` (7 file), `tests/Feature/Models/{PesananRelasiTest,KodePesananTest,SlugTest,ScopeDanAccessorTest}.php`, `docs/LOG-PENGERJAAN.md`; di luar proyek: `php.ini` PHP 8.3.37 (`pdo_sqlite`, `sqlite3`)
- Hasil verifikasi: `php artisan test` 78 lulus (30 test model baru: relasi, format dan urutan kode, bentrok kode, slug, scope, accessor, mass assignment); pengecekan di MySQL asli dalam transaksi: slug `ayam-kriuk-original` dan `-2`, kode `KRK-261125-0001`, `0002`, bentrok menghasilkan `0004`, eager load berjalan, setelah rollback `lsp` kembali 0 baris. Tidak ada perubahan front-end sehingga `npm run build` tidak dijalankan.
- Commit: feat(L12): model Eloquent dan relasi
- Catatan & risiko: `role`, `status_akun`, dan kolom verifikasi di `User` sengaja tidak masuk `$fillable` (mencegah pendaftar menjadikan dirinya admin lewat form); kode yang membuatnya harus mengisinya eksplisit. Slug dibuat ulang saat nama berubah sesuai spesifikasi, sehingga URL lama menu itu berubah. Dua permintaan yang benar-benar bersamaan dengan slug sama akan gagal di unique index (bukan menimpa data). `preventLazyLoading` hanya mengawasi query yang memuat lebih dari satu model. Nomor pesanan dibatasi 9999 per hari.
- Screenshot: L12-S1-prompt, L12-S2-laporan, L12-S3-log; khusus: isi `app/Models/Pesanan.php` (kode otomatis), output `php artisan test --filter=Models`, dan isi `MembuatSlug.php`.

## Langkah 13 – Seeder dan factory data contoh
- Tanggal: 25 November 2026
- Tujuan: Mengisi database dengan data contoh realistis berbahasa Indonesia untuk demo dan pengujian.
- Yang dikerjakan:
  - Factory (User, Kategori, Menu, Pesanan, Pengumuman) diganti memakai daftar teks nyata. Faker `id_ID` tidak punya data kata Indonesia dan `sentence()` jatuh ke lorem ipsum ("Voluptas quia pariatur."). `PesananFactory::denganDetail()` membuat detail dari menu (snapshot nama dan harga) dan mengisi total = jumlah subtotal.
  - Seeder: `UserSeeder`, `KategoriSeeder`, `MenuSeeder`, `PesananSeeder`, `PengumumanSeeder`, dipanggil dari `DatabaseSeeder`. `WithoutModelEvents` bawaan Laravel dihapus dari `DatabaseSeeder` karena mematikan event model (slug dan kode pesanan dibuat lewat event).
  - Data: 4 akun, 6 kategori, 19 menu (Rp 10.000 sampai Rp 65.000, 5 populer, 2 tidak tersedia), 8 pesanan milik budi mencakup semua 7 status (14 detail), 5 pembayaran (termasuk satu pesanan yang pembayaran pertamanya ditolak lalu diunggah ulang dan sedang menunggu verifikasi), 4 pengumuman (3 terbit, 1 draf, satu dengan video_url YouTube contoh).
  - Waktu per pesanan dibekukan dengan `Carbon::setTestNow()`, jadi kode pesanan dan `created_at` mengikuti tanggal pesanan (misalnya `KRK-261119-0001`).
  - Bukti pembayaran contoh berupa gambar JPG yang dibuat dengan GD di disk private (`storage/app/private/bukti-pembayaran`).
  - `storage/app/public/menu/DAFTAR-FOTO.txt` dibuat otomatis oleh `MenuSeeder` (nama file foto yang harus diisi).
  - Seeder aman dijalankan berulang (updateOrCreate; pesanan dan pengumuman dilewati bila sudah ada).
- Akun contoh (kata sandi semuanya `password`): `admin@kriuk.test` (admin), `budi@kriuk.test` (diterima), `sari@kriuk.test` (menunggu), `andi@kriuk.test` (ditolak, dengan catatan).
- Perintah penting yang dijalankan: `php artisan db:seed` (dua kali, untuk membuktikan idempoten), `php artisan tinker --execute=...`, `php artisan test`
- File dibuat/diubah: `database/seeders/{DatabaseSeeder,UserSeeder,KategoriSeeder,MenuSeeder,PesananSeeder,PengumumanSeeder}.php`, `database/factories/{Kategori,Menu,Pesanan,Pengumuman}Factory.php`, `tests/Feature/SeederTest.php`; di storage (tidak masuk Git): `storage/app/public/menu/DAFTAR-FOTO.txt`, `storage/app/private/bukti-pembayaran/*.jpg`
- Hasil verifikasi: jumlah baris di MySQL: users 4, kategori 6, menu 19, pesanan 8, detail_pesanan 14, pembayaran 5, pengumuman 4. Dibuktikan di tinker bahwa total ke-8 pesanan sama dengan jumlah subtotal detailnya. Seeder dijalankan kedua kali tanpa menambah baris. `php artisan test` 91 lulus (13 test seeder baru). Tidak ada `migrate:fresh`, `migrate:reset`, atau `DROP`.
- Commit: feat(L13): seeder dan factory data contoh
- Catatan & risiko: Menjalankan ulang `db:seed` mengatur ulang kata sandi 4 akun contoh ke `password`. File di `storage/app/public` dan `storage/app/private` diabaikan Git (bawaan Laravel), jadi `DAFTAR-FOTO.txt` dan gambar bukti hanya ada di mesin ini dan dibuat ulang oleh seeder. Foto menu belum ada sehingga `gambar_url` bernilai null dan UI memakai placeholder. Tautan YouTube pada pengumuman adalah video contoh. Untuk mengulang dari nol (`migrate:fresh --seed`) perlu izin eksplisit.
- Screenshot: L13-S1-prompt, L13-S2-laporan, L13-S3-log; khusus: output `php artisan db:seed`, hasil tinker (jumlah baris dan kecocokan total), isi `DAFTAR-FOTO.txt`, dan tabel `pesanan`/`menu` di phpMyAdmin.

## Langkah 14 – ERD dan kamus data
- Tanggal: 25 November 2026
- Tujuan: Mendokumentasikan struktur database `lsp`: diagram relasi, kamus data, keputusan desain, dan contoh query.
- Yang dikerjakan:
  - `docs/ERD.md` bagian 1: diagram Mermaid `erDiagram` untuk 7 tabel aplikasi (users, kategori, menu, pesanan, detail_pesanan, pembayaran, pengumuman) dengan kolom utama, kardinalitas, penjelasan cara membaca, dan tabel aturan hapus foreign key.
  - Bagian 2: kamus data per tabel (Kolom | Tipe | Null | Keterangan), disusun dari `information_schema` MySQL yang sebenarnya, bukan dari ingatan.
  - Bagian 3: alasan snapshot nama dan harga di `detail_pesanan`, `softDeletes` di `menu`, status sebagai string + enum PHP, bukti pembayaran di disk private, dan tabel index beserta alasannya (dengan bukti `EXPLAIN`).
  - Bagian 4: 5 query SQL (JOIN, GROUP BY, SUM, HAVING-style cek selisih, fungsi tanggal, selisih bertanda) yang dijalankan di `lsp` dengan hasil nyata.
  - Kode tidak diubah (hanya dokumentasi).
- Perintah penting yang dijalankan: query ke `information_schema.columns`, lima query contoh, dua perintah `EXPLAIN`, render diagram Mermaid di Chrome headless
- File dibuat/diubah: `docs/ERD.md`, `docs/LOG-PENGERJAAN.md`
- Hasil verifikasi: kelima query berhasil dijalankan dan hasilnya disalin apa adanya; kedua diagram Mermaid (ERD ini dan alur status dari Langkah 10) dirender tanpa galat di Chrome headless. Tidak ada test yang berubah karena tidak ada perubahan kode.
- Commit: docs(L14): ERD dan kamus data
- Catatan & risiko: Temuan saat menyusun query 5: mengurangkan dua kolom `int unsigned` yang hasilnya negatif menghasilkan error `BIGINT UNSIGNED value is out of range` di MySQL; solusinya `CAST(... AS SIGNED)` (sudah dicatat di dokumen). Index kolom bernilai sedikit (`tersedia`, `role`, `status_akun`) belum terasa manfaatnya pada puluhan baris data contoh; dicatat jujur di dokumen. Beberapa penjelasan (validasi jumlah 1 sampai 20, route bukti pembayaran, harga dari database saat checkout) adalah rencana untuk langkah berikutnya dan ditulis sebagai rencana. Hasil query bergantung pada data contoh dan tanggal 25 November 2026.
- Screenshot: L14-S1-prompt, L14-S2-laporan, L14-S3-log; khusus: pratinjau diagram ERD di `docs/ERD.md`, salah satu tabel kamus data, dan hasil salah satu query di klien MySQL.

## Langkah 15 – Pendaftaran akun dan cek status pendaftaran
- Tanggal: 25 November 2026
- Tujuan: Pelanggan bisa mendaftar akun (menunggu verifikasi admin) dan mengecek status pendaftarannya tanpa login.
- Yang dikerjakan:
  - `/daftar` (layout auth): nama, email unik, nomor HP (08xx atau +62, 10 sampai 15 digit), kata sandi + konfirmasi (`Password::defaults()` = minimal 8, diatur di `AppServiceProvider`). Validasi di `DaftarRequest` dengan pesan Indonesia. Komponen baru `x-password-input` (tombol mata, `aria-label` dan `aria-pressed`).
  - Setelah daftar: `status_akun = menunggu`, `role = pelanggan` (ditetapkan di controller, bukan dari input), tidak login otomatis, redirect ke `/status-pendaftaran` dengan email terisi lewat flash input (bukan query string) dan toast sukses.
  - `/status-pendaftaran`: email + nomor HP harus cocok pada baris yang sama. Hasil berupa kartu (badge status, tanggal daftar, tanggal verifikasi, catatan admin bila ditolak, tombol "Masuk sekarang" bila diterima). Tidak cocok: pesan netral "Data tidak ditemukan" yang sama persis untuk email tidak ada maupun nomor HP salah. Akun admin tidak bisa dicari di sini. Throttle 10 per menit; halaman 429 berbahasa Indonesia (`errors/429.blade.php`).
  - `App\Support\NomorHp`: menyeragamkan "+62 812-3456-7890" dan "0812 3456 7890" menjadi "081234567890" sebelum divalidasi, disimpan, dan dicocokkan.
  - Controller tipis: `PendaftaranController`, `StatusPendaftaranController`; validasi di `DaftarRequest` dan `CekStatusPendaftaranRequest`.
  - Urutan Tab di layout auth diperbaiki (wordmark dulu, baru tombol tema). `docs/DESAIN.md` dilengkapi `x-password-input`.
- Perintah penting yang dijalankan: `npm run build`, `php artisan test`, uji browser headless (Chrome + puppeteer-core) terhadap server dan database `lsp` asli dengan satu akun uji sementara yang dihapus kembali
- File dibuat/diubah: `app/Support/NomorHp.php`, `app/Http/Requests/{DaftarRequest,CekStatusPendaftaranRequest}.php`, `app/Http/Controllers/{PendaftaranController,StatusPendaftaranController}.php`, `routes/web.php`, `app/Providers/AppServiceProvider.php`, `resources/views/auth/{daftar,status-pendaftaran}.blade.php`, `resources/views/errors/429.blade.php`, `resources/views/components/password-input.blade.php`, `resources/views/components/layouts/auth.blade.php`, `tests/Feature/Auth/{PendaftaranTest,StatusPendaftaranTest}.php`, `docs/DESAIN.md`
- Hasil verifikasi: `php artisan test` 125 lulus (47 test baru: daftar sukses dan tidak login, pencegahan role/status injection, email duplikat, 7 format nomor HP salah dan 4 benar, kata sandi, status cocok/tidak cocok/ditolak/diterima, pesan netral identik, admin tidak bisa dicari, throttle 429). Uji browser 43/43 lulus: `/daftar` dan `/status-pendaftaran` di 375px dan 1280px, light dan dark, tanpa scroll horizontal, tanpa error console, kontras teks AA; toggle kata sandi; 13 tab stop semuanya punya indikator fokus; alur daftar, toast, dan cek status; akun contoh budi (diterima) dan andi (ditolak). Akun uji `uji-l15@kriuk.test` dihapus; `lsp` kembali 4 user, 8 pesanan, 19 menu.
- Commit: feat(L15): pendaftaran akun dan cek status pendaftaran
- Catatan & risiko: Pendaftar dengan status ditolak tidak bisa mendaftar ulang memakai email yang sama (email unik), jadi kartu ditolak menyarankan email lain; perlu keputusan apakah akan dibuat alur "ajukan ulang". Email duplikat pada form daftar memang memberi tahu bahwa email sudah terdaftar (kompromi kegunaan); halaman cek status tidak membocorkan itu karena butuh email dan nomor HP. Throttle dihitung per alamat IP (di balik proxy bersama, banyak pengguna berbagi batas yang sama). Tautan "Masuk" mengarah ke `/masuk` yang dibuat di Langkah 16. Form `/daftar` belum dibatasi throttle (tidak diminta).
- Screenshot: L15-S1-prompt, L15-S2-laporan, L15-S3-log; khusus: `/daftar` (kosong dan dengan error), toggle kata sandi terbuka, `/status-pendaftaran` dengan toast setelah daftar, kartu status menunggu, diterima, ditolak, dan pesan "Data tidak ditemukan".

## Langkah 16 – Login dan logout
- Tanggal: 25 November 2026
- Tujuan: Pelanggan dan admin bisa masuk dan keluar, dengan pembatasan percobaan dan penolakan akun yang belum diterima.
- Yang dikerjakan:
  - `/masuk` (email, kata sandi, ingat saya). Logika kredensial dan pembatasan ada di `MasukRequest::kredensialValid()`; `MasukController` tipis. Setelah login: `session()->regenerate()` (mencegah session fixation).
  - Pembatasan: `RateLimiter` 5 kali gagal per menit per pasangan email + IP; pesan memuat sisa detik (`Terlalu banyak percobaan masuk. Silakan coba lagi dalam 41 detik.`). Login berhasil menghapus hitungan gagal.
  - Akun `menunggu` atau `ditolak` dengan kredensial benar: tidak login (pesan sesuai status + tautan ke `/status-pendaftaran`). Sengaja memakai `User` + `Hash::check` lalu `Auth::login()` hanya untuk akun diterima, bukan `Auth::attempt()`: dengan begitu akun yang belum diterima tidak pernah memiliki sesi login, event Login, atau cookie "ingat saya" yang harus dibatalkan.
  - Pembanding hash palsu bila email tidak terdaftar, supaya waktu respons "email tidak ada" setara dengan "kata sandi salah"; pesan kedua kasus identik.
  - Redirect: admin selalu ke `/admin` (placeholder "Dashboard (Langkah 26)"); pelanggan ke tujuan semula (intended) atau `/menu` (placeholder "Menu (dibuat di Langkah 20)"). Halaman tamu (`/masuk`, `/daftar`) mengalihkan pengguna yang sudah login.
  - Logout: `POST /keluar` (auth), `invalidate()` + `regenerateToken()`, toast "Kamu sudah keluar.".
  - Header `layouts.app`: tamu melihat Masuk/Daftar, pelanggan melihat komponen baru `x-menu-akun` (nama, email, Pesanan saya, Akun saya, Keluar); `layouts.admin` memakai nama akun nyata dan form Keluar. Navigasi bawah mobile mengganti "Masuk" menjadi "Akun" saat login.
  - Pengaman sementara untuk `/admin` (`auth` + cek `isAdmin()`, 403 untuk pelanggan); Langkah 17 menggantinya dengan middleware `role:admin`.
- Perintah penting yang dijalankan: `npm run build`, `php artisan test`, uji browser headless (Chrome + puppeteer-core) terhadap server dan database `lsp` asli dengan akun contoh
- File dibuat/diubah: `app/Http/Controllers/MasukController.php`, `app/Http/Requests/MasukRequest.php`, `routes/web.php`, `bootstrap/app.php`, `resources/views/auth/masuk.blade.php`, `resources/views/{menu-placeholder,admin/dashboard-placeholder}.blade.php`, `resources/views/components/menu-akun.blade.php`, `resources/views/components/layouts/{app,admin}.blade.php`, `resources/views/auth/{daftar,status-pendaftaran}.blade.php` (tautan memakai nama rute), `tests/Feature/Auth/{MasukTest,KeluarDanHeaderTest}.php`, `docs/DESAIN.md`
- Hasil verifikasi: `php artisan test` 153 lulus (28 test baru: login pelanggan dan admin, intended, ID sesi diganti, kata sandi salah, akun menunggu dan ditolak tanpa sesi atau cookie, ingat saya, throttle 5 kali per email dan per IP, logout, header tamu/pelanggan/admin, akses `/admin`). Uji browser 39 dari 40 lulus: satu-satunya yang ditandai adalah error console dari respons 403 yang memang sengaja dipicu (pelanggan membuka `/admin`), bukan masalah. Hasil: `/masuk` di 375px dan 1280px, light dan dark, tanpa scroll horizontal, tanpa error console, kontras AA; login budi, admin; akun sari dan andi ditolak dengan pesan benar; menu akun dibuka dan ditutup dengan Esc; logout menghapus cookie "ingat saya" dan menampilkan toast; throttle ke-6 memunculkan sisa detik; 10 tab stop dengan indikator fokus.
- Commit: feat(L16): login dan logout
- Catatan & risiko: Bug ditemukan lewat test dan diperbaiki: galat login yang dilempar dari `kredensialValid()` kembali ke URL "sebelumnya" (header Referer), sehingga browser yang tidak mengirim Referer mendarat di beranda; sekarang pengalihan ke `/masuk` ditulis eksplisit. Tautan "Pesanan saya" dan "Akun saya" mengarah ke halaman yang dibuat di langkah berikutnya (404 sementara). Throttle dihitung per IP: pengguna di balik proxy bersama berbagi batas yang sama. Sesi disimpan di tabel `sessions` (driver database), jadi uji browser meninggalkan baris sesi; ini normal dan akan kedaluwarsa. Pesan "Masuk dulu untuk melanjutkan" untuk tamu di halaman terproteksi dibuat di Langkah 17.
- Screenshot: L16-S1-prompt, L16-S2-laporan, L16-S3-log; khusus: `/masuk`, pesan akun menunggu (dengan tautan cek status), pesan throttle, menu akun terbuka, toast "Kamu sudah keluar.", dan dashboard admin placeholder dengan nama dan tombol Keluar.

## Langkah 17 – Otorisasi (middleware, policy, dan profil)
- Tanggal: 25 November 2026
- Tujuan: Membatasi akses berdasarkan role, status akun, dan kepemilikan data; menyediakan halaman profil pelanggan.
- Yang dikerjakan:
  - Middleware `role` (`PastikanRole`, alias di `bootstrap/app.php`): `role:admin`, `role:pelanggan`, atau `role:admin,pelanggan`. Role salah menghasilkan 403 dengan pesan ("Halaman ini hanya untuk admin."). Nama role yang salah ketik melempar `InvalidArgumentException` (ketahuan saat pengembangan, bukan diam-diam menolak atau meloloskan semua).
  - Middleware `akun.diterima` (`PastikanAkunDiterima`): pengguna yang sedang login tetapi statusnya menunggu atau ditolak dikeluarkan paksa (sesi dihapus, token diganti) dan diarahkan ke `/masuk` dengan pesan sesuai status. Menutup celah status yang berubah setelah login (misalnya admin menolak akun saat sesinya masih aktif). Kalimat pesan dipakai bersama form login lewat `StatusAkun::pesanTidakBisaMasuk()`.
  - Tamu yang membuka halaman terproteksi diarahkan ke `/masuk` dengan toast "Masuk dulu untuk melanjutkan.", dan kembali ke halaman tujuan setelah login (`redirectGuestsTo`). Permintaan JSON mendapat 401.
  - Gate `admin` dan `PesananPolicy` (`view`: pemilik atau admin; `bayar` dan `batal`: hanya pemilik, admin tidak). Policy hanya menjawab "siapa"; "kapan" (status) diperiksa lewat `bisaBerubahKe()` di tempat aksinya. Belum dipakai di halaman, tetapi diuji.
  - `routes/web.php` dikelompokkan dengan komentar: 1. Publik, 2. Tamu, 3. Pelanggan (`auth` + `akun.diterima` + `role:pelanggan`), 4. Admin (`auth` + `akun.diterima` + `role:admin`); `/keluar` hanya `auth` agar akun yang belum diterima tetap bisa keluar. Pengaman sementara `/admin` dari Langkah 16 diganti middleware.
  - `/akun` (pelanggan): ubah nama dan nomor HP (`UbahProfilRequest`, hanya dua kolom itu, jadi email/role/status tidak bisa diubah lewat form), ganti kata sandi (`GantiKataSandiRequest`: wajib kata sandi lama lewat aturan `current_password`, baru minimal 8, konfirmasi cocok, berbeda dari yang lama; token "ingat saya" diganti). Email ditampilkan terkunci.
  - Halaman 403 berbahasa Indonesia (`errors/403.blade.php`) dengan tombol kembali sesuai role.
- Perintah penting yang dijalankan: `npm run build`, `php artisan test`, `php artisan route:list --except-vendor -v`, uji browser headless (Chrome + puppeteer-core) terhadap server dan database asli dengan satu akun uji sementara yang dihapus kembali
- File dibuat/diubah: `app/Http/Middleware/{PastikanRole,PastikanAkunDiterima}.php`, `app/Policies/PesananPolicy.php`, `app/Http/Controllers/AkunController.php`, `app/Http/Requests/{UbahProfilRequest,GantiKataSandiRequest}.php`, `app/Enums/StatusAkun.php`, `app/Http/Controllers/MasukController.php`, `app/Providers/AppServiceProvider.php`, `bootstrap/app.php`, `routes/web.php`, `resources/views/akun/show.blade.php`, `resources/views/errors/403.blade.php`, `resources/views/components/{menu-akun,layouts/app}.blade.php`, `tests/Feature/Otorisasi/{MiddlewareTest,PesananPolicyTest,AkunTest}.php`
- Hasil verifikasi: `php artisan test` 194 lulus (41 test baru: 403 untuk salah role di kedua arah, tamu ke `/masuk` dengan pesan dan kembali ke tujuan, 401 untuk JSON, akun menunggu/ditolak dikeluarkan paksa termasuk saat status berubah di tengah sesi, akun belum diterima tetap bisa keluar, Gate admin, PesananPolicy pemilik vs bukan pemilik vs admin vs tamu, ganti kata sandi dengan kata sandi lama salah ditolak, injeksi email/role/status diabaikan). Uji browser 42 dari 42 lulus: `/akun` di 375px dan 1280px, light dan dark, tanpa scroll horizontal, tanpa error console, kontras AA, 21 tab stop dengan indikator fokus; alur tamu ke login lalu kembali ke `/akun`; ubah profil dan kata sandi tersimpan di database dan sandi lama tidak lagi bisa dipakai masuk; halaman 403 di dua ukuran; pengeluaran paksa saat status diubah ke ditolak. Akun uji dihapus, `lsp` kembali 4 user, 8 pesanan, 19 menu.
- Commit: feat(L17): middleware role, policy, dan profil
- Catatan & risiko: Ganti kata sandi belum mengeluarkan sesi di perangkat lain (hanya token "ingat saya" yang diganti); untuk itu perlu middleware `AuthenticateSession`, dicatat sebagai peningkatan. `PesananPolicy` belum memeriksa status pesanan (sengaja, lihat di atas). Halaman error lain (404, 419, 500) masih bawaan Laravel berbahasa Inggris; hanya 403 dan 429 yang sudah diindonesiakan. Tautan "Pesanan saya" masih mengarah ke halaman yang dibuat di Langkah 23 (404 sementara).
- Screenshot: L17-S1-prompt, L17-S2-laporan, L17-S3-log; khusus: `php artisan route:list --except-vendor -v` (dengan kolom middleware), halaman 403 pelanggan ke `/admin`, `/akun` (dua formulir), error "Kata sandi saat ini salah.", toast "Masuk dulu untuk melanjutkan.", dan pesan keluar paksa.

## Langkah 18 – Admin memverifikasi pendaftaran akun
- Tanggal: 25 November 2026
- Tujuan: Admin dapat menerima atau menolak pendaftaran akun pelanggan, dengan aman dari verifikasi ganda oleh dua admin.
- Yang dikerjakan:
  - `/admin/akun` (`Admin\VerifikasiAkunController`, grup rute `auth` + `akun.diterima` + `role:admin`): tab Menunggu (bawaan), Diterima, Ditolak, Semua masing-masing dengan jumlah; pencarian nama atau email (karakter `%` dan `_` dianggap huruf biasa); pagination 10 per halaman dengan filter ikut terbawa. Antrean Menunggu diurutkan dari yang paling lama mendaftar, tab lain dari yang terbaru. Hanya akun pelanggan yang ditampilkan.
  - Tabel: nama, email, nomor HP, tanggal daftar (relatif, tanggal lengkap di `title`), badge status, aksi. Pada tab selain Menunggu aksi diganti info "Oleh {admin}", tanggal, dan alasan penolakan.
  - Terima: modal konfirmasi. Tolak: modal dengan textarea alasan wajib (`TolakAkunRequest`, 5 sampai 500 karakter). Bila alasan kosong, halaman dibuka lagi pada filter yang sama dan modal tolak untuk akun itu terbuka kembali dengan pesan error dan isian dipertahankan. Satu modal Terima dan satu modal Tolak dipakai bersama; akun terpilih disimpan di state Alpine.
  - `diverifikasi_oleh` dan `diverifikasi_pada` disimpan lewat `forceFill`; alasan penolakan masuk ke `catatan_verifikasi` dan terlihat oleh pendaftar di halaman cek status.
  - Keamanan konkuren: `DB::transaction` + `lockForUpdate()` pada baris akun, lalu status dibaca ulang dari database di dalam transaksi. Bila sudah bukan "menunggu": toast "Akun ini sudah diverifikasi oleh admin lain." Akun admin tidak bisa diverifikasi (403 untuk permintaan buatan).
  - Badge jumlah akun menunggu di sidebar admin lewat view composer (`components.layouts.admin`), tampil di semua halaman admin; berkurang setelah aksi.
  - Toast hasil aksi dan redirect kembali ke daftar dengan tab, pencarian, dan halaman yang sama (halaman terakhir yang kosong dialihkan ke halaman terakhir yang ada).
  - Tampilan pagination sendiri (`resources/views/pagination/kriuk.blade.php`) berbahasa Indonesia dengan token desain, menggantikan bawaan Laravel (berbahasa Inggris dan kontras 2,63:1 di mode gelap). Entitas HTML di `lang/id/pagination.php` dihapus.
  - Mobile: email, nomor HP, tanggal, dan status dipindah ke bawah nama supaya kolom Aksi tetap terlihat tanpa menggeser tabel.
- Perintah penting yang dijalankan: `npm run build`, `php artisan test`, uji browser headless (Chrome + puppeteer-core) terhadap server dan database asli dengan akun uji berawalan `uji-l18-` yang dihapus kembali
- File dibuat/diubah: `app/Http/Controllers/Admin/VerifikasiAkunController.php`, `app/Http/Requests/TolakAkunRequest.php`, `app/Models/User.php` (scope `pelanggan`), `app/Providers/AppServiceProvider.php`, `routes/web.php`, `resources/views/admin/akun/index.blade.php`, `resources/views/pagination/kriuk.blade.php`, `resources/views/components/layouts/admin.blade.php`, `lang/id/pagination.php`, `tests/Feature/Admin/VerifikasiAkunTest.php`
- Hasil verifikasi: `php artisan test` 227 lulus (33 test baru: akses pelanggan dan tamu, tab, jumlah, pencarian, urutan, pagination, tanggal relatif, terima, tolak dengan dan tanpa alasan, modal dibuka ulang, verifikasi ganda, simulasi balapan dengan model usang, akun admin dilindungi, injeksi input diabaikan, badge sidebar, alur lengkap daftar sampai login). Uji browser 47 dari 47 lulus: `/admin/akun` di 375px dan 1280px, light dan dark, tanpa scroll horizontal, tanpa error console, kontras AA, 39 tab stop dengan indikator fokus; badge 13 lalu berkurang; pencarian; tolak tanpa alasan lalu dengan alasan; verifikasi ganda; 403 untuk pelanggan dan untuk akun admin; alur lengkap: daftar, cek status (menunggu), login ditolak, admin terima lewat modal, cek status (diterima, tombol "Masuk sekarang"), login berhasil. Akun uji dihapus; `lsp` kembali 4 user, 8 pesanan, 19 menu, 1 akun menunggu (sari).
- Commit: feat(L18): admin verifikasi pendaftaran akun
- Catatan & risiko: Cacat yang ditemukan dan diperbaiki lewat uji: pagination bawaan berbahasa Inggris dan berkontras rendah, teks `&laquo;` tampil literal setelah tampilan diganti, dan di mobile kolom Aksi terlempar keluar layar. Uji balapan di test memakai simulasi (perubahan database tepat setelah route binding); penguncian baris sungguhan (`FOR UPDATE`) hanya berlaku di MySQL, SQLite di test mengabaikannya, tetapi pembacaan ulang status di dalam transaksi tetap diuji. Pendaftar yang ditolak belum punya alur "ajukan ulang" (email unik). Admin tidak dapat membatalkan keputusan menerima atau menolak.
- Screenshot: L18-S1-prompt, L18-S2-laporan, L18-S3-log; khusus: `/admin/akun` (tab Menunggu dengan badge di sidebar), modal Terima, modal Tolak dengan error alasan wajib, toast hasil, tab Ditolak dengan alasan, tampilan mobile, dan hasil uji manual alur lengkap (cek status Diterima lalu halaman `/menu` setelah login).

## Langkah 19 – Beranda
- Tanggal: 25 November 2026
- Tujuan: Halaman beranda `/` dengan hero berisi video (unsur multimedia), kategori, menu populer, pengumuman terbaru, dan cara pesan.
- Yang dikerjakan:
  - `BerandaController` menggantikan view placeholder. Tiga query tetap berapa pun datanya: kategori, menu populer yang tersedia (6 teratas, kategorinya dimuat sekaligus dengan `with('kategori')`), dan 3 pengumuman terbit terbaru.
  - Hero: headline "Ayam kriuk, panas dari dapur.", jam buka dan estimasi siap 15 menit, tombol "Lihat menu" (brand) dan "Cek status pesanan" (outline).
  - Video: `<video autoplay muted loop playsinline preload="metadata" poster>` dari `public/videos/hero.mp4`, poster `public/images/hero-poster.jpg`. Tombol jeda/putar (`aria-label` yang berganti, bisa dioperasikan dengan keyboard). Pengguna yang memilih "kurangi gerakan" di sistemnya mendapat video dalam keadaan berhenti (WCAG 2.2.2). Tiga keadaan: ada video, hanya ada poster, atau belum ada keduanya (kotak placeholder, tanpa galat).
  - `public/videos/README.txt` dan `public/images/README.txt` menjelaskan file yang harus diletakkan (MP4 H.264 1280x720, 8 sampai 20 detik, tanpa audio, di bawah 5 MB; poster JPG 1280x720 di bawah 200 KB).
  - Strip kategori (chip horizontal yang bisa digeser) menautkan ke `/menu?kategori=slug`.
  - Menu populer: panel dengan sup jumlah, grid kartu (gambar atau placeholder, kategori, nama, harga) dan tombol "Pesan" yang sementara menautkan ke `/menu`.
  - Pengumuman terbaru (3 terbit, terbaru dulu, draf dan yang dijadwalkan tidak ikut), serta "Cara pesan" 4 langkah dengan utility `step` sesuai alur status pesanan.
  - Section dipisahkan `stripe-divider`. Ajakan "Daftar" hanya untuk tamu.
- Perintah penting yang dijalankan: `npm run build`, `php artisan test`, uji browser headless (Chrome + puppeteer-core) termasuk video dan poster uji yang dibuat dengan MediaRecorder lalu dihapus
- File dibuat/diubah: `app/Http/Controllers/BerandaController.php`, `routes/web.php`, `resources/views/beranda.blade.php`, `public/videos/README.txt`, `public/images/README.txt`, `tests/Feature/{BerandaTest,LayoutTest,ExampleTest}.php`
- Hasil verifikasi: `php artisan test` 242 lulus (15 test beranda baru, termasuk jumlah query yang tetap walau data bertambah dengan `preventLazyLoading` aktif). Uji browser 42 dari 43 lulus; satu yang ditandai hanyalah keterbatasan skrip (nilai CSS `counter()` tidak dikembalikan sebagai angka), nomor 1 sampai 4 terlihat benar di screenshot. Hasil: beranda di 375px dan 1280px, light dan dark, dalam keadaan tanpa media dan dengan video: tanpa scroll horizontal, tanpa error console, kontras teks AA; 34 tab stop dengan indikator fokus; video terputar otomatis, tombol menjeda dan memutar, label berganti, Enter bekerja, reduced-motion membuatnya berhenti; keadaan hanya poster; file uji dihapus.
- Commit: feat(L19): beranda dengan video hero
- Catatan & risiko: Video dan poster sungguhan belum ada; Anda perlu meletakkannya (lihat README.txt di kedua folder). Beranda kini membaca database, sehingga test yang membuka `/` memakai `RefreshDatabase`. Tautan pengumuman dan "Cek status pesanan" mengarah ke halaman yang dibuat di langkah berikutnya (404 atau minta login sementara). Foto menu belum ada, jadi kartu memakai placeholder sampai foto diisi (`storage/app/public/menu/DAFTAR-FOTO.txt`).
- Screenshot: L19-S1-prompt, L19-S2-laporan, L19-S3-log; khusus: beranda penuh di 1280px (light dan dark), beranda di 375px, hero dengan video dan tombol jeda, serta isi `public/videos/README.txt`.

## Langkah 20 – Katalog menu
- Tanggal: 25 November 2026
- Tujuan: Halaman `/menu` (dapat dibuka tamu) dengan filter kategori, pencarian nama, urutan, pagination, dan detail menu.
- Yang dikerjakan:
  - `MenuController`: filter `?kategori=` (slug; yang tidak dikenal diabaikan), `?q=` (nama, karakter `%` dan `_` dianggap huruf biasa), `?urutan=` (`populer` bawaan, `termurah`, `termahal`), 12 menu per halaman dengan `withQueryString()` sehingga filter tetap saat pindah halaman. Parameter bertipe array atau nilai asing diabaikan. Halaman di luar batas dialihkan ke halaman terakhir.
  - Menu yang masih tersedia selalu di depan, menu "Habis" di belakang, apa pun urutannya. Menu yang dihapus (soft delete) tidak tampil.
  - Jumlah hasil ("19 menu ditemukan di Burger untuk "pedas"") dalam `role="status"` agar diumumkan pembaca layar, dengan tautan "Hapus filter".
  - Kartu: foto 4:3 `object-cover` `loading="lazy"` `alt=nama` atau placeholder, kategori, nama, deskripsi `line-clamp-2`, harga mono `tabular-nums`, badge "Populer"; menu habis: foto diredupkan, badge "Habis", tombol Tambah nonaktif (teks tetap terbaca, hanya foto yang diredupkan).
  - Detail menu dalam satu modal bersama (foto besar atau placeholder, kategori, badge, deskripsi lengkap, harga, tombol "Tambah ke keranjang"). Satu elemen fokus per kartu: judul berupa tombol yang area kliknya diperluas ke seluruh kartu (`::after`), tombol Tambah `z-10` agar tetap bisa diklik sendiri.
  - Tombol Tambah belum berfungsi (Langkah 21) tetapi membawa `data-aksi="tambah-keranjang"`, `data-menu-id`, `data-menu-nama`, `data-menu-harga`.
  - Empty state berbeda untuk "tidak ada yang cocok" (dengan tombol lihat semua menu) dan "menu belum tersedia". Eager loading `with('kategori')`; jumlah query tetap.
  - Halaman placeholder `menu-placeholder` dihapus; dropdown urutan mengirim form otomatis saat dipilih (tombol Cari tetap ada tanpa JavaScript).
- Perintah penting yang dijalankan: `npm run build`, `php artisan test`, uji browser headless (Chrome + puppeteer-core) terhadap server dan database asli (19 menu seeder)
- File dibuat/diubah: `app/Http/Controllers/MenuController.php`, `routes/web.php`, `resources/views/menu/index.blade.php`, `resources/views/menu-placeholder.blade.php` (dihapus), `tests/Feature/MenuKatalogTest.php`, `tests/Feature/Auth/KeluarDanHeaderTest.php`
- Hasil verifikasi: `php artisan test` 268 lulus (26 test katalog baru: akses tamu, filter kategori, pencarian dan escape karakter SQL, urutan, menu habis, atribut data, badge Populer, harga mono, line-clamp, foto lazy dan placeholder, modal, pagination dengan filter terbawa, halaman di luar batas, jumlah query tetap tanpa lazy loading). Uji browser 34 dari 35 lulus (satu ditandai hanyalah pemotongan nama di skrip uji): `/menu` di 375px dan 1280px, light dan dark, tanpa scroll horizontal, tanpa error console, kontras AA; filter Burger, cari "pedas" di dalam kategori, urutan termahal dan termurah (harga menurun dan menaik), pagination, empty state, klik area foto membuka modal, klik Tambah tidak membuka modal, Esc menutup, modal menu habis, 49 tab stop semuanya punya indikator fokus.
- Commit: feat(L20): katalog menu dengan filter dan pencarian
- Catatan & risiko: Foto menu belum ada (placeholder tampil sampai diisi sesuai `DAFTAR-FOTO.txt`). Tombol Tambah belum melakukan apa pun sampai Langkah 21. Pencarian hanya pada nama menu (sesuai spesifikasi), bukan deskripsi. Judul modal statis "Detail menu"; nama menu tampil sebagai judul kedua di dalam modal. Data modal dikirim sebagai JSON di atribut tiap kartu (12 per halaman), cukup ringan untuk skala ini.
- Screenshot: L20-S1-prompt, L20-S2-laporan, L20-S3-log; khusus: `/menu` (semua kategori), `/menu?kategori=burger`, hasil pencarian kosong, modal detail menu, dan halaman 2 dengan menu "Habis".


## Langkah 21 – Keranjang belanja
- Tanggal: 25 November 2026, WIB
- Tujuan: Pelanggan atau tamu bisa mengisi keranjang berbasis session, tanpa memuat ulang halaman, dengan harga dan ketersediaan selalu dari database.
- Yang dikerjakan:
  - Class `App\Support\Keranjang` (tambah, ubah, hapus, kosongkan, items, jumlahItem, total, ringkasan). Session hanya menyimpan `[menu_id => jumlah]`; harga dan ketersediaan dibaca dari DB lewat satu query `whereIn`. Menu habis atau terhapus otomatis dikeluarkan dengan pesan; jumlah dibatasi 1-20 dan data session yang dimanipulasi dikoreksi. Didaftarkan `scoped` di `AppServiceProvider`.
  - Endpoint JSON `GET /keranjang`, `POST /keranjang/tambah`, `PATCH /keranjang/{menuId}`, `DELETE /keranjang/{menuId}` (CSRF, validasi di Form Request, balasan berisi keranjang terbaru; 422 bila aturan bisnis dilanggar).
  - Front-end: wrapper `resources/js/http.js` (`kirimJson`, toast error untuk jaringan putus, 419, 422, 429, 5xx), store Alpine `keranjang` dengan antrean permintaan, tombol Tambah berubah menjadi stepper, badge header, toast "Ditambahkan ke keranjang."
  - Sheet keranjang (kanan di desktop, bawah di mobile) dan halaman `/keranjang` (bar total menempel di atas navigasi bawah pada mobile, empty state ke menu). Tanpa JavaScript: form biasa tetap bekerja dan `/keranjang` menyediakan versi `<noscript>`.
  - Bug yang ditemukan uji browser dan diperbaiki: klik cepat pada "+" mengirim jumlah yang sama (jumlah dihitung saat klik). Kini dihitung di dalam antrean (`naikkan`, `kurangi`, `tambahSekali`).
- Perintah penting yang dijalankan: `php artisan test`, `npm run build`, `php artisan serve`, uji browser headless (Chrome + puppeteer-core) terhadap server dan database asli
- File dibuat/diubah: `app/Support/Keranjang.php`, `app/Support/BarisKeranjang.php`, `app/Support/KeranjangException.php`, `app/Http/Controllers/KeranjangController.php`, `app/Http/Requests/*KeranjangRequest.php`, `app/Providers/AppServiceProvider.php`, `routes/web.php`, `resources/js/{http,keranjang,app}.js`, `resources/views/components/{stepper,sheet,keranjang-daftar,keranjang-total}.blade.php`, `resources/views/components/layouts/app.blade.php`, `resources/views/keranjang/index.blade.php`, `resources/views/menu/index.blade.php`, `resources/views/partials/head.blade.php`, `tests/Unit/KeranjangTest.php`, `tests/Feature/KeranjangTest.php`, `docs/DESAIN.md`
- Hasil verifikasi: `php artisan test` 331 lulus; `npm run build` berhasil; uji browser 47 dari 47 lulus (tambah, stepper, klik cepat 5x, sheet desktop dan mobile, modal detail, menu habis saat di keranjang, jaringan putus, respons 419, halaman /keranjang 375 dan 1280 px terang dan gelap, alur tanpa JS, fokus keyboard). Data menu dipulihkan (19 menu, 2 tidak tersedia).
- Commit: feat(L21): keranjang belanja
- Catatan & risiko: Tombol "Lanjut ke checkout" mengarah ke `/checkout` yang baru dibuat di langkah berikutnya. Race klik cepat hanya diuji di browser, bukan di PHPUnit. Laravel 13 menerima request same-origin lewat header `Sec-Fetch-Site` walau token CSRF salah, jadi respons 419 pada uji browser disimulasikan; token tetap wajib untuk request lintas situs.
- Screenshot: L21-S1-prompt, L21-S2-laporan, L21-S3-log; khusus: `/menu` dengan stepper aktif, sheet keranjang di desktop, bottom sheet di mobile, `/keranjang` (isi dan empty state) di 375 px, toast jaringan putus.


## Langkah 22 – Checkout dan pembuatan pesanan
- Tanggal: 25 November 2026, WIB
- Tujuan: Pelanggan yang sudah masuk bisa mengubah keranjang menjadi pesanan berstatus menunggu verifikasi, dengan harga dan total sepenuhnya dihitung server.
- Yang dikerjakan:
  - Rute `GET /checkout` dan `POST /checkout` di grup pelanggan (auth, akun.diterima, role:pelanggan). Tamu diarahkan ke `/masuk` lalu kembali ke checkout (url.intended); admin mendapat 403; keranjang kosong dialihkan ke `/keranjang`.
  - Halaman checkout: tipe layanan sebagai radio-card (Makan di tempat atau Bawa pulang), catatan opsional maksimal 255 dengan placeholder "Tanpa sambal, ayam bagian paha", dan ringkasan pesanan.
  - `App\Support\BuatPesanan`: dalam `DB::transaction` membaca ulang menu dengan `lockForUpdate`, menolak bila ada menu tidak tersedia atau terhapus, membuat pesanan `menunggu_verifikasi`, membuat detail dengan snapshot nama dan harga, menghitung total di server, lalu mengosongkan keranjang setelah transaksi berhasil. Input dari browser hanya tipe layanan, catatan, dan token (`CheckoutRequest`).
  - `App\Support\TokenCheckout`: token sekali pakai di session, dihabiskan lewat `Cache::add` yang atomik supaya dua permintaan bersamaan yang membaca session lama tetap hanya membuat satu pesanan. Di browser, tombol kirim `disabled` saat proses.
  - Redirect ke `/pesanan/{kode}` (halaman sementara, dilindungi `PesananPolicy`) dengan toast "Pesanan KRK-... terkirim, menunggu konfirmasi admin."
  - Tombol "Lanjut ke checkout" kini memakai `route('checkout')`.
- Perintah penting yang dijalankan: `php artisan test`, `npm run build`, `php artisan serve`, uji browser headless (Chrome + puppeteer-core) terhadap server dan database asli
- File dibuat/diubah: `app/Support/{BuatPesanan,TokenCheckout,CheckoutException}.php`, `app/Http/Controllers/{CheckoutController,PesananController}.php`, `app/Http/Requests/CheckoutRequest.php`, `routes/web.php`, `resources/views/checkout/index.blade.php`, `resources/views/pesanan/show.blade.php`, `resources/views/components/keranjang-total.blade.php`, `resources/views/keranjang/index.blade.php`, `tests/Feature/CheckoutTest.php`, `docs/DESAIN.md`
- Hasil verifikasi: `php artisan test` 358 lulus (27 test checkout baru: tamu, admin, akun belum diterima, keranjang kosong, total dari database walau request dimanipulasi, harga berubah, snapshot, menu habis atau terhapus, validasi, rollback transaksi, double submit termasuk dua permintaan bersamaan, kepemilikan pesanan); `npm run build` berhasil; uji browser 30 dari 30 lulus (tamu ke masuk lalu kembali ke checkout, klik ganda menghasilkan satu pesanan, isi database sesuai, toast, menu habis saat checkout, 375 dan 1280 px terang dan gelap, tanpa JavaScript, admin 403). Data uji (pesanan dan detail yang dibuat skrip) dihapus; database kembali ke 8 pesanan dan 2 menu tidak tersedia.
- Commit: feat(L22): checkout dan pembuatan pesanan
- Catatan & risiko: Halaman `/pesanan/{kode}` sengaja sederhana; daftar "Pesanan saya", linimasa status, pembatalan, dan pembayaran dikerjakan di langkah berikutnya (tautan "Pesanan saya" di navigasi masih mengarah ke `/pesanan` yang belum ada). Admin melihat pesanan lewat halaman admin nanti, jadi rute ini khusus pelanggan. Pada pengujian PHPUnit, objek `Keranjang` dibagi antar permintaan dalam satu test sehingga test memanggil `forgetScopedInstances()`; di produksi tiap permintaan memakai objek baru. Tidak ada kolom atau migration baru.
- Screenshot: L22-S1-prompt, L22-S2-laporan, L22-S3-log; khusus: `/checkout` (desktop dan 375 px, termasuk pilihan Bawa pulang dan catatan terisi), galat validasi catatan, pesan menu habis di checkout, halaman `/pesanan/KRK-...` dengan toast sukses.


## Langkah 23 – Pesanan saya dan status real-time
- Tanggal: 25 November 2026, WIB
- Tujuan: Pelanggan bisa melihat daftar dan detail pesanannya, memantau perubahan status tanpa reload, dan membatalkan pesanan yang belum dibayar.
- Yang dikerjakan:
  - `/pesanan`: tab Aktif, Selesai, Ditolak/Dibatalkan dengan jumlah per tab (satu query), kartu berisi kode mono, tanggal Indonesia, jumlah item (`withSum`, tanpa N+1), total, badge status, dan "Bayar sekarang" bila menunggu pembayaran; pagination 10 per halaman.
  - `/pesanan/{kode}` (PesananPolicy): timeline `x-steps` (`LinimasaPesanan`), alasan penolakan, rincian item, total, info pembayaran terbaru beserta statusnya dan catatan admin, serta tombol Bayar / Unggah ulang bukti / Batalkan sesuai status. Pembatalan memakai modal konfirmasi.
  - `POST /pesanan/{kode}/batal`: `Pesanan::batalkan()` membaca ulang status dengan `lockForUpdate` dalam transaksi dan memakai `StatusPesanan::bisaDibatalkan()`, jadi halaman lama yang masih menampilkan tombol tidak bisa membatalkan pesanan yang sudah berubah status.
  - Polling: `GET /pesanan/{kode}/status` (JSON, throttle 30 per menit) dipanggil tiap 10 detik oleh `pantauPesanan` (Alpine) hanya saat tab terlihat (`document.visibilityState`) dan berhenti pada status final. HTML baru (badge, timeline, pembayaran, tombol) hanya dikirim bila `versi` berubah, lalu toast "Status pesanan diperbarui: ...". Komentar di kode menjelaskan kenapa polling (sederhana, tanpa server WebSocket).
  - Perbaikan desain yang ditemukan uji kontras: teks badge info pada mode gelap 4,2:1 di atas kartu, kini `--info-text` dicampur putih 25%.
- Perintah penting yang dijalankan: `php artisan test`, `npm run build`, `php artisan serve`, `php artisan tinker --execute` (mengubah status saat uji polling), uji browser headless (Chrome + puppeteer-core)
- File dibuat/diubah: `app/Enums/StatusPesanan.php`, `app/Models/Pesanan.php`, `app/Support/LinimasaPesanan.php`, `app/Http/Controllers/PesananController.php`, `routes/web.php`, `resources/views/pesanan/{index,show,_status}.blade.php`, `resources/views/components/layouts/app.blade.php`, `resources/js/{pesanan,app}.js`, `resources/css/app.css`, `tests/Feature/PesananSayaTest.php`, `tests/Unit/Enums/StatusPesananTest.php`, `docs/DESAIN.md`
- Hasil verifikasi: `php artisan test` 401 lulus (41 test baru: pelanggan A tidak bisa melihat pesanan B, endpoint status JSON, batal hanya pada status yang diizinkan, tab, timeline, lazy loading, jumlah query tetap); `npm run build` berhasil; uji browser terhadap server dan database asli lulus, termasuk uji manual polling: status KRK-261125-0003 diubah lewat tinker (menunggu_verifikasi -> menunggu_pembayaran -> menunggu_konfirmasi_pembayaran -> ditolak) dan halaman berubah sendiri tanpa reload dengan toast; tab tersembunyi tidak mengirim permintaan, polling berhenti setelah status final, modal batal bekerja. Data uji dipulihkan ke status awal.
- Commit: feat(L23): pesanan saya dan status real-time
- Catatan & risiko: Tombol "Bayar sekarang" dan "Unggah ulang bukti" mengarah ke `/pesanan/{kode}/bayar` yang baru dibuat di Langkah 24 (sampai itu tampil 404). Polling punya jeda sampai 10 detik, sengaja sederhana. Admin belum punya halaman pesanan (Langkah 26 dan seterusnya), jadi rute ini khusus pelanggan.
- Screenshot: L23-S1-prompt, L23-S2-laporan, L23-S3-log; khusus: `/pesanan` (tiga tab), `/pesanan/KRK-...` pada status menunggu verifikasi lalu setelah berubah sendiri (dua screenshot berdampingan beserta toast), modal konfirmasi batal, detail pesanan ditolak dengan alasan, detail pesanan dibatalkan.


## Langkah 24 – Konfirmasi pembayaran dengan upload bukti
- Tanggal: 25 November 2026, WIB
- Tujuan: Pelanggan bisa membayar pesanan yang sudah diterima admin dengan mengunggah bukti, dan bukti itu tersimpan aman serta hanya bisa dilihat pemilik dan admin.
- Yang dikerjakan:
  - `GET/POST /pesanan/{kode}/bayar`, hanya untuk pemilik (`PesananPolicy::bayar`) dan hanya bila `Pesanan::bisaDibayar()` (memakai `StatusPesanan::bisaBerubahKe`, yaitu status menunggu_pembayaran). Status salah: kembali ke detail pesanan dengan pesan. Dicek di controller, di `BayarRequest` (sebelum validasi isian), dan lagi di dalam transaksi.
  - Halaman bayar: total yang harus dibayar, radio-card metode (Transfer bank, QRIS, E-wallet), instruksi per metode (rekening contoh bertuliskan "contoh untuk demo", gambar QRIS contoh `public/images/qris-contoh.svg`, nomor e-wallet) dengan tombol Salin, lalu form nama pengirim, jumlah, dan bukti. Data tujuan ada di `config/pembayaran.php`.
  - Jumlah harus sama dengan total pesanan di database (boleh ditulis 52000, 52.000, atau Rp 52.000); bila beda, pesan menyebut jumlah yang diisi dan total yang benar. Bukti: jpg, png, atau webp (diperiksa ekstensi dan mime) maksimal 2 MB; pesan galat Bahasa Indonesia.
  - Komponen baru `x-file-input` (Alpine `inputBerkas`): pratinjau gambar, nama dan ukuran, tombol Ganti, pemeriksaan jenis dan ukuran di browser.
  - `App\Support\BayarPesanan`: dalam `DB::transaction` dengan `lockForUpdate` membaca ulang status, menyimpan bukti ke disk `local` (storage/app/private/bukti-pembayaran/, nama acak 40 karakter), membuat pembayaran status menunggu, dan memindahkan pesanan ke menunggu_konfirmasi_pembayaran. Bila transaksi gagal, file bukti dihapus lagi.
  - Rute terproteksi `GET /pembayaran/{pembayaran}/bukti` (login + akun diterima, tanpa batasan role) dengan `PembayaranPolicy::lihatBukti`: pemilik pesanan dan admin saja. Respons memakai `nosniff` dan `Cache-Control: private`.
  - Pembayaran sebelumnya ditolak: catatan admin tampil di atas form, tombol di detail pesanan menjadi "Unggah ulang bukti". Detail pesanan menampilkan tautan "Lihat bukti pembayaran".
  - Perbaikan desain yang ditemukan uji kontras: teks keterangan di dalam alert merah memakai warna muted (4,0:1), kini warna teks biasa.
- Perintah penting yang dijalankan: `php artisan test`, `npm run build`, `php artisan route:list`, `php artisan serve`, uji browser headless (Chrome + puppeteer-core) terhadap server dan database asli
- File dibuat/diubah: `config/pembayaran.php`, `public/images/qris-contoh.svg`, `app/Support/{BayarPesanan,PembayaranException}.php`, `app/Http/Controllers/PembayaranController.php`, `app/Http/Requests/BayarRequest.php`, `app/Policies/PembayaranPolicy.php`, `app/Models/Pesanan.php`, `routes/web.php`, `resources/views/pembayaran/create.blade.php`, `resources/views/components/file-input.blade.php`, `resources/views/pesanan/{_status,index}.blade.php`, `resources/js/{pembayaran,app}.js`, `tests/Feature/PembayaranTest.php`, `docs/DESAIN.md`
- Hasil verifikasi: `php artisan test` 437 lulus (36 test baru dengan `Storage::fake`: bayar valid mengubah status, jumlah salah ditolak, bukan gambar dan lebih dari 2 MB ditolak, orang lain tidak bisa membuka bukti, tidak bisa bayar pada status yang salah, kirim ganda, rollback transaksi dan file dihapus, unggah ulang); `npm run build` berhasil; uji browser 32 dari 32 lulus (tombol Salin dan clipboard, QRIS, pratinjau dan galat file di browser, jumlah salah, bayar sukses, bukti 200 image/jpeg untuk pemilik dan admin, tamu ke /masuk, /storage tidak bisa mengakses file, catatan admin, 375 dan 1280 px terang dan gelap, tanpa JavaScript). Data uji dihapus dan status pesanan dipulihkan.
- Commit: feat(L24): konfirmasi pembayaran dengan upload bukti
- Catatan & risiko: Verifikasi pembayaran oleh admin (terima atau tolak) dikerjakan di langkah berikutnya, jadi pembayaran ditolak pada uji dibuat lewat database. Setelah galat validasi, browser tidak bisa mengisi ulang file, jadi bukti perlu dipilih lagi. Batas unggah PHP di Laragon 2 GB, jadi batas 2 MB dijaga oleh aturan validasi Laravel, bukan oleh php.ini. Akses `/storage/{path}` pada disk local dijawab 403 (rute `serve` Laravel hanya untuk URL bertanda tangan).
- Screenshot: L24-S1-prompt, L24-S2-laporan, L24-S3-log; khusus: `/pesanan/KRK-.../bayar` (metode transfer, QRIS), pratinjau bukti, galat jumlah salah, galat file, detail pesanan setelah bayar (dengan tautan bukti), halaman bayar dengan catatan admin penolakan.


## Langkah 25 – Halaman pengumuman
- Tanggal: 25 November 2026, WIB
- Tujuan: Pengunjung (tamu maupun pelanggan) bisa membaca pengumuman yang sudah terbit, lengkap dengan gambar dan video.
- Yang dikerjakan:
  - `GET /pengumuman`: daftar pengumuman terbit (`scopeTerbit`), terbaru dulu, pagination 6 per halaman, kartu berisi thumbnail (atau placeholder), judul, ringkasan, dan tanggal Indonesia. Kolom `isi` tidak diambil di daftar dan tidak ada relasi yang dimuat, jadi jumlah query tetap.
  - `GET /pengumuman/{slug}`: judul, tanggal, penulis (eager load `penulis`), gambar, video, dan isi. Video YouTube dipasang sebagai iframe `youtube-nocookie` dengan `title` dan `loading="lazy"`; file video unggahan memakai `<video controls>`; tautan yang bukan YouTube diabaikan.
  - Isi dirender aman dari XSS: `Pengumuman::paragrafIsi()` memecah teks menjadi paragraf dan view memakai `{{ }}` (di-escape), tanpa HTML mentah. Tipografi: lebar baca `max-w-prose`, `leading-7`.
  - Draf dan pengumuman terjadwal (waktu terbit belum tiba) menghasilkan 404 di daftar maupun detail; isi draf tidak bocor lewat tebakan slug.
  - Tautan di beranda kini memakai `route('pengumuman.index')` dan `route('pengumuman.show')`.
- Perintah penting yang dijalankan: `php artisan test`, `npm run build`, `php artisan serve`, uji browser headless (Chrome + puppeteer-core) terhadap server dan database asli
- File dibuat/diubah: `app/Http/Controllers/PengumumanController.php`, `app/Models/Pengumuman.php`, `routes/web.php`, `resources/views/pengumuman/{index,show}.blade.php`, `resources/views/beranda.blade.php`, `tests/Feature/PengumumanPublikTest.php`, `docs/DESAIN.md`
- Hasil verifikasi: `php artisan test` 457 lulus (20 test baru: draf dan terjadwal 404, terbit tampil, urutan terbaru, pagination, thumbnail atau placeholder, jumlah query tetap, escape XSS pada judul, ringkasan, dan isi, iframe youtube-nocookie dengan title dan lazy, tautan non-YouTube ditolak, elemen video dengan controls); `npm run build` berhasil; uji browser 18 dari 18 lulus (tamu membuka daftar dan detail, urutan, klik kartu, iframe, draf 404, 375 dan 1280 px terang dan gelap tanpa scroll horizontal dan kontras AA). Tidak ada perubahan data di database.
- Commit: feat(L25): halaman pengumuman
- Catatan & risiko: Belum ada pengumuman bergambar atau berfile video di data contoh (seeder hanya punya satu video YouTube), jadi tampilan gambar dan `<video>` diuji lewat PHPUnit; keduanya terisi setelah admin mengelola pengumuman (Langkah berikutnya). Iframe YouTube memerlukan internet. Isi pengumuman berupa teks biasa, belum mendukung format tebal atau tautan.
- Screenshot: L25-S1-prompt, L25-S2-laporan, L25-S3-log; khusus: `/pengumuman` (desktop dan 375 px), `/pengumuman/jam-buka-selama-libur-akhir-tahun` (dengan video), dan halaman 404 untuk draf (`/pengumuman/rencana-layanan-antar-ke-rumah`).


## Langkah 26 – Dashboard admin dengan query SQL
- Tanggal: 25 November 2026, WIB
- Tujuan: Admin melihat ringkasan operasional di `/admin` dengan angka dari query SQL mentah, dan sidebar memberi tahu bila ada item baru yang menunggu.
- Yang dikerjakan:
  - `App\Queries\DashboardQuery` (unit "Menggunakan SQL"): semua statistik ditulis sebagai SQL mentah lewat `DB::select()` dengan parameter binding `?`, tanpa interpolasi string. Isinya: `ringkasan()` (lima subquery COUNT/SUM/DATE untuk kartu stat), `menunggu()` (tiga COUNT untuk badge dan polling), `menuTerlaris()` (JOIN detail_pesanan, pesanan, menu, kategori dengan GROUP BY dan SUM, ORDER BY, LIMIT), dan `pendapatanTujuhHari()` (GROUP BY DATE(created_at) dengan SUM; hari kosong diisi 0 di PHP). Setiap query diberi komentar singkat tentang fungsi SQL yang dipakai.
  - Dashboard `/admin`: lima kartu stat bertautan (pesanan hari ini, pendapatan hari ini dari pesanan diproses atau selesai, akun menunggu, pesanan menunggu verifikasi, pembayaran menunggu verifikasi), tabel 5 menu terlaris 7 hari terakhir, dan grafik batang CSS pendapatan 7 hari (monokrom, hari ini berwarna brand, label angka, tanpa library grafik).
  - `GET /admin/menunggu` (JSON, throttle 60 per menit) dan polling 15 detik (`pantauAdmin`, hanya saat tab terlihat): badge sidebar Akun, Pesanan, dan Pembayaran serta kartu stat yang sesuai diperbarui tanpa reload; toast "Ada pesanan baru" (juga untuk bukti pembayaran dan pendaftar baru) hanya bila jumlah naik.
  - Halaman sementara `admin/dashboard-placeholder` dihapus. Badge sidebar kini memakai store Alpine `menunggu`, sehingga test lama yang mencocokkan markup badge disesuaikan.
- Perintah penting yang dijalankan: `php artisan test`, `npm run build`, `php artisan serve`, `mysql` (angka pembanding dengan rumusan berbeda), uji browser headless (Chrome + puppeteer-core) terhadap server dan database asli
- File dibuat/diubah: `app/Queries/DashboardQuery.php`, `app/Http/Controllers/Admin/DashboardController.php`, `app/Providers/AppServiceProvider.php`, `app/helpers.php` (`rupiah_ringkas`), `routes/web.php`, `resources/views/admin/dashboard.blade.php`, `resources/views/admin/dashboard-placeholder.blade.php` (dihapus), `resources/views/components/{layouts/admin,stat}.blade.php`, `resources/js/{admin,app}.js`, `tests/Feature/Admin/{DashboardQueryTest,DashboardAdminTest}.php`, `tests/Feature/Admin/VerifikasiAkunTest.php`, `tests/Feature/Auth/KeluarDanHeaderTest.php`, `docs/DESAIN.md`
- Hasil verifikasi: `php artisan test` 479 lulus (22 test baru: DashboardQuery pada data uji yang angkanya dihitung tangan, termasuk batas hari 23.59.59 dan 00.00.00, batas jendela 7 hari, pesanan ditolak dan dibatalkan, menu yang dihapus, pemeriksaan bahwa kode tidak menyambung string ke SQL dan nilai tercatat sebagai binding); `npm run build` berhasil; uji browser 27 dari 27 lulus (semua kartu, tabel, dan grafik cocok dengan SQL pembanding di MySQL; polling: toast dan badge naik dalam 14 detik tanpa reload, jarak permintaan 16 detik, tab tersembunyi tidak mengirim permintaan; 375 dan 1280 px terang dan gelap). Data uji dihapus.
- Commit: feat(L26): dashboard admin dengan query SQL
- Catatan & risiko: Tautan kartu ke `/admin/pesanan` dan `/admin/pembayaran` baru berfungsi setelah halaman itu dibuat (Langkah 27 dan 28); sampai itu menghasilkan 404. Pendapatan dihitung per tanggal pesanan dibuat (bukan tanggal pembayaran diterima) sesuai spesifikasi sederhana soal. Menu terlaris menghitung semua pesanan yang tidak ditolak atau dibatalkan. Pada data contoh hari ini belum ada pesanan diproses atau selesai, jadi pendapatan hari ini Rp 0.
- Screenshot: L26-S1-prompt, L26-S2-laporan, L26-S3-log; khusus: `/admin` (desktop dan 375 px), toast "Ada pesanan baru" setelah ada pesanan baru, badge sidebar, dan potongan `app/Queries/DashboardQuery.php` (bukti SQL mentah dengan binding).


## Langkah 27 – Admin verifikasi pesanan
- Tanggal: 25 November 2026, WIB
- Tujuan: Admin bisa menerima atau menolak pesanan baru dan menandai pesanan selesai, dengan aman bila beberapa admin bekerja bersamaan.
- Yang dikerjakan:
  - `/admin/pesanan`: tujuh tab dengan jumlah (Menunggu verifikasi sebagai bawaan, Menunggu pembayaran, Konfirmasi pembayaran, Diproses, Selesai, Ditolak/Dibatalkan, Semua), pencarian kode atau nama pelanggan (karakter `%` dan `_` di-escape), filter tanggal dibuat (dari dan sampai; tanggal mustahil diabaikan), pagination, antrean verifikasi dari yang paling lama, eager loading dan `withSum` (jumlah query tetap).
  - `/admin/pesanan/{kode}`: data pelanggan, item, total, tipe layanan, catatan, timeline (`LinimasaPesanan`), alasan penolakan, pembayaran terbaru dengan tautan bukti, dan tombol aksi sesuai status.
  - Aksi: Terima (menunggu_verifikasi ke menunggu_pembayaran), Tolak (modal, alasan wajib minimal 5 karakter, ke ditolak, alasan terlihat oleh pelanggan), Tandai selesai (diproses ke selesai). Terima dan Tolak mencatat verifikator dan waktunya.
  - Unit "Pemrograman paralel" di `App\Support\UbahStatusPesanan`: `DB::transaction` + `lockForUpdate()` + pembacaan ulang status. Perpindahan hanya sah bila status saat ini sama dengan yang dilihat admin DAN `bisaBerubahKe()` mengizinkannya (syarat pertama perlu karena `bisaBerubahKe()` mengizinkan menunggu_konfirmasi ke menunggu_pembayaran untuk alur pembayaran ditolak). Bila sudah berubah, pesan "Pesanan ini sudah diproses admin lain." dan data tidak tertimpa. Komentar di kode menjelaskan alasannya.
  - Hasil lewat toast dan redirect ke daftar dengan filter yang sama (atau ke detail bila aksi dari detail). Halaman pelanggan yang terbuka ikut berubah lewat polling Langkah 23.
  - Bug yang ditemukan test dan diperbaiki: tanggal mustahil di filter (misalnya `2026-13-45`) membuat Carbon melempar exception dan halaman error 500; kini diabaikan.
- Perintah penting yang dijalankan: `php artisan test`, `npm run build`, `php artisan serve`, proses PHP paralel terhadap MySQL asli (`paralel.php`), uji browser headless (Chrome + puppeteer-core)
- File dibuat/diubah: `app/Support/UbahStatusPesanan.php`, `app/Http/Controllers/Admin/VerifikasiPesananController.php`, `app/Http/Requests/TolakPesananRequest.php`, `routes/web.php`, `resources/views/admin/pesanan/{index,show}.blade.php`, `tests/Feature/Admin/VerifikasiPesananTest.php`, `docs/DESAIN.md`
- Hasil verifikasi: `php artisan test` 521 lulus (42 test baru: terima, tolak dengan validasi alasan, transisi tidak sah dari semua status, verifikasi ganda dan admin kedua, pesanan yang dibatalkan pelanggan saat admin menekan Terima, objek usang di memori, tab dan jumlah, cari, filter tanggal, pagination, akses tamu dan pelanggan); `npm run build` berhasil; uji browser 30 dari 30 lulus, termasuk uji kunci baris di MySQL asli: proses A menahan kunci 8 detik setelah `SELECT ... FOR UPDATE`, proses B yang mulai 3,5 detik kemudian terblokir 4,4 detik, lalu membaca status baru dan gagal (tepat satu yang berhasil); pelanggan melihat perubahan status sendiri dalam 7 detik. Data uji dipulihkan persis seperti semula.
- Commit: feat(L27): admin verifikasi pesanan
- Catatan & risiko: Test PHPUnit memakai SQLite yang mengabaikan `FOR UPDATE`, jadi kunci baris diuji di MySQL asli lewat dua proses PHP, bukan di PHPUnit. Verifikasi pembayaran (terima atau tolak bukti) dikerjakan di langkah berikutnya; halaman `/admin/pembayaran` yang ditaut sidebar dan dashboard belum ada. Saat pengerjaan MySQL Laragon sempat mati dan dinyalakan kembali dengan `mysqld.exe --defaults-file=my.ini` (data tidak berubah).
- Screenshot: L27-S1-prompt, L27-S2-laporan, L27-S3-log; khusus: `/admin/pesanan` (tab dan filter), modal Terima, modal Tolak dengan galat alasan, toast "Pesanan ini sudah diproses admin lain.", detail pesanan admin, dan halaman pelanggan yang berubah sendiri.


## Langkah 28 – Admin verifikasi pembayaran
- Tanggal: 25 November 2026, WIB
- Tujuan: Admin memeriksa bukti pembayaran lalu menerima (pesanan diproses) atau menolak (pelanggan mengunggah ulang), tanpa risiko dua admin saling menimpa.
- Yang dikerjakan:
  - `/admin/pembayaran`: tab Menunggu (bawaan), Diterima, Ditolak dengan jumlah; kolom kode pesanan, pelanggan, metode, nama pengirim, jumlah dibayar dibanding total (merah dan kata "beda" bila tidak sama), waktu unggah; cari kode atau nama pengirim; pagination; antrean dari yang terlama.
  - `/admin/pembayaran/{id}`: pratinjau bukti dari rute private (dapat diperbesar di modal), data pembayaran, info pesanan dan item, tombol Terima dan Tolak.
  - `App\Support\VerifikasiPembayaran`: satu `DB::transaction` yang mengunci baris pembayaran lalu pesanan (`lockForUpdate`, urutan tetap agar tidak deadlock) dan membaca ulang status keduanya. Terima: pembayaran diterima dan pesanan diproses. Tolak (catatan wajib minimal 5 karakter): pembayaran ditolak dan pesanan kembali ke menunggu_pembayaran. Hanya sah bila pembayaran masih menunggu DAN pesanan masih menunggu konfirmasi; selain itu "Pembayaran ini sudah diverifikasi admin lain." Bila salah satu tabel gagal diubah, keduanya dibatalkan.
  - Catatan penolakan tampil di halaman pelanggan di atas form unggah ulang (dibuat di Langkah 24). Badge sidebar Pembayaran ikut berkurang.
- Perintah penting yang dijalankan: `php artisan test`, `npm run build`, `php artisan serve`, uji browser headless (Chrome + puppeteer-core) terhadap server dan MySQL asli
- File dibuat/diubah: `app/Support/VerifikasiPembayaran.php`, `app/Http/Controllers/Admin/VerifikasiPembayaranController.php`, `app/Http/Requests/TolakPembayaranRequest.php`, `routes/web.php`, `resources/views/admin/pembayaran/{index,show}.blade.php`, `tests/Feature/Admin/VerifikasiPembayaranTest.php`, `docs/DESAIN.md`
- Hasil verifikasi: `php artisan test` 546 lulus (25 test baru: terima dan tolak mengubah dua tabel, verifikasi ganda, kondisi tidak sah, objek usang, rollback atomik dua tabel, tab, cari, jumlah beda, bukti private, alur lengkap tolak lalu unggah ulang lalu terima lalu selesai); `npm run build` berhasil; uji manual alur lengkap di browser lulus 24 dari 24: Budi memesan, admin menerima pesanan, Budi membayar, admin menolak pembayaran (catatan wajib divalidasi), Budi mengunggah ulang, admin menerima, admin menandai selesai, lalu 375 dan 1280 px terang dan gelap. Semua data uji dihapus dan checksum data contoh membuktikan tidak ada yang berubah.
- Commit: feat(L28): admin verifikasi pembayaran
- Catatan & risiko: Pada uji pertama skrip browser sempat salah menolak pembayaran contoh KRK-261125-0001 (salah klik tautan baris pertama); data itu langsung dipulihkan manual ke status semula dan skrip diperbaiki serta diberi pemeriksaan checksum. Kunci baris diuji di MySQL pada Langkah 27 dengan pola yang sama; test PHPUnit memakai SQLite yang mengabaikan FOR UPDATE.
- Screenshot: L28-S1-prompt, L28-S2-laporan, L28-S3-log; khusus: `/admin/pembayaran`, detail dengan bukti, bukti diperbesar di modal, modal Terima, modal Tolak, halaman Budi dengan catatan admin dan "Unggah ulang bukti", dan halaman Budi setelah selesai.


## Langkah 29 – CRUD pengumuman dengan gambar dan video
- Tanggal: 25 November 2026, WIB
- Tujuan: Admin bisa menambah, mengubah, dan menghapus pengumuman, termasuk gambar dan video, tanpa meninggalkan file yatim di storage.
- Yang dikerjakan:
  - `/admin/pengumuman`: daftar dengan badge Terbit, Draf, dan Terjadwal, cari judul, pagination (kolom `isi` tidak diambil, jumlah query tetap).
  - Form tambah dan ubah dengan Form Request terpisah (`StorePengumumanRequest` dan `UpdatePengumumanRequest`, aturan bersama di `SimpanPengumumanRequest`): judul, ringkasan, isi, gambar (jpg, png, webp, maksimal 2 MB, pratinjau), video MP4 (maksimal 20 MB, pratinjau) ATAU tautan YouTube (hanya youtube.com dan youtu.be dengan ID 11 karakter; domain menyerupai seperti `youtube.com.evil.example` ditolak; file dan tautan bersamaan ditolak), serta pilihan Terbitkan sekarang atau Simpan draf.
  - Isi dipilih sebagai teks biasa yang di-escape (bukan HTML atau markdown): paling aman dari XSS dan sama dengan cara halaman publik menampilkannya (Langkah 25). Dijelaskan di komentar kode dan di teks bantuan form.
  - `App\Support\SimpanPengumuman`: file baru disimpan lebih dulu dan dihapus lagi bila database gagal; file lama baru dihapus SETELAH database berhasil; menghapus pengumuman menghapus gambar dan videonya. Mengganti file video dengan tautan YouTube (dan sebaliknya) membersihkan yang lama; tanggal terbit asli dipertahankan saat mengubah pengumuman yang sudah terbit.
  - Hapus lewat modal konfirmasi yang menyebut judul.
  - Komponen `x-file-input` diperluas untuk video (prop `video`, `keterangan`, `alt`, `pesanJenis`).
- Perintah penting yang dijalankan: `php artisan test`, `npm run build`, `php artisan route:list`, `php artisan serve`, uji browser headless (Chrome + puppeteer-core) terhadap server dan MySQL asli
- File dibuat/diubah: `app/Http/Controllers/Admin/PengumumanController.php`, `app/Http/Requests/{SimpanPengumuman,StorePengumuman,UpdatePengumuman}Request.php`, `app/Support/SimpanPengumuman.php`, `app/Models/Pengumuman.php` (`idYoutube` menjadi publik), `routes/web.php`, `resources/views/admin/pengumuman/{index,form}.blade.php`, `resources/views/components/file-input.blade.php`, `resources/js/pembayaran.js`, `tests/Feature/Admin/PengumumanAdminTest.php`, `docs/DESAIN.md`
- Hasil verifikasi: `php artisan test` 585 lulus (39 test baru dengan `Storage::fake`: tambah dengan gambar dan video, draf, ubah dengan ganti gambar (file lama hilang), hapus gambar dan video, hapus pengumuman (file ikut hilang), 6 tautan YouTube sah dan 8 tautan tidak sah, batas ukuran dan jenis file, rollback saat database gagal, pelanggan dan tamu tidak bisa mengakses); `npm run build` berhasil; uji browser 32 dari 32 lulus (alur tambah, ubah, hapus dengan file di storage asli diperiksa muncul dan hilang, pratinjau dan galat di browser, draf 404 untuk tamu, isi ter-escape di halaman publik, 375 dan 1280 px terang dan gelap). Data uji dihapus.
- Commit: feat(L29): CRUD pengumuman dengan gambar dan video
- Catatan & risiko: Mengubah judul membuat slug baru (aturan MembuatSlug dari langkah awal), sehingga tautan lama ke pengumuman itu tidak berlaku lagi. Aturan `mimetypes` video menerima `video/mp4` dan `application/mp4` karena sebagian pendeteksi melaporkan yang kedua. Tidak ada file MP4 sungguhan di komputer ini, jadi uji browser memakai berkas MP4 minimal (lolos validasi server, tetapi tidak bisa diputar); pemutaran video diuji lewat HTML-nya. Satu pengumuman contoh bergambar belum ada: admin bisa mengunggahnya sendiri.
- Screenshot: L29-S1-prompt, L29-S2-laporan, L29-S3-log; khusus: `/admin/pengumuman`, form tambah dengan pratinjau gambar dan video, galat tautan bukan YouTube, form ubah (media saat ini), modal hapus yang menyebut judul.


## Langkah 30 – CRUD menu dan kategori
- Tanggal: 25 November 2026, WIB
- Tujuan: Admin mengelola daftar menu dan kategori tanpa mengganggu riwayat pesanan.
- Yang dikerjakan:
  - `/admin/menu`: thumbnail, kategori, harga, toggle cepat Tersedia dan Populer (PATCH JSON tanpa reload dengan toast), cari nama, filter kategori, tab Aktif dan Terhapus dengan jumlah, pagination, eager loading (jumlah query tetap).
  - Form tambah dan ubah dengan Form Request terpisah (`StoreMenuRequest` dan `UpdateMenuRequest`, aturan bersama di `SimpanMenuRequest`): nama (unik di antara menu yang belum dihapus), kategori, deskripsi, harga (boleh 28000, 28.000, atau Rp 28.000; 500 sampai 1.000.000; pratinjau format rupiah), gambar jpg/png/webp maksimal 2 MB dengan pratinjau, Tersedia dan Populer. `App\Support\SimpanMenu` menyimpan gambar baru lebih dulu, menghapus yang lama setelah database berhasil, dan membersihkan gambar baru bila database gagal.
  - Hapus menu adalah soft delete (gambar dipertahankan agar bisa dipulihkan); filter Terhapus menampilkan tombol Pulihkan. Riwayat pesanan aman karena detail pesanan menyimpan snapshot nama dan harga (diuji). Menu terhapus tidak bisa diubah sebelum dipulihkan (404).
  - Kategori dikelola di halaman yang sama lewat modal (tambah, ubah, hapus; `SimpanKategoriRequest`). Kategori yang masih punya menu, termasuk yang sudah di-soft-delete, tidak bisa dihapus: pesannya menyebut jumlah menunya dan penghitungan dilakukan dalam transaksi dengan kunci baris (juga ada FK restrict di database sebagai pengaman terakhir).
  - Toggle hanya menerima kolom tersedia dan populer; kolom lain (harga, nama) di permintaan diabaikan.
- Perintah penting yang dijalankan: `php artisan test`, `npm run build`, `php artisan route:list`, `php artisan serve`, uji browser headless (Chrome + puppeteer-core) terhadap server dan MySQL asli
- File dibuat/diubah: `app/Http/Controllers/Admin/{MenuController,KategoriController}.php`, `app/Http/Requests/{SimpanMenu,StoreMenu,UpdateMenu,SimpanKategori}Request.php`, `app/Support/SimpanMenu.php`, `routes/web.php`, `resources/views/admin/menu/{index,form}.blade.php`, `resources/views/components/layouts/admin.blade.php`, `resources/js/{menu-admin,app}.js`, `tests/Feature/Admin/MenuAdminTest.php`, `docs/DESAIN.md`
- Hasil verifikasi: `php artisan test` 612 lulus (27 test baru dengan `Storage::fake`: CRUD menu, ganti gambar menghapus file lama, toggle dan penolakan kolom lain, soft delete dan restore, snapshot pesanan tetap, hapus kategori berisi menu ditolak termasuk yang menunya sudah di-soft-delete, akses tamu dan pelanggan); `npm run build` berhasil; uji browser 38 dari 38 lulus (toggle tanpa reload dan efeknya di katalog publik, tambah, ubah, hapus, pulihkan, kategori tambah, ubah, ditolak, dan hapus, 375 dan 1280 px terang dan gelap). Tabel menu dan kategori serta folder gambar terbukti kembali persis seperti semula (checksum).
- Commit: feat(L30): CRUD menu dan kategori
- Catatan & risiko: Hapus permanen menu tidak disediakan (hanya soft delete) agar riwayat tetap aman. Menghapus kategori yang kosong bersifat permanen. Mengubah nama menu membuat slug baru (aturan MembuatSlug). Toggle bergantung pada JavaScript; tanpa JavaScript status tetap bisa diubah lewat form ubah.
- Screenshot: L30-S1-prompt, L30-S2-laporan, L30-S3-log; khusus: `/admin/menu` (daftar dan toggle), form tambah dengan pratinjau harga dan gambar, modal hapus, tab Terhapus, dan bagian Kategori dengan pesan penolakan hapus.


## Langkah 31 – Halaman error dan penanganan exception
- Tanggal: 25 November 2026, WIB
- Tujuan: Aplikasi menampilkan alert yang jelas dan aman saat ada masalah (halaman tidak ada, akses ditolak, sesi habis, server atau database bermasalah, isian salah).
- Yang dikerjakan:
  - Halaman error 403, 404, 419, 429, 500, 503 dan satu halaman khusus database di `resources/views/errors/`, dengan kerangka `x-layouts.galat` (kode mono besar, judul `tracking-tight`, penjelasan manusiawi, tombol Kembali, Coba lagi, dan Ke beranda). 500, 503, dan halaman database berdiri sendiri: tanpa session, login, CSRF, atau database (diuji lewat pemeriksaan sumber dan lewat MySQL yang benar-benar dimatikan).
  - `bootstrap/app.php` (`withExceptions`): (1) `GalatKoneksi` mengenali database yang tidak bisa dihubungi (kode 2002, 2003, 2006, 2013, 1040, 1044, 1045, 1049) lalu menampilkan 503 "Database tidak dapat dihubungi" tanpa stack trace atau detail koneksi, sedangkan kesalahan query biasa tetap 500; (2) `PostTooLargeException` mengembalikan pengguna ke form asal (hanya bila Referer masih di situs ini) dengan toast "File yang kamu unggah terlalu besar..."; karena galat ini muncul sebelum session aktif, pesannya dibawa lewat parameter `?galat=unggahan-terlalu-besar` yang hanya dikenali dari daftar putih dan dihapus dari URL setelah toast tampil; (3) respons JSON selalu `{message}` berbahasa Indonesia tanpa teks Inggris bawaan framework dan tanpa trace (pesan khusus dari `abort(422, '...')` dipertahankan; galat validasi 422 tetap berbentuk `errors`). Fetch wrapper Langkah 21 menampilkan pesan ini sebagai toast.
  - `x-ringkasan-galat`: ringkasan galat validasi `role="alert"` (menerima fokus, tiap butir menaut ke kolom) di atas form daftar, masuk, cek status pendaftaran, akun (dua form, dibatasi kolom masing-masing), checkout, bayar, serta form pengumuman dan menu admin.
  - Rute pratinjau lokal `/_galat/{kode}`.
- Perintah penting yang dijalankan: `php artisan test`, `npm run build`, `mysqladmin shutdown` dan `mysqld --defaults-file` (uji manual database mati), `php artisan serve`, uji browser headless (Chrome + puppeteer-core)
- File dibuat/diubah: `bootstrap/app.php`, `app/Support/{GalatKoneksi,PesanGalat}.php`, `resources/views/components/{layouts/galat,ringkasan-galat,toast}.blade.php`, `resources/views/errors/{403,404,419,429,500,503,database,_tombol}.blade.php`, form di `resources/views/{auth,akun,checkout,pembayaran,admin/menu,admin/pengumuman}`, `routes/web.php`, `tests/Feature/HalamanGalatTest.php`, `docs/DESAIN.md`
- Hasil verifikasi: `php artisan test` 641 lulus (28 test baru: 404 dan 403 kustom, setiap kode galat, sumber halaman error bebas session dan database, tanpa kebocoran detail exception, database mati via koneksi ke port yang tidak ada, pengenal galat koneksi, JSON `{message}`, unggahan terlalu besar, ringkasan galat); `npm run build` berhasil; uji browser 45 dari 45 lulus. UJI MANUAL DATABASE MATI (MySQL benar-benar dimatikan lewat `mysqladmin shutdown`): beranda, `/menu`, `/masuk`, dan permintaan JSON semuanya menampilkan halaman 503 "Database tidak dapat dihubungi" (atau `{message}` 503) tanpa stack trace, host, atau nama pengguna, baik untuk pengguna yang sedang login maupun tamu; `/up` tetap 200; setelah MySQL dihidupkan lagi beranda normal, pengguna masih masuk, dan data utuh (8 pesanan).
- Commit: feat(L31): halaman error dan penanganan exception
- Catatan & risiko: Galat 419 tidak bisa dipicu dari browser biasa karena Laravel 13 menerima permintaan same-origin lewat header Sec-Fetch-Site; halamannya diuji lewat rute pembantu. Pesan unggahan terlalu besar dibawa lewat parameter URL (bukan session) karena session belum aktif saat galat itu terjadi. Ringkasan galat belum dipasang di form dalam modal (tolak pesanan, pembayaran, akun, kategori); form itu membuka ulang modalnya dan menampilkan pesan per kolom. `mysqld` perlu dijalankan lagi secara manual bila Laragon ditutup.
- Screenshot: L31-S1-prompt, L31-S2-laporan, L31-S3-log; khusus: halaman 503 "Database tidak dapat dihubungi" (saat MySQL dimatikan), `/_galat/404`, `/_galat/500`, dan ringkasan galat di atas form `/daftar` yang dikirim kosong.


## Langkah 32 – Alert notification untuk admin
- Tanggal: 25 November 2026, WIB
- Tujuan: Admin langsung tahu bila aplikasi bermasalah: error serius tercatat rapi, terlihat sebagai banner, dan dikabarkan lewat email tanpa membanjiri.
- Yang dikerjakan:
  - Channel log `alert` di `config/logging.php`: `daily`, `storage/logs/alert-YYYY-MM-DD.log`, level error, simpan 14 hari. Path bisa diganti lewat `LOG_ALERT_PATH` (dipakai `phpunit.xml` agar test tidak menulis ke log asli).
  - `App\Support\AlertGalat` dipanggil dari `withExceptions->report()` di `bootstrap/app.php`: setiap exception yang di-report (kecuali validasi, login, hak akses, data tidak ada, sesi habis, unggahan besar, dan galat HTTP di bawah 500 seperti 404) ditulis satu baris ke channel alert berisi pesan singkat (baris pertama, maksimal 200 karakter), URL, metode, id pengguna (kosong bila tamu atau database mati), kelas, lokasi, dan waktu. Tanpa stack trace. Seluruh proses dibungkus try/catch agar alert yang gagal tidak menambah galat baru.
  - Banner merah di layout admin ("Terjadi N error dalam 24 jam terakhir - lihat Kesehatan sistem"). Penyimpanan yang dipilih: banner membaca langsung berkas `alert-*.log` dan menghitung baris ERROR dalam 24 jam terakhir. Alasan: paling sederhana (tanpa tabel, migration, atau job), tidak bisa tidak sinkron dengan log, dan tidak bergantung pada database atau cache database yang justru bisa menjadi sumber masalah. Hasilnya disimpan sementara hanya selama satu permintaan.
  - Email ke admin lewat mailer `log` (`config/alert.php`, bisa diganti ke `smtp` lewat `ALERT_MAILER`): `App\Mail\LaporanGalat` (teks biasa, tanpa stack trace) ke semua admin yang akunnya diterima, atau ke `ALERT_EMAIL` bila daftar admin tidak terbaca. Dibatasi satu email per 10 menit dengan penanda berkas `storage/framework/alert-email-terakhir` (waktu ubah) dan `flock` agar dua permintaan bersamaan tidak sama-sama lolos; sekali lagi tanpa database atau cache.
  - Rute `/_uji-error` (hanya `APP_ENV=local`, hanya admin) melempar `RuntimeException` buatan untuk demo.
  - `tests/TestCase.php` membersihkan jejak alert test sebelum tiap test.
- Perintah penting yang dijalankan: `php artisan test`, `npm run build`, `php artisan serve`, uji browser headless (Chrome + puppeteer-core) terhadap server asli
- File dibuat/diubah: `config/{logging,alert}.php`, `phpunit.xml`, `app/Support/AlertGalat.php`, `app/Mail/LaporanGalat.php`, `resources/views/emails/alert-galat.blade.php`, `bootstrap/app.php`, `app/Providers/AppServiceProvider.php`, `resources/views/components/layouts/admin.blade.php`, `routes/web.php`, `tests/TestCase.php`, `tests/Feature/AlertGalatTest.php`, `docs/DESAIN.md`
- Hasil verifikasi: `php artisan test` 664 lulus (23 test baru: channel dikonfigurasi, exception ditulis ke channel alert dengan URL, user id, dan pesan satu baris tanpa trace (juga lewat Log::spy), galat pengguna dan HTTP di bawah 500 diabaikan, banner muncul dengan angka yang benar dan hanya untuk admin, jendela 24 jam, email ke admin, throttle 10 menit, penerima cadangan, kegagalan email dan log tidak menambah galat); `npm run build` berhasil; uji browser dengan server asli: `/_uji-error` menulis tepat satu baris ke `alert-2026-11-25.log` dan mengirim satu email ke log; banner "Terjadi 1 error dalam 24 jam terakhir" muncul di dashboard dan halaman admin lain (kontras AA, 375 dan 1280 px terang dan gelap); tiga error berikutnya tercatat semua (banner 4) tetapi tidak ada email tambahan; setelah penanda digeser 11 menit email dikirim lagi; 404 dan galat validasi tidak tercatat; pelanggan mendapat 403 dan tidak melihat banner. Berkas alert hasil uji dihapus sehingga banner kembali kosong.
- Commit: feat(L32): alert notification untuk admin
- Catatan & risiko: Karena `APP_DEBUG=true` di lingkungan lokal, `/_uji-error` menampilkan halaman diagnostik Laravel (bukan halaman 500 kustom); halaman 500 kustom tampil bila `APP_DEBUG=false` (diuji lewat test). Tautan "Kesehatan sistem" menuju `/admin/kesehatan` yang dibuat di langkah berikutnya, jadi sementara itu 404. Email memakai mailer `log` sehingga isinya terbaca di `storage/logs/laravel.log`, bukan dikirim sungguhan. Pembacaan berkas log tiap halaman admin murah untuk log sekecil ini; untuk log yang sangat besar perlu cache atau penghitung terpisah.
- Screenshot: L32-S1-prompt, L32-S2-laporan, L32-S3-log; khusus: banner merah di dashboard admin, isi `storage/logs/alert-2026-11-25.log` (satu baris per error), dan potongan email alert di `storage/logs/laravel.log`.


## Langkah 33 – Kesehatan sistem dan perangkat debugging
- Tanggal: 25 November 2026, WIB
- Tujuan: Admin bisa memantau resource yang dipakai aplikasi, dan pemilik proyek punya alat serta panduan untuk men-debug.
- Yang dikerjakan:
  - `/admin/kesehatan` (`KesehatanController`, `App\Support\KesehatanSistem`): kartu berstatus OK, Peringatan, atau Gagal untuk Database (koneksi, waktu `SELECT 1` dalam ms, ukuran database dari `information_schema` dengan parameter binding, jumlah baris tepat per tabel), Ruang disk (`disk_free_space` dan `disk_total_space`, peringatan di bawah 10%), Ukuran storage (`storage/app` dan `storage/logs`), Memori PHP (`memory_get_usage`, `memory_get_peak_usage`, `memory_limit`), Lingkungan (versi PHP dan Laravel, `APP_ENV`, `APP_DEBUG` dengan peringatan bila true di production, driver session dan cache, `storage:link`, storage bisa ditulis), Waktu respons, dan 20 baris terakhir `alert.log` (di-escape, mono, bisa di-scroll). Tiap pemeriksaan berdiri sendiri dan dibungkus try/catch agar satu yang gagal hanya menandai bagiannya.
  - Waktu respons: middleware `CatatWaktuRespons` (di grup web, mencatat di `terminate()` setelah respons dikirim) menyimpan 100 durasi terakhir di cache store `file` (bukan database, agar tidak menambah query per halaman dan tetap hidup saat database mati); halaman menampilkan rata-rata, tertinggi, dan permintaan terlambat (lebih dari 1000 ms). Refresh otomatis halaman Kesehatan tidak dihitung.
  - Tombol "Periksa ulang" dan auto-refresh 30 detik (hanya saat tab terlihat) lewat `?partial=1`. Halaman menyebut rute `/up` bawaan Laravel (200 bila aplikasi hidup, tanpa memeriksa database).
  - Paket `barryvdh/laravel-debugbar` (^4.4) ditambahkan hanya ke `require-dev`. Alasan: debugbar menampilkan query SQL, session, dan konfigurasi sehingga tidak boleh ada di produksi; dengan `composer install --no-dev` paketnya bahkan tidak terpasang. Di `config/debugbar.php`, `enabled` hanya true bila `APP_ENV=local` DAN `APP_DEBUG=true` (diverifikasi untuk keempat kombinasi); `DEBUGBAR_ENABLED=false` mematikannya (dipakai `phpunit.xml`).
  - `docs/DEBUGGING.md`: membaca `laravel.log`, debugbar (tab Queries, Timeline, dan lainnya), `dd()`, `dump()`, `Log::debug()`, tinker, `route:list`, `preventLazyLoading` untuk N+1, tiga kasus bug nyata (N+1 relasi pembayaran, `@js` di atribut komponen Blade, tanggal tidak valid yang membuat 500) ditambah satu kasus yang ditemukan saat membuat halaman ini.
- Perintah penting yang dijalankan: `composer require --dev barryvdh/laravel-debugbar`, `php artisan test`, `npm run build`, `php artisan serve`, `php artisan storage:link`, uji browser headless (Chrome + puppeteer-core) terhadap server dan MySQL asli
- File dibuat/diubah: `composer.json`, `composer.lock`, `config/{debugbar,kesehatan}.php`, `phpunit.xml`, `app/Support/{KesehatanSistem,PencatatWaktu}.php`, `app/Http/Middleware/CatatWaktuRespons.php`, `app/Http/Controllers/Admin/KesehatanController.php`, `bootstrap/app.php`, `routes/web.php`, `resources/views/admin/kesehatan/{index,_isi}.blade.php`, `resources/views/components/layouts/admin.blade.php`, `resources/js/admin.js`, `docs/DEBUGGING.md`, `docs/DESAIN.md`, `tests/Feature/KesehatanSistemTest.php`
- Hasil verifikasi: `php artisan test` 685 lulus (21 test baru: akses hanya admin, halaman tampil lengkap tanpa error, status disk ok, peringatan, dan gagal, status umum mengikuti yang terburuk, peringatan APP_DEBUG di production, parse memory_limit, database mati hanya menandai bagiannya gagal, pencatat waktu dan rata-rata dan terlambat, batas 100 sampel, log alert di-escape dan dibatasi 20, debugbar hanya di require-dev); `npm run build` berhasil; uji browser di MySQL asli 23 dari 23 lulus setelah perbaikan (nilai database dicocokkan dengan query MySQL terpisah, auto-refresh 31 detik, log di-escape, 375 dan 1280 px terang dan gelap). Debugbar tampil di halaman publik hanya pada `local` dengan `APP_DEBUG=true` (26 kemunculan) dan tidak muncul dengan `DEBUGBAR_ENABLED=false`.
- Commit: feat(L33): kesehatan sistem dan perangkat debugging
- Catatan & risiko: Uji pertama di MySQL asli menemukan dua masalah yang tidak terlihat di test SQLite dan sudah diperbaiki: kartu Database gagal karena `Schema::getTables()` mencakup tabel dari database lain di server yang sama, dan `storage:link` terbaca "belum dibuat" karena `is_dir()` dan `is_link()` menjawab false untuk tautan yang berfungsi di PHP Windows ini. Untuk menyelidiki yang kedua saya sempat menghapus tautan `public/storage` (isi `storage/app/public` tidak tersentuh) dan membuatnya lagi dengan `php artisan storage:link`; `/storage/menu/DAFTAR-FOTO.txt` membalas 200. Di lingkungan lokal ini kartu bisa berstatus Peringatan secara wajar: disk sisa sekitar 8% dan rata-rata respons `php artisan serve` (satu proses, bcrypt) di atas 500 ms. Pencatat waktu bukan operasi atomik, jadi satu-dua sampel bisa hilang saat dua permintaan selesai bersamaan.
- Screenshot: L33-S1-prompt, L33-S2-laporan, L33-S3-log; khusus: `/admin/kesehatan` (desktop dan 375 px), kartu Database dengan jumlah baris per tabel, kartu Waktu respons dengan permintaan terlambat, dan debugbar di halaman publik (tab Queries dan Timeline).


## Langkah 34 – Cakupan test semua use case
- Tanggal: 25 November 2026, WIB
- Tujuan: Membuktikan bahwa setiap use case pelanggan dan admin punya test, dan seluruh test lulus. Tanpa fitur baru.
- Yang dikerjakan:
  - Menjalankan `php artisan test` penuh: 685 test lulus sejak awal langkah ini, tidak ada yang gagal untuk diperbaiki.
  - Membuat tabel cakupan di `docs/PENGUJIAN.md`: 8 use case pelanggan (P1 sampai P8) dan 8 use case admin (A1 sampai A8) beserta nama test yang membuktikannya, tiga skenario lintas aktor, dan butir ruang lingkup soal. Nama test di dokumen diperiksa dengan skrip terhadap isi folder `tests/` (122 rujukan, semuanya ada).
  - Celah yang ditemukan dan ditutup dengan `tests/Feature/AlurLengkapTest.php` (18 test baru): tiap fitur sudah punya test sendiri, tetapi belum ada yang membuktikan seluruh potongan tersambung. Ditambahkan satu skenario utuh dua aktor (daftar, cek status, admin menerima akun, login, keranjang, checkout, admin menerima pesanan, bayar, admin menolak pembayaran, unggah ulang, admin menerima, selesai, pelanggan melihat hasil), skenario menu dan pengumuman admin yang terlihat oleh pengunjung (termasuk file ikut terhapus), skenario penolakan akun dan pesanan, matriks hak akses tamu, pelanggan, dan admin untuk 13 rute, serta dua pemeriksaan struktural: tidak ada rute `/admin/*` tanpa `auth`, `akun.diterima`, dan `role:admin`; dan tidak ada rute pengubah data di luar grup web (perlindungan CSRF).
  - Akar masalah yang ditemukan oleh pemeriksaan struktural dan diperbaiki: rute bawaan `storage/{path}` (PUT dan GET untuk disk `local` dengan `serve => true`) berada di luar grup web. Rute itu hanya bisa dipakai dengan URL bertanda tangan sehingga tidak bisa dieksploitasi, tetapi tidak dipakai aplikasi (bukti pembayaran dilayani rute terproteksi sendiri). `serve` diubah menjadi `false` di `config/filesystems.php` untuk memperkecil permukaan serangan; tidak ada fitur yang berubah.
  - Kesalahan di test baru yang saya perbaiki sendiri (bukan di aplikasi): objek pengguna yang dibaca sebelum akun diterima masih berstatus menunggu saat dipakai `actingAs`, sehingga middleware `akun.diterima` mengeluarkannya; solusinya `refresh()` model setelah diterima.
- Perintah penting yang dijalankan: `php artisan test`, `php -m` (memeriksa Xdebug dan PCOV)
- File dibuat/diubah: `tests/Feature/AlurLengkapTest.php`, `config/filesystems.php`, `docs/PENGUJIAN.md`
- Hasil verifikasi: 703 test, 3.040 assertion, 0 gagal, 0 error, 0 dilewati, sekitar 158 detik. Cakupan kode (coverage) tidak tersedia: tidak ada Xdebug maupun PCOV di PHP Laragon ini, jadi cakupan dibuktikan lewat tabel use case.
- Commit: test(L34): cakupan test semua use case
- Catatan & risiko: Cakupan di sini berarti cakupan use case dan alur, bukan persentase baris kode. Beberapa hal tidak bisa dibuktikan oleh PHPUnit dan dicatat di `docs/PENGUJIAN.md` bagian "Yang diuji di luar PHPUnit": kunci baris `FOR UPDATE` dan MySQL mati (diuji manual di MySQL asli pada Langkah 27 dan 31), serta tampilan dan interaksi di browser (diuji dengan Chrome headless pada tiap langkah; skripnya tidak ikut repository). GitHub dan README bukan objek test otomatis.
- Screenshot: L34-S1-prompt, L34-S2-laporan, L34-S3-log; khusus: keluaran `php artisan test` (703 passed) dan isi `docs/PENGUJIAN.md` (tabel cakupan).


## Langkah 35 – Audit keamanan dan performa
- Tanggal: 25 November 2026, WIB
- Tujuan: Memeriksa keamanan dan performa aplikasi dan memperbaiki temuan, tanpa fitur baru.
- Yang dikerjakan:
  - Audit keamanan 10 aspek (mass assignment, middleware tiap rute, CSRF, XSS, SQL injection, upload, file private, rate limit, APP_DEBUG, password) dengan tabel di `docs/AUDIT.md`. Temuan: pengalihan terbuka lewat header Referer (keranjang dan handler unggahan terlalu besar), rate limit belum ada pada pendaftaran, checkout, unggah bukti, dan keranjang, serta header keamanan belum ada.
  - Perbaikan: `AsalAman` (hanya host sama atau jalur relatif), middleware `HeaderKeamanan` (global), `throttle` pada rute yang belum dibatasi, pesan 429 JSON berbahasa Indonesia, catatan produksi di `.env.example`.
  - Audit performa 13 halaman terhadap MySQL asli dengan data kecil dan 20.000 pesanan sintetis (sudah dihapus). Tidak ada N+1; masalahnya indeks: tab Semua memindai 19.578 baris dan antrean memakai filesort. Ditambah 4 indeks lewat migration baru, dan `whereDate` / `DATE(created_at)` diganti rentang tanggal agar indeks dipakai. EXPLAIN sebelum dan sesudah ada di `docs/AUDIT.md`.
  - `/ponytail-audit` tidak tersedia, dipakai audit setara (pemeriksaan manual dan test struktural).
- Perintah penting yang dijalankan: `php artisan route:list --json`, `php artisan migrate`, `EXPLAIN` lewat mysql CLI, skrip pengukuran `DB::listen`, `php artisan test`, `npm run build`
- File dibuat/diubah: `app/Support/AsalAman.php`, `app/Http/Middleware/HeaderKeamanan.php`, `bootstrap/app.php`, `routes/web.php`, `app/Http/Controllers/KeranjangController.php`, `app/Http/Requests/KeranjangRequest.php`, `app/Http/Controllers/Admin/VerifikasiPesananController.php`, `app/Queries/DashboardQuery.php`, `database/migrations/2026_11_25_210238_tambah_index_performa.php`, `.env.example`, `tests/Feature/AuditKeamananTest.php`, `tests/Feature/Admin/DashboardQueryTest.php`, `docs/AUDIT.md`
- Hasil verifikasi: `php artisan test` 727 lulus (24 test baru di `AuditKeamananTest`); `npm run build` berhasil. Data sintetis dihapus dan jumlah baris kembali ke seeder (8 pesanan, 14 detail, 5 pembayaran). Dengan 20.000 pesanan: `/admin` 167 ke 121 ms, `/admin/pesanan?status=semua` 206 ke 158 ms; jumlah query tidak berubah.
- Commit: fix(L35): perbaikan hasil audit keamanan dan performa
- Catatan & risiko: Content-Security-Policy belum dipasang karena Alpine.js membutuhkan `unsafe-eval`. Waktu diukur di PHP CLI tanpa opcache sehingga bermakna sebagai perbandingan, bukan angka produksi. Satu putaran ukur sempat lebih lambat karena kebisingan mesin dan diulang. Agregasi menu terlaris ±55 ms pada ~2.300 pesanan per 7 hari, tidak di-cache. Tidak ada `migrate:fresh` dan tidak ada push.
- Screenshot: L35-S1-prompt, L35-S2-laporan, L35-S3-log; khusus: isi `docs/AUDIT.md` (dua tabel), header respons di tab Network (`X-Content-Type-Options`, `Referrer-Policy`), dan respons 429 pada `/daftar` setelah 10 percobaan.


## Langkah 36 – Audit tampilan
- Tanggal: 25 November 2026, WIB
- Tujuan: Memeriksa dan memperbaiki tampilan semua halaman di 375/768/1280 px, tema terang dan gelap, tanpa menambah fitur.
- Yang dikerjakan:
  - Skrip Chrome headless (di luar repository) mengukur 30 halaman dari `route:list` x 3 lebar x 2 tema = 180 kombinasi: overflow, teks terpotong, target sentuh, `alt`, nama tombol, kontras AA dari warna terrender, dan 10 halaman ditelusuri dengan Tab untuk indikator fokus.
  - Temuan nyata: target sentuh di bawah 40 px di hampir semua halaman (tombol 32-36 px, input 36 px, tab 38 px, wordmark, sakelar, tombol tutup toast 24 px) dan lima form tolak tanpa ringkasan galat. Overflow, kontras, `alt`, dan fokus keyboard sudah bersih.
  - Perbaikan di komponen bersama (`x-button`, `x-input`, `x-select`, `x-checkbox`, wordmark, toast, tema, menu akun, stepper, pagination) dan kelas pada navigasi dan tab, bukan per halaman. Ringkasan galat ditambahkan pada kelima form tolak.
  - Pemindaian larangan anti "AI slop" (bayangan tebal, gradien, blur, emoji, Title Case, lorem ipsum): bersih. Empty state dan toast: konsisten. `/_desain` dan `/_uji-error` hanya di `local`; test diperluas.
  - Tabel "Tampilan" ditambahkan ke `docs/AUDIT.md`; catatan ukuran target sentuh ke `docs/DESAIN.md`.
- Perintah penting yang dijalankan: `php artisan route:list --json`, `php artisan serve --port=8001` (debugbar mati, sementara), skrip puppeteer-core, `php artisan test`, `npm run build`
- File dibuat/diubah: `resources/views/components/{button,input,select,checkbox,wordmark,toast,theme-toggle,menu-akun,password-input,stepper}.blade.php`, `resources/views/components/layouts/{admin,app,galat}.blade.php`, `resources/views/{beranda,desain}.blade.php`, `resources/views/menu/index.blade.php`, `resources/views/pagination/kriuk.blade.php`, `resources/views/pesanan/index.blade.php`, `resources/views/admin/{akun,menu,pembayaran,pesanan}/*.blade.php`, `tests/Feature/LayoutTest.php`, `docs/AUDIT.md`, `docs/DESAIN.md`
- Hasil verifikasi: `php artisan test` 727 lulus; `npm run build` berhasil. Pengukuran ulang: dari 180 kombinasi bermasalah menjadi 22 yang semuanya false positive (tautan kartu dengan area klik seluruh kartu, label sakelar `max-lg:sr-only`). Tampilan 375 px beranda dan dashboard admin diperiksa visual, header tidak sesak.
- Commit: style(L36): perbaikan hasil audit tampilan
- Catatan & risiko: Kontrol lebih besar membuat tombol kecil di tabel admin sedikit lebih tinggi. Tidak diuji dengan pembaca layar atau perangkat sentuh fisik. Skrip audit tidak ikut repository.
- Screenshot: L36-S1-prompt, L36-S2-laporan, L36-S3-log; khusus: `/` dan `/menu` di 375 px (header dan chip kategori), `/admin/menu` (sakelar), modal tolak di `/admin/pembayaran` dengan ringkasan galat, tabel "Tampilan" di `docs/AUDIT.md`.


## Langkah 37 – Dokumen UAT
- Tanggal: 25 November 2026, WIB
- Tujuan: Menyediakan dokumen pengujian oleh pengguna (UAT) dan memastikan data demo bisa dibangun ulang dari nol.
- Yang dikerjakan:
  - `docs/UAT.md` berisi: identitas (aplikasi, versi `d63e438`, tanggal, penguji, lingkungan Laragon dan peramban, kosong untuk diisi), persiapan dan daftar akun seeder, 23 skenario use case (9 pelanggan, 14 admin) dengan ID UAT-01 sampai UAT-23, 12 skenario negatif UAT-N01 sampai UAT-N12 (login akun menunggu dan ditolak, kata sandi salah berulang, bayar nominal salah, pelanggan membuka `/admin`, akses pesanan orang lain, upload bukan gambar dan terlalu besar, halaman terproteksi tanpa login, 404, database mati, alert admin), rekapitulasi, tabel temuan, kesimpulan, dan tanda tangan penguji dan pengembang. Kolom hasil aktual dan status dikosongkan.
  - Setelah izin eksplisit di chat, `php artisan migrate:fresh --seed` dijalankan pada database `lsp`.
- Perintah penting yang dijalankan: `php artisan migrate:fresh --seed` (dengan izin), `php artisan tinker` (hitung baris dan cek kata sandi seeder), `curl` ke lima halaman publik
- File dibuat/diubah: `docs/UAT.md`, `docs/LOG-PENGERJAAN.md`
- Hasil verifikasi: Seluruh 17 migration dan 5 seeder selesai tanpa galat. Isi database setelah seeding: users 4, kategori 6, menu 19, pesanan 8, detail_pesanan 14, pembayaran 5, pengumuman 4 (sama dengan data demo sebelumnya). Kata sandi `password` akun admin cocok dengan hash. `/`, `/menu`, `/pengumuman`, `/masuk`, `/status-pendaftaran` membalas 200.
- Commit: docs(L37): dokumen UAT
- Catatan & risiko: `migrate:fresh` menghapus data uji coba sebelumnya (pesanan, akun, pengumuman buatan sendiri) dan menggantinya dengan data seeder; file di `storage` tidak dihapus sehingga bukti pembayaran lama bisa menjadi file yatim. Skenario UAT belum dijalankan oleh penguji manusia; sebagian skenario saling bergantung dan harus berurutan, dan UAT-N01 memakai akun Sari yang bisa berubah status setelah UAT-13. Tidak ada kode aplikasi yang diubah, sehingga `php artisan test` dan `npm run build` tidak dijalankan ulang pada langkah ini.
- Screenshot: L37-S1-prompt, L37-S2-laporan, L37-S3-log; khusus: halaman identitas dan tabel skenario di `docs/UAT.md`, keluaran `php artisan migrate:fresh --seed` dan hitungan tabel.


## Langkah 38 – README lengkap
- Tanggal: 25 November 2026, WIB
- Tujuan: Mengganti README bawaan Laravel dengan README proyek Kriuk yang lengkap dalam Bahasa Indonesia.
- Yang dikerjakan:
  - `README.md` baru berisi: nama, deskripsi, konteks uji kompetensi LSP Case 17, pengembang; tabel 9 screenshot yang harus diisi (nama file, halaman, cara membuka) dengan rujukan gambar ke `docs/screenshots/`; checklist fitur pelanggan dan admin serta tabel ruang lingkup soal; spesifikasi dengan versi dari `composer.lock` dan `package-lock.json`; tabel dependensi composer (10 paket) dan npm (10 paket) beserta alasan; kebutuhan sistem; instalasi Laragon langkah demi langkah dan alternatif `php artisan serve`; akun demo; struktur folder; ringkasan 7 tabel dengan tautan `docs/ERD.md`; diagram Mermaid alur status dengan tautan `docs/ALUR-STATUS.md`; tabel route utama (publik, pelanggan, admin) dengan method, URI, nama, middleware, keterangan; testing (727 test, 3.267 assertion) dengan tautan `docs/PENGUJIAN.md`; penanganan error dan monitoring dengan tautan `docs/DEBUGGING.md`; riwayat pengerjaan dengan tautan `docs/LOG-PENGERJAAN.md`; lisensi dan kredit.
  - `LICENSE` (MIT, atas nama Afnan Putra Yulianto, 2026) dibuat agar klaim lisensi MIT di README punya berkas rujukan.
- Perintah penting yang dijalankan: `php artisan route:list --json`, pembacaan `composer.lock` dan `package-lock.json`, `php -m`, `php -v`
- File dibuat/diubah: `README.md`, `LICENSE`, `docs/LOG-PENGERJAAN.md`
- Hasil verifikasi: Versi di README dicocokkan dengan lockfile (Laravel 13.44.1, Tailwind 4.3.5, Vite 8.3.8, Alpine 3.17.5, dan seterusnya); tabel route dari `route:list`; tidak ada emoji. Tidak ada kode aplikasi yang berubah sehingga `php artisan test` dan `npm run build` tidak dijalankan ulang (terakhir 727 lulus).
- Commit: docs(L38): README lengkap
- Catatan & risiko: Folder `docs/screenshots/` belum berisi gambar, jadi gambar di README tampil rusak sampai 9 file diisi. URL repositori GitHub belum ada (belum ada remote), jadi langkah clone memakai penanda `<url-repositori-github>` yang harus diganti. Kredit "aturan kerja AI ponytail" ditulis tanpa tautan karena alamat repositorinya tidak ada di proyek; tambahkan tautan bila perlu. Teks lisensi dan versi font/ikon (Geist SIL OFL, Lucide ISC) ditulis dari pengetahuan umum, bukan dibaca dari paket.
- Screenshot: L38-S1-prompt, L38-S2-laporan, L38-S3-log; khusus: README di pratinjau Markdown (bagian atas, tabel dependensi, diagram Mermaid).


## Langkah 38-fix2 – Foto menu dan poster hero
- Tanggal: 25 November 2026, WIB
- Tujuan: Menampilkan gambar di aplikasi (sebelumnya semua foto menu dan poster hero tampil sebagai kotak inisial karena berkasnya belum ada).
- Yang dikerjakan:
  - Mengambil 19 foto menu dan 1 poster hero dari Wikimedia Commons (hanya CC0, domain publik, CC BY, CC BY-SA; foto berlogo merek dihindari), memotong ke 4:3 (poster 16:9) dengan PHP GD, dan memeriksa tiap kandidat secara visual.
  - Salinan master foto di `database/seeders/foto-menu/` karena `storage/app/public` tidak ikut Git; `MenuSeeder` menyalinnya ke disk publik (tidak menimpa foto yang sudah ada) sehingga `migrate:fresh --seed` menghasilkan foto yang sama.
  - `docs/KREDIT-GAMBAR.md` mencatat judul asli, pembuat, lisensi, dan tautan sumber tiap gambar; README diberi kredit.
  - Semua screenshot di `docs/screenshots/` diambil ulang dengan foto tampil.
- Perintah penting yang dijalankan: API Wikimedia Commons (pencarian dan unduh), skrip PHP GD, `php artisan test --filter=...`, skrip puppeteer-core
- File dibuat/diubah: `database/seeders/MenuSeeder.php`, `database/seeders/foto-menu/*.jpg` (19), `public/images/hero-poster.jpg`, `docs/KREDIT-GAMBAR.md`, `docs/screenshots/*.png`, `README.md`, `docs/LOG-PENGERJAAN.md`
- Hasil verifikasi: beranda 7 gambar dan `/menu` 12 gambar termuat tanpa gambar rusak (diperiksa di Chrome headless); test seeder dan menu lulus.
- Commit: feat(L38-fix2): foto menu dan poster hero
- Catatan & risiko: Foto hanya ilustrasi dan tidak persis menggambarkan menu (mis. paket hemat memakai foto set makan). CC BY dan CC BY-SA mewajibkan atribusi (dipenuhi di KREDIT-GAMBAR.md). Video hero `public/videos/hero.mp4` belum ada (tidak bisa dibuat di sini), jadi beranda memakai poster. Gambar pengumuman belum ada (tampil inisial). Ukuran repositori bertambah sekitar 3 MB.
- Screenshot: L38-fix2: `/` dan `/menu` yang kini berfoto.


## Langkah R1 – Redesain interaktif ala McDonald's Indonesia
- Tanggal: 26 November 2026, WIB
- Tujuan: Mengganti tampilan monokrom menjadi hangat, berani, dan interaktif (struktur dan ritme ala situs restoran cepat saji besar) tanpa mengubah perilaku logika bisnis, route, database, dan test.
- Yang dikerjakan:
  - Ponytail belum terpasang: `skills/ponytail` dan `skills/ponytail-review` disalin dari `https://github.com/DietrichGebert/ponytail` (MIT) ke `.claude/skills/`; aturannya diikuti di level full (komponen, Alpine, dan fitur bawaan browser dulu; tanpa dependency baru).
  - Acuan struktur dibaca dari mcdonalds.co.id (urutan section, mega-menu, carousel, kartu promo, footer). Tidak ada logo, nama produk, foto, teks, font, atau kode warna merek itu yang dipakai.
  - Token baru: merah tomat `brand`, kuning `accent-kuning` (teks gelap), `krem`, versi dark yang hangat; utility `judul-besar` dan `judul-section` (Geist extrabold, ukuran fluid), `kartu-angkat`, `tanpa-scrollbar`, animasi muncul, getar, toast, pantul. Tombol: varian `kuning`, prop `pill`, `destructive` padat merah, tinggi minimal 44 px.
  - Layout pelanggan: bar pengumuman (bisa ditutup, diingat di localStorage), header yang mengecil dan berbayangan saat scroll, mega-menu ubin kategori bergambar (hover/klik, Esc, klik di luar, aria-expanded), menu mobile layar penuh dari kanan (<dialog>, scroll terkunci), navigasi bawah dengan keranjang di tengah dan indikator merah, footer multi-kolom yang menjadi accordion di mobile.
  - Beranda: hero carousel CSS scroll-snap + Alpine (geser, tombol, titik, autoplay 5 detik yang berhenti saat hover/fokus/tab tersembunyi/tombol jeda/reduced motion), Promo menarik, Menu favorit dengan tombol Tambah, ubin kategori, Cara pesan, band kuning, lokasi dengan peta, popup promo kunjungan pertama.
  - Halaman menu: chip kategori lengket, kartu menu bersama (`x-kartu-menu`), popup detail dengan stepper, total, dan tombol memuat lalu "Ditambahkan".
  - Popup: `x-modal` menjadi bottom sheet di mobile (pegangan bisa diseret), dialog bergetar dan menandai isian wajib yang kosong (5 form tolak admin diberi `required`), konfirmasi hapus item keranjang.
  - Toast: pantulan masuk, pudar keluar, batang hitung mundur yang bisa dijeda, geser untuk menutup, maksimal 3, tombol aksi (`window.toast(pesan, tipe, { aksi })`): "Lihat keranjang", "Urungkan", "Lihat pesanan", "Buka"; getar di ponsel; notifikasi browser opsional (tombol "Aktifkan notifikasi" di detail pesanan dan dashboard admin; polling tetap berjalan saat tab tersembunyi bila diizinkan).
  - Keranjang: animasi foto "terbang ke keranjang" dan badge memantul, stepper optimistis yang kembali ke angka semula bila server menolak, bar total mobile.
  - Data navigasi lewat View composer yang memakai hasil sama untuk layout dan beranda (atribut request); BerandaController tidak lagi mengirim kategori dan pengumuman sendiri.
- Perintah penting yang dijalankan: `git clone --depth 1 https://github.com/DietrichGebert/ponytail.git` (ke folder sementara, lalu dihapus), `php artisan test`, `npm run build`, skrip puppeteer-core (audit 300 kombinasi dan uji 16 interaksi)
- File dibuat/diubah: `.claude/skills/ponytail/SKILL.md`, `.claude/skills/ponytail-review/SKILL.md`, `resources/css/app.css`, `resources/js/{app,gerak,toast,keranjang,pesanan,admin}.js`, `resources/views/components/{button,badge,card,panel,modal,sheet,toast,kartu-menu,ubin-kategori,tombol-notifikasi,keranjang-daftar,input,select,stepper,checkbox,password-input,wordmark,menu-akun}.blade.php`, `resources/views/components/layouts/{app,admin,galat}.blade.php`, `resources/views/{beranda,desain}.blade.php`, `resources/views/menu/index.blade.php`, `resources/views/pesanan/{index,show}.blade.php`, `resources/views/pengumuman/show.blade.php`, `resources/views/errors/*.blade.php`, `resources/views/admin/**` (form tolak `required`, ukuran 44 px, tombol notifikasi), `resources/views/partials/theme-script.blade.php`, `app/Providers/AppServiceProvider.php`, `app/Http/Controllers/BerandaController.php`, `tests/Feature/{BerandaTest,MenuKatalogTest}.php`, `docs/DESAIN.md`, `CLAUDE.md`
- Hasil verifikasi: `php artisan test` 729 test, 726 lulus, 3 dilewati (berkas media hero sudah ada), 0 gagal; `npm run build` berhasil. Uji interaksi di Chrome headless terhadap MySQL asli 16 dari 16 lulus (terbang ke keranjang, toast beraksi, badge, stepper optimistis sama dengan server, popup detail total dan "Ditambahkan", popup menutup sendiri, konfirmasi hapus, Urungkan, maksimal 3 toast, mega-menu dan aria-expanded, carousel, menu mobile dan kunci scroll, dialog tolak bergetar dengan aria-invalid), tanpa galat JavaScript. Audit 30 halaman x 360/390/768/1024/1440 x terang/gelap: overflow 768 px dan target sentuh di bawah 44 px diperbaiki; sisa temuan skrip adalah false positive (tautan kartu dengan area klik seluruh kartu, angka dekoratif aria-hidden di Cara pesan, label sakelar `max-lg:sr-only`).
- Review ponytail-review (beban: satu restoran, puluhan pengguna bersamaan). Must fix, sudah diperbaiki: (1) `new Notification()` melempar error di Chrome Android dan menggagalkan toast, kini dibungkus try/catch; (2) klik "Menu" sesaat setelah mega-menu terbuka karena hover malah menutupnya; (3) garis tepi tombol outline hilang karena `border-transparent` di kelas dasar menimpa `border-border`; (4) header melebar di 768 px. Should fix, sudah diperbaiki: `new URL()` keranjang tanpa basis. Verdict: Ship.
- Commit: style(R1): token warna dan tipografi baru; style(R1): header, mega-menu, menu mobile, dan footer; style(R1): beranda dengan hero carousel dan section promo; feat(R1): popup interaktif dan bottom sheet; feat(R1): toast interaktif dan notifikasi browser; feat(R1): animasi keranjang; fix(R1): perbaikan hasil review dan audit responsif; docs(R1): pembaruan DESAIN.md dan log
- Catatan & risiko:
  - Tidak ada test otomatis JavaScript (tanpa test runner JS di proyek). Logika bercabang (Urungkan, stepper optimistis, getar dialog) diuji lewat skrip browser di atas; cara manual: tambah menu, tekan + tiga kali cepat (angka langsung naik, setelah balasan tetap sama), hapus lewat tempat sampah lalu tekan "Urungkan" dalam 5 detik.
  - Layout pelanggan kini menjalankan tiga query navigasi tetap per halaman (kategori, satu foto per kategori, lima pengumuman). Batas jumlah query di `MenuKatalogTest` dinaikkan 5 ke 8 dengan alasan tertulis; sifat "tidak bertambah seiring data" tetap diuji.
  - Pengumuman tidak punya kolom "berlaku hingga", jadi kartu promo menampilkan tanggal terbit. Pengumuman tanpa gambar memakai blok kuning berikon; hero memakai dua slide tetap (menu populer termurah, metode bayar) selama belum ada pengumuman bergambar.
  - Peta memakai iframe Google Maps (memuat sumber pihak ketiga saat mendekati layar). Ikon media sosial memakai ikon umum Lucide (Lucide tidak menyediakan logo merek) dan menaut ke situs platformnya, ditandai "contoh".
  - Notifikasi sistem di Chrome Android butuh service worker; tidak dibuat (di sana cukup toast).
  - Halaman admin hanya ikut berubah lewat komponen bersama (tombol, modal, toast); tata letak admin tidak didesain ulang.
- Screenshot: R1-S1-prompt, R1-S2-laporan, R1-S3-log; khusus: beranda 1440 px terang dan 390 px gelap, mega-menu terbuka, menu mobile layar penuh, halaman `/menu` dengan chip lengket, popup detail menu (desktop) dan bottom sheet (mobile), toast "Ditambahkan ke keranjang" dengan tombol "Lihat keranjang", dialog konfirmasi hapus dan toast "Urungkan", dialog tolak admin yang kosong (field merah), tombol "Aktifkan notifikasi" di detail pesanan, popup promo kunjungan pertama, halaman 404.


## Langkah R1-fix1 – Website lambat (rata-rata respons 1,5 detik)
- Tanggal: 26 November 2026, WIB
- Tujuan: Mengembalikan waktu respons halaman ke normal setelah kartu Kesehatan sistem menunjukkan rata-rata 1.496,9 ms.
- Yang dikerjakan:
  - Mengukur penyebab dengan empat server uji (OPcache mati/hidup, debugbar mati/hidup) pada `/`, `/menu`, `/pengumuman`: tanpa OPcache + debugbar 1,25-1,96 detik; debugbar dimatikan 0,59-0,92 detik; OPcache saja 0,18-0,34 detik; keduanya 0,12-0,17 detik.
  - Mengaktifkan OPcache di `php.ini` Laragon (di luar repositori; cadangan `php.ini.bak-sebelum-opcache`): `zend_extension=opcache`, `opcache.enable=1`, `opcache.enable_cli=1` (dibutuhkan `php artisan serve`), `opcache.revalidate_freq=0` dengan `validate_timestamps` tetap aktif agar perubahan kode langsung terlihat.
  - Debugbar dimatikan secara bawaan: `DEBUGBAR_ENABLED=false` di `.env` dan `.env.example` (bisa dinyalakan lagi untuk demo debugging); `docs/DEBUGGING.md` diperbarui.
  - Foto menu contoh dikecilkan dari 1200x900 ke 800x600 (2,9 MB menjadi 1,3 MB untuk 19 foto) di `database/seeders/foto-menu/` dan di `storage/app/public/menu/` (hanya foto yang masih sama dengan contoh).
  - Sampel waktu respons di halaman Kesehatan dikosongkan (`PencatatWaktu::kosongkan()`), karena berisi permintaan saat MySQL mati dan ratusan permintaan uji otomatis Langkah R1 yang mengantre di server satu proses (sumber angka 23 detik).
- Perintah penting yang dijalankan: `php -m`, `php --ini`, `php -S` dengan dan tanpa `-d zend_extension=opcache`, `php artisan serve --port=8006`, `php artisan test`
- File dibuat/diubah: `.env.example`, `docs/DEBUGGING.md`, `database/seeders/foto-menu/*.jpg`, `docs/LOG-PENGERJAAN.md` (di luar repositori: `C:\laragon\bin\php\php-8.3.37-Win32-vs16-x64\php.ini`, `.env`, `storage/app/public/menu/*.jpg`)
- Hasil verifikasi: dengan `php artisan serve` baru: `/` 0,20-0,31 detik, `/menu` 0,20-0,22, `/pengumuman` 0,16-0,17, `/masuk` 0,12-0,15 (sebelumnya 1,3-1,6 detik). `php artisan test` 729 test, 726 lulus, 3 dilewati, 0 gagal.
- Commit: fix(R1-fix1): website lebih cepat dengan OPcache, debugbar mati, dan foto lebih kecil
- Catatan & risiko: Server yang sudah berjalan (`php artisan serve` dan Apache Laragon) harus dijalankan ulang agar membaca `php.ini` baru. `php artisan serve` di Windows hanya satu proses, jadi permintaan bersamaan tetap mengantre; untuk demo dengan banyak tab, Apache Laragon (virtual host) lebih lancar. Bila OPcache perlu dimatikan, kembalikan `php.ini` dari cadangan.
- Screenshot: R1-fix1-S1-prompt, R1-fix1-S2-laporan, R1-fix1-S3-log; khusus: kartu "Waktu respons" di `/admin/kesehatan` setelah beberapa menit dipakai (rata-rata di bawah 500 ms, status Baik).


## Langkah R2 – Identitas visual sesuai logo Kriyuk
- Tanggal: 26 November 2026, WIB
- Tujuan: Menyesuaikan nama, warna, logo, tipografi, motif, dan suara brand website dengan logo resmi Kriyuk tanpa mengubah logika bisnis, route, database, dan perilaku test.
- Yang dikerjakan:
  - Ponytail sudah terpasang sejak R1 (`.claude/skills/ponytail`, `.claude/skills/ponytail-review`), diikuti di level full: token, komponen, dan animasi yang ada diubah nilainya, tanpa sistem kedua.
  - Nama brand "Kriuk" menjadi "Kriyuk" di APP_NAME, judul, meta, teks UI, copy, seeder (nama menu, slug, dan nama berkas foto contoh), test, CLAUDE.md, DESAIN.md, README, dan KREDIT-GAMBAR. Tidak diubah: email `@kriuk.test`, kode `KRK-`, tabel, route, folder proyek, APP_URL, event `kriuk:daftar`, view `pagination.kriuk`, nama berkas migration lama.
  - Palet dari logo sebagai sumber kebenaran (merah `#D4132A`, coklat `#52331B`, kuning `#FFC645`, krem `#FFF8EC`, putih) dan turunannya; mode gelap coklat (`#1C120A`, kartu `#2A1B10`). Tombol merah tetap `#D4132A` di mode gelap; teks merah gelap `#EE4A5D` karena `#E8394D` hanya 4,06:1 di atas kartu gelap. Teks sekunder coklat 75% (70% hanya 4,53:1).
  - Komponen `x-logo` (`<picture>` WebP + PNG, lebar/tinggi asli, versi terang/gelap) dan `x-wordmark` memakai gambar wordmark resmi. Logo di header, halaman masuk/daftar/status pendaftaran (logo lengkap), footer coklat (logo lengkap gelap), hero (maskot di atas lingkaran kuning), placeholder foto menu, halaman galat, dan sidebar admin (wordmark putih).
  - Favicon, apple-touch-icon, `public/site.webmanifest`, theme-color, meta description, Open Graph, dan Twitter card (`partials/meta-brand`).
  - Font display Lilita One (`@fontsource/lilita-one`, lokal, subset latin) untuk `judul-besar`, `judul-section`, `harga-besar`, dan judul halaman admin; teks isi tetap Geist.
  - Motif `x-garis-kejut` (SVG tiga garis meruncing) di samping judul section; badge "Populer" kuning; bayangan hangat coklat untuk kartu yang bisa diklik.
  - Maskot dan suara brand: toast "Kukuruyuk! {nama menu} masuk keranjang." dengan maskot mini dan tombol "Lihat keranjang"; maskot bergoyang di ikon keranjang; popup "Pesanan {kode} terkirim. Tunggu konfirmasi admin ya." dengan maskot melompat (menggantikan toast flash yang sama); toast status pesanan dengan maskot; `x-memuat` ("Sebentar ya…") di popup detail menu, checkout, dan unggah bukti; empty state pelanggan dengan maskot; 404 "Kukuruyuk? Halaman ini kabur dari kandang."; 500/503 dengan maskot tenang; popup promo kuning dengan judul merah besar dan maskot di pojok.
  - Admin: sidebar coklat, wordmark putih, penanda kuning menu aktif, tanpa maskot.
  - `/_desain`: bagian "Identitas brand Kriyuk" (palet, logo di berbagai latar benar dan salah, tipografi, motif, maskot, contoh toast dan popup promo).
- Perintah penting yang dijalankan: `npm install @fontsource/lilita-one@5.3.0` (alasan: identitas brand tidak tercapai dengan font yang ada), `git mv` foto contoh ke nama slug baru, `php artisan test`, `npm run build`, skrip puppeteer-core (audit 30 halaman x 360/390/768/1280 x terang/gelap, uji 18 interaksi)
- File dibuat/diubah: `resources/css/app.css`, `resources/js/{gerak,toast,keranjang,pesanan}.js`, `resources/views/components/{logo,wordmark,garis-kejut,memuat,empty-state,image-placeholder,kartu-menu,keranjang-daftar,keranjang-total,modal,toast,button}.blade.php`, `resources/views/components/layouts/{app,admin,auth,galat}.blade.php`, `resources/views/partials/{head,meta-brand,desain-brand}.blade.php`, `resources/views/{beranda,desain}.blade.php`, `resources/views/menu/index.blade.php`, `resources/views/pesanan/{index,show}.blade.php`, `resources/views/{checkout/index,pembayaran/create,pengumuman/index}.blade.php`, `resources/views/errors/*.blade.php`, `resources/views/admin/**` (judul halaman), seeder dan factory, `database/seeders/foto-menu/*`, `public/images/brand/*`, `public/{favicon.ico,apple-touch-icon.png,icon-192.png,icon-512.png,site.webmanifest}`, `package.json`, `package-lock.json`, `.env.example`, test yang memuat nama brand, `tests/Feature/{BerandaTest,MenuKatalogTest,CheckoutTest}.php`, `CLAUDE.md`, `README.md`, `docs/DESAIN.md`, `docs/KREDIT-GAMBAR.md`
- Hasil verifikasi: `php artisan test` 730 test, 727 lulus, 3 dilewati (berkas media hero sudah ada), 0 gagal (1 test baru: popup pesanan terkirim tanpa toast ganda); `npm run build` berhasil. Uji interaksi Chrome headless terhadap MySQL asli 18 dari 18 lulus tanpa galat JavaScript. Audit 240 kombinasi: tidak ada overflow, logo buram, atau teks di bawah AA; diperbaiki: maskot berwarna di lingkaran gelap (indikator memuat), tautan footer selebar 36 px, keterangan `/_desain` di mode gelap, ukuran logo yang terkalahkan `h-auto`. Sisa temuan adalah false positive (maskot keranjang tersembunyi, contoh "salah" yang disengaja di `/_desain`, angka dekoratif, tautan kartu dengan area klik seluruh kartu).
- Review ponytail-review: must fix sudah diperbaiki (dua di atas). Catatan: logo `eager` di header memuat versi terang dan gelap sekaligus (sekitar 23 KB tambahan) karena tema baru diketahui di browser. Verdict: Ship.
- Commit: refactor(R2): nama brand menjadi Kriyuk; style(R2): palet warna dari logo Kriyuk; feat(R2): aset logo, favicon, manifest, dan meta Open Graph; style(R2): tipografi display dan motif garis kejut; style(R2): sidebar admin coklat dengan wordmark putih; feat(R2): maskot pada popup, toast, loading, dan empty state; fix(R2): perbaikan hasil audit logo, kontras, dan target sentuh; docs(R2): panduan identitas brand
- Catatan & risiko:
  - Data yang sudah ada di database `lsp` masih memakai nama lama ("Ayam Kriuk Original", "Admin Kriuk", slug `kriuk-...`) karena berasal dari seeding sebelumnya. Seeder sudah memakai "Kriyuk"; data baru tampil setelah `php artisan migrate:fresh --seed`, yang hanya dijalankan dengan izin.
  - Luckiest Guy tidak dipakai: semua hurufnya kapital (bertentangan dengan aturan sentence case) dan terlalu ramai untuk judul panjang; Lilita One dipertahankan.
  - Dokumen riwayat (LOG-PENGERJAAN lama, AUDIT, UAT, ERD, PENGUJIAN, DEBUGGING) tidak ditulis ulang ke nama baru agar riwayat tetap utuh; README, CLAUDE.md, DESAIN.md sudah memakai Kriyuk.
  - Pesan flash dari server (dipakai tanpa JavaScript) tidak diubah; "Kukuruyuk!" hanya muncul di toast JavaScript.
- Screenshot: R2-S1-prompt, R2-S2-laporan, R2-S3-log; khusus: beranda 1280 px terang dan gelap (header wordmark, hero maskot, footer logo gelap), beranda 390 px, `/masuk` dengan logo lengkap, `/menu` dengan badge Populer kuning dan harga Lilita One, toast "Kukuruyuk!" setelah menambah menu, popup detail dengan "Sebentar ya…", popup promo kuning (buka beranda di jendela samaran dan tunggu 3 detik), popup pesanan terkirim setelah checkout, `/admin` dengan sidebar coklat, halaman 404, `/_desain` bagian identitas brand, pratinjau tautan (og-image) bila diuji lewat WhatsApp.


## Langkah R2-fix1 – Lingkaran kuning di hero beranda terpotong
- Tanggal: 26 November 2026, WIB
- Tujuan: Menampilkan lingkaran kuning di belakang maskot hero secara utuh.
- Yang dikerjakan: Wadah maskot dibuat persegi (`aspect-square`) dan lingkaran memakai `inset-[4%]`. Penyebabnya: wadah setinggi gambar maskot (rasio melebar 1341x916) sementara lingkaran persegi lebih tinggi, dan jalur carousel (`overflow-x-auto`) ikut memotong bagian yang meluber ke atas dan bawah.
- Perintah penting yang dijalankan: `npm run build`, `php artisan test --filter="Beranda|Layout"`, skrip puppeteer-core (posisi lingkaran dibandingkan dengan batas jalur carousel)
- File dibuat/diubah: `resources/views/beranda.blade.php`, `docs/LOG-PENGERJAAN.md`
- Hasil verifikasi: lingkaran utuh di dalam jalur carousel pada 1280 px terang, 390 px terang, dan 768 px gelap (dicek dari koordinat dan tangkapan layar); test beranda dan layout lulus; build berhasil.
- Commit: fix(R2-fix1): lingkaran maskot hero beranda tidak lagi terpotong
- Catatan & risiko: Maskot di mobile kini sedikit lebih kecil (maksimal 18rem) agar hero tidak terlalu tinggi.
- Screenshot: R2-fix1-S1-prompt, R2-fix1-S2-laporan, R2-fix1-S3-log; khusus: hero `/` di 1280 px dan 390 px.


## Langkah R2-fix2 – Maskot hero tidak sejajar dengan lingkaran
- Tanggal: 26 November 2026, WIB
- Tujuan: Memusatkan maskot tepat di tengah lingkaran kuning hero beranda.
- Yang dikerjakan: Gambar maskot sendiri simetris (margin 50 px di keempat sisi kanvas). Penyebabnya ada di `x-logo`: `<img>` dibungkus `<picture>`, sehingga lebar persentase (`w-[86%]`) dihitung terhadap `<picture>`, bukan wadah, dan gambar mengecil lalu menempel ke kiri. `<picture>` kini memakai `display: contents` (`contents`, `contents dark:hidden`, `hidden dark:contents`), jadi gambar menjadi anak langsung wadah. Perbaikan ini juga berlaku untuk maskot di placeholder foto, keranjang, dan popup detail yang memakai lebar persentase.
- Perintah penting yang dijalankan: `npm run build`, `php artisan test --filter="Beranda|Layout|Masuk|Galat|Pendaftaran"`, skrip puppeteer-core (selisih titik tengah maskot dan lingkaran)
- File dibuat/diubah: `resources/views/components/logo.blade.php`, `docs/LOG-PENGERJAAN.md`
- Hasil verifikasi: selisih titik tengah maskot dan lingkaran 0 px horizontal dan vertikal pada 1280 px terang, 390 px terang, dan 768 px gelap; `/masuk`, 404, dan beranda 390 px tetap normal tanpa overflow; 143 test terkait lulus; build berhasil.
- Commit: fix(R2-fix2): maskot hero berpusat di lingkaran
- Catatan & risiko: tidak ada.
- Screenshot: R2-fix2-S1-prompt, R2-fix2-S2-laporan, R2-fix2-S3-log; khusus: hero `/` di 1280 px dan 390 px.


## Langkah R2-fix3 – Banner promo Desember di awal beranda
- Tanggal: 27 November 2026, WIB
- Tujuan: Menampilkan banner promo dari pemilik brand di bagian paling atas beranda.
- Yang dikerjakan:
  - Gambar asli (PNG 2912x1440, 5 MB) dikecilkan dengan PHP GD menjadi `promo-desember-1600.webp` (88 KB), `promo-desember-800.webp` (39 KB), dan cadangan `promo-desember-1600.jpg` (157 KB) di `public/images/promo/`.
  - Section baru sebelum carousel hero: `<picture>` dengan `srcset`/`sizes` (800 px untuk ponsel, 1600 px untuk layar lebar), lebar dan tinggi asli (tanpa pergeseran tata letak), `fetchpriority="high"`, tautan ke `/menu`, sudut `rounded-2xl`. Seluruh teks di dalam gambar ditulis di `alt` agar terbaca pembaca layar.
  - Prioritas muat tinggi dipindahkan dari maskot hero ke banner (yang kini pertama terlihat).
  - Test: banner ada di awal beranda dengan alt berisi teks gambar; urutan section beranda diperbarui.
- Perintah penting yang dijalankan: skrip PHP GD (`imagewebp`, `imagejpeg`), `npm run build`, `php artisan test --filter=BerandaTest`, skrip puppeteer-core (berkas yang dimuat, ukuran tampil, overflow)
- File dibuat/diubah: `public/images/promo/promo-desember-{800,1600}.webp`, `public/images/promo/promo-desember-1600.jpg`, `resources/views/beranda.blade.php`, `tests/Feature/BerandaTest.php`, `docs/LOG-PENGERJAAN.md`
- Hasil verifikasi: 18 test beranda lulus; build berhasil. Chrome: 1280 px memuat versi 1600 px, 390 px memuat versi 800 px, tanpa scroll horizontal, terang dan gelap.
- Commit: feat(R2-fix3): banner promo Desember di awal beranda
- Catatan & risiko: Banner hanya tampilan. Aplikasi belum punya fitur diskon atau voucher, jadi checkout tetap menghitung harga normal; diskon 25% di banner tidak diterapkan otomatis. Bila akan dipakai sungguhan, perlu langkah tersendiri (aturan diskon di server, batas Rp30.000, periode 1-31 Desember, khusus QRIS). Teks dalam gambar tidak bisa diterjemahkan atau diubah ukurannya oleh pengguna, karena itu seluruhnya disalin ke alt.
- Screenshot: R2-fix3-S1-prompt, R2-fix3-S2-laporan, R2-fix3-S3-log; khusus: beranda 1280 px dan 390 px (banner di atas hero).


## Langkah R2-fix4 – Badge keranjang disembunyikan saat kosong
- Tanggal: 27 November 2026, WIB
- Tujuan: Tidak menampilkan lingkaran merah berangka 0 di ikon keranjang saat keranjang kosong.
- Yang dikerjakan: Badge jumlah di header dan navigasi bawah memakai `x-show="$store.keranjang.jumlah > 0"`, ditambah `x-cloak` saat jumlah awal dari server 0 agar tidak berkedip sebelum Alpine siap. Label aksesibilitas tombol keranjang tetap menyebut jumlah item.
- Perintah penting yang dijalankan: `npm run build`, `php artisan test --filter="Layout|Keranjang|Beranda"`, skrip puppeteer-core (badge sebelum tambah, sesudah tambah, sesudah hapus)
- File dibuat/diubah: `resources/views/components/layouts/app.blade.php`, `docs/LOG-PENGERJAAN.md`
- Hasil verifikasi: 98 test lulus; build berhasil. Chrome 1280 px (header) dan 390 px (navigasi bawah): tersembunyi saat 0, tampil "1" setelah menambah menu, tersembunyi lagi setelah menu dihapus.
- Commit: fix(R2-fix4): badge keranjang disembunyikan saat kosong
- Catatan & risiko: Tanpa JavaScript, badge tetap tersembunyi saat 0 (x-cloak) dan tampil saat berisi.
- Screenshot: R2-fix4-S1-prompt, R2-fix4-S2-laporan, R2-fix4-S3-log; khusus: ikon keranjang di header (kosong dan berisi) dan navigasi bawah 390 px.


## Langkah R2-fix5 – Gambar banner untuk setiap promo/pengumuman
- Tanggal: 27 November 2026, WIB
- Tujuan: Mengganti area kuning berikon megaphone di kartu "Promo menarik" dengan gambar banner tiap pengumuman.
- Yang dikerjakan:
  - Pemeriksaan awal: kolom `pengumuman.gambar` (nullable) sudah ada sejak Langkah 29, jadi tidak ada migration baru. Form admin sudah punya unggah gambar dengan pratinjau, validasi (jpg, jpeg, png, webp, maks 2 MB), dan penghapusan berkas lama saat diganti atau dihapus; unggahan tetap di `storage/app/public/pengumuman` (folder yang sudah dipakai data dan test).
  - Tiga berkas yang disebut belum ada di `public/images/promo/`; gambar yang ditempel di chat disimpan dengan nama `promo-qris.png`, `promo-libur-akhir-tahun.png`, `promo-rice-bowl-sambal-matah.png`.
  - Accessor `Pengumuman::gambarUrl()` kini membaca dua sumber: path diawali `images/` dari folder `public/`, selain itu dari disk `public` (storage). Gambar bawaan tidak pernah ikut terhapus oleh admin.
  - Komponen `x-gambar-promo` (16:9, object-cover, alt judul, lazy, zoom saat hover, pengganti kuning megaphone bila tidak ada gambar atau berkas gagal dimuat lewat `x-on:error`) dan `x-kartu-promo` (dipakai beranda dan halaman semua pengumuman).
  - `x-modal` mendapat slot opsional `sampul`: gambar di kepala popup dengan tombol tutup berlatar bulat putih di atas gambar. Popup promo kunjungan pertama memakainya; maskot dipindah ke latar kuning (bukan di atas gambar).
  - Halaman `/pengumuman` memakai kartu yang sama dalam grid dua kolom.
  - Seeder pengumuman diberi path gambar untuk seeding berikutnya. Tiga record yang ada di database diperbarui per slug lewat tinker (seeder memakai `create()`, sehingga menjalankannya ulang akan menggandakan pengumuman); jumlah pengumuman tetap 4.
- Perintah penting yang dijalankan: `php artisan tinker` (update kolom gambar per slug), `npm run build`, `php artisan test`, skrip puppeteer-core (rasio, object-fit, alt, zoom hover, tombol X, 404 gambar, overflow)
- File dibuat/diubah: `app/Models/Pengumuman.php`, `resources/views/components/{gambar-promo,kartu-promo,modal}.blade.php`, `resources/views/beranda.blade.php`, `resources/views/pengumuman/index.blade.php`, `database/seeders/PengumumanSeeder.php`, `public/images/promo/promo-{qris,libur-akhir-tahun,rice-bowl-sambal-matah}.png`, `tests/Feature/PengumumanPublikTest.php`, `docs/LOG-PENGERJAAN.md`
- Hasil verifikasi: `php artisan test` 732 test, 729 lulus, 3 dilewati, 0 gagal (1 test baru: dua sumber gambar dan pengganti berkas hilang). Chrome 1280 px dan 390 px terang/gelap: rasio 1,78 (16:9), object-fit cover, alt judul, skala 1,05 saat hover, popup bergambar dengan tombol X putih, halaman pengumuman memuat ketiga gambar, tanpa overflow, tanpa 404 gambar atau galat console.
- Commit: feat(R2-fix5): gambar banner untuk setiap promo dan pengumuman
- Catatan & risiko: Karena ketiga pengumuman kini bergambar, carousel hero beranda menampilkan tiga slide pengumuman tersebut (menggantikan slide "menu hemat" dan "cara bayar"), sesuai aturan carousel sejak R1. Berkas PNG 500-710 KB per gambar (dimuat lazy); bisa dikonversi ke WebP bila ingin lebih ringan. Isi teks pengumuman di database masih memakai nama lama "Kriuk" (data dari seeding sebelumnya).
- Screenshot: R2-fix5-S1-prompt, R2-fix5-S2-laporan, R2-fix5-S3-log; khusus: section "Promo menarik" 1280 px dan 390 px, popup promo bergambar, halaman `/pengumuman`, form ubah pengumuman di admin (gambar saat ini).


## Langkah 40 – Version control ke GitHub
- Tanggal: 27 November 2026, WIB
- Tujuan: Mengunggah seluruh riwayat proyek ke repositori GitHub.
- Yang dikerjakan:
  - Pengecekan keamanan: `git log --all -- .env` kosong (`.env` tidak pernah ter-commit); satu-satunya berkas mirip rahasia di riwayat adalah `.env.example` dengan semua nilai rahasia kosong (`APP_KEY`, `DB_PASSWORD`, `MAIL_PASSWORD`, `AWS_SECRET_ACCESS_KEY`).
  - `git status` dibersihkan: `storage/framework/alert-email-terakhir` (berkas runtime pembatas email alert) ditambahkan ke `storage/framework/.gitignore`; lima dokumen Langkah 39 di-commit sebagai draf atas persetujuan pemilik proyek (`docs(L39): dokumen pendukung (draf, tanpa pemetaan unit)`).
  - `gh` CLI tidak terpasang, jadi jalur manual: repo kosong dibuat pemilik di github.com (`Afnan28p/LSPProjek_pemesanankriuk`), lalu `git remote add origin`.
  - Push dilakukan setelah pemilik menjawab "ya": `git push -u origin main`.
- Perintah penting yang dijalankan: `git status --short`, `git log --all --oneline -- .env`, `git remote add origin https://github.com/Afnan28p/LSPProjek_pemesanankriuk.git`, `git push -u origin main`
- File dibuat/diubah: `storage/framework/.gitignore`, `docs/LOG-PENGERJAAN.md` (dan lima dokumen L39 di commit terpisah)
- Hasil verifikasi: push berhasil (`main -> main`, branch `main` melacak `origin/main`). Tidak ada perubahan kode, jadi test dan build tidak dijalankan ulang (terakhir 732 test, 729 lulus, 3 dilewati).
- Commit: docs(L40): catatan rilis ke GitHub
- Catatan & risiko: Deskripsi dan topik repo (laravel, mysql, tailwindcss, lsp, web-developer) belum diisi karena `gh` CLI tidak tersedia; diisi manual lewat tombol roda gigi "About" di halaman repo. Langkah 39 belum selesai: `PEMETAAN-UNIT-KOMPETENSI.md` menunggu daftar 18 unit kompetensi. Bila repo Public, siapa pun dapat melihat kode dan data contoh (akun demo dengan kata sandi `password`, alamat dan rekening contoh).
- Screenshot: L40-S1-prompt, L40-S2-laporan, L40-S3-log; khusus: halaman repo GitHub (daftar berkas dan README), halaman Commits (riwayat L2 sampai L40), dan keluaran `git log --oneline` di terminal.


## Langkah L40-fix1 – Bagian screenshot README diperbarui
- Tanggal: 27 November 2026, WIB
- Tujuan: Mengganti screenshot README yang masih tampilan lama dan menata ulang bagian screenshot agar terbaca di GitHub.
- Yang dikerjakan:
  - 19 screenshot lama (25 November, sebelum R1/R2: tampilan monokrom, nama "Kriuk") diambil ulang dengan tampilan sekarang, ditambah 4 baru: `promo.png`, `mobile-beranda.png`, `mobile-menu.png`, `mobile-detail-menu.png`.
  - Hanya area layar (desktop 1280 x 800, ponsel 390 x 844), bukan satu halaman penuh yang sangat tinggi.
  - Privasi: daftar admin difilter ke data demo (`/admin/akun?status=semua&q=kriuk.test`, `/admin/pesanan?status=semua&q=Budi`) agar akun dan pesanan pribadi di database tidak terpotret; keranjang Budi dikosongkan lagi setelah dipotret.
  - README bagian Screenshot disusun ulang menjadi galeri HTML: Pelanggan (2 kolom), Tampilan ponsel (3 kolom), Admin (2 kolom), masing-masing dengan keterangan; tabel lama yang menaruh gambar di kolom sempit dihapus.
- Perintah penting yang dijalankan: skrip puppeteer-core (23 halaman, semua status 200), skrip PHP GD (lembar kontak untuk pemeriksaan)
- File dibuat/diubah: `README.md`, `docs/screenshots/*.png` (19 diganti, 4 baru), `docs/LOG-PENGERJAAN.md`
- Hasil verifikasi: 23 halaman terbuka dengan status 200; semua gambar yang dirujuk README ada di `docs/screenshots/`; isi gambar diperiksa lewat lembar kontak (tanpa data pribadi). Tidak ada perubahan kode, jadi test dan build tidak dijalankan ulang.
- Commit: docs(L40-fix1): screenshot README diperbarui ke tampilan terbaru
- Catatan & risiko: Nama menu di screenshot masih "Kriuk" karena data di database berasal dari seeding sebelum penggantian nama (seeder sudah "Kriyuk"); screenshot bisa diambil ulang setelah `migrate:fresh --seed` bila diizinkan. Halaman admin menampilkan banner merah "1 error dalam 24 jam terakhir" (fitur alert yang bekerja). Total gambar sekitar 4,2 MB.
- Screenshot: L40-fix1-S1-prompt, L40-fix1-S2-laporan, L40-fix1-S3-log; khusus: bagian Screenshot README di GitHub (setelah di-push).


## Langkah L40-fix2 – Logo di judul README
- Tanggal: 27 November 2026, WIB
- Tujuan: Mengganti judul teks "Kriyuk" di README dengan logo resmi.
- Yang dikerjakan: Judul `# Kriyuk` diganti `<h1 align="center">` berisi `<picture>`: `kriyuk-logo-lengkap.png` untuk tema terang GitHub dan `kriyuk-logo-lengkap-gelap.png` untuk tema gelap (`prefers-color-scheme: dark`), lebar 220 px, alt "Kriyuk" sehingga judul tetap terbaca pembaca layar.
- Perintah penting yang dijalankan: `git push`
- File dibuat/diubah: `README.md`, `docs/LOG-PENGERJAAN.md`
- Hasil verifikasi: kedua berkas logo ada di repo; tidak ada perubahan kode, jadi test dan build tidak dijalankan ulang.
- Commit: docs(L40-fix2): logo Kriyuk di judul README
- Catatan & risiko: tidak ada.
- Screenshot: L40-fix2-S1-prompt, L40-fix2-S2-laporan, L40-fix2-S3-log; khusus: bagian atas README di GitHub (tema terang dan gelap).


## Langkah R2-fix6 – Waktu respons admin di atas 500 ms
- Tanggal: 30 November 2026, WIB
- Tujuan: Mencari penyebab kartu "Waktu respons" berstatus Peringatan (rata-rata 969 ms, tertinggi 7,3 detik) dan mengembalikan statistiknya ke kondisi nyata.
- Yang dikerjakan:
  - Sampel lambat terbagi dua: 27 November dari skrip screenshot (ratusan halaman beruntun ke server uji satu proses) dan 30 November dari kunjungan pertama setelah komputer dinyalakan (`/admin/menunggu`, endpoint kecil, sempat 5,5 detik).
  - Pengukuran dengan login admin: kunjungan pertama tiap halaman 3-5 detik, kunjungan berikutnya 0,14-0,37 detik. Halaman publik 0,1-0,5 detik; koneksi MySQL 15 ms.
  - Uji OPcache berbasis berkas (`opcache.file_cache`) di server terpisah: proses PHP baru dengan cache OPcache kosong tetap cepat (0,13-0,37 detik), jadi OPcache bukan penyebab dan `php.ini` tidak diubah. Yang lambat hanya pembacaan pertama berkas proyek setelah komputer dinyalakan (hingga 1,9 detik), paling mungkin karena pemindaian real-time Windows Defender (terdeteksi aktif) atas ribuan berkas `vendor/`, ditambah antrean server `php artisan serve` yang satu proses.
  - Sampel waktu respons dikosongkan (`PencatatWaktu::kosongkan()`).
- Perintah penting yang dijalankan: `curl` (dengan login admin) ke 8 halaman admin dan 4 halaman publik, `php -S` dengan dan tanpa `-d opcache.file_cache`, `Get-MpPreference`, `php artisan tinker`
- File dibuat/diubah: `docs/LOG-PENGERJAAN.md`
- Hasil verifikasi: setelah kunjungan pertama, semua halaman admin 0,14-0,37 detik dan halaman publik 0,1-0,5 detik. Tidak ada perubahan kode.
- Commit: docs(R2-fix6): diagnosis waktu respons admin setelah restart
- Catatan & risiko: Pengecualian folder di Windows Defender (folder proyek dan `C:\laragon`) dan pemakaian Apache Laragon untuk demo dianjurkan, tetapi tidak dilakukan otomatis karena itu pengaturan keamanan dan server komputer pemilik. Kunjungan pertama setelah restart komputer tetap bisa lambat sampai berkas masuk cache Windows.
- Screenshot: R2-fix6-S1-prompt, R2-fix6-S2-laporan, R2-fix6-S3-log; khusus: kartu "Waktu respons" di `/admin/kesehatan` setelah beberapa menit dipakai.


## Langkah R2-fix7 – Sakelar Tersedia/Populer di admin menu tidak bergeser
- Tanggal: 30 November 2026, WIB
- Tujuan: Membuat sakelar Tersedia dan Populer di `/admin/menu` benar-benar berpindah ke posisi off/on saat diklik.
- Yang dikerjakan: Akar masalah: kelas posisi dan warna ditulis dua kali, sebagai kelas kondisional dari server (`translate-x-4`, `bg-foreground`) dan lewat `x-bind:class` Alpine. Alpine hanya melepas kelas yang ia pasang sendiri, sehingga `translate-x-4` dari server tetap menempel saat sakelar dimatikan (bulatan tertahan di kanan, hanya warna berubah), dan dua kelas warna yang bertentangan membuat warna "on" tidak konsisten. Kini tampilan hanya mengikuti `aria-checked` di tombol (diisi server, diperbarui Alpine) lewat varian `group-aria-checked:`; `x-bind:class` dan kelas kondisional dihapus.
- Perintah penting yang dijalankan: `npm run build`, `php artisan test --filter=MenuAdmin`, skrip puppeteer-core (klik sakelar Tersedia dan Populer dua kali, baca posisi dan warna)
- File dibuat/diubah: `resources/views/admin/menu/index.blade.php`, `docs/LOG-PENGERJAAN.md`
- Hasil verifikasi: klik 1: `aria-checked` false, bulatan tanpa geseran, jalur krem, label "Habis"/"Biasa"; klik 2: kembali on (geser 16 px, jalur coklat, bulatan putih); 0 sakelar yang posisinya tidak sesuai `aria-checked`; data yang diuji dikembalikan ke status semula. Test menu admin lulus; build berhasil.
- Commit: fix(R2-fix7): sakelar tersedia dan populer di admin menu bergeser sesuai status
- Catatan & risiko: tidak ada.
- Screenshot: R2-fix7-S1-prompt, R2-fix7-S2-laporan, R2-fix7-S3-log; khusus: tabel `/admin/menu` dengan sakelar on dan off.


## Langkah R2-fix8 – Menu admin di ponsel tidak terlihat setelah scroll
- Tanggal: 1 Desember 2026, WIB
- Tujuan: Menampilkan menu admin di ponsel walaupun halaman sudah di-scroll ke bawah.
- Yang dikerjakan: Akar masalah: di bawah 768 px sidebar admin dibuka di posisi normalnya di dokumen (paling atas, di bawah header), sehingga setelah halaman di-scroll menu sebenarnya terbuka tetapi di luar layar; yang terlihat hanya ikon tombol berubah menjadi X. Kini di ponsel sidebar menjadi panel layar penuh yang menempel di layar (`max-md:fixed inset-0 z-50`, bisa di-scroll sendiri) dengan wordmark dan tombol "Tutup menu admin" sendiri; halaman di belakangnya dikunci (`overflow-hidden` di `<html>` lewat `x-effect`); fokus pindah ke tombol tutup saat dibuka dan kembali ke tombol menu saat ditutup (tombol X atau Esc). Desktop tidak berubah.
- Perintah penting yang dijalankan: `npm run build`, `php artisan test --filter="Admin|Layout|KeluarDanHeader"`, skrip puppeteer-core (390 px: scroll ke bawah, buka, tutup lewat X dan Esc; 1280 px)
- File dibuat/diubah: `resources/views/components/layouts/admin.blade.php`, `docs/LOG-PENGERJAAN.md`
- Hasil verifikasi: 390 px setelah scroll 944 px: panel tampil di atas layar (top 0, tinggi 844 px), scroll halaman terkunci, fokus di tombol tutup; tombol X dan Esc menutup, membuka kunci scroll, dan mengembalikan fokus ke tombol menu. 1280 px: sidebar tetap di kiri, tombol tutup tersembunyi. Tanpa galat JavaScript. Test admin dan layout lulus; build berhasil.
- Commit: fix(R2-fix8): menu admin di ponsel tetap terlihat setelah halaman di-scroll
- Catatan & risiko: tidak ada.
- Screenshot: R2-fix8-S1-prompt, R2-fix8-S2-laporan, R2-fix8-S3-log; khusus: `/admin` di ponsel setelah di-scroll lalu menu dibuka.


## Langkah R2-fix9 – Menu admin ponsel kembali ke bentuk panel di bawah header
- Tanggal: 1 Desember 2026, WIB
- Tujuan: Mengembalikan bentuk menu admin ponsel seperti semula (panel turun di bawah header, tombol menu berubah menjadi X) dengan panel yang tetap menempel di bawah header saat halaman di-scroll.
- Yang dikerjakan: Panel layar penuh dari R2-fix8 diganti atas permintaan pemilik. Di bawah 768 px sidebar menjadi panel `fixed` selebar layar yang posisi atasnya mengikuti sisi bawah header (`getBoundingClientRect().bottom`, diperbarui saat dibuka, saat scroll, dan saat ukuran layar berubah), sehingga tetap tepat di bawah header baik saat banner alert tampil (header terdorong ke bawah) maupun setelah halaman di-scroll; tinggi maksimal sisa layar dan bisa di-scroll sendiri. Tombol menu kembali berganti ikon menu/X. Menu tertutup dengan tombol X, Esc (fokus kembali ke tombol menu), atau klik di luar panel. Halaman tetap bisa di-scroll. Desktop tidak berubah.
- Perintah penting yang dijalankan: `npm run build`, `php artisan test --filter="Admin|Layout|KeluarDanHeader"`, skrip puppeteer-core (390 px: buka di atas dengan dan tanpa banner, scroll 300 dan 900 px saat terbuka, Esc, klik di luar, tombol X; 1280 px)
- File dibuat/diubah: `resources/views/components/layouts/admin.blade.php`, `docs/LOG-PENGERJAAN.md`
- Hasil verifikasi: posisi atas panel sama dengan sisi bawah header di semua kasus (56 px; 100 px saat ada banner 44 px di posisi paling atas); Esc, klik di luar, dan tombol X menutup panel; desktop tetap sidebar kiri; tanpa galat JavaScript. Test admin dan layout lulus; build berhasil.
- Commit: fix(R2-fix9): menu admin ponsel kembali ke panel di bawah header dan ikut menempel saat scroll
- Catatan & risiko: tidak ada.
- Screenshot: R2-fix9-S1-prompt, R2-fix9-S2-laporan, R2-fix9-S3-log; khusus: `/admin` di ponsel setelah di-scroll dengan menu terbuka.


## Langkah R2-fix10 – Label "admin" di header ponsel
- Tanggal: 1 Desember 2026, WIB
- Tujuan: Menampilkan penanda area admin di header ponsel, sama seperti di sidebar desktop.
- Yang dikerjakan: Label pill "admin" ditambahkan di samping wordmark pada header admin, hanya di bawah 768 px (`md:hidden`); memakai token `bg-muted`, `border-border`, `text-foreground` sehingga terbaca di tema terang dan gelap. Di desktop label tetap di sidebar.
- Perintah penting yang dijalankan: `npm run build`, `php artisan test --filter="Layout|KeluarDanHeader|DashboardAdmin"`, skrip puppeteer-core (390 px terang/gelap, 1280 px)
- File dibuat/diubah: `resources/views/components/layouts/admin.blade.php`, `docs/LOG-PENGERJAAN.md`
- Hasil verifikasi: 390 px terang dan gelap: label terlihat di header; 1280 px: label hanya di sidebar. Test terkait lulus; build berhasil.
- Commit: style(R2-fix10): label admin di header ponsel
- Catatan & risiko: tidak ada.
- Screenshot: R2-fix10-S1-prompt, R2-fix10-S2-laporan, R2-fix10-S3-log; khusus: header `/admin` di ponsel (terang dan gelap).


## Langkah R2-fix11 – Waktu respons permanen lebih cepat dan stabil
- Tanggal: 1 Desember 2026, WIB
- Tujuan: Menurunkan waktu respons setiap halaman secara permanen, bukan hanya membersihkan statistik.
- Yang dikerjakan:
  - Pengukuran (median 5 permintaan, setelah hangat, 7 halaman publik dan admin) dengan beberapa pengaturan pada server uji terpisah.
  - Penyebab utama: `opcache.revalidate_freq=0` (dipasang di R1-fix1) membuat PHP memeriksa tanggal setiap berkas yang dimuat di setiap permintaan; di Windows pemeriksaan ribuan berkas itu mahal. Dengan `opcache.revalidate_freq=2` waktu turun sekitar separuh: `/admin/menunggu` 145 menjadi 61 ms, `/admin` 175 menjadi 98 ms, `/` 413 menjadi 133 ms. Perubahan kode tetap terlihat paling lama 2 detik. `opcache.validate_timestamps=0` sama cepat tetapi perubahan kode tidak terbaca sampai server di-restart, jadi tidak dipakai.
  - `php.ini` Laragon diubah ke `opcache.revalidate_freq=2` (cadangan `php.ini.bak-sebelum-revalidate`).
  - Diuji dan sengaja tidak dipakai: `php artisan optimize`. Cache konfigurasi berisiko: saat aktif, `php artisan test` dapat memakai koneksi MySQL `lsp` sehingga test dengan `RefreshDatabase` menghapus data. Cache rute, view, dan event hanya memberi selisih dalam rentang naik-turun, tetapi membuat rute/event baru tidak terbaca sampai cache dibersihkan. Semua cache dibersihkan kembali (`php artisan optimize:clear`).
  - Sampel waktu respons dikosongkan.
- Perintah penting yang dijalankan: `php -S` dengan `-d opcache.revalidate_freq=0|2` dan `-d opcache.validate_timestamps=0`, `php artisan optimize`, `php artisan route:cache`, `php artisan view:cache`, `php artisan event:cache`, `php artisan optimize:clear`, `php artisan test`
- File dibuat/diubah: `docs/LOG-PENGERJAAN.md` (di luar repositori: `C:\laragon\bin\php\php-8.3.37-Win32-vs16-x64\php.ini`)
- Hasil verifikasi: `php -i` menampilkan `opcache.revalidate_freq => 2`; `php artisan test` 732 test, 729 lulus, 3 dilewati, 0 gagal.
- Commit: docs(R2-fix11): waktu respons lebih cepat dengan opcache.revalidate_freq=2
- Catatan & risiko: Server yang sedang berjalan harus dijalankan ulang agar membaca `php.ini` baru. Dua hal yang tidak bisa diselesaikan dari kode: (1) kunjungan pertama setelah komputer restart tetap lebih lambat karena berkas dibaca dari disk dan dipindai antivirus (pengecualian folder di Windows Defender dianjurkan); (2) `php artisan serve` di Windows hanya satu proses sehingga permintaan bersamaan mengantre (Apache Laragon dengan virtual host melayani beberapa permintaan sekaligus).
- Screenshot: R2-fix11-S1-prompt, R2-fix11-S2-laporan, R2-fix11-S3-log; khusus: kartu "Waktu respons" di `/admin/kesehatan` setelah server dijalankan ulang dan dipakai beberapa menit.


## Langkah L40-fix3 – Bukti prompt per langkah (S1-prompt)
- Tanggal: 1 Desember 2026, WIB
- Tujuan: Menyediakan gambar bukti prompt `<langkah>-S1-prompt` untuk setiap langkah dan perbaikan.
- Yang dikerjakan:
  - Seluruh pesan pengguna (76 pesan, tanpa perintah `/model`) diambil apa adanya dari transkrip sesi Claude Code (berkas JSONL di `~/.claude/projects/`): teks, gambar lampiran, dan waktu kirim.
  - Pesan dipetakan ke langkah sesuai penamaan di log: L1 sampai L40, R1, R2, serta sub-langkah perbaikan (L38-fix1/2, R1-fix1, R2-fix1 sampai fix11, L40-fix1/2). Pesan singkat ("ya", "Lanjutkan") digabung ke langkah yang sedang berjalan.
  - Setiap langkah dirender menjadi satu PNG (lebar 900 px): judul langkah dari log, kode gambar, waktu kirim WIB, isi prompt, gambar lampiran, dan keterangan bahwa gambar adalah render ulang isi transkrip, bukan tangkapan layar jendela chat.
- Perintah penting yang dijalankan: skrip Node (membaca transkrip JSONL), skrip puppeteer-core (render 58 gambar)
- File dibuat/diubah: `docs/screenshots/proses/*-S1-prompt.png` (58 berkas), `docs/LOG-PENGERJAAN.md`
- Hasil verifikasi: 58 berkas dibuat tanpa menimpa berkas lain; isi beberapa gambar diperiksa (L6, R2-fix7: teks dan lampiran sesuai transkrip).
- Commit: docs(L40-fix3): bukti prompt per langkah dari transkrip sesi
- Catatan & risiko: Gambar S2 (laporan) dan S3 (log) tidak dibuat; tetap diambil sendiri. Bila asesor mensyaratkan tangkapan layar jendela chat yang asli, gambar ini dapat dipakai sebagai pelengkap, bukan pengganti.
- Screenshot: L40-fix3-S1-prompt (tidak dibuat untuk langkah ini sendiri), L40-fix3-S2-laporan, L40-fix3-S3-log; khusus: isi folder `docs/screenshots/proses/`.


## Langkah R2-fix12 – Kunjungan pertama tiap halaman lambat setelah komputer menyala
- Tanggal: 3 Desember 2026, WIB
- Tujuan: Menghilangkan jeda 3-5 detik pada kunjungan pertama tiap halaman setelah komputer dinyalakan.
- Yang dikerjakan:
  - Sampel 3 Desember: kunjungan pertama `/admin/menu` 4.753 ms, `/admin/pesanan` 4.054 ms, `/admin/akun` 3.470 ms; kunjungan berikutnya 59-130 ms (perbaikan R2-fix11 bekerja untuk pemakaian normal).
  - Bukti penyebab: membaca 8.625 berkas PHP (41,1 MB) butuh 259,5 detik pada percobaan pertama (sekitar 30 ms per berkas) dan 2,5 detik pada percobaan kedua. Selisih 100 kali ini berasal dari pemindaian real-time Windows Defender saat berkas pertama kali dibuka setelah komputer menyala.
  - Perintah baru `php artisan kriyuk:panaskan` (closure di `routes/console.php`): membaca sekali semua berkas PHP di `app`, `bootstrap`, `config`, `routes`, `resources/views`, `storage/framework/views`, dan `vendor`, tanpa mengubah apa pun.
  - README bagian "Kinerja di Windows": perintah PowerShell (sebagai Administrator) untuk mengecualikan folder proyek dan `C:\laragon` dari Windows Defender, cara lewat Windows Security, dan perintah pemanasan.
  - Sampel waktu respons dikosongkan.
- Perintah penting yang dijalankan: `php artisan kriyuk:panaskan` (dua kali), `php -S` baru dengan cache OPcache kosong (kunjungan pertama 9 halaman), `php artisan test`
- File dibuat/diubah: `routes/console.php`, `tests/Feature/PanaskanTest.php`, `README.md`, `docs/LOG-PENGERJAAN.md`
- Hasil verifikasi: setelah pemanasan, kunjungan pertama pada server PHP baru: `/admin` 119 ms, `/admin/akun` 108 ms, `/admin/pesanan` 152 ms, `/admin/pembayaran` 100 ms, `/admin/menu` 182 ms, `/admin/pengumuman` 148 ms, `/admin/kesehatan` 212 ms, `/menu` 187 ms, `/pengumuman` 131 ms (sebelumnya 3.470-4.753 ms). `php artisan test` 733 test, 730 lulus, 3 dilewati, 0 gagal (1 test baru).
- Commit: fix(R2-fix12): perintah pemanasan untuk kunjungan pertama setelah komputer menyala
- Catatan & risiko: Pengecualian Windows Defender tidak dijalankan otomatis karena butuh hak Administrator dan mengubah pengaturan keamanan komputer; pemilik menjalankannya sendiri. Tanpa pengecualian, `kriyuk:panaskan` perlu dijalankan lagi setiap kali komputer dinyalakan (pertama kali sekitar 4 menit).
- Screenshot: R2-fix12-S1-prompt, R2-fix12-S2-laporan, R2-fix12-S3-log; khusus: keluaran `php artisan kriyuk:panaskan` (dua kali), README bagian "Kinerja di Windows", kartu "Waktu respons" di `/admin/kesehatan`.


## Langkah L38-fix3 – Data pengumuman tambahan untuk memperlihatkan paginasi
- Tanggal: 3 Desember 2026, WIB
- Tujuan: Menambah pengumuman contoh (gambar sama, isi berbeda) agar paginasi halaman publik dan admin terlihat.
- Yang dikerjakan:
  - `PengumumanSeeder` ditambah 9 pengumuman terbit dan 1 draf dengan judul, ringkasan, dan isi berbeda; gambar memakai tiga gambar promo yang sudah ada.
  - Seeder kini melewati data per judul (bukan per tabel), sehingga data baru bisa disemai ke database yang sudah berisi tanpa `migrate:fresh`.
  - Hasil: 14 pengumuman (12 terbit, 2 draf). Halaman publik 6 per halaman menjadi 2 halaman; admin 10 per halaman menjadi 2 halaman.
  - `SeederTest` disesuaikan (total 14, terbit 12, draf 2).
- Perintah penting yang dijalankan: `php artisan db:seed --class=PengumumanSeeder`, `php artisan test`
- File dibuat/diubah: `database/seeders/PengumumanSeeder.php`, `tests/Feature/SeederTest.php`, `docs/LOG-PENGERJAAN.md`
- Hasil verifikasi: `php artisan test` 733 test, hanya 1 test (jumlah pengumuman di SeederTest) yang perlu disesuaikan; setelah disesuaikan `SeederTest` 13 lulus. Tidak ada perubahan front-end, jadi `npm run build` tidak dijalankan.
- Commit: feat(L38-fix3): pengumuman contoh tambahan agar paginasi terlihat
- Catatan & risiko: Data lama tidak diubah atau dihapus. Gambar sengaja sama. Bila ingin kembali ke 4 pengumuman, hapus 10 pengumuman baru lewat halaman admin.
- Screenshot: L38-fix3-S1-prompt, L38-fix3-S2-laporan, L38-fix3-S3-log; khusus: `/pengumuman` (paginasi di bawah daftar) dan `/pengumuman?page=2`, `/admin/pengumuman` halaman 1 dan 2.


## Langkah L40-fix4 – Paket bukti untuk Form Pengumpulan Bukti dan prompt pengisiannya
- Tanggal: 3 Desember 2026, WIB
- Tujuan: Menyiapkan semua gambar bukti Bagian A sampai D pada Form Pengumpulan Bukti dan prompt untuk mengisinya di Claude Desktop.
- Yang dikerjakan:
  - 97 gambar di `docs/screenshots/bukti/`, dinamai menurut kode butir form (A1 sampai D3) dan `KODE-*` untuk potongan kode.
  - Bagian A dari phpMyAdmin (daftar tabel, struktur pengumuman/pesanan/pembayaran plus tabel lain, Designer relasi yang ditata ulang, Relation view). Bagian B dari pemasangan bersih hasil clone di `C:\kriyuk-instal` dengan database `lsp_instal_uji2` (composer install, key:generate, migrate --seed, storage:link, npm install, npm run build, serve di port 8001).
  - Bagian C dijalankan pada aplikasi asli: login/daftar/gagal, otorisasi (403), CRUD pengumuman lengkap (daftar dengan paginasi, tambah, ubah, hapus, plus tampilan tabel di phpMyAdmin), alur pesanan sampai pembayaran diterima dan ditolak, validasi form, halaman 404/500, banner alert, multimedia. Bagian D dari GitHub dan `git log`.
  - Pesanan uji `KRK-261203-0002` (diterima) dan `KRK-261203-0003` (pembayaran ditolak) atas akun Budi; pengumuman uji ditambah, diubah, dihapus (jumlah kembali 14).
  - `docs/PROMPT-LAPORAN-BUKTI.md`: prompt lengkap (identitas, pemetaan butir ke gambar, fakta proyek, format jawaban).
- Perintah penting yang dijalankan: skrip puppeteer-core di folder sementara (bukan dependensi proyek), `composer install`, `npm install`, `npm run build`, `php artisan migrate --seed` (pada database `lsp_instal_uji2`), `git log`
- File dibuat/diubah: `docs/screenshots/bukti/*.png`, `docs/PROMPT-LAPORAN-BUKTI.md`, `docs/LOG-PENGERJAAN.md`
- Hasil verifikasi: gambar utama dilihat satu per satu (A1, A3, A5, B2, C1, C3, C4, C5, C6, C8, C9, C10, C11, D1, D3). Tidak ada perubahan kode aplikasi sejak `php artisan test` terakhir (733 test), jadi test tidak dijalankan ulang.
- Commit: docs(L40-fix4): paket gambar bukti form pengumpulan dan prompt pengisiannya
- Catatan & risiko: Bilah alamat pada gambar web adalah bingkai buatan berisi URL asli; gambar terminal dan kode adalah render dari keluaran dan berkas asli. Gambar GitHub diambil sebelum 2 commit terbaru di-push. Folder `C:\kriyuk-instal` dan database `lsp_instal_uji` serta `lsp_instal_uji2` masih ada (penghapusan menunggu izin). Baris log uji `/_uji-error` hari ini sudah dihapus.
- Screenshot: L40-fix4-S1-prompt, L40-fix4-S2-laporan, L40-fix4-S3-log; khusus: isi folder `docs/screenshots/bukti/`.


## Langkah L41 – API publik JSON dan cermin Cloud Firestore
- Tanggal: 5 Desember 2026, WIB
- Tujuan: Menyediakan API untuk data restoran dan menyalinnya ke proyek Firebase `kriuk-52425` (Cloud Firestore).
- Yang dikerjakan:
  - API JSON baca-saja (`/api/kategori`, `/api/menu`, `/api/menu/{slug}`, `/api/pengumuman`, `/api/pengumuman/{slug}`): filter, cari, urutkan, paginasi, eager loading, validasi lewat Form Request, `throttle:60,1`. Pesanan, pembayaran, dan akun sengaja tanpa endpoint.
  - Cermin satu arah MySQL ke Firestore lewat observer model (kategori, menu, pengumuman terbit), perintah `kriyuk:firebase-sinkron`, konfigurasi `config/firebase.php`. Mati secara bawaan (`FIREBASE_CERMIN=false`); kegagalan Firebase hanya dicatat ke log pada jalur otomatis.
  - Klien Firestore memakai REST dan `Http` client Laravel dengan token OAuth dari service account (JWT RS256 lewat openssl). Paket kreait/laravel-firebase tidak dipakai karena `google/cloud-firestore` mewajibkan ekstensi gRPC yang tidak ada di PHP Laragon (dicek dengan `composer require --dry-run`); hasilnya tanpa dependency baru.
  - `.gitignore` menolak kunci service account. `docs/FIREBASE.md` dan README diperbarui.
- Perintah penting yang dijalankan: `php artisan route:list --path=api`, `php artisan test`, `composer require kreait/laravel-firebase google/cloud-firestore --dry-run` (gagal, ext-grpc)
- File dibuat/diubah: `routes/api.php`, `bootstrap/app.php`, `app/Http/Controllers/Api/*`, `app/Http/Resources/*`, `app/Http/Requests/DaftarApiRequest.php`, `config/firebase.php`, `app/Support/Firestore.php`, `app/Support/CerminFirebase.php`, `app/Observers/CerminFirebaseObserver.php`, `app/Providers/AppServiceProvider.php`, `routes/console.php`, `.env.example`, `.gitignore`, `tests/Feature/Api/ApiPublikTest.php`, `tests/Feature/FirebaseCerminTest.php`, `docs/FIREBASE.md`, `README.md`, `docs/LOG-PENGERJAAN.md`
- Hasil verifikasi: `php artisan test` 751 test (748 lulus, 3 dilewati), termasuk 18 test baru. API dicoba terhadap database asli (200 dengan data menu, 422 untuk urutan tidak valid). Tidak ada perubahan front-end, jadi `npm run build` tidak dijalankan. Cermin diuji hanya dengan `Http::fake`; belum diuji ke Firestore asli karena butuh kunci service account milik pemilik proyek.
- Commit: feat(L41): API publik JSON dan cermin Cloud Firestore
- Catatan & risiko: Cermin belum aktif sampai kunci diletakkan dan `FIREBASE_CERMIN=true`. Data lama baru tersalin setelah `php artisan kriyuk:firebase-sinkron`. Penyalinan sinkron di dalam permintaan (batas 5 detik). Satu arah saja. Belum ada CORS khusus (bawaan Laravel untuk `api/*`).
- Screenshot: L41-S1-prompt, L41-S2-laporan, L41-S3-log; khusus: `/api/menu?per_halaman=3` dan `/api/pengumuman` di browser, halaman koleksi Firestore di konsol Firebase setelah sinkron (bila sudah diaktifkan).


## Langkah L42 – Persiapan produksi dan panduan deploy hosting gratis
- Tanggal: 5 Desember 2026, WIB
- Tujuan: Menyiapkan aplikasi agar aman dipasang di server yang bisa diakses pengguna lain, dengan MySQL milik hosting.
- Yang dikerjakan:
  - Keputusan: database tetap MySQL yang ikut di hosting; Firestore tidak dijadikan database utama karena soal mewajibkan MySQL minimal 3 tabel dan Firebase tidak menjalankan PHP.
  - `DatabaseSeeder` di produksi hanya mengisi kategori dan menu (tanpa akun contoh berkata sandi `password` dan pesanan palsu).
  - Perintah `kriyuk:buat-admin` untuk membuat admin dengan kata sandi yang diketik langsung (minimal 10 karakter, konfirmasi dua kali, email unik).
  - `docs/DEPLOY.md`: isi `.env` produksi, urutan perintah, catatan build front-end dan penyimpanan berkas, cek setelah deploy.
- Perintah penting yang dijalankan: `php artisan test`
- File dibuat/diubah: `database/seeders/DatabaseSeeder.php`, `routes/console.php`, `tests/Feature/PersiapanProduksiTest.php`, `docs/DEPLOY.md`, `README.md`, `docs/LOG-PENGERJAAN.md`
- Hasil verifikasi: `php artisan test` 754 test (751 lulus, 3 dilewati), 3 test baru. Tidak ada perubahan front-end, jadi `npm run build` tidak dijalankan.
- Commit: feat(L42): persiapan produksi dan panduan deploy hosting gratis
- Catatan & risiko: Deploy sebenarnya belum dilakukan (butuh akun penyedia). Halaman Wasmer dan ApexWeave tidak menjelaskan artisan, versi PHP, maupun penyimpanan persisten, jadi bagian itu belum terverifikasi. Berkas upload bisa hilang pada penyedia berdisk sementara. `public/build` ada di `.gitignore`.
- Screenshot: L42-S1-prompt, L42-S2-laporan, L42-S3-log; khusus: `docs/DEPLOY.md` dan keluaran `php artisan kriyuk:buat-admin` (tanpa kata sandi).


## Langkah L42-fix1 – Migrasi otomatis di hosting tanpa terminal (Wasmer)
- Tanggal: 5 Desember 2026, WIB
- Tujuan: Membuat deploy ke Wasmer menghasilkan tabel, katalog menu, dan admin tanpa terminal.
- Yang dikerjakan:
  - Penyebab error 500 di situs Wasmer: log runtime menunjukkan `php artisan migrate` otomatis berhenti di "APPLICATION IN PRODUCTION. Are you sure you want to run this command?", jadi tabel tidak pernah dibuat.
  - Mode opt-in `PRODUKSI_OTOMATIS=true` (`config/produksi.php`): `MigrasiOtomatis` melewati pertanyaan konfirmasi; setelah migrate sukses `IsiAwalProduksi` mengisi kategori dan menu (bila kosong) serta membuat satu admin dari `ADMIN_EMAIL` dan `ADMIN_PASSWORD` (bila belum ada admin). Tanpa flag, perilaku bawaan Laravel tidak berubah.
  - `docs/DEPLOY.md` dan README diperbarui.
- Perintah penting yang dijalankan: `php artisan test`, `php artisan migrate` pada SQLite sementara dengan `APP_ENV=production PRODUKSI_OTOMATIS=true` (tanpa pertanyaan; hasil 6 kategori, 19 menu, 1 admin; berkas SQLite dihapus)
- File dibuat/diubah: `config/produksi.php`, `app/Console/Commands/MigrasiOtomatis.php`, `app/Support/IsiAwalProduksi.php`, `app/Providers/AppServiceProvider.php`, `tests/Feature/PersiapanProduksiTest.php`, `docs/DEPLOY.md`, `README.md`, `docs/LOG-PENGERJAAN.md`
- Hasil verifikasi: `php artisan test` 758 test (755 lulus, 3 dilewati), 4 test baru. Tidak ada perubahan front-end. Belum diuji di Wasmer sungguhan.
- Commit: fix(L42-fix1): migrasi otomatis di hosting tanpa terminal
- Catatan & risiko: Flag harus diisi di dashboard Wasmer (`PRODUKSI_OTOMATIS`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`). Foto menu hasil seeder disimpan di disk aplikasi yang bisa sementara. Ekstensi fileinfo pada PHP Wasmer belum terverifikasi (dibutuhkan validasi upload).
- Screenshot: L42-fix1-S1-prompt, L42-fix1-S2-laporan, L42-fix1-S3-log; khusus: log runtime Wasmer sebelum dan sesudah perbaikan, halaman beranda situs.


## Langkah L43 – API REST lengkap dengan token (Laravel Sanctum)
- Tanggal: 5 Desember 2026, WIB
- Tujuan: Menyediakan API untuk semua use case (pelanggan dan admin), bukan hanya data publik, dengan login token.
- Yang dikerjakan:
  - Laravel Sanctum v4.5 untuk token Bearer: hanya hash token yang disimpan, kedaluwarsa 7 hari, API hanya menerima token (bukan cookie sesi), sehingga CSRF tidak berlaku untuk API.
  - Endpoint akun (`/api/auth/daftar`, `/status-pendaftaran`, `/masuk`, `/saya`, `/keluar`), pelanggan (`/api/pesanan` daftar/buat/detail/status/batal/pembayaran, `/api/akun`), admin (`/api/admin/ringkasan`, verifikasi akun, pesanan, pembayaran, CRUD pengumuman, menu, kategori). 46 rute API.
  - Aturan bisnis tidak ditulis ulang: pesanan API memakai `Keranjang` + `BuatPesanan` (harga dari database), pembayaran memakai `BayarRequest` + `BayarPesanan`, verifikasi memakai `UbahStatusPesanan`, `VerifikasiPembayaran`, dan class baru `VerifikasiAkun` (dipindah dari controller web, perilaku web tidak berubah). Pencarian status pendaftaran dipindah ke `User::cariPendaftaran()` dan dipakai web serta API.
  - Konflik status (admin bersamaan, transisi tidak sah, bayar di status salah) dijawab 409; header `Idempotency-Key` mencegah pesanan ganda saat permintaan terkirim ulang.
  - Middleware `akun.diterima` mencabut token akun yang ditolak setelah sempat masuk. Semua galat `/api/*` berbentuk JSON berbahasa Indonesia, juga tanpa header Accept.
  - Throttle API diberi prefiks per kelompok (publik, auth, token, buat-pesanan, bayar) karena tanpa prefiks semua throttle untuk IP/pengguna yang sama berbagi satu penghitung.
  - Dua test lama disesuaikan dengan keputusan baru: rute pengubah data wajib CSRF (web) atau token Sanctum (API); pesanan lewat API butuh token (401), bukan tidak ada (404).
  - `docs/API.md` (referensi, kode status, alur demo, pemetaan use case) dan koleksi Postman `docs/postman/` (51 request, token dan kode pesanan tersimpan otomatis, folder "Alur demo").
- Perintah penting yang dijalankan: `php artisan test`, `php artisan route:list --path=api`, uji HTTP sungguhan dengan `php artisan serve` + curl (daftar sampai pesanan selesai), `newman run` koleksi Postman
- File dibuat/diubah: `config/sanctum.php`, `database/migrations/2026_12_05_225937_create_personal_access_tokens_table.php`, `routes/api.php`, `bootstrap/app.php`, `app/Models/User.php`, `app/Http/Middleware/PastikanAkunDiterima.php`, `app/Support/VerifikasiAkun.php`, `app/Http/Controllers/Admin/VerifikasiAkunController.php`, `app/Http/Controllers/StatusPendaftaranController.php`, `app/Http/Controllers/Api/{AuthController,PesananController,PembayaranController,AkunController}.php`, `app/Http/Controllers/Api/Admin/*`, `app/Http/Requests/{BayarApiRequest,BuatPesananApiRequest}.php`, `app/Http/Resources/{UserResource,PesananResource,DetailPesananResource,PembayaranResource,PengumumanResource}.php`, `tests/Feature/Api/{ApiAuthTest,ApiPesananTest,ApiAdminTest,ApiPublikTest}.php`, `tests/Feature/AlurLengkapTest.php`, `docs/API.md`, `docs/postman/*`, `README.md`, `docs/LOG-PENGERJAAN.md`. `composer.json` dan `composer.lock` diperbarui oleh `composer require laravel/sanctum` di komputer pemilik proyek.
- Hasil verifikasi: `php artisan test` 793 test, 788 lulus, 3 dilewati, 2 gagal hanya di lingkungan uji cloud dan bukan bagian API, sudah gagal sebelum API ditambahkan (KesehatanSistemTest membaca kondisi disk server uji; PersiapanProduksiTest bergantung pada lingkungan; menurut log L42-fix1 keduanya lulus di komputer pemilik proyek). 35 test API baru semuanya lulus. Alur lengkap lewat HTTP dan folder "Alur demo" di Postman (Newman) berhasil. Tidak ada perubahan front-end.
- Commit: feat(L43): API REST lengkap dengan token Sanctum
- Catatan & risiko: Belum dicoba di Wasmer (butuh akun pemilik proyek); tabel `personal_access_tokens` terbentuk lewat `migrate`. Jangan jalankan `php artisan install:api` atau `vendor:publish` Sanctum lagi (migration akan ganda).
- Screenshot: L43-S1-prompt, L43-S2-laporan, L43-S3-log; khusus: `php artisan route:list --path=api`, Postman folder "Alur demo" setelah Run (semua hijau), respons login berisi token (samarkan sebagian token), respons 409 verifikasi ganda, hasil `php artisan test`.


## Langkah L43-fix1 – Alamat API online di dokumentasi
- Tanggal: 6 Desember 2026, WIB
- Tujuan: Mencatat alamat situs dan API yang sudah online di Wasmer di semua dokumentasi dan menyediakan environment Postman untuk server online.
- Yang dikerjakan:
  - `docs/API.md`: base URL online `https://lspprojek-pemesanankriuk.wasmer.app/api` di samping base URL lokal, dan catatan bahwa server online tidak punya akun contoh.
  - `docs/postman/Kriyuk-Wasmer.postman_environment.json`: environment baru dengan `base_url` online; email dan kata sandi dikosongkan (diisi admin hasil `ADMIN_EMAIL`).
  - `README.md`: alamat situs dan API online di bagian API; placeholder `<url-repositori-github>` diganti alamat repositori sebenarnya.
  - `docs/DEPLOY.md`: bagian "Alamat online" dengan hasil tes endpoint.
- Perintah penting yang dijalankan: `curl` ke `/`, `/api/menu`, `/api/kategori`, `/api/pengumuman`, `/api/pesanan`, `/halaman-tidak-ada`
- File dibuat/diubah: `docs/API.md`, `docs/postman/Kriyuk-Wasmer.postman_environment.json`, `README.md`, `docs/DEPLOY.md`, `docs/LOG-PENGERJAAN.md`
- Hasil verifikasi: situs online menjawab 200 (`/`, `/api/menu`, `/api/kategori`, `/api/pengumuman`), 401 (`/api/pesanan` tanpa token), 404 (halaman tidak ada). Hanya dokumentasi dan JSON Postman yang berubah, jadi `php artisan test` dan `npm run build` tidak dijalankan ulang.
- Commit: docs(L43-fix1): alamat situs dan API online di dokumentasi
- Catatan & risiko: Alamat bergantung pada akun Wasmer dan bisa berubah bila aplikasi dibuat ulang. Endpoint berizin (token) belum saya uji dari sini karena butuh akun admin online.
- Screenshot: L43-fix1-S1-prompt, L43-fix1-S2-laporan, L43-fix1-S3-log; khusus: `https://lspprojek-pemesanankriuk.wasmer.app/api/menu` di browser, dan `/` situs online.
