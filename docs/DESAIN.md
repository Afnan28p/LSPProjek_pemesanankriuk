# Desain Kriuk

Dokumen ini menjadi acuan visual seluruh halaman Kriuk. Bagian lain (komponen, layout, pola halaman) ditambahkan di langkah berikutnya.

## Bagian 1 – Fondasi visual

Bahasa desain: minimalis monokrom dengan garis tipis, mengikuti gaya situs referensi (hanya prinsip visualnya, tidak ada komponen, nama, logo, font, atau data pribadi yang disalin). Satu-satunya warna beraksen adalah merah Kriuk.

Semua token ada di `resources/css/app.css`. Tulis warna lewat utility Tailwind (misalnya `bg-background`, `text-muted-foreground`, `border-line`), jangan menulis nilai warna langsung di Blade.

### Token warna

| Token | Light | Dark | Kegunaan |
|---|---|---|---|
| `background` | `oklch(1 0 0)` | `oklch(0.141 0.005 285.823)` | Latar halaman |
| `foreground` | `oklch(0.141 0.005 285.823)` | `oklch(0.985 0 0)` | Teks utama |
| `primary` | `oklch(0.141 0.005 285.823)` | `oklch(0.985 0 0)` | Tombol utama netral |
| `primary-foreground` | `oklch(0.985 0 0)` | `oklch(0.141 0.005 285.823)` | Teks di atas `primary` |
| `secondary` | `oklch(0.967 0.001 286.375)` | `oklch(0.274 0.006 286.033)` | Tombol sekunder |
| `secondary-foreground` | `oklch(0.141 0.005 285.823)` | `oklch(0.985 0 0)` | Teks di atas `secondary` |
| `muted` | `oklch(0.967 0.001 286.375)` | `oklch(0.274 0.006 286.033)` | Latar redup: badge, nomor langkah |
| `muted-foreground` | `oklch(0.552 0.016 285.938)` | `oklch(0.705 0.015 286.067)` | Teks pendukung, keterangan |
| `card` | `oklch(1 0 0)` | `oklch(0.21 0.006 285.885)` | Latar kartu |
| `card-foreground` | `oklch(0.141 0.005 285.823)` | `oklch(0.985 0 0)` | Teks di kartu |
| `popover` | `oklch(1 0 0)` | `oklch(0.21 0.006 285.885)` | Latar menu, dialog, sheet |
| `popover-foreground` | `oklch(0.141 0.005 285.823)` | `oklch(0.985 0 0)` | Teks di popover |
| `accent` | `oklch(0.967 0.001 286.375)` | `oklch(0.274 0.006 286.033)` | Latar hover dan item terpilih |
| `accent-foreground` | `oklch(0.21 0.006 285.885)` | `oklch(0.985 0 0)` | Teks di atas `accent` |
| `border` | `oklch(0.92 0.004 286.32)` | `oklch(0.274 0.006 286.033)` | Garis tepi komponen |
| `line` | `color-mix(in oklab, var(--border) 64%, var(--background))` | sama (rumus yang sama, memakai `border` dan `background` dark) | Garis pemisah section (`screen-line-*`) |
| `input` | `oklch(0.92 0.004 286.32)` | `lab(100% 0 0 / 0.15)` | Garis tepi input |
| `ring` | `oklch(0.705 0.015 286.067)` | `oklch(0.552 0.016 285.938)` | Cincin fokus |
| `surface` | `oklch(0.985 0 0)` | `oklch(0.21 0.006 285.885)` | Blok yang dibedakan dari halaman lewat latar |
| `surface-foreground` | `oklch(0.141 0.005 285.823)` | `oklch(0.985 0 0)` | Teks di `surface` |
| `success` | `oklch(0.723 0.219 149.579)` | `oklch(0.723 0.219 149.579)` | Berhasil, diterima, selesai |
| `info` | `oklch(0.623 0.214 259.815)` | `oklch(0.623 0.214 259.815)` | Informasi, sedang diproses |
| `warning` | `oklch(0.769 0.188 70.08)` | `oklch(0.828 0.189 84.429)` | Perhatian, menunggu tindakan |
| `destructive` | `oklch(0.577 0.245 27.325)` | `oklch(0.505 0.213 27.518)` | Gagal, ditolak, hapus |
| `brand` | `oklch(0.577 0.245 27.325)` | `oklch(0.637 0.237 25.331)` | Aksen merah Kriuk (lihat aturan di bawah) |
| `brand-foreground` | `oklch(1 0 0)` | `oklch(1 0 0)` | Teks di atas `brand` |
| `selection` | `oklch(0.141 0.005 285.823)` | `oklch(0.985 0 0)` | Latar teks yang diblok |
| `selection-foreground` | `oklch(0.985 0 0)` | `oklch(0.141 0.005 285.823)` | Teks yang diblok |

Catatan: `brand` dan `destructive` di mode light bernilai sama (merah). Jangan memakai `brand` untuk status gagal; gunakan `destructive` agar maknanya jelas.

### Aturan aksen brand

Merah dipakai hemat, maksimal sekitar 10% luas layar. Boleh dipakai untuk:
- tombol aksi utama (misalnya "Tambah ke keranjang", "Kirim pesanan"),
- badge promo,
- indikator keranjang (angka jumlah item).

Tidak boleh untuk: latar section besar, judul, tautan biasa, ikon dekoratif, atau lebih dari satu tombol brand dalam satu area pandang.

### Tipografi

- Teks: Geist Sans (`font-sans`), dimuat lokal dari `@fontsource-variable/geist`.
- Angka dan kode: Geist Mono (`font-mono`), dari `@fontsource-variable/geist-mono`, dengan fitur `ss01` dan `zero` (angka nol bergaris).
- Harga, kode pesanan, dan nilai teknis memakai `font-mono tabular-nums` supaya digit sejajar.
- Judul: `font-medium` atau `font-semibold`, `tracking-tight`, ditulis sentence case.
- Tanpa CDN: demo harus tetap berjalan saat offline.

### Utility hasil adaptasi

| Utility | Fungsi |
|---|---|
| `screen-line-top`, `screen-line-bottom` | Garis tipis selebar layar di atas atau bawah blok |
| `screen-dashed-line-top`, `screen-dashed-line-bottom` | Versi putus-putus |
| `diagonal-stripes` | Latar garis diagonal tipis |
| `dot-grid` | Latar titik halus untuk area kosong |
| `stripe-divider` | Pita diagonal setinggi 2rem pemisah antar section |
| `step` | Penomoran langkah otomatis (induk butuh `[counter-reset:step]`) |
| `link-underline` | Tautan bergaris bawah tipis, menebal saat hover |
| `code-inline` | Potongan kode atau nilai teknis di dalam kalimat |

Mode gelap memakai class `.dark` di `<html>`. Pilihan pengguna (`light`, `dark`, `system`) disimpan di `localStorage` dengan kunci `tema` dan diterapkan oleh `partials/theme-script` sebelum render agar tidak berkedip.

### Larangan anti "AI slop"

- Tanpa gradien ungu atau biru-ungu, dan tanpa teks bergradien.
- Tanpa emoji sebagai ikon atau dekorasi. Ikon memakai SVG Lucide.
- Tanpa glassmorphism, blob, atau orb bercahaya.
- Tanpa `shadow-xl` atau `shadow-2xl`. Kedalaman datang dari border tipis dan perbedaan latar.
- Tanpa `rounded-3xl` di semua elemen: tombol dan input `rounded-lg`, kartu `rounded-xl`.
- Tanpa hero generik berisi "3 kartu fitur dengan ikon dalam lingkaran".
- Tanpa lorem ipsum dan copy hampa. Teks harus spesifik (nama menu, harga, status pesanan yang nyata).
- Tanpa Inter atau Poppins. Pakai Geist.
- Heading ditulis sentence case: hanya huruf pertama dan nama diri yang kapital.
- Kolom konten ber-`border-x` dan section dipisah garis `screen-line-*`.
