@AGENTS.md

# Kriyuk – aplikasi pemesanan menu restoran cepat saji

Proyek uji kompetensi LSP skema Pengembang Web (Case 17: Pemesanan Menu Restoran), dikerjakan bertahap satu langkah per prompt. Akan didemokan dan ditanya-jawab oleh asesor, jadi setiap kode harus bisa dijelaskan oleh pemilik proyek. Kode yang jelas lebih penting daripada kode yang pintar.

## Stack (jangan diganti)
- Laravel (versi di composer.json), Blade, Vite, Tailwind CSS v4, Alpine.js untuk interaksi kecil.
- MySQL di Laragon, database `lsp`. Semua skema lewat migration.
- Otentikasi manual (Auth facade, Hash, session). Tanpa Breeze/Jetstream/Fortify/Inertia/Livewire.
- Font Geist Sans & Geist Mono (lokal via npm, bukan CDN). Ikon: Lucide (SVG).
- Testing: test bawaan Laravel (Pest/PHPUnit sesuai yang terpasang).

## Aktor & use case (wajib lengkap, jangan ada yang dipangkas)
Pelanggan: daftar akun; melihat status pendaftaran akun; login; memesan menu; melihat status pesanan; konfirmasi pembayaran (upload bukti); melihat pengumuman.
Admin: login; verifikasi pendaftaran akun (terima/tolak); verifikasi pesanan (terima/tolak); verifikasi pembayaran (terima/tolak); kelola pengumuman (tambah, ubah, hapus). Tambahan: kelola menu (CRUD), dashboard ringkasan, kesehatan sistem.

## Ruang lingkup soal (semua harus terpenuhi)
Laravel; MySQL minimal 3 tabel; framework CSS (Tailwind); library eksternal bila perlu; otentikasi & otorisasi; CRUD; alert saat aplikasi bermasalah; multimedia (gambar & video); GitHub; README.md (instalasi, spesifikasi, dependensi).

## Cara kerja bertahap
- Setiap prompt menyebut nomor langkah. Kerjakan HANYA langkah itu. Jangan mengerjakan langkah berikutnya walau terlihat berhubungan; sebutkan saja di laporan.
- Di akhir setiap langkah, WAJIB:
  1. Jalankan pengecekan: `php artisan test` (jika sudah ada test) dan `npm run build` (jika ada perubahan front-end). Keduanya harus lulus.
  2. Tambahkan entri baru di `docs/LOG-PENGERJAAN.md` dengan format di bawah.
  3. Commit dengan format `<tipe>(L<nomor>): <ringkasan Bahasa Indonesia>`, tipe: feat, fix, style, refactor, test, docs, chore. Isi hash commit ke entri log lewat commit kedua bila perlu, atau tulis "lihat git log".
  4. Tulis laporan akhir dengan format di bawah.
- Perbaikan bug di tengah langkah dicatat sebagai sub-langkah, misal `L21-fix1`.

### Format entri LOG-PENGERJAAN.md
## Langkah <nomor> – <judul>
- Tanggal: <tanggal & jam WIB>
- Tujuan: <satu kalimat>
- Yang dikerjakan: <poin-poin>
- Perintah penting yang dijalankan: <daftar perintah dalam code inline>
- File dibuat/diubah: <daftar path>
- Hasil verifikasi: <hasil test/build/cek browser>
- Commit: <pesan commit>
- Catatan & risiko: <yang belum/sengaja tidak dikerjakan>
- Screenshot: L<nomor>-S1-prompt, L<nomor>-S2-laporan, L<nomor>-S3-log, plus screenshot khusus langkah ini (sebutkan nama halaman/URL yang perlu di-screenshot)

### Format laporan akhir di chat
1. Yang dikerjakan. 2. File yang dibuat/diubah. 3. Cara saya mengeceknya (URL, akun, langkah klik). 4. Yang perlu di-screenshot. 5. Yang sengaja tidak dikerjakan / risiko.

## Konvensi kode
- UI, pesan, dan nama domain Bahasa Indonesia. Tabel & kolom Bahasa Indonesia (`kategori`, `menu`, `pesanan`, `detail_pesanan`, `pembayaran`, `pengumuman`); tabel `users` tetap bawaan Laravel. Model menyetel `protected $table` bila perlu.
- Status disimpan sebagai string dan dipetakan ke PHP enum di `app/Enums` (method label() dan tone() untuk badge).
- Uang: integer rupiah. Tampilan "Rp 25.000" dengan `tabular-nums`.
- Controller tipis, validasi di Form Request, aturan bisnis bercabang di model/enum/class kecil, transaksi DB untuk operasi multi-tabel.
- Eager loading di semua daftar (hindari N+1), pagination di semua daftar.
- Upload: validasi mime & ukuran; bukti pembayaran di disk private, diakses lewat route terproteksi.
- Komentar hanya untuk "kenapa". Tanpa emoji di kode, komentar, dan commit.

## Aturan keamanan kerja
- JANGAN migrate:fresh / migrate:reset / db:wipe / DROP tanpa izin eksplisit di chat.
- JANGAN push ke GitHub tanpa izin.
- JANGAN menambah dependency baru tanpa menyebut alasannya.

## Desain
Ikuti `docs/DESAIN.md`, terutama Bagian 0 (arah sejak Langkah R1): hangat, berani, ramah keluarga. Merah tomat `brand` untuk aksi utama (tombol pill "Pesan sekarang", "Tambah"), kuning `kuning` untuk promo dan ajakan kedua (teks di atasnya selalu gelap), latar section `krem`, netral zinc. Judul `judul-besar`/`judul-section` (Geist extrabold, ukuran fluid), kartu `rounded-2xl`, bayangan halus yang membesar saat hover, target sentuh minimal 44 px. Pakai komponen yang ada (`x-button pill`, `x-kartu-menu`, `x-ubin-kategori`, `x-modal`, `x-toast`, `window.toast(pesan, tipe, { aksi })`) dan fitur bawaan browser sebelum library. Struktur ala situs restoran cepat saji boleh ditiru, aset merek lain (logo, nama produk, foto, teks, font, kode warna persis) tidak. Animasi mati bila `prefers-reduced-motion`. Anti "AI slop": tanpa gradien ungu, tanpa teks gradien, tanpa emoji sebagai ikon, tanpa glassmorphism/blob, tanpa shadow tebal, tanpa lorem ipsum, tanpa copy generik.
