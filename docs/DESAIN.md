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
| `brand` | `oklch(0.577 0.245 27.325)` | `oklch(0.59 0.245 27.325)` | Aksen merah Kriuk (lihat aturan di bawah) |
| `brand-foreground` | `oklch(1 0 0)` | `oklch(1 0 0)` | Teks di atas `brand` |
| `success-text` | `color-mix(in oklab, var(--success), black 60%)` | `var(--success)` | Teks status berhasil (lolos AA) |
| `warning-text` | `color-mix(in oklab, var(--warning), black 60%)` | `var(--warning)` | Teks status perhatian (lolos AA) |
| `info-text` | `color-mix(in oklab, var(--info), black 35%)` | `var(--info)` | Teks status informasi (lolos AA) |
| `destructive-text` | `color-mix(in oklab, var(--destructive), black 20%)` | `oklch(0.704 0.191 22.216)` | Teks error dan tombol hapus (lolos AA) |
| `brand-text` | `color-mix(in oklab, var(--brand), black 20%)` | `oklch(0.704 0.191 22.216)` | Teks bernuansa merah Kriuk di atas latar netral |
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
- Tanpa `shadow-xl` atau `shadow-2xl`. Kedalaman datang dari border tipis dan perbedaan latar.
- Tanpa `rounded-3xl` di semua elemen: tombol dan input `rounded-lg`, kartu `rounded-xl`.
- Tanpa hero generik berisi "3 kartu fitur dengan ikon dalam lingkaran".
- Tanpa lorem ipsum dan copy hampa. Teks harus spesifik (nama menu, harga, status pesanan yang nyata).
- Tanpa Inter atau Poppins. Pakai Geist.
- Heading ditulis sentence case: hanya huruf pertama dan nama diri yang kapital.
- Kolom konten ber-`border-x` dan section dipisah garis `screen-line-*`.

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

- Fokus keyboard selalu terlihat (`focus-visible:ring-3 ring-ring/50`); pada `x-radio-card` cincin fokus tampil di kartu lewat `has-focus-visible`.
- Teks status memakai token `*-text` agar lolos kontras AA.
- Tombol ikon wajib `aria-label`; ikon dekoratif `aria-hidden`.
- Error formulir dihubungkan ke kontrol dengan `aria-invalid` dan `aria-describedby`.
