# API publik dan cermin Cloud Firestore

Dua hal yang ditambahkan di Langkah L41:

1. **API JSON baca-saja** dari MySQL (`/api/...`), untuk aplikasi lain yang ingin memakai data menu dan pengumuman.
2. **Cermin ke Cloud Firestore** (proyek Firebase `kriuk-52425`): perubahan kategori, menu, dan pengumuman terbit di MySQL otomatis disalin ke Firestore. MySQL tetap sumber data utama; Firestore hanya salinan satu arah.

Cermin mati secara bawaan (`FIREBASE_CERMIN=false`), jadi aplikasi dan semua test berjalan tanpa Firebase.

## 1. API JSON

Semua endpoint `GET`, tanpa login, dibatasi 60 permintaan per menit per alamat IP. Hanya data yang memang tampil di situs publik; pesanan, pembayaran, dan akun pengguna sengaja tidak punya endpoint.

| Endpoint | Keterangan |
|---|---|
| `GET /api/kategori` | Daftar kategori beserta `jumlah_menu` |
| `GET /api/menu` | Daftar menu (dipaginasi, 12 per halaman) |
| `GET /api/menu/{slug}` | Detail satu menu |
| `GET /api/pengumuman` | Pengumuman terbit (dipaginasi, 6 per halaman, tanpa `isi`) |
| `GET /api/pengumuman/{slug}` | Detail pengumuman, termasuk `isi` |

Parameter untuk `/api/menu` dan `/api/pengumuman`:

| Parameter | Berlaku di | Nilai |
|---|---|---|
| `q` | menu, pengumuman | Cari pada nama menu / judul pengumuman |
| `kategori` | menu | Slug kategori, misalnya `ayam-goreng` |
| `tersedia` | menu | `1` atau `0` |
| `urutan` | menu | `populer` (bawaan), `termurah`, `termahal` |
| `per_halaman` | keduanya | 1 sampai 50 |
| `page` | keduanya | Nomor halaman |

Contoh:

```
GET /api/menu?kategori=ayam-goreng&urutan=termurah&per_halaman=5
```

Respons memakai format paginasi bawaan Laravel (`data`, `links`, `meta`). Parameter yang tidak valid menghasilkan HTTP 422 dengan pesan Bahasa Indonesia; slug yang tidak ada menghasilkan HTTP 404 berformat JSON.

Kode: `routes/api.php`, `app/Http/Controllers/Api/`, `app/Http/Resources/`, `app/Http/Requests/DaftarApiRequest.php`.

## 2. Cermin Firestore

### Kenapa REST, bukan paket kreait/laravel-firebase

Firestore pada paket `kreait/laravel-firebase` memakai `google/cloud-firestore`, yang mewajibkan ekstensi PHP **gRPC**. Ekstensi itu tidak ada di PHP Laragon proyek ini (dicek lewat `composer require --dry-run`). Karena itu `app/Support/Firestore.php` memanggil REST API Firestore memakai `Http` client bawaan Laravel dan membuat token OAuth sendiri dari kunci service account (tanda tangan RS256 lewat ekstensi `openssl`). Tidak ada dependency baru.

### Apa yang disalin

| Tabel MySQL | Koleksi Firestore | Catatan |
|---|---|---|
| `kategori` | `kategori` | Semua baris |
| `menu` | `menu` | Menu yang dihapus (soft delete) dihapus dari Firestore; dipulihkan berarti disalin lagi. Memuat `kategori_nama` dan `kategori_slug` |
| `pengumuman` | `pengumuman` | Hanya yang sudah terbit. Draf atau terjadwal tidak disalin (dan dihapus dari Firestore bila sebelumnya sudah ada) |

ID dokumen sama dengan ID baris MySQL, jadi menyalin berulang hanya menimpa dokumen yang sama. Gambar disimpan sebagai path (misalnya `menu/ayam.jpg`), bukan URL, karena URL lokal tidak berguna di luar komputer ini. Pesanan, pembayaran, dan akun tidak pernah disalin.

### Cara mengaktifkan

1. Buka Firebase Console proyek `kriuk-52425`, menu **Build > Firestore Database**, lalu **Create database** (mode produksi, pilih lokasi, misalnya `asia-southeast2` Jakarta).
2. Buka **Project settings (ikon gerigi) > Service accounts > Generate new private key**. Berkas JSON terunduh.
3. Simpan berkas itu sebagai `storage/app/firebase/service-account.json`. Folder itu sudah ada di `.gitignore`; kunci ini rahasia, jangan di-commit atau dibagikan.
4. Di `.env` isi:

   ```
   FIREBASE_CERMIN=true
   FIREBASE_PROJECT_ID=kriuk-52425
   FIREBASE_CREDENTIALS=storage/app/firebase/service-account.json
   ```

5. Salin data yang sudah ada (perubahan baru otomatis tersalin, data lama belum):

   ```
   php artisan kriyuk:firebase-sinkron
   ```

6. Buka Firestore Database di konsol; koleksi `kategori`, `menu`, dan `pengumuman` akan muncul.

### Aturan keamanan Firestore

Service account melewati aturan keamanan (Admin SDK dan REST dengan token service account tidak dibatasi aturan), jadi aplikasi ini tetap bisa menulis. Agar data tidak bisa diubah dari luar oleh klien web/ponsel, pakai aturan baca-saja:

```
rules_version = '2';
service cloud.firestore {
  match /databases/{database}/documents {
    match /{koleksi}/{dokumen} {
      allow read: if koleksi in ['kategori', 'menu', 'pengumuman'];
      allow write: if false;
    }
  }
}
```

### Perilaku bila Firebase bermasalah

- Penyimpanan otomatis (admin menambah menu atau pengumuman) **tidak pernah gagal karena Firebase**. Kegagalan hanya dicatat sebagai peringatan di `storage/logs/laravel.log` (awalan "Cermin Firebase gagal"). Batas waktu tiap permintaan 5 detik (`FIREBASE_TIMEOUT`).
- `php artisan kriyuk:firebase-sinkron` justru menampilkan galat agar terlihat (kunci salah, Firestore belum dibuat, izin ditolak).
- Token akses disimpan 50 menit di cache, jadi tidak diminta ulang untuk tiap dokumen.

### Keterbatasan

- Satu arah: mengubah dokumen langsung di Firestore tidak mengubah MySQL.
- Perubahan nama kategori tidak otomatis memperbarui `kategori_nama` pada dokumen menu; jalankan `kriyuk:firebase-sinkron`.
- Perubahan lewat query massal (`Menu::where(...)->update(...)`) tidak memicu observer; aplikasi ini hanya mengubah lewat model, tetapi seeder atau SQL manual perlu dilanjutkan dengan `kriyuk:firebase-sinkron`.
- Penyalinan berjalan sinkron di dalam permintaan admin (dua panggilan HTTP bila token belum ada). Untuk beban besar, pindahkan ke antrean (queue).
- Belum diuji terhadap proyek Firestore asli, karena membutuhkan kunci service account milik pemilik proyek. Test memakai `Http::fake` dan memeriksa alamat, token, dan bentuk data yang dikirim.

Kode: `config/firebase.php`, `app/Support/Firestore.php`, `app/Support/CerminFirebase.php`, `app/Observers/CerminFirebaseObserver.php` (dipasang di `AppServiceProvider`), perintah di `routes/console.php`.
