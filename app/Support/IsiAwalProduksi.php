<?php

namespace App\Support;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Models\Kategori;
use App\Models\User;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\MenuSeeder;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Mengisi data minimal setelah migrate di hosting tanpa terminal: katalog menu dan satu akun admin.
 * Aman dijalankan berulang: tidak menimpa apa pun bila datanya sudah ada.
 */
class IsiAwalProduksi
{
    public function jalankan(): void
    {
        try {
            if (Kategori::query()->doesntExist()) {
                app(KategoriSeeder::class)->run();
                app(MenuSeeder::class)->run();
            }

            $this->buatAdmin();
        } catch (Throwable $e) {
            // Tidak dilempar: kegagalan mengisi data tidak boleh membatalkan migrasi yang sudah berhasil.
            Log::error('Isi awal produksi gagal: '.$e->getMessage());
        }
    }

    private function buatAdmin(): void
    {
        $email = config('produksi.admin_email');
        $sandi = (string) config('produksi.admin_password');

        if (! $email || mb_strlen($sandi) < 10 || User::where('role', Role::Admin)->exists()) {
            return;
        }

        // role dan status_akun tidak ada di $fillable (mencegah mass assignment), jadi diisi lewat unguarded().
        User::unguarded(fn () => User::create([
            'name' => config('produksi.admin_nama'),
            'email' => $email,
            'no_hp' => config('produksi.admin_no_hp'),
            'password' => $sandi,
            'role' => Role::Admin,
            'status_akun' => StatusAkun::Diterima,
            'email_verified_at' => now(),
        ]));
    }
}
