# Analisis dampak perubahan

Dokumen ini memberi contoh cara menganalisis dampak sebelum mengubah aplikasi: apa yang tersentuh (kode, tabel, tampilan, test, dokumen), apa risikonya, dan urutan pengerjaannya. Dua perubahan hipotetis dianalisis; keduanya **belum dikerjakan** dan tidak ada kode yang diubah oleh dokumen ini. Daftar file diperoleh dengan mencari pemakaian `MetodePembayaran` dan `StatusPesanan` di `app`, `resources`, `tests`, `database`, `config`, dan `routes`.

## Cara menganalisis (kerangka tetap)

1. **Telusuri pemakaian**: cari nama enum, kolom, atau konstanta yang berubah (`grep`), lalu baca tiap hasil.
2. **Kelompokkan dampak**: data (tabel dan migration), aturan bisnis, antarmuka, laporan, test, dokumen.
3. **Nilai risiko**: kemungkinan x akibat; tandai yang menyentuh uang, hak akses, atau data lama.
4. **Rencanakan langkah**: urutan kecil yang tiap langkahnya bisa diuji dan di-rollback.
5. **Tentukan pembuktian**: test mana yang harus berubah atau ditambah, dan skenario UAT mana yang diulang.

---

## Perubahan 1. Menambah metode pembayaran COD (bayar di tempat)

### Ringkasan perubahan

Pelanggan bisa memilih "Bayar di tempat (COD)" selain transfer bank, QRIS, dan e-wallet. Bedanya mendasar: pada tiga metode lama pelanggan membayar lebih dulu dan mengunggah bukti; pada COD uang diterima saat pesanan diserahkan, jadi tidak ada bukti untuk diunggah.

### Kondisi sekarang

- `MetodePembayaran` (enum string: `transfer_bank`, `qris`, `e_wallet`) dengan `label()` dan `tone()`.
- Kolom `pembayaran.metode` bertipe string (tanpa batasan di database), sehingga nilai `cod` sendiri tidak butuh migration. Namun kolom `bukti` NOT NULL (lihat tabel dampak).
- `BayarRequest` mewajibkan `bukti` (mimes dan ukuran) dan memeriksa `jumlah` sama dengan total pesanan.
- Alur status memaksa pembayaran sebelum pesanan `diproses`: `menunggu_pembayaran` lalu `menunggu_konfirmasi_pembayaran` lalu `diproses`.

### File dan tabel yang terdampak

| Jenis | Berkas | Dampak |
|---|---|---|
| Enum | `app/Enums/MetodePembayaran.php` | Tambah `case Cod = 'cod'`, `label()` "Bayar di tempat (COD)" |
| Validasi | `app/Http/Requests/BayarRequest.php` | `bukti` dan `nama_pengirim` tidak wajib bila metode COD; `jumlah` tetap diperiksa atau dihilangkan |
| Aturan bisnis | `app/Support/BayarPesanan.php` | Cabang COD: tidak menyimpan berkas; menentukan status awal pembayaran dan pesanan |
| Aturan bisnis | `app/Support/VerifikasiPembayaran.php` | Verifikasi COD berbeda (tidak ada bukti yang diperiksa) |
| Aturan bisnis | `app/Support/UbahStatusPesanan.php`, `app/Enums/StatusPesanan.php` | Bila COD melewati tahap konfirmasi pembayaran, perlu transisi baru (mis. `menunggu_pembayaran` langsung ke `diproses`) |
| Controller | `app/Http/Controllers/PembayaranController.php` | Menampilkan opsi COD dan menangani alurnya |
| Model | `app/Models/Pembayaran.php` | Cast enum; kolom bukti mungkin kosong (cek accessor URL bukti) |
| Tampilan pelanggan | `resources/views/pembayaran/create.blade.php`, `resources/views/pesanan/_status.blade.php` | Pilihan metode, panel tujuan pembayaran, sembunyikan unggah bukti, teks status |
| Tampilan admin | `resources/views/admin/pembayaran/index.blade.php`, `show.blade.php`, `resources/views/admin/pesanan/show.blade.php` | Tampilan pembayaran tanpa bukti, label metode |
| Konfigurasi | `config/pembayaran.php` | Teks petunjuk COD (opsional) |
| Seeder, factory | `database/factories/PembayaranFactory.php`, `database/seeders/PesananSeeder.php` | Contoh data COD |
| Dashboard | `app/Queries/DashboardQuery.php` | Pendapatan dihitung dari pesanan diproses atau selesai; COD yang belum dibayar sebenarnya belum pendapatan (lihat risiko) |
| Tabel | `pembayaran` | Kolom `metode` sudah string, tetapi `bukti` dibuat `string('bukti')` **NOT NULL** di migration `create_pembayaran_table`; COD butuh migration baru yang menjadikannya `nullable` |
| Test | `tests/Feature/PembayaranTest.php`, `tests/Unit/Enums/EnumLabelTest.php`, `tests/Unit/Enums/StatusPesananTest.php` (bila transisi berubah), `tests/Feature/AlurLengkapTest.php`, `tests/Feature/Admin/VerifikasiPembayaranTest.php`, `tests/Feature/Admin/DashboardQueryTest.php` | Ubah dan tambah |
| Dokumen | `docs/ALUR-STATUS.md`, `docs/ERD.md`, `docs/UAT.md`, `docs/PANDUAN-PENGGUNA.md`, `README.md` | Perbarui |

### Risiko

| Risiko | Tingkat | Penanganan |
|---|---|---|
| Pendapatan di dashboard terlalu tinggi karena COD yang belum diserahkan dihitung | Tinggi | Pisahkan status "pembayaran diterima" dari "pesanan diproses" untuk COD, atau hitung pendapatan dari pembayaran berstatus diterima |
| Pesanan COD palsu atau tidak diambil | Sedang | Batasi COD hanya untuk pelanggan yang sudah punya riwayat selesai, atau nominal maksimum |
| Validasi bukti terlewat atau terlalu longgar (bukti jadi opsional untuk semua metode) | Tinggi | Wajibkan bukti dengan aturan bersyarat berdasarkan metode, dan uji keempat metode |
| Kolom `bukti` NOT NULL menggagalkan penyimpanan pembayaran COD | Tinggi | Migration baru `->nullable()->change()` (ada `down()`); jangan mengubah migration lama |
| Transisi status baru membuka lompatan yang tidak seharusnya | Tinggi | Ubah hanya `tujuanSah()` dan perbarui `StatusPesananTest` agar daftar transisi sah dan tidak sah eksplisit |
| Data lama (transfer, QRIS, e-wallet) rusak | Rendah | Tidak ada perubahan pada nilai lama; uji dengan data seeder |

### Langkah pengerjaan

1. Putuskan aturan bisnis COD bersama pemilik restoran (kapan uang dianggap diterima, siapa yang menandai).
2. Buat migration baru yang menjadikan `pembayaran.bukti` nullable (jangan mengubah migration lama); jalankan `php artisan migrate` di lingkungan lokal.
3. Tambah case enum dan label; perbarui `EnumLabelTest`.
4. Ubah `BayarRequest` dengan aturan bersyarat; tulis test validasi untuk keempat metode (bukti wajib selain COD).
5. Ubah `BayarPesanan` dan, bila perlu, `StatusPesanan::tujuanSah()`; perbarui `StatusPesananTest`.
6. Ubah tampilan pelanggan lalu admin; periksa 375 dan 1280 px.
7. Sesuaikan `DashboardQuery` bila definisi pendapatan berubah; perbarui `DashboardQueryTest`.
8. Tambah skenario ke `AlurLengkapTest` dan `docs/UAT.md`; perbarui dokumen terkait.
9. Jalankan `php artisan test` dan `npm run build`; commit.

**Rollback:** `git revert` commit perubahan; bila ada migration, `php artisan migrate:rollback --step=1`. Pesanan COD yang sudah dibuat perlu ditangani (diselesaikan atau dibatalkan) sebelum rollback karena nilai `cod` tidak dikenal enum lama.

---

## Perubahan 2. Menambah status pesanan "siap diambil"

### Ringkasan perubahan

Setelah pesanan selesai dimasak, admin menandainya **Siap diambil** agar pelanggan tahu kapan harus datang; baru kemudian ditandai **Selesai** saat diserahkan.

Alur yang diusulkan: `diproses` lalu `siap_diambil` lalu `selesai`.

### Kondisi sekarang

- `StatusPesanan` memiliki 7 case; `tujuanSah()` memuat 8 transisi sah dan `diproses` hanya boleh ke `selesai`.
- Kolom `pesanan.status` bertipe string dengan indeks, sehingga **status baru tidak butuh migration**.
- Pengelompokan tab "Pesanan saya" memakai `kelompok()`: status yang bukan selesai, ditolak, atau dibatalkan otomatis masuk tab Aktif.
- Linimasa pelanggan memakai daftar `JALUR` tetap berisi 5 langkah.

### File dan tabel yang terdampak

| Jenis | Berkas | Dampak |
|---|---|---|
| Enum | `app/Enums/StatusPesanan.php` | Tambah `case SiapDiambil = 'siap_diambil'`; `label()`, `tone()`; `tujuanSah()` (`Diproses` ke `SiapDiambil`, `SiapDiambil` ke `Selesai`); `kelompok()` (otomatis aktif) |
| Aturan bisnis | `app/Support/UbahStatusPesanan.php` | Metode baru `tandaiSiapDiambil()`; `tandaiSelesai()` kini dari `SiapDiambil` (atau tetap boleh dari `Diproses`, putuskan) |
| Aturan bisnis | `app/Support/LinimasaPesanan.php` | Tambah langkah ke `JALUR` dan teks |
| Aturan bisnis | `app/Support/VerifikasiPembayaran.php`, `BayarPesanan.php`, `BuatPesanan.php` | Hanya diperiksa; tidak berubah bila transisi awal sama |
| Controller | `app/Http/Controllers/Admin/VerifikasiPesananController.php` | Aksi baru dan peta tab/status (saat ini `'diproses' => [...]`) |
| Controller | `app/Http/Controllers/PesananController.php` | Pemeriksaan status untuk pelanggan |
| Policy | `app/Policies/PesananPolicy.php` | Periksa aturan bergantung status |
| Route | `routes/web.php` | `POST /admin/pesanan/{kode}/siap` (grup admin; middleware sama) |
| Query | `app/Queries/DashboardQuery.php` | `STATUS_PENDAPATAN` harus memuat `SiapDiambil` (pesanan sudah dibayar); bila terlewat, pendapatan turun diam-diam |
| Tampilan admin | `resources/views/admin/pesanan/index.blade.php`, `show.blade.php` | Tab, tombol aksi "Tandai siap diambil", badge |
| Tampilan pelanggan | `resources/views/pesanan/_status.blade.php`, `pesanan/index.blade.php` | Teks status, linimasa, tab |
| Tampilan dashboard | `resources/views/admin/dashboard.blade.php` | Bila ada kartu per status |
| Seeder, factory | `database/factories/PesananFactory.php`, `database/seeders/PesananSeeder.php` | Contoh pesanan siap diambil; **`SeederTest` memeriksa satu pesanan per status** |
| Tabel | `pesanan` | Tidak ada perubahan skema. Data lama bernilai string yang sama |
| Test | `tests/Unit/Enums/StatusPesananTest.php` (jumlah transisi sah 8 menjadi 10), `EnumLabelTest.php`, `tests/Feature/Admin/VerifikasiPesananTest.php`, `PesananSayaTest.php`, `AlurLengkapTest.php`, `Admin/DashboardAdminTest.php`, `Admin/DashboardQueryTest.php`, `SeederTest.php`, `Models/PesananRelasiTest.php` | Ubah dan tambah |
| Dokumen | `docs/ALUR-STATUS.md` (diagram, tabel, "delapan transisi"), `docs/ERD.md`, `docs/UAT.md`, `docs/PANDUAN-PENGGUNA.md`, `README.md` | Perbarui |

### Risiko

| Risiko | Tingkat | Penanganan |
|---|---|---|
| `match` tanpa cabang untuk case baru melempar `UnhandledMatchError` (500) di halaman yang memakai `label()`, `tone()`, atau `tujuanSah()` | Tinggi | Tambah case di semua `match` dalam enum; test `EnumLabelTest` memeriksa semua case |
| Dashboard salah menghitung pendapatan | Tinggi | Masukkan `SiapDiambil` ke `STATUS_PENDAPATAN`; uji dengan pesanan berstatus itu |
| Pesanan `diproses` yang sudah ada tidak bisa langsung selesai bila `tandaiSelesai()` hanya menerima `SiapDiambil` | Sedang | Putuskan: pertahankan `Diproses` ke `Selesai` agar data lama tetap valid, atau jalankan skrip satu kali menaikkan status |
| Linimasa pelanggan menampilkan langkah yang salah untuk pesanan lama | Sedang | Uji linimasa untuk setiap status, termasuk lama dan baru |
| Polling status pelanggan tidak menampilkan label baru | Rendah | Label diambil dari enum lewat endpoint yang sama; verifikasi di browser |
| Tab filter admin lupa status baru sehingga pesanan "hilang" dari daftar | Sedang | Perbarui peta tab dan uji hitungan tab |
| Notifikasi ke pelanggan tidak ada (tidak ada email atau push) | Rendah | Di luar cakupan; pelanggan melihatnya lewat polling halaman |

### Langkah pengerjaan

1. Tulis dulu test yang gagal: `StatusPesananTest` (transisi baru sah, lompatan tidak sah) dan `EnumLabelTest` (label dan tone case baru).
2. Tambah case dan perbarui semua `match` di `StatusPesanan`.
3. Ubah `UbahStatusPesanan` dan tambah route serta aksi controller; tulis test fitur (admin berhak, pelanggan tidak).
4. Ubah `DashboardQuery` dan testnya.
5. Ubah `LinimasaPesanan` dan tampilan pelanggan, lalu tampilan admin.
6. Perbarui seeder, factory, dan `SeederTest`.
7. Tambah ke `AlurLengkapTest`; perbarui `docs/ALUR-STATUS.md`, `docs/UAT.md`, panduan, dan README.
8. Jalankan `php artisan test` dan `npm run build`, uji manual di browser (admin menandai, pelanggan melihat), lalu commit.

**Rollback:** `git revert` commit. Sebelumnya, ubah semua pesanan `siap_diambil` ke `diproses` agar tidak ada nilai yang tidak dikenal enum lama: `UPDATE pesanan SET status = 'diproses' WHERE status = 'siap_diambil';`.

---

## Perbandingan singkat

| | COD | Siap diambil |
|---|---|---|
| Migration | Ya (`bukti` nullable) | Tidak |
| Menyentuh uang dan pendapatan | Ya, langsung | Ya, lewat `STATUS_PENDAPATAN` |
| Aturan bisnis baru | Ya (kapan uang diterima) | Sedikit |
| Perubahan alur status | Mungkin | Ya (satu status) |
| Kesulitan | Tinggi | Sedang |
| Risiko terbesar | Pendapatan dan validasi bukti | `match` tanpa cabang dan pendapatan |
