# Alur status pesanan

Status pesanan dikelola oleh enum `App\Enums\StatusPesanan`. Setiap perubahan status harus lewat `bisaBerubahKe()` (dan `isFinal()` untuk status akhir), sehingga alur tidak bisa dilompati lewat URL atau permintaan yang dimanipulasi. Aturannya diuji di `tests/Unit/Enums/StatusPesananTest.php`.

## Diagram

```mermaid
stateDiagram-v2
    [*] --> menunggu_verifikasi: Pelanggan checkout

    menunggu_verifikasi --> menunggu_pembayaran: Admin menerima pesanan
    menunggu_verifikasi --> ditolak: Admin menolak pesanan
    menunggu_verifikasi --> dibatalkan: Pelanggan membatalkan

    menunggu_pembayaran --> menunggu_konfirmasi_pembayaran: Pelanggan upload bukti
    menunggu_pembayaran --> dibatalkan: Pelanggan membatalkan

    menunggu_konfirmasi_pembayaran --> diproses: Admin menerima pembayaran
    menunggu_konfirmasi_pembayaran --> menunggu_pembayaran: Admin menolak pembayaran (upload ulang)

    diproses --> selesai: Admin menandai selesai

    ditolak --> [*]
    dibatalkan --> [*]
    selesai --> [*]
```

## Penjelasan status

| Status | Label | Arti | Final? | Bisa berubah ke | Pemicu |
|---|---|---|---|---|---|
| `menunggu_verifikasi` | Menunggu verifikasi | Pesanan baru dibuat pelanggan dan belum diperiksa admin | Tidak | `menunggu_pembayaran`, `ditolak`, `dibatalkan` | Admin menerima atau menolak; pelanggan membatalkan |
| `menunggu_pembayaran` | Menunggu pembayaran | Admin sudah menerima pesanan; pelanggan perlu membayar dan mengunggah bukti. Juga status tujuan saat pembayaran ditolak | Tidak | `menunggu_konfirmasi_pembayaran`, `dibatalkan` | Pelanggan mengunggah bukti; pelanggan membatalkan |
| `menunggu_konfirmasi_pembayaran` | Menunggu konfirmasi pembayaran | Bukti pembayaran sudah diunggah dan menunggu diperiksa admin | Tidak | `diproses`, `menunggu_pembayaran` | Admin menerima pembayaran (`diproses`) atau menolaknya (kembali ke `menunggu_pembayaran`) |
| `diproses` | Diproses | Pembayaran diterima; pesanan sedang disiapkan | Tidak | `selesai` | Admin menandai selesai |
| `selesai` | Selesai | Pesanan sudah diterima pelanggan | Ya | (tidak ada) | |
| `ditolak` | Ditolak | Admin menolak pesanan (alasan wajib dicatat) | Ya | (tidak ada) | |
| `dibatalkan` | Dibatalkan | Pelanggan membatalkan sebelum membayar | Ya | (tidak ada) | |

## Aturan penting

- **Delapan transisi sah, sisanya ditolak.** Dari 7 x 7 = 49 pasangan status, hanya 8 yang diizinkan (lihat diagram). Termasuk berpindah ke status yang sama: tidak sah.
- **Pembatalan hanya sebelum pembayaran dikirim.** Pelanggan bisa membatalkan dari `menunggu_verifikasi` dan `menunggu_pembayaran`. Setelah bukti diunggah (`menunggu_konfirmasi_pembayaran`) atau pesanan `diproses`, pembatalan tidak tersedia.
- **Pembayaran ditolak tidak mengakhiri pesanan.** Pesanan kembali ke `menunggu_pembayaran` agar pelanggan bisa mengunggah ulang bukti. Catatan admin dari penolakan ditampilkan di form pembayaran.
- **Status final tidak bisa dibuka lagi.** `ditolak`, `selesai`, dan `dibatalkan` tidak bisa berubah ke status apa pun.
- **Konkurensi.** Perubahan status oleh admin dilakukan dalam transaksi dengan `lockForUpdate()` dan pengecekan ulang status (dibuat di Langkah 27 dan 28), sehingga dua admin tidak bisa memproses pesanan yang sama dua kali.

## Status lain (untuk badge)

Enum lain di `app/Enums`: `Role` (admin, pelanggan), `StatusAkun` (menunggu, diterima, ditolak), `StatusPembayaran` (menunggu, diterima, ditolak), `TipeLayanan` (`dine_in`, `take_away`), dan `MetodePembayaran` (`transfer_bank`, `qris`, `e_wallet`). Semuanya punya `label()` Bahasa Indonesia dan `tone()` yang cocok dengan `<x-badge tone="...">`:

```blade
<x-badge :tone="$pesanan->status->tone()">{{ $pesanan->status->label() }}</x-badge>
```
