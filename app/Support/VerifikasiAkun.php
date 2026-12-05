<?php

namespace App\Support;

use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Admin menerima atau menolak pendaftaran akun pelanggan. Dipakai halaman admin (web) dan API.
 *
 * Dua admin bisa menekan tombol untuk akun yang sama hampir bersamaan. Objek $user dari pemanggil dibaca SEBELUM
 * transaksi dan bisa sudah usang. lockForUpdate() mengunci baris ini sampai transaksi selesai (admin kedua menunggu),
 * lalu status dibaca ulang dari database: hanya admin pertama yang masih menemukan status "menunggu".
 */
class VerifikasiAkun
{
    /** @return User|null akun yang sudah diperbarui, atau null bila sudah diverifikasi admin lain */
    public function jalankan(User $user, User $admin, StatusAkun $hasil, ?string $catatan): ?User
    {
        return DB::transaction(function () use ($user, $admin, $hasil, $catatan) {
            $terkunci = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            if ($terkunci->status_akun !== StatusAkun::Menunggu) {
                return null;
            }

            // Kolom verifikasi tidak ada di $fillable (mencegah mass assignment), jadi diisi dengan forceFill.
            $terkunci->forceFill([
                'status_akun' => $hasil,
                'catatan_verifikasi' => $catatan,
                'diverifikasi_oleh' => $admin->getKey(),
                'diverifikasi_pada' => now(),
            ])->save();

            return $terkunci;
        });
    }
}
