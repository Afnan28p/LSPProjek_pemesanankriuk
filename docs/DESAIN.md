# Desain Kriyuk

Dokumen ini menjadi acuan visual seluruh halaman Kriyuk. Urutan berlaku: **Identitas brand Kriyuk (Langkah R2)**, lalu **Bagian 0 (Langkah R1)**, lalu bagian lain. Bila ada aturan lama yang bertentangan, yang dipakai adalah bagian yang lebih atas.

## Identitas brand Kriyuk (Langkah R2)

Nama brand resmi: **Kriyuk** (wordmark: "KRIYUK."). Tagline: **"Kukuruyukkk!"**. Yang tidak ikut berganti nama: email akun demo (`@kriuk.test`), format kode pesanan (`KRK-...`), nama tabel, route, nama folder proyek, `APP_URL`, nama event JavaScript internal (`kriuk:daftar`), dan nama view `pagination.kriuk`.

### Palet dari logo

Hex adalah sumber kebenaran (`resources/css/app.css`, variabel `--merah`, `--coklat-brand`, `--kuning-brand`, `--krem-brand`, `--putih`); token lain diturunkan dari kelima warna ini.

| Warna | Hex | Token / utility | Pakai untuk |
|---|---|---|---|
| Merah | `#D4132A` (hover `#B30F23`) | `brand`, `bg-brand`, `hover:bg-brand-hover`, `text-brand-text` | Tombol aksi utama, harga promo, indikator keranjang, tautan aktif |
| Coklat | `#52331B` | `foreground`, `bg-coklat` (latar gelap) | Teks utama (menggantikan zinc-950), footer, sidebar admin |
| Kuning | `#FFC645` | `bg-kuning`, `text-kuning-foreground` (coklat) | Band promo, badge "Populer", sorotan, latar ilustrasi |
| Krem | `#FFF8EC` | `bg-krem`, `muted`, `secondary` | Latar section hangat (menggantikan abu-abu muda) |
| Putih | `#FFFFFF` | `background`, `card`, `popover` | Halaman, kartu, permukaan |

Turunan: teks sekunder coklat 75% (`text-muted-foreground`; 70% hanya 4,53:1 sehingga dinaikkan ke 75%, sekitar 5,2:1 di atas krem), garis coklat 10 sampai 14% (`border`, `line`), garis kontrol formulir coklat 60% (3,5:1), latar badge lembut kuning 25%, latar error lembut merah 10%. Status: sukses hijau hangat `#3F8F3A`, peringatan kuning brand dengan teks coklat, galat merah brand, info biru tenang `#2F6FB8`.

**Mode gelap:** latar `#1C120A`, kartu `#2A1B10`, teks krem, kuning tetap. Isian tombol merah tetap `#D4132A` (teks putih 5,35:1). Teks merah di latar gelap memakai `#EE4A5D`: `#E8394D` (nilai acuan) hanya 4,06:1 di atas kartu gelap, `#EE4A5D` lolos 4,5:1 di atas latar maupun kartu. Logo memakai versi `-gelap` atau `wordmark-putih`. Footer dan sidebar memakai coklat lebih gelap (`#120B06`).

### Kontras (wajib dipatuhi)

| Pasangan | Rasio | Aturan |
|---|---|---|
| Putih di atas merah | 5,35:1 | Boleh semua ukuran teks |
| Coklat di atas kuning | 7,26:1 | Aman |
| Coklat di atas krem/putih | lebih dari 10:1 | Aman |
| Merah di atas krem | 5,07:1 | Boleh untuk teks |
| Merah di atas kuning | 3,42:1 | **Hanya teks besar** (24 px ke atas, tebal), misalnya judul popup promo |
| Putih di atas kuning, kuning di atas putih/krem | 1,57:1 | **Dilarang** |

### Logo (`x-logo`, `x-wordmark`)

Aset di `public/images/brand/` (lihat `README.txt` di sana), selalu lewat `<x-logo jenis="..." latar="...">` yang menghasilkan `<picture>` WebP + PNG dengan lebar/tinggi asli.

| Berkas | Pakai di |
|---|---|
| `kriyuk-wordmark-coklat` / `-putih` | Header (tinggi 24 px mobile, 32 px desktop; putih di mode gelap), sidebar admin (putih), halaman galat |
| `kriyuk-logo-lengkap` | Halaman masuk, daftar, cek status pendaftaran (di atas form) |
| `kriyuk-logo-lengkap-gelap` | Footer (latar coklat) |
| `kriyuk-maskot` / `-gelap` | Hero beranda (di atas lingkaran kuning lembut), placeholder foto menu (samar di atas krem), empty state, popup, toast, loading, halaman galat |
| `kriyuk-logo-stack` | Cadangan (halaman uji desain) |
| `og-image.jpg` | Pratinjau berbagi (Open Graph, Twitter) |
| `favicon.ico`, `apple-touch-icon.png`, `icon-192.png`, `icon-512.png`, `site.webmanifest` | Ikon tab, layar utama ponsel; `theme_color #D4132A`, `background_color #FFF8EC` |

Benar: wordmark coklat di putih/krem/kuning; wordmark putih di merah; versi `-gelap` atau wordmark putih di coklat/gelap. **Salah:** logo berwarna di atas merah atau coklat (mangkuk dan tulisan hilang), meregangkan, memutar, memberi bayangan, atau mengubah warna logo. Contoh benar dan salah tampil di `/_desain`.

### Tipografi

- Heading besar (h1, h2, judul promo, angka harga besar): **Lilita One** (`font-display`, `judul-besar`, `judul-section`, `harga-besar`), di-host lokal lewat `@fontsource/lilita-one` (subset latin). Dipilih karena hurufnya tebal dan membulat seperti wordmark tulisan tangan; alternatif "Luckiest Guy" tidak dipakai karena semua hurufnya kapital (bertentangan dengan aturan sentence case) dan terlalu ramai untuk judul panjang.
- Teks isi, form, tabel, dan admin tetap Geist. Harga di tabel tetap `tabular-nums`. Admin hanya memakai font display untuk judul halaman.
- Sentence case, huruf normal (bukan kapital semua) kecuali label kecil.

### Bentuk dan motif

- Kartu `rounded-2xl`, tombol utama pill, badge pill; hindari sudut tajam.
- Motif **garis kejut** (`<x-garis-kejut>`, SVG tiga garis meruncing, `aria-hidden`, warna `currentColor`; `sisi="kanan"` dicerminkan) di samping judul section dan di sekitar badge.
- Urutan latar section: putih, krem, band kuning (promo/ajakan), coklat (footer). Merah hanya untuk aksi, bukan latar section besar.
- Bayangan hangat bernuansa coklat (`--bayangan`), hanya untuk kartu yang bisa diklik (`kartu-angkat`).

### Maskot dan suara brand

| Interaksi | Wujud |
|---|---|
| Tambah ke keranjang | Foto terbang ke keranjang, badge memantul, maskot kecil muncul dan bergoyang di atas ikon keranjang (`maskot-goyang`); toast "Kukuruyuk! {nama menu} masuk keranjang." dengan maskot mini dan tombol "Lihat keranjang" |
| Pesanan terkirim | Popup dengan maskot melompat (`maskot-lompat`): "Pesanan {kode} terkirim. Tunggu konfirmasi admin ya." |
| Status pesanan berubah | Toast dengan maskot mini dan tombol "Lihat pesanan" |
| Memuat (tombol proses) | `<x-memuat>`: maskot kecil memantul + "Sebentar ya…" (tombol kecil tetap spinner) |
| Empty state pelanggan | `<x-empty-state maskot>` + kalimat spesifik ("Keranjangmu masih kosong. Ayamnya sudah siap, tinggal dipilih.") |
| 404 | Maskot + "Kukuruyuk? Halaman ini kabur dari kandang." |
| 500, 503 | Maskot tenang, pesan informatif, tanpa candaan |
| Popup promo pertama | Latar kuning, maskot di pojok, judul display merah besar, teks coklat |

Batas: paling banyak satu "Kukuruyuk" per interaksi; tidak di halaman admin; tidak di pesan error. Semua animasi maskot mati bila `prefers-reduced-motion`.

### Admin

Latar putih, teks coklat, sidebar coklat dengan wordmark putih, aksen merah untuk aksi utama dan badge jumlah, garis kuning penanda menu aktif. Tanpa maskot animasi; font display hanya untuk judul halaman.

## Bagian 0 – Arah desain R1: hangat, berani, ramah keluarga

> Sejak Langkah R2, nilai warna dan font di bagian ini digantikan oleh "Identitas brand Kriyuk" di atas. Struktur, pola interaksi, dan komponennya tetap berlaku.

Struktur dan ritme halaman mengikuti situs restoran cepat saji besar (header putih dengan "Pesan sekarang", mega-menu kategori, hero carousel, promo, menu favorit, ubin kategori, band kuning, footer multi-kolom). **Yang ditiru hanya struktur, ritme, dan interaksi.** Tidak ada logo, huruf M, nama produk, foto, teks, font, atau kode warna milik merek lain. Merek tetap "Kriyuk".

### Token warna merek

| Token | Light | Dark | Pakai untuk |
|---|---|---|---|
| `brand` (`bg-brand`) | `oklch(0.56 0.215 28)` merah tomat | `oklch(0.58 0.215 28)` | Aksi utama: "Pesan sekarang", "Tambah", "Lanjut ke checkout"; badge keranjang; chip aktif |
| `brand-foreground` | putih | putih | Teks di atas merah (kontras AA) |
| `accent-kuning` (`bg-kuning`) | `oklch(0.85 0.17 85)` kuning mustard | `oklch(0.84 0.16 85)` | Promo, ajakan kedua, bar pengumuman, band ajakan |
| `accent-kuning-foreground` (`text-kuning-foreground`) | `oklch(0.21 0.02 60)` | sama | Teks di atas kuning: **selalu gelap**, di kedua mode |
| `krem` (`bg-krem`) | `oklch(0.98 0.02 85)` | `oklch(0.19 0.012 60)` | Latar section selang-seling, latar foto produk, ubin kategori |
| `destructive` | merah | merah | Tombol aksi berbahaya (Hapus, Tolak), padat dengan teks putih |

Netral tetap zinc untuk teks, garis, dan latar. Dark mode memakai latar zinc-950 dengan merah sedikit lebih terang dan kuning yang tetap terbaca. Footer selalu gelap (zinc-950) di kedua mode.

### Aturan pemakaian warna

- **Hierarki tombol:** utama merah (`variant="brand"`), kedua kuning (`variant="kuning"`), lainnya `outline` atau `ghost`. Dalam satu area pandang paling banyak satu tombol merah yang paling menonjol.
- **Bentuk:** tombol ajakan utama berbentuk pill (`<x-button pill>`); tombol lain `rounded-xl`; kartu `rounded-2xl`; dialog `rounded-3xl`; gambar produk di latar krem atau lingkaran.
- **Kedalaman:** bayangan halus (`shadow-sm` sampai `shadow-lg`) yang membesar saat hover (`kartu-angkat`). Tanpa bayangan tebal berwarna.
- **Target sentuh:** semua kontrol minimal 44 x 44 px (`h-11`/`size-11`).
- Teks di atas merah selalu putih; teks di atas kuning selalu `text-kuning-foreground`.

### Tipografi R1

- Tetap Geist (tanpa font tambahan). Judul besar memakai `judul-besar` (extrabold, `tracking-tight`, ukuran fluid `clamp(2rem, ..., 3.75rem)`); judul section `judul-section` (`clamp(1.5rem, ..., 2.25rem)`).
- Harga memakai `tabular-nums`.

### Gerak

- Elemen `[data-muncul]` memudar dan naik sedikit saat pertama kali masuk layar (IntersectionObserver, sekali saja; `resources/js/gerak.js`).
- Modal muncul dengan skala + pudar; di mobile menjadi bottom sheet yang naik dari bawah dan bisa diseret turun lewat pegangannya.
- Toast masuk dengan pantulan, ikon beranimasi kecil, keluar memudar. Badge keranjang memantul saat menu ditambahkan, setelah salinan foto "terbang" ke ikon keranjang.
- **Semua animasi dan autoplay mati bila `prefers-reduced-motion`.**

### Komponen baru dan yang diperbarui (R1)

| Komponen | Fungsi |
|---|---|
| `x-button` | Varian baru `kuning`, prop `pill`; varian `destructive` padat merah; tinggi minimal 44 px |
| `x-kartu-menu` | Kartu menu (beranda dan halaman menu): foto di latar krem, harga, tombol "Tambah" / stepper; `detail` membuka popup |
| `x-ubin-kategori` | Ubin kategori bergambar (foto menu pertama, atau ikon Lucide) untuk mega-menu dan beranda |
| `x-modal` | Bottom sheet di mobile dengan pegangan seret; isian `required` kosong membatalkan kirim dan dialog bergetar |
| `x-sheet` | Pegangan seret di mobile |
| `x-toast` | Batang hitung mundur, geser untuk menutup, tombol aksi, maksimal 3 |
| `x-tombol-notifikasi` | Meminta izin notifikasi browser |
| `layouts.app` prop `penuh` | Halaman yang mengatur lebarnya sendiri (beranda, menu); tanpa prop, isi dibungkus `max-w-3xl` |

## Bagian 1 – Fondasi visual

Bahasa desain awal (Langkah 6 sampai 36): minimalis monokrom dengan garis tipis. Sejak Langkah R1 diganti oleh Bagian 0; token netral, kontras, dan aksesibilitas di bawah tetap berlaku.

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
| `ring` | `oklch(0.552 0.016 285.938)` | `oklch(0.552 0.016 285.938)` | Cincin fokus (light lebih gelap dari acuan agar lolos kontras 3:1) |
| `control` | `oklch(0.62 0.015 286.067)` | `oklch(0.5 0.016 286.067)` | Garis tepi kontrol formulir: input, textarea, select, penanda radio (lolos 3:1) |
| `surface` | `oklch(0.985 0 0)` | `oklch(0.21 0.006 285.885)` | Blok yang dibedakan dari halaman lewat latar |
| `surface-foreground` | `oklch(0.141 0.005 285.823)` | `oklch(0.985 0 0)` | Teks di `surface` |
| `success` | `oklch(0.723 0.219 149.579)` | `oklch(0.723 0.219 149.579)` | Berhasil, diterima, selesai |
| `info` | `oklch(0.623 0.214 259.815)` | `oklch(0.623 0.214 259.815)` | Informasi, sedang diproses |
| `warning` | `oklch(0.769 0.188 70.08)` | `oklch(0.828 0.189 84.429)` | Perhatian, menunggu tindakan |
| `destructive` | `oklch(0.577 0.245 27.325)` | `oklch(0.505 0.213 27.518)` | Gagal, ditolak, hapus |
| `brand` | `oklch(0.577 0.245 27.325)` | `oklch(0.59 0.245 27.325)` | Aksen merah Kriyuk (lihat aturan di bawah) |
| `brand-foreground` | `oklch(1 0 0)` | `oklch(1 0 0)` | Teks di atas `brand` |
| `success-text` | `color-mix(in oklab, var(--success), black 60%)` | `var(--success)` | Teks status berhasil (lolos AA) |
| `warning-text` | `color-mix(in oklab, var(--warning), black 60%)` | `var(--warning)` | Teks status perhatian (lolos AA) |
| `info-text` | `color-mix(in oklab, var(--info), black 35%)` | `var(--info)` | Teks status informasi (lolos AA) |
| `destructive-text` | `color-mix(in oklab, var(--destructive), black 20%)` | `oklch(0.704 0.191 22.216)` | Teks error dan tombol hapus (lolos AA) |
| `brand-text` | `color-mix(in oklab, var(--brand), black 20%)` | `oklch(0.704 0.191 22.216)` | Teks bernuansa merah Kriyuk di atas latar netral |
| `selection` | `oklch(0.141 0.005 285.823)` | `oklch(0.985 0 0)` | Latar teks yang diblok |
| `selection-foreground` | `oklch(0.985 0 0)` | `oklch(0.141 0.005 285.823)` | Teks yang diblok |

Catatan:
- `brand` dan `destructive` di mode light bernilai sama (merah). Jangan memakai `brand` untuk status gagal; gunakan `destructive` agar maknanya jelas.
- **Kontras (AA, minimal 4,5:1 untuk teks kecil).** Warna status mentah (`success`, `warning`, `info`, `destructive`) terlalu terang untuk teks kecil di atas latar putih, sedangkan `destructive` mode dark terlalu gelap di atas latar gelap. Karena itu teks status selalu memakai token `*-text`, bukan warna mentah. Warna mentah hanya untuk garis tepi dan latar transparan (`border-success/30`, `bg-success/10`).
- `brand` mode dark sengaja hanya sedikit lebih terang dari mode light (L 0,59): nilai yang lebih terang membuat teks putih di atasnya turun ke 3,8:1 (tidak lolos AA).
- Hindari `text-muted-foreground` di atas latar `muted` (4,39:1 di mode light); pakai `text-foreground` di sana.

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
- Tanpa bayangan tebal (`shadow-2xl`) atau bayangan berwarna. Bayangan halus yang membesar saat hover boleh (Bagian 0).
- Bentuk mengikuti Bagian 0: pill untuk ajakan utama, `rounded-xl` tombol lain, `rounded-2xl` kartu, `rounded-3xl` hanya untuk dialog.
- Tanpa hero generik berisi "3 kartu fitur dengan ikon dalam lingkaran".
- Tanpa lorem ipsum dan copy hampa ("Selamat datang di platform terbaik kami"). Teks harus spesifik (nama menu, harga, jam buka, status pesanan yang nyata).
- Tanpa Inter atau Poppins. Pakai Geist.
- Heading ditulis sentence case: hanya huruf pertama dan nama diri yang kapital.
- (Sebelum R1) kolom konten ber-`border-x` dan section dipisah garis `screen-line-*`. Sejak R1 section dipisah perbedaan latar (putih dan krem).

## Bagian 2 – Komponen Blade dasar

Semua komponen adalah komponen anonim di `resources/views/components/` dan dipakai lewat `<x-nama>`. Halaman uji (`/`, bagian "Komponen") menampilkan seluruh komponen dan variannya.

### Ikon: `x-icon`

```blade
<x-icon name="shopping-bag" class="size-4" />
```

Ikon Lucide dibaca dari paket npm `lucide-static` oleh helper PHP `lucide_icon()`, lalu dibungkus `<svg>` di komponen. Alasan memilih cara ini dibanding `createIcons()` di JavaScript: tidak perlu JS dan tidak ada ikon yang berkedip atau muncul terlambat, tidak menambah ukuran bundel JS, dan hasilnya HTML biasa yang bisa diberi kelas Tailwind. Ukuran bawaan `size-4`; beri kelas `size-*` untuk mengubahnya. Ikon bersifat dekoratif (`aria-hidden`); tombol yang hanya berisi ikon wajib memakai `aria-label`. Nama ikon lihat https://lucide.dev/icons.

### Uang: `rupiah()` dan `@rupiah`

```blade
@rupiah($menu->harga)                      {{-- Rp 25.000 --}}
<x-price :value="25000" />                 {{-- harga mono tabular-nums --}}
<x-price :value="25000" :old="32000" />    {{-- dengan harga coret --}}
```

Di PHP: `rupiah(25000)` mengembalikan `"Rp 25.000"`. Uang selalu integer rupiah.

### Tombol: `x-button`

Varian: `default`, `brand`, `outline`, `secondary`, `ghost`, `destructive`, `link`. Ukuran: `xs`, `sm`, `default`, `lg`, `icon`. Dengan atribut `href` dirender sebagai `<a>`.

```blade
<x-button>Simpan</x-button>
<x-button variant="brand"><x-icon name="shopping-bag" />Tambah ke keranjang</x-button>
<x-button variant="destructive" size="sm">Hapus</x-button>
<x-button href="{{ route('menu') }}" variant="outline">Lihat menu</x-button>
<x-button size="icon" variant="ghost" aria-label="Buka keranjang"><x-icon name="shopping-cart" /></x-button>
```

Ukuran `icon` tanpa `aria-label` melempar error saat `APP_DEBUG=true` supaya pelanggaran aksesibilitas ketahuan saat pengembangan. Default `type="button"`; untuk submit tulis `type="submit"`.

### Badge: `x-badge`

Tone: `neutral`, `success`, `warning`, `info`, `destructive`, `brand`.

```blade
<x-badge tone="success">Diterima</x-badge>
<x-badge :tone="$pesanan->status->tone()">{{ $pesanan->status->label() }}</x-badge>
```

### Formulir

| Komponen | Fungsi |
|---|---|
| `x-label` | Label; `required` menambah tanda bintang dan teks "(wajib diisi)" untuk pembaca layar |
| `x-input` | Input teks (type apa pun); mengisi ulang `old()`, kecuali password |
| `x-textarea` | Area teks; isi ulang `old()` |
| `x-select` | Pilihan dropdown (isi dengan `<option>`) |
| `x-field` | Pembungkus: label + kontrol + hint + pesan error otomatis dari `$errors` |
| `x-checkbox` | Kotak centang dengan teks di slot |
| `x-radio-card` | Pilihan berbentuk kartu (radio sungguhan di dalamnya) |

```blade
<x-field label="Email" name="email" hint="Dipakai untuk masuk." required>
    <x-input name="email" type="email" autocomplete="email" />
</x-field>

<x-field label="Catatan" name="catatan">
    <x-textarea name="catatan" placeholder="Tanpa sambal"></x-textarea>
</x-field>

<x-field label="Kategori" name="kategori">
    <x-select name="kategori">
        <option value="">Pilih kategori</option>
        <option value="burger">Burger</option>
    </x-select>
</x-field>

<x-checkbox name="setuju">Saya setuju dengan ketentuan.</x-checkbox>

<fieldset class="grid gap-3 sm:grid-cols-2">
    <legend class="sr-only">Tipe layanan</legend>
    <x-radio-card name="layanan" value="makan_di_tempat" title="Makan di tempat" description="Diantar ke meja." icon="utensils" checked />
    <x-radio-card name="layanan" value="bawa_pulang" title="Bawa pulang" icon="shopping-bag" />
</fieldset>
```

Cara kerja aksesibilitas formulir: `x-field` dan kontrolnya memakai `id` yang sama (diambil dari `name`). Saat ada error, kontrol otomatis mendapat `aria-invalid="true"` dan `aria-describedby` menunjuk ke pesan error (`role="alert"`) dan hint. Kontrol membaca hint dari `x-field` lewat `@aware`.

**`x-password-input`** adalah `x-input` bertipe password dengan tombol mata untuk melihat atau menyembunyikan isinya. Dipakai di dalam `x-field`, sehingga hint dan pesan error tetap tersambung:

```blade
<x-field label="Kata sandi" name="password" hint="Minimal 8 karakter." required>
    <x-password-input name="password" />                          {{-- autocomplete="new-password" --}}
</x-field>
<x-password-input name="password" autocomplete="current-password" />  {{-- untuk form masuk --}}
```

Tombolnya memakai `aria-label="Tampilkan kata sandi"` yang tetap, ditambah `aria-pressed` yang berganti `true` atau `false`, sehingga pembaca layar mengumumkan statusnya dengan jelas (bukan label yang berubah-ubah). Kata sandi tidak pernah dikembalikan ke form saat validasi gagal.

### Tata letak dan data

```blade
<x-panel>
    <x-slot:title>Menu populer</x-slot:title>
    <x-slot:sup>3</x-slot:sup>
    <x-slot:description>Menu yang paling sering dipesan minggu ini.</x-slot:description>
    Isi panel di sini.
</x-panel>

<x-card>
    <x-slot:title>Ringkasan</x-slot:title>
    Isi kartu.
    <x-slot:footer>Total: @rupiah(87000)</x-slot:footer>
</x-card>

<x-stat label="Pesanan hari ini" value="12" hint="3 menunggu verifikasi" />

<x-empty-state title="Keranjang masih kosong" description="Pilih menu dulu." icon="shopping-cart">
    <x-button variant="brand" href="/menu">Lihat menu</x-button>
</x-empty-state>

<x-image-placeholder name="Paket Hemat 1" />   {{-- kotak bergaris diagonal berisi inisial "PH" --}}
```

- `x-panel`: blok ber-`border-x border-line` dengan garis `screen-line-top/bottom`. Slot `title`, `sup`, `description` opsional; isi lewat slot bawaan. Prop `as` mengubah tag judul (`h2` bawaan).
- `x-card`: border tipis dan latar `card`, tanpa shadow. Slot `title` dan `footer` opsional.
- `x-stat`: angka besar monospace; `value` berupa teks jadi (untuk uang: `:value="rupiah($total)"`).
- `x-empty-state`: wajib beri tahu apa yang terjadi dan langkah berikutnya (tombol di slot).
- `x-image-placeholder`: rasio 4:3 seperti foto menu; punya `role="img"` dan `aria-label`.

### Tabel: `x-table`

```blade
<x-table class="max-h-96" caption="Daftar pesanan">
    <thead>
        <tr>
            <x-table.th>Kode</x-table.th>
            <x-table.th numeric>Total</x-table.th>
        </tr>
    </thead>
    <tbody>
        @foreach ($pesanan as $p)
            <tr>
                <x-table.td class="font-mono">{{ $p->kode }}</x-table.td>
                <x-table.td numeric>@rupiah($p->total)</x-table.td>
            </tr>
        @endforeach
    </tbody>
</x-table>
```

Header menempel di atas (`sticky`) saat pembungkus diberi tinggi maksimal. Sel `numeric` rata kanan, monospace, `tabular-nums`. `caption` hanya terbaca pembaca layar.

### Aksesibilitas komponen

- Fokus keyboard selalu terlihat (`focus-visible:ring-2 ring-ring`, opasitas penuh); pada `x-radio-card` cincin fokus tampil di kartu lewat `has-focus-visible`. Jangan memakai `ring-ring/50` (terlalu pucat, kontras di bawah 3:1).
- Garis tepi input, textarea, dan select memakai `border-control`, bukan `border-input` atau `border-border` (terlalu pucat untuk batas kontrol).
- Teks status memakai token `*-text` agar lolos kontras AA.
- Tombol ikon wajib `aria-label`; ikon dekoratif `aria-hidden`.
- Error formulir dihubungkan ke kontrol dengan `aria-invalid` dan `aria-describedby`.

## Bagian 3 – Layout dan pola halaman

Tiga layout adalah komponen anonim di `resources/views/components/layouts/`. Halaman memakainya sebagai pembungkus:

```blade
<x-layouts.app title="Menu">
    <x-panel>
        <x-slot:title>Menu</x-slot:title>
        ...
    </x-panel>
</x-layouts.app>
```

| Layout | Dipakai untuk | Props |
|---|---|---|
| `x-layouts.app` | Halaman publik dan pelanggan | `title`, `cart-count` (angka badge keranjang, sementara 0) |
| `x-layouts.admin` | Semua halaman admin | `title`, `badges` (mis. `['akun' => 2, 'pesanan' => 5]`), `admin` (nama admin) |
| `x-layouts.auth` | Masuk dan daftar | `title` |

Ketiganya memuat `partials.head` (meta, `theme-script`, Vite), tautan "Lewati ke konten" untuk pengguna keyboard, dan `<x-toast />`. `<body>` selalu berisi `x-data`, sehingga `x-on:click`, `$dispatch`, dan sejenisnya bisa dipakai di mana saja di isi halaman (Alpine hanya memproses direktif di dalam elemen `x-data`).

### Layout app (publik dan pelanggan)

- **Header** menempel di atas (`sticky`, tinggi `h-14`). Kolom tengahnya selebar `max-w-3xl`, ber-`border-x border-line`, dengan garis `screen-line-top` dan `screen-line-bottom`.
- **Isi header:** wordmark "Kriyuk." (titiknya `text-brand-text`), navigasi Menu / Pengumuman / Pesanan saya (hanya `md` ke atas), tombol keranjang dengan badge jumlah, pemilih tema, tombol Masuk dan Daftar. Di bawah `sm`, tombol Daftar disembunyikan (Masuk tetap ada, dan juga ada di navigasi bawah).
- **Navigasi bawah** (hanya di bawah `md`): empat tujuan (Menu, Pengumuman, Pesanan saya, Masuk) dengan ikon dan label. Halaman aktif ditandai `aria-current="page"`. Ruang di dasar halaman sudah disediakan (`pb-[calc(3.5rem+env(safe-area-inset-bottom))]`).
- **Footer:** berisi blurb, alamat contoh (diberi tulisan "contoh untuk demo"), jam buka, dan tautan. Kolomnya sama ber-border-x dengan header.
- **Isi halaman** dibungkus `mx-auto max-w-3xl`, jadi panel (`x-panel`) otomatis sejajar dengan kolom header.

### Layout admin

- **Desktop (`md` ke atas):** grid dua kolom `15rem | 1fr`. Sidebar di kiri (menempel, setinggi layar, garis kanan tipis); header dan isi di kanan.
- **Mobile:** header di atas dengan tombol menu (`aria-expanded`, `aria-controls="sidebar-admin"`). Menekannya membuka sidebar di bawah header; `Esc` menutupnya.
- **Menu:** Dashboard, Akun, Pesanan, Pembayaran, Menu, Pengumuman, Kesehatan sistem. Badge jumlah muncul bila `badges[key] > 0` (teks tambahan "menunggu" untuk pembaca layar).
- **Header:** judul halaman, nama admin, pemilih tema, tombol Keluar. Nama admin dan Keluar masih statis; logout (POST) dibuat di fase otentikasi.

### Layout auth

Kolom `max-w-sm` di tengah di atas latar `dot-grid` samar, wordmark besar di atas, dan formulir di dalam kartu. Pemilih tema ada di pojok kanan atas.

### Toast: `x-toast` dan `window.toast()`

- **Dari server:** `return back()->with('success', 'Menu disimpan.');`. Kunci yang dibaca: `success`, `error`, `warning`, `info`. Jika JavaScript mati, pesannya tetap tampil lewat `<noscript>`.
- **Dari JavaScript:** `window.toast('Gagal menyimpan', 'error')` (tipe: `success`, `error`, `warning`, `info`; selain itu dianggap `info`). Cocok dipakai di blok `catch` setelah `fetch`.
- **Tampilan:** kanan bawah di desktop, atas di mobile; border tipis, tanpa shadow; ikon Lucide dengan warna `*-text`. Maksimal 4 toast sekaligus.
- **Perilaku:** hilang otomatis setelah 5 detik, tetapi timer berhenti saat kursor atau fokus berada di toast (WCAG 2.2.1). Bisa ditutup dengan tombol "Tutup notifikasi".
- **Aksesibilitas:** wadah `role="status"` dengan `aria-live="polite"`, sehingga pembaca layar membacakan toast baru tanpa memindahkan fokus.

### Modal: `x-modal`

```blade
{{-- Pemicu (di mana saja di halaman) --}}
<x-button x-on:click="$dispatch('modal-buka', 'hapus-menu')">Hapus</x-button>

{{-- Konfirmasi dengan form (CSRF + method spoofing otomatis) --}}
<x-modal name="hapus-menu" confirm tone="destructive"
         title="Hapus menu Ayam Kriyuk Original?"
         description="Menu disembunyikan dari katalog."
         confirm-label="Ya, hapus"
         :action="route('admin.menu.destroy', $menu)" method="DELETE" />

{{-- Konfirmasi tanpa form: memicu event 'modal-lanjut' dengan detail = nama modal --}}
<x-modal name="batal-pesanan" confirm title="Batalkan pesanan?" confirm-label="Ya, batalkan" />

{{-- Modal informasi: isi di slot, tombol di slot footer --}}
<x-modal name="detail-menu" title="Ayam Kriyuk Original" description="...">
    Isi modal.
    <x-slot:footer><x-button variant="brand">Tambah</x-button></x-slot:footer>
</x-modal>
```

- **Cara kerja:** memakai elemen `<dialog>` bawaan browser (`showModal()`) yang dikendalikan Alpine. Browser sendiri mengunci fokus di dalam dialog, menutup dengan `Esc`, dan mengembalikan fokus ke tombol pemicu; tidak ada plugin atau kode jebakan fokus buatan sendiri yang perlu dijelaskan. Klik pada latar gelap juga menutup.
- **Varian konfirmasi:** tombol "Batal" mendapat fokus awal, jadi `Enter` tidak langsung menjalankan aksi berbahaya. Tombol lanjut mengirim form bila `action` diberikan.
- **Aksesibilitas:** `aria-labelledby` ke judul dan `aria-describedby` ke deskripsi. Scroll halaman di belakang dikunci selama modal terbuka.
- **Catatan teknis:** direktif Blade seperti `@js` tidak diproses di dalam atribut tag komponen (`<x-button ...>`). Ekspresi Alpine yang butuh nilai PHP dibuat di `@php` lalu dikirim lewat atribut terikat (`:x-on:click="$variabel"`).

### Steps: `x-steps`

```blade
<x-steps :items="[
    ['judul' => 'Pesanan dikirim', 'deskripsi' => 'Menunggu admin.', 'waktu' => '25 Nov 2026, 11.02', 'status' => 'selesai'],
    ['judul' => 'Konfirmasi pembayaran', 'status' => 'aktif'],
    ['judul' => 'Pesanan selesai', 'status' => 'belum'],
]" />
```

Timeline vertikal berbasis utility `step`. Warna nomor: `selesai` memakai `primary`, `aktif` memakai `brand`, `belum` netral (variabel `--step-bg` dan `--step-fg`). Langkah aktif bertanda `aria-current="step"`, dan setiap langkah punya teks status tersembunyi untuk pembaca layar.

### Menu akun dan status login di header

- **Tamu:** header menampilkan tombol Masuk dan Daftar (Daftar disembunyikan di bawah `sm`), dan item keempat navigasi bawah adalah "Masuk".
- **Pelanggan yang login:** `x-menu-akun` menggantikan kedua tombol: tombol ber-ikon dengan nama depan (di mobile hanya ikon, `aria-label` memuat nama lengkap) yang membuka kartu berisi nama, email, "Pesanan saya", "Akun saya", dan "Keluar". Item keempat navigasi bawah menjadi "Akun". Menu bisa ditutup dengan `Esc` dan fokus kembali ke tombolnya.
- **Admin:** `layouts.admin` menampilkan nama akun yang sedang login dan tombol Keluar. Menu akun pelanggan menampilkan "Dashboard admin" sebagai pengganti "Pesanan saya" dan "Akun saya" bila yang login adalah admin.
- **Keluar selalu lewat form `POST` dengan `@csrf`**, tidak pernah tautan `GET`, supaya tidak bisa dipicu dari situs lain.
- Halaman tamu saja (`/masuk`, `/daftar`) mengalihkan pengguna yang sudah login ke halaman utamanya.

### Pemilih tema: `x-theme-toggle`

Tombol ikon (menampilkan tema saat ini) yang membuka pilihan Terang / Gelap / Ikuti sistem. Pilihan disimpan di `localStorage` kunci `tema` dan diterapkan ulang saat pengaturan OS berubah (jika memilih "Ikuti sistem"). Logikanya di `resources/js/tema.js`.

### Wordmark: `x-wordmark`

```blade
<x-wordmark />                          {{-- tautan ke beranda --}}
<x-wordmark href="{{ url('/admin') }}" class="text-3xl" />
```

Teks "Kriyuk." (Geist, `font-semibold`) dengan titik berwarna `brand-text`. Berupa tautan dengan `aria-label="Kriyuk, ke beranda"`; ukuran diubah lewat kelas `text-*`. Dipakai di header, footer, sidebar admin, dan layout auth; jangan membuat versi logo lain.

### Halaman uji

`/_desain` (komponen), `/_desain/admin`, dan `/_desain/auth` hanya didaftarkan saat `APP_ENV=local`; di lingkungan lain hasilnya 404. Beranda `/` sementara berisi placeholder sampai Langkah 19.

### Pengecekan responsif

Setiap layout diuji di lebar 375px dan 1280px, mode terang dan gelap: tidak boleh ada scroll horizontal (`scrollWidth` sama dengan `clientWidth`) dan tidak boleh ada error di console browser. Garis `screen-line-*` sengaja melebihi lebar layar; `html { overflow-x: clip }` mencegahnya menimbulkan scroll.

## Bagian 4 – Hasil review sistem desain (Langkah 9)

Review dilakukan sebelum sistem desain dipakai fitur: `/_desain` dibandingkan dengan daftar larangan, kontras diukur dari warna yang benar-benar dirender browser, dan seluruh halaman dijelajahi dengan keyboard.

### Pelanggaran yang ditemukan dan perbaikannya

| Elemen | Masalah | Perbaikan |
|---|---|---|
| `vite.config.js` | Masih mengunduh font Instrument Sans dari CDN Bunny saat build. Melanggar "Geist lokal, tanpa CDN" dan "pakai Geist" | Blok `fonts` dan importnya dihapus; `public/build` dibangun ulang tanpa font itu |
| Badge status di bagian "Aksen brand" (`/_desain`) | Ditulis tangan dengan warna status mentah (`text-success`, `text-warning`, `text-info`, `text-destructive`): kontras 2,13 sampai 3,76:1 (light) dan 3,10:1 (dark), di bawah AA | Diganti `x-badge` yang memakai token `*-text` |
| Kartu `x-radio-card` terpilih | Teks pendukung `muted-foreground` di atas latar `muted`: 4,39:1 | Latar terpilih jadi `bg-muted/50`: 4,61:1 |
| Garis input, textarea, select, penanda radio | `border-input` hanya 1,27:1 (light) dan 1,47:1 (dark); batas kontrol minimal 3:1 | Token baru `--control` dan utility `border-control`: 3,65:1 dan 3,30:1 |
| Cincin fokus di semua komponen | `ring-ring/50` dengan `--ring` zinc-400: efektif sekitar 1,6:1 di light, di bawah 3:1 | `--ring` light jadi zinc-500; cincin `ring-2 ring-ring` opasitas penuh (4,83:1 light, 4,12:1 dark). Varian tombol destructive tidak lagi menimpa cincin dengan warna redup |
| `x-field` di dalam grid | Bila baris sebelahnya lebih tinggi, sisa tinggi dibagi ke label dan input sehingga kontrol tidak sejajar | `content-start` pada `x-field` |
| `x-stat` | Nilai seperti "Rp 1.250.000" pada `text-3xl` terpecah dua baris di kolom sempit | `text-2xl` |
| Demo `x-panel` di `/_desain` | Bersarang di dalam kolom ber-border sehingga garis tepinya dobel dan `screen-line` melintasi kolom luar | Demo dipindah ke luar kolom pembungkus, sejajar dengan kolom halaman |
| Teks demo `x-panel` | "Isi panel: daftar menu, tabel, atau formulir." adalah copy hampa | Diganti isi spesifik (nama menu) |

Diperiksa dan tidak melanggar: tanpa gradien warna (hanya pola garis dan titik tipis `diagonal-stripes` dan `dot-grid`), tanpa emoji (pindai seluruh `resources/`: 0 temuan), tanpa glassmorphism, blob, atau orb, tanpa `shadow-xl` atau `shadow-2xl` (hanya `shadow-xs` tipis pada input), tanpa `rounded-3xl` (`rounded-full` hanya untuk penanda radio, sesuai konvensi), tanpa hero tiga kartu fitur, tanpa lorem ipsum, semua heading sentence case, kolom ber-`border-x` dengan garis `screen-line` sebagai pemisah section.

### Kontras (dihitung dari warna yang dirender)

Ambang WCAG AA: teks kecil 4,5:1, teks besar 3:1, batas kontrol dan indikator fokus 3:1.

| Pasangan | Light | Dark |
|---|---|---|
| `foreground` / `background` | 19,90:1 | 19,06:1 |
| `muted-foreground` / `background` | 4,83:1 | 7,59:1 |
| `muted-foreground` / `muted` | 4,39:1 (hindari) | 5,68:1 |
| `brand-foreground` / `brand` | 4,77:1 | 4,59:1 |
| `primary-foreground` / `primary` | 19,06:1 | 19,06:1 |
| `success-text` / `background` | 13,68:1 | 8,97:1 |
| `warning-text` / `background` | 13,48:1 | 11,55:1 |
| `info-text` / `background` | 9,25:1 | 5,29:1 |
| `destructive-text` / `background` | 7,68:1 | 6,89:1 |
| `brand-text` / `background` | 7,68:1 | 6,89:1 |
| Garis kontrol (`control`) / `background` | 3,65:1 | 3,30:1 |
| Cincin fokus (`ring`) / `background` | 4,83:1 | 4,12:1 |

Pindai otomatis seluruh teks yang terlihat di `/_desain` (sekitar 254 simpul teks, memperhitungkan latar bertingkat dan transparansi): 0 teks di bawah ambang di mode light maupun dark. Satu-satunya pasangan di bawah 4,5:1 adalah `muted-foreground` di atas `muted` (light); jangan dipakai, gunakan `foreground`.

### Navigasi keyboard

Dijelajahi dengan Tab dari awal sampai akhir halaman `/_desain` pada 1280px (light dan dark) dan 375px: 46 tab stop, semuanya menampilkan indikator fokus (cincin atau outline), dan tidak ada loncatan urutan mundur. Urutannya: tautan "Lewati ke konten", wordmark, navigasi header, keranjang, pemilih tema, Masuk, Daftar, isi halaman dari atas ke bawah (tombol, formulir, radio, tabel, toast, modal), lalu footer. Di mobile navigasi bawah berada paling akhir. Radio hanya satu tab stop per grup (pilih dengan panah), sesuai perilaku bawaan browser. Isi menu tema dan dialog tidak masuk urutan Tab saat tertutup.

### Daftar periksa sebelum memakai di fitur

- Warna lewat utility token; teks status memakai `*-text`.
- Tombol ikon memakai `aria-label`; formulir memakai `x-field` agar error dan hint tersambung.
- Garis input `border-control`; cincin fokus `ring-2 ring-ring`.
- Setelah membuat halaman baru: cek 375px dan 1280px (tanpa scroll horizontal, tanpa error console), light dan dark, dan Tab sampai akhir.

## Bagian 5 – Komponen keranjang (Langkah 21)

- `x-stepper` (props `jumlah`, `kurang`, `tambah`, `nama` atau `nama-expr`): kontrol jumlah (kurangi, angka, tambah). Angka memakai `tabular-nums`, tombol punya `aria-label` ("Kurangi jumlah ...", "Tambah jumlah ..."). Ekspresi `kurang`/`tambah` adalah kode Alpine yang dipanggil saat tombol diklik.
- `x-sheet` (prop `name`, `title`; slot default dan `footer`): panel dari `<dialog>` bawaan. Di layar md ke atas muncul dari kanan (lebar maks 28rem), di mobile menjadi bottom sheet. Dibuka dengan event `modal-buka`, ditutup dengan `modal-tutup`; Esc menutup dan fokus kembali ke pemicu.
- `x-keranjang-daftar`: daftar isi keranjang yang dirender Alpine dari store `keranjang` (foto atau placeholder inisial, nama, harga per porsi, stepper, subtotal, tombol hapus) lengkap dengan empty state.
- `x-keranjang-total`: total dan tombol "Lanjut ke checkout" (tersembunyi saat keranjang kosong).
- Bar total di `/keranjang` pada mobile `fixed` tepat di atas navigasi bawah (`bottom: 3.5rem + 1px border + safe-area`).
- Aturan interaksi: tampilan hanya berubah setelah server membalas (server sumber kebenaran). Permintaan diantre satu per satu, dan tombol "+" menghitung jumlah barunya saat giliran tiba, bukan saat diklik, supaya klik cepat tidak mengirim angka yang sama.


## Bagian 6 – Checkout (Langkah 22)

- Halaman `/checkout` satu kolom di dalam `x-panel`: tipe layanan (`x-radio-card` dalam `fieldset` + `legend`, bawaan "Makan di tempat"), catatan (`x-field` + `x-textarea`, maksimal 255, placeholder contoh, penghitung `0/255`), ringkasan pesanan (nama, `jumlah x harga`, subtotal, total mono `tabular-nums`), lalu tombol "Kembali ke keranjang" dan "Kirim pesanan" (varian `brand`).
- Mencegah kirim ganda: tombol kirim `disabled` dan berubah menjadi "Mengirim pesanan..." begitu form dikirim (Alpine); event `pageshow` mengaktifkannya lagi bila pengguna kembali dengan tombol back. Pengaman sebenarnya ada di server (token sekali pakai).
- Halaman `/pesanan/{kode}` sementara memakai `x-badge` dari `status->tone()` dan daftar isi pesanan dari snapshot detail. Tampilan lengkap menyusul di Langkah 23.

## Bagian 7 – Pesanan saya dan status (Langkah 23)

- `/pesanan`: tab Aktif, Selesai, Ditolak/Dibatalkan (pola tab yang sama dengan verifikasi akun admin: `aria-current`, jumlah dalam lencana mono). Tiap pesanan adalah kartu: kode `font-mono` (tautan ke detail, area klik seluruh kartu lewat `::after`), tanggal Indonesia + WIB, jumlah item, tipe layanan, total mono `tabular-nums`, `x-badge` dari `status->tone()`, dan tombol "Bayar sekarang" (varian `brand`, `relative z-10`) hanya untuk status menunggu pembayaran.
- `/pesanan/{kode}`: bagian yang berubah (badge, alasan penolakan, `x-steps`, info pembayaran, tombol) dipisah ke partial `pesanan/_status.blade.php` agar markup yang sama dipakai oleh halaman dan oleh hasil polling. Rincian item dan total tetap di halaman.
- Aksi menurut status: Bayar sekarang atau Unggah ulang bukti (pembayaran terakhir ditolak) saat menunggu pembayaran; Batalkan pesanan (`x-modal confirm tone="destructive"`, tombol "Tidak jadi" mendapat autofocus) saat menunggu verifikasi atau menunggu pembayaran.
- Timeline (`App\Support\LinimasaPesanan`): lima langkah jalur normal; pesanan ditolak atau dibatalkan berhenti di langkah akhir sendiri. Deskripsi hanya tampil di langkah aktif, waktu hanya di langkah yang sudah dicapai.
- Polling (`resources/js/pesanan.js`, komponen Alpine `pantauPesanan`): tiap 10 detik ke `/pesanan/{kode}/status`, hanya saat tab terlihat, berhenti pada status final; saat berubah, isi partial diganti dan muncul toast "Status pesanan diperbarui: ...".
- Perbaikan token: `--info-text` pada mode gelap dicampur putih 25% karena teks badge info hanya 4,2:1 di atas kartu (di bawah AA).

## Bagian 8 – Pembayaran dan input file (Langkah 24)

- `x-file-input` (props `name`, `id`, `accept`, `maksMb`, `jenis`, `petunjuk`; dipakai di dalam `x-field`): kotak bergaris putus-putus berupa `<label>` yang membungkus `<input type="file" class="sr-only">`, jadi tetap bisa difokus keyboard (cincin fokus lewat `has-focus-visible`) dan galat server menandainya lewat `has-aria-invalid`. Alpine `inputBerkas` memeriksa jenis dan ukuran di browser, menampilkan pratinjau (gambar, nama, ukuran, tombol "Ganti"), dan melepas object URL. Server tetap memeriksa ulang.
- Tombol salin (`salinTeks` di `resources/js/pembayaran.js`): memakai Clipboard API dengan cadangan `execCommand`, lalu toast "Nomor rekening disalin: ...". Bila gagal, toast peringatan memberi nomor untuk disalin manual.
- Halaman `/pesanan/{kode}/bayar`: blok total (mono besar), `x-radio-card` untuk metode (`x-model` Alpine), panel instruksi per metode yang tampil sesuai pilihan (tanpa JavaScript semuanya tampil), lalu nama pengirim, jumlah, dan bukti. Data tujuan (rekening, QRIS, e-wallet) ada di `config/pembayaran.php` dan semuanya bertuliskan "contoh untuk demo". Gambar QRIS contoh adalah `public/images/qris-contoh.svg` buatan sendiri (bukan kode sungguhan).
- Catatan admin dari pembayaran yang ditolak tampil sebagai alert di atas form. Teks di dalam alert berwarna tint memakai warna teks biasa, bukan `text-muted-foreground` (kontras 4,0:1 di atas tint merah).
- Bukti pembayaran tidak pernah punya URL publik: file ada di `storage/app/private/bukti-pembayaran/` dan hanya dilayani rute `pembayaran.bukti` (PembayaranPolicy: pemilik pesanan dan admin).

## Bagian 9 – Pengumuman publik (Langkah 25)

- `/pengumuman`: daftar kartu (thumbnail 4:3 atau `x-image-placeholder`, tanggal mono `tabular-nums`, judul `h2` sebagai tautan dengan area klik seluruh kartu lewat `::after`, ringkasan), terbaru dulu, pagination `pagination/kriuk` 6 per halaman. Empty state bila belum ada yang terbit.
- `/pengumuman/{slug}`: `<article>` dengan `h1`, tanggal lengkap (`<time>`), penulis, gambar 16:9, video, lalu isi. Isi memakai lebar baca `max-w-prose`, `text-base leading-7`, ringkasan sebagai paragraf pembuka berwarna muted, dan tiap paragraf `whitespace-pre-line` agar baris baru tunggal dipertahankan.
- Video: tautan YouTube valid dipasang sebagai `iframe` `youtube-nocookie.com` (dengan `title` yang menyebut judul, `loading="lazy"`, `referrerpolicy`, dan `allow` yang minimal); file video unggahan memakai `<video controls preload="metadata">` dengan gambar pengumuman sebagai poster. Tautan yang bukan YouTube tidak pernah dipasang ke iframe.
- Keamanan isi: isi diperlakukan sebagai teks biasa. `Pengumuman::paragrafIsi()` memecah per baris kosong dan view menampilkannya dengan `{{ }}` (di-escape), jadi HTML dan `<script>` tampil apa adanya dan tidak dijalankan.

## Bagian 10 – Dashboard admin (Langkah 26)

- Kartu stat: `x-stat` dibungkus tautan ke halaman yang menanganinya (cincin fokus pada tautan, `group-hover:bg-muted/50`). Prop baru `xText` menggantikan angka dengan ekspresi Alpine (`$store.menunggu.pesanan`, dst.) sehingga tiga kartu "menunggu" ikut berubah saat polling; angka dari server tetap tampil tanpa JavaScript.
- Badge sidebar admin: untuk akun, pesanan, dan pembayaran angkanya dibaca dari store Alpine `menunggu` (`x-show` bila lebih dari 0, `x-cloak` bila server mengirim 0), sedangkan badge lain tetap statis. Halaman uji desain yang mengirim `$badges` sendiri tidak dipoling.
- Grafik batang CSS (`<ol>` tujuh kolom): batang monokrom `bg-foreground/70`, batang hari ini `bg-brand`, tinggi maksimum 112 px dan hari tanpa pendapatan diberi garis 2 px, label angka ringkas (`rupiah_ringkas`: "60 rb", "1,3 jt") di atas batang, nama hari dan tanggal di bawah. Batang dan label singkat `aria-hidden`; pembaca layar mendapat kalimat lengkap per hari ("Selasa, 24 November: Rp 50.000").
- Tabel menu terlaris memakai `x-table` (kolom rata kanan mono untuk Terjual dan Omzet); empty state bila belum ada penjualan.
- Polling (`resources/js/admin.js`, `pantauAdmin`): tiap 15 detik ke `/admin/menunggu`, hanya saat tab terlihat; toast "Ada pesanan baru", "Ada bukti pembayaran baru", atau "Ada pendaftar akun baru" hanya bila jumlahnya naik.

## Bagian 11 – Verifikasi pesanan admin (Langkah 27)

- Daftar `/admin/pesanan` memakai pola yang sama dengan verifikasi akun: tab status dengan jumlah (`aria-current`, lencana mono) yang membungkus ke baris berikutnya di layar sempit, formulir cari (kode atau nama) dengan dua `x-input type="date"` berlabel kecil, tabel `x-table` yang di layar sempit memindahkan pelanggan, tanggal, total, dan status ke bawah kode agar kolom Aksi tetap terlihat.
- Aksi per baris: Terima (brand) dan Tolak (outline) hanya pada status menunggu verifikasi, "Tandai selesai" pada status diproses, dan "Detail" selalu. Tiap aksi membuka modal konfirmasi bersama (state Alpine `pesanan`); Tolak berisi `x-field` alasan wajib dan modalnya dibuka ulang bila validasi gagal. Semua form aksi membawa filter (tab, cari, tanggal, halaman) lewat input tersembunyi supaya admin kembali ke daftar yang sama.
- Detail `/admin/pesanan/{kode}`: dua kolom di layar lebar (pelanggan, pesanan, isi pesanan | timeline, pembayaran). Tombol aksi di kepala halaman; modal Terima dan Selesai memakai `x-modal confirm` dengan `ke=detail` pada URL aksi agar kembali ke detail.
- Konkurensi ditangani di `App\Support\UbahStatusPesanan` (transaksi, `lockForUpdate()`, pembacaan ulang status), bukan di view; hasil `false` selalu ditampilkan sebagai toast "Pesanan ini sudah diproses admin lain."

## Bagian 12 – Verifikasi pembayaran admin (Langkah 28)

- Daftar `/admin/pembayaran`: tab Menunggu (bawaan), Diterima, Ditolak dengan jumlah; kolom pesanan (kode mono), pelanggan, metode dan nama pengirim, "dibayar dari total", waktu unggah. Jumlah yang tidak sama dengan total ditandai `text-destructive-text` tebal DAN kata "(beda)", jadi tidak hanya bergantung pada warna. Layar sempit memindahkan kolom ke bawah kode seperti halaman pesanan.
- Detail `/admin/pembayaran/{id}`: bukti pada tombol `cursor-zoom-in` yang membuka `x-modal` ukuran besar (`max-w-3xl`), gambar selalu dari rute private `pembayaran.bukti`; alert merah bila jumlah beda dari total; info pesanan dan item di sisi kanan.
- Terima dan Tolak memakai pola modal yang sama dengan verifikasi pesanan (catatan wajib saat tolak, modal dibuka ulang bila galat, filter dibawa lewat input tersembunyi). Logika dua tabel ada di `App\Support\VerifikasiPembayaran`, bukan di view.

## Bagian 13 – Kelola pengumuman (Langkah 29)

- Daftar `/admin/pengumuman`: tabel dengan badge status (`success` Terbit, `neutral` Draf, `info` Terjadwal), kolom media (Gambar, Video, YouTube), pencarian judul, pagination, tombol "Tambah pengumuman" (brand), dan aksi Ubah, Hapus (modal yang menyebut judul), serta Lihat (hanya yang sudah terbit).
- Form tambah dan ubah satu view (`admin/pengumuman/form`): judul, ringkasan, isi, gambar (`x-file-input`), blok "Video" (fieldset: file MP4 dengan pratinjau `<video>` ATAU tautan YouTube), dan penerbitan lewat dua `x-radio-card` (Terbitkan sekarang atau Tetap terbit, Simpan sebagai draf). Saat mengubah, media saat ini tampil dengan kotak centang "Hapus ... ini".
- `x-file-input` kini punya prop `video` (pratinjau `<video controls muted>` menggantikan `<img>`), `keterangan`, `alt`, dan `pesanJenis` agar bisa dipakai untuk gambar maupun video.
- Isi pengumuman adalah TEKS BIASA (bukan HTML atau markdown): paling aman dari XSS karena tidak ada langkah yang mengubah teks menjadi HTML. Form menjelaskan ini kepada admin; baris kosong memisahkan paragraf.

## Bagian 14 – Kelola menu dan kategori (Langkah 30)

- Daftar `/admin/menu`: tab Aktif dan Terhapus dengan jumlah, pencarian nama, filter kategori (`x-select`), tabel dengan thumbnail 4:3 kecil (disembunyikan di layar sangat sempit) atau `x-image-placeholder`, kategori, harga mono, dua toggle, dan aksi Ubah dan Hapus. Pada tab Terhapus kolom toggle diganti tombol Pulihkan.
- Toggle cepat: tombol `role="switch"` dengan `aria-checked`, trek dan kenop berwarna token (`bg-foreground` hidup, `bg-muted` mati), label teks ("Tersedia/Habis", "Populer/Biasa") agar tidak hanya bergantung pada warna (disembunyikan secara visual di layar menengah tetapi tetap terbaca pembaca layar). Perubahan dikirim lewat PATCH JSON dan tampilan berganti setelah server menjawab (Alpine `toggleMenu`), lalu toast.
- Form tambah dan ubah: harga berupa input angka dengan pratinjau "Tampil: Rp 12.500" (`aria-live="polite"`), gambar lewat `x-file-input`, dan dua `x-checkbox` untuk Tersedia dan Populer.
- Kategori ada di bagian bawah halaman yang sama (`#kategori`) dalam tabel dan modal bersama. Kategori yang masih punya menu (termasuk yang sudah dihapus) tidak bisa dihapus; modal hapus sudah memperingatkan dan server menolak dengan pesan yang menyebut jumlah menunya.

## Bagian 15 – Halaman error dan ringkasan galat (Langkah 31)

- Kerangka `x-layouts.galat` (props `kode`, `judul`, `pesan`): kolom tengah di atas latar `dot-grid`, wordmark, kode error mono sangat besar (`text-8xl`, warna muted, `aria-hidden`), judul `h1` `tracking-tight` (dengan teks `sr-only` "Error 404:" untuk pembaca layar), penjelasan, lalu tombol. Dipakai oleh `errors/{403,404,419,429,500,503,database}`.
- Kerangka ini SENGAJA berdiri sendiri: tanpa session, login, token CSRF, atau query database, karena dipakai saat database atau session bermasalah. Hanya CSS build dan skrip tema. Ada tes yang memeriksa sumber halaman error tidak memuat pemanggilan yang bergantung pada keduanya.
- Tombol "Kembali" memakai riwayat browser (`history.back()`), "Coba lagi" memuat ulang, "Ke beranda" selalu ada. Halaman 403 menyesuaikan tombol dengan peran bila bisa dibaca (dibungkus try/catch).
- `x-ringkasan-galat` (props `kolom`, `bag`): kotak merah `role="alert"` di atas form berisi "Ada N isian yang perlu diperbaiki" dan daftar pesan yang menaut ke kolomnya; menerima fokus saat muncul. Prop `kolom` membatasi kolom bila satu halaman punya beberapa form (misalnya halaman akun). Pesan di bawah tiap kolom tetap ada.
- Pratinjau lokal halaman error: `/_galat/{kode}` (hanya `APP_ENV=local`).

## Bagian 16 – Banner alert admin (Langkah 32)

- Banner merah di paling atas semua halaman admin (di atas tautan "Lewati ke konten" dan header): `role="alert"`, `bg-destructive` dengan teks putih tebal di tengah, "Terjadi **N** error dalam 24 jam terakhir – lihat Kesehatan sistem" (angka mono `tabular-nums`, tautan bergaris bawah). Tidak tampil bila N = 0, dan tidak pernah tampil untuk pelanggan atau tamu (hanya ada di layout admin).
- Angka N dibaca dari berkas log channel alert (`storage/logs/alert-*.log`), bukan dari tabel atau cache, supaya banner tetap bekerja saat database sendiri yang bermasalah.

## Bagian 17 – Kesehatan sistem (Langkah 33)

- `/admin/kesehatan`: kepala halaman (judul, penjelasan singkat dengan tautan ke `/up`, tombol "Periksa ulang" dengan ikon `refresh-cw`), ringkasan status umum (badge dan waktu "Diperiksa pukul"), lalu grid dua kolom kartu: Database (lebar penuh), Ruang disk, Ukuran storage, Memori PHP, Lingkungan, Waktu respons, dan kartu penuh "Log alert terbaru".
- Kartu: `<section>` bergaris dengan judul, badge status (`success` OK, `warning` Peringatan, `destructive` Gagal), ringkasan satu kalimat, daftar `dl` berisi label muted dan nilai mono `tabular-nums` rata kanan. Disk punya batang pemakaian tipis sebagai pelengkap (angkanya tetap tertulis). Jumlah baris per tabel berupa daftar tiga kolom, permintaan terlambat berupa daftar jalur mono dengan durasi.
- Log alert: `<pre tabindex="0">` mono kecil, `max-h-72 overflow-auto`, isi di-escape.
- Auto-refresh 30 detik dan tombol Periksa ulang memuat `?partial=1` dan mengganti isinya tanpa reload (hanya saat tab terlihat).

### Ukuran target sentuh (Langkah 36)

Semua kontrol yang bisa diklik (tombol, input, select, tab, tautan navigasi, sakelar, tombol tutup toast) minimal 40 x 40 px: `x-button` default, `sm`, dan `xs` setinggi `h-10`, ikon `size-10`, lebar minimum `min-w-10`; `x-input` dan `x-select` `h-10`. Tautan di dalam kalimat dikecualikan (WCAG 2.5.8).
