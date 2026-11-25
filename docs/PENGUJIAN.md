# Pengujian Kriuk

Dokumen ini menunjukkan test mana yang membuktikan setiap use case dan setiap butir ruang lingkup soal. Semua test dijalankan dengan:

```bash
php artisan test                     # seluruh test
php artisan test --filter=NamaTest   # satu kelas atau satu metode
```

Test memakai PHPUnit 12 dengan SQLite di memori (`RefreshDatabase`), `Storage::fake()` untuk file, dan `Mail::fake()` untuk email.
Hal yang bergantung pada perilaku MySQL asli (kunci baris `FOR UPDATE`, `information_schema`, MySQL mati) diuji tambahan secara manual di
browser terhadap database `lsp`; hasilnya ada di `docs/LOG-PENGERJAAN.md` (Langkah 27, 31, 33).

## Ringkasan terakhir

| Besaran | Nilai |
|---|---|
| Jumlah test | 703 |
| Jumlah assertion | 3.040 |
| Waktu | sekitar 158 detik (sebagian besar dipakai hashing kata sandi dan banyaknya request HTTP simulasi) |
| Gagal / error / dilewati | 0 / 0 / 0 |
| Cakupan kode (coverage) | Tidak diukur: tidak ada Xdebug atau PCOV di PHP Laragon ini (`php -m`). Cakupan dibuktikan lewat tabel use case di bawah. |


Notasi: `Kelas::metode` mengacu ke berkas di `tests/Feature` (atau `tests/Unit`) dengan nama kelas yang sama.

## Use case pelanggan

| # | Use case | Test yang membuktikan |
|---|---|---|
| P1 | Mendaftar akun | `PendaftaranTest::test_daftar_sukses_menyimpan_akun_menunggu_dan_tidak_login`, `PendaftaranTest::test_pendaftar_tidak_bisa_menjadikan_dirinya_admin_atau_langsung_diterima`, `PendaftaranTest::test_email_duplikat_ditolak_dengan_pesan_indonesia`, `PendaftaranTest::test_nomor_hp_dengan_format_salah_ditolak`, `PendaftaranTest::test_kata_sandi_minimal_8_karakter`, `PendaftaranTest::test_konfirmasi_kata_sandi_harus_cocok` |
| P2 | Melihat status pendaftaran akun | `StatusPendaftaranTest::test_data_cocok_menampilkan_kartu_status_menunggu`, `StatusPendaftaranTest::test_akun_diterima_menampilkan_tanggal_verifikasi_dan_tombol_masuk`, `StatusPendaftaranTest::test_akun_ditolak_menampilkan_catatan_admin_tanpa_tombol_masuk`, `StatusPendaftaranTest::test_nomor_hp_yang_salah_menampilkan_pesan_netral_tanpa_membocorkan_data`, `StatusPendaftaranTest::test_dibatasi_10_percobaan_per_menit_dengan_halaman_429_berbahasa_indonesia` |
| P3 | Login (dan keluar) | `MasukTest::test_pelanggan_diterima_bisa_masuk_dan_diarahkan_ke_menu`, `MasukTest::test_kata_sandi_salah_ditolak_dengan_pesan_indonesia`, `MasukTest::test_akun_menunggu_tidak_login_dan_diberi_pesan_sesuai_status`, `MasukTest::test_akun_ditolak_tidak_login_dan_diberi_pesan_sesuai_status`, `MasukTest::test_id_sesi_diganti_setelah_login`, `MasukTest::test_dibatasi_5_kali_gagal_per_menit_dan_pesan_menyebut_sisa_detik`, `KeluarDanHeaderTest::test_keluar_mengakhiri_sesi_mengganti_token_dan_menampilkan_toast` |
| P4 | Memesan menu: melihat katalog | `MenuKatalogTest::test_katalog_bisa_dibuka_tamu_dan_menampilkan_semua_menu`, `MenuKatalogTest::test_filter_kategori_hanya_menampilkan_menu_kategori_itu`, `MenuKatalogTest::test_cari_berdasarkan_nama_tanpa_peduli_huruf_besar_kecil`, `MenuKatalogTest::test_menu_habis_ditandai_redup_dengan_label_habis_dan_tombol_nonaktif`, `MenuKatalogTest::test_pagination_12_per_halaman_dan_filter_ikut_terbawa` |
| P4 | Memesan menu: keranjang | `KeranjangTest::test_tambah_membalas_json_berisi_keranjang_terbaru`, `KeranjangTest::test_harga_atau_nama_dari_browser_diabaikan_total_selalu_dari_database`, `KeranjangTest::test_batas_20_porsi_per_menu_ditegakkan_di_server`, `KeranjangTest::test_menu_yang_menjadi_habis_dikeluarkan_dan_pesannya_dikirim_ke_browser`, `KeranjangTest::test_form_biasa_tambah_kembali_ke_halaman_asal_dengan_toast` (tanpa JavaScript), `Unit\KeranjangTest::test_total_dihitung_dari_harga_di_database`, `Unit\KeranjangTest::test_session_hanya_menyimpan_id_dan_jumlah_bukan_harga` |
| P4 | Memesan menu: checkout | `CheckoutTest::test_tamu_tidak_bisa_membuka_checkout_dan_diarahkan_ke_masuk`, `CheckoutTest::test_checkout_membuat_pesanan_detail_snapshot_dan_mengosongkan_keranjang`, `CheckoutTest::test_total_dihitung_dari_database_walau_request_dimanipulasi`, `CheckoutTest::test_keranjang_kosong_tidak_bisa_membuat_pesanan`, `CheckoutTest::test_menu_yang_habis_menolak_checkout_dan_tidak_membuat_pesanan`, `CheckoutTest::test_kirim_dua_kali_dengan_token_yang_sama_hanya_membuat_satu_pesanan`, `CheckoutTest::test_kegagalan_di_tengah_transaksi_tidak_meninggalkan_pesanan_setengah_jadi` |
| P5 | Melihat status pesanan | `PesananSayaTest::test_daftar_hanya_memuat_pesanan_milik_sendiri`, `PesananSayaTest::test_tab_mengelompokkan_status`, `PesananSayaTest::test_pelanggan_a_tidak_bisa_melihat_pesanan_pelanggan_b`, `PesananSayaTest::test_detail_menampilkan_timeline_rincian_dan_tombol_batal`, `PesananSayaTest::test_endpoint_status_mengembalikan_json_yang_benar`, `PesananSayaTest::test_batal_berhasil_pada_status_yang_diizinkan`, `PesananSayaTest::test_batal_ditolak_pada_status_yang_tidak_diizinkan` |
| P6 | Konfirmasi pembayaran (upload bukti) | `PembayaranTest::test_bayar_valid_membuat_pembayaran_dan_mengubah_status`, `PembayaranTest::test_jumlah_yang_salah_ditolak_dengan_pesan_jelas`, `PembayaranTest::test_file_bukan_gambar_ditolak`, `PembayaranTest::test_gambar_lebih_dari_2_mb_ditolak_dan_tepat_2_mb_diterima`, `PembayaranTest::test_bukti_disimpan_di_disk_private_dengan_nama_acak`, `PembayaranTest::test_orang_lain_tidak_bisa_membuka_bukti`, `PembayaranTest::test_unggah_ulang_setelah_pembayaran_ditolak_membuat_pembayaran_kedua`, `PembayaranTest::test_kirim_dua_kali_hanya_membuat_satu_pembayaran` |
| P7 | Melihat pengumuman | `PengumumanPublikTest::test_daftar_bisa_dibuka_tamu_dan_menampilkan_yang_terbit`, `PengumumanPublikTest::test_urutan_terbaru_dulu`, `PengumumanPublikTest::test_draf_menghasilkan_404`, `PengumumanPublikTest::test_pengumuman_terbit_tampil_lengkap_dengan_penulis_dan_tanggal`, `PengumumanPublikTest::test_isi_judul_dan_ringkasan_di_escape_dari_xss` |
| P8 | Mengelola akun sendiri (tambahan) | `AkunTest::test_ubah_nama_dan_nomor_hp`, `AkunTest::test_ganti_kata_sandi_berhasil_dan_pengguna_tetap_login`, `AkunTest::test_kata_sandi_lama_salah_ditolak`, `AkunTest::test_email_role_dan_status_tidak_bisa_diubah_lewat_form_profil` |

## Use case admin

| # | Use case | Test yang membuktikan |
|---|---|---|
| A1 | Login admin | `MasukTest::test_admin_diarahkan_ke_dashboard`, `MasukTest::test_admin_selalu_ke_dashboard_walau_ada_tujuan_tersimpan`, `MiddlewareTest::test_admin_yang_belum_diterima_juga_dikeluarkan_dari_dashboard` |
| A2 | Verifikasi pendaftaran akun (terima/tolak) | `VerifikasiAkunTest::test_terima_mengubah_status_dan_mencatat_verifikator`, `VerifikasiAkunTest::test_setelah_diterima_pelanggan_bisa_login`, `VerifikasiAkunTest::test_tolak_dengan_alasan_menyimpan_status_alasan_dan_verifikator`, `VerifikasiAkunTest::test_tolak_tanpa_alasan_gagal_dan_status_tidak_berubah`, `VerifikasiAkunTest::test_verifikasi_ganda_ditolak_dengan_pesan_admin_lain`, `VerifikasiAkunTest::test_alur_lengkap_daftar_cek_status_terima_cek_status_dan_login` |
| A3 | Verifikasi pesanan (terima/tolak/selesai) | `VerifikasiPesananTest::test_terima_mengubah_status_dan_mencatat_verifikator`, `VerifikasiPesananTest::test_tolak_mengubah_status_dan_menyimpan_alasan`, `VerifikasiPesananTest::test_tandai_selesai_dari_diproses`, `VerifikasiPesananTest::test_terima_dan_tolak_ditolak_bila_status_bukan_menunggu_verifikasi`, `VerifikasiPesananTest::test_menerima_dua_kali_hanya_berhasil_sekali`, `VerifikasiPesananTest::test_objek_usang_di_memori_tidak_menimpa_perubahan_admin_lain`, `VerifikasiPesananTest::test_filter_tanggal_dibuat`, `VerifikasiPesananTest::test_cari_berdasarkan_kode_dan_nama_pelanggan` |
| A4 | Verifikasi pembayaran (terima/tolak) | `VerifikasiPembayaranTest::test_terima_mengubah_pembayaran_dan_pesanan`, `VerifikasiPembayaranTest::test_tolak_mengubah_pembayaran_dan_mengembalikan_pesanan_ke_menunggu_pembayaran`, `VerifikasiPembayaranTest::test_menerima_dua_kali_hanya_berhasil_sekali`, `VerifikasiPembayaranTest::test_dua_tabel_diubah_atomik_bila_salah_satu_gagal_keduanya_batal`, `VerifikasiPembayaranTest::test_alur_lengkap_tolak_unggah_ulang_terima_dan_selesai`, `VerifikasiPembayaranTest::test_jumlah_yang_tidak_sama_dengan_total_ditandai_merah_dan_diberi_kata_beda` |
| A5 | Kelola pengumuman (tambah, ubah, hapus) | `PengumumanAdminTest::test_tambah_pengumuman_terbit_dengan_gambar_dan_video`, `PengumumanAdminTest::test_ganti_gambar_menghapus_file_lama`, `PengumumanAdminTest::test_hapus_menghapus_pengumuman_dan_file_gambar_serta_videonya`, `PengumumanAdminTest::test_tautan_bukan_youtube_ditolak`, `PengumumanAdminTest::test_tamu_dan_pelanggan_tidak_bisa_mengakses_apa_pun`, `PengumumanAdminTest::test_modal_hapus_menyebut_judul` |
| A6 | Kelola menu dan kategori (CRUD) | `MenuAdminTest::test_tambah_menu_dengan_gambar`, `MenuAdminTest::test_ubah_menu_dan_ganti_gambar_menghapus_file_lama`, `MenuAdminTest::test_toggle_tersedia_dan_populer_membalas_json`, `MenuAdminTest::test_hapus_adalah_soft_delete_dan_riwayat_pesanan_aman`, `MenuAdminTest::test_filter_terhapus_menampilkan_dan_memulihkan_menu`, `MenuAdminTest::test_kategori_yang_masih_punya_menu_tidak_bisa_dihapus` |
| A7 | Dashboard ringkasan | `DashboardQueryTest::test_ringkasan_mengembalikan_angka_yang_benar`, `DashboardQueryTest::test_menu_terlaris_urut_menurun_dan_mengabaikan_ditolak_dibatalkan_dan_di_luar_7_hari`, `DashboardQueryTest::test_pendapatan_tujuh_hari_selalu_tujuh_entri_berurutan`, `DashboardAdminTest::test_dashboard_menampilkan_kartu_stat_dengan_tautan`, `DashboardAdminTest::test_endpoint_menunggu_mengembalikan_json_yang_benar` |
| A8 | Kesehatan sistem | `KesehatanSistemTest::test_hanya_admin_yang_bisa_membuka`, `KesehatanSistemTest::test_halaman_tampil_tanpa_error_dengan_semua_bagian`, `KesehatanSistemTest::test_status_disk_ok_peringatan_dan_gagal`, `KesehatanSistemTest::test_debug_menyala_di_production_adalah_peringatan`, `KesehatanSistemTest::test_baris_log_alert_ditampilkan_ter_escape_dan_dibatasi_20` |

## Alur lintas use case (pelanggan dan admin bergantian)

| Skenario | Test |
|---|---|
| Daftar, cek status, diterima admin, login, pesan, admin terima pesanan, bayar, admin tolak pembayaran, unggah ulang, admin terima, selesai, pelanggan melihat hasil | `AlurLengkapTest::test_alur_lengkap_daftar_sampai_pesanan_selesai_dengan_pembayaran_ditolak_lalu_diunggah_ulang` |
| Admin menambah menu dan pengumuman (gambar dan YouTube), pengunjung melihatnya; menu habis ditolak di keranjang; pengumuman dihapus beserta filenya | `AlurLengkapTest::test_alur_pengumuman_dan_menu_admin_terlihat_oleh_pengunjung` |
| Akun dan pesanan ditolak beserta alasannya terlihat oleh pelanggan | `AlurLengkapTest::test_alur_penolakan_akun_dan_pesanan_terlihat_oleh_pelanggan` |

## Ruang lingkup soal

| Butir | Bukti |
|---|---|
| Laravel, MySQL minimal 3 tabel | 7 tabel domain (`users`, `kategori`, `menu`, `pesanan`, `detail_pesanan`, `pembayaran`, `pengumuman`): `SeederTest`, `PesananRelasiTest`, `ScopeDanAccessorTest`, `KodePesananTest`, `SlugTest`; kunci baris dan MySQL asli diuji manual (Langkah 27) |
| Framework CSS (Tailwind), library eksternal | Diuji lewat tampilan di browser (kontras AA, tanpa scroll horizontal, terang dan gelap) pada tiap langkah; `LayoutTest` memeriksa kerangka halaman |
| Otentikasi | `MasukTest`, `PendaftaranTest`, `KeluarDanHeaderTest`, `MiddlewareTest::test_tamu_membuka_admin_juga_dialihkan_ke_masuk` |
| Otorisasi (role, policy, kepemilikan) | `MiddlewareTest`, `PesananPolicyTest`, `AlurLengkapTest::test_matriks_hak_akses_tamu_pelanggan_dan_admin` (13 rute), `AlurLengkapTest::test_setiap_rute_admin_terdaftar_dilindungi_middleware_admin`, `AlurLengkapTest::test_setiap_rute_pengubah_data_memakai_grup_web_dengan_perlindungan_csrf` |
| CRUD | Pengumuman (`PengumumanAdminTest`), menu dan kategori (`MenuAdminTest`), akun pelanggan (`AkunTest`) |
| Alert saat aplikasi bermasalah | `HalamanGalatTest` (404, 403, 419, 429, 500, 503, database mati, JSON `{message}`, ringkasan galat validasi), `AlertGalatTest` (log alert, banner, email dengan throttle) |
| Multimedia (gambar dan video) | `PengumumanAdminTest`, `PengumumanPublikTest::test_embed_youtube_memakai_nocookie_dengan_title_dan_lazy`, `PengumumanPublikTest::test_file_video_unggahan_memakai_elemen_video_dengan_controls`, `BerandaTest::test_video_hero_memakai_atribut_yang_benar_dan_tombol_jeda`, `PembayaranTest` (upload bukti) |
| Pemantauan resource dan debugging | `KesehatanSistemTest`, `KesehatanSistemTest::test_debugbar_hanya_di_require_dev_dan_aktif_hanya_lokal_dengan_debug`; panduan di `docs/DEBUGGING.md` |
| Menggunakan SQL | `DashboardQueryTest::test_semua_query_memakai_parameter_binding_tanpa_interpolasi_string`, `DashboardQueryTest::test_query_berjalan_dengan_binding_dan_mencatat_parameter` |
| Konkurensi | `VerifikasiPesananTest::test_objek_usang_di_memori_tidak_menimpa_perubahan_admin_lain`, `VerifikasiAkunTest::test_status_dibaca_ulang_dari_database_di_dalam_transaksi_bukan_dari_model_usang`, `CheckoutTest::test_dua_permintaan_bersamaan_yang_membaca_session_lama_tetap_satu_pesanan` |
| GitHub, README.md | Bukan objek test otomatis: diperiksa manual (lihat `docs/LOG-PENGERJAAN.md`) |

## Yang diuji di luar PHPUnit

- **Browser sungguhan (Chrome headless, puppeteer) terhadap server dan MySQL asli**, pada setiap langkah: interaksi Alpine (toggle, polling, modal, pratinjau file), kontras warna AA, tanpa scroll horizontal pada 375 dan 1280 px mode terang dan gelap, dan alur tanpa JavaScript. Skrip dan tangkapan layar tidak ikut repository (hanya hasilnya yang dicatat di log pengerjaan).
- **Kunci baris dan MySQL mati**: dua proses PHP paralel yang menahan kunci `FOR UPDATE` (Langkah 27), serta mematikan MySQL sungguhan untuk melihat halaman 503 (Langkah 31). SQLite tidak menjalankan `FOR UPDATE`, jadi PHPUnit hanya membuktikan logika dan atomisitas transaksi.
