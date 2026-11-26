<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /** Kata sandi semua akun contoh. Hanya untuk demo lokal. */
    private const PASSWORD = 'password';

    public function run(): void
    {
        $admin = $this->akun('admin@kriuk.test', [
            'name' => 'Admin Kriyuk',
            'no_hp' => '081200000001',
            'role' => Role::Admin,
            'status_akun' => StatusAkun::Diterima,
        ]);

        $this->akun('budi@kriuk.test', [
            'name' => 'Budi Santoso',
            'no_hp' => '081234567801',
            'role' => Role::Pelanggan,
            'status_akun' => StatusAkun::Diterima,
            'diverifikasi_oleh' => $admin->id,
            'diverifikasi_pada' => now()->subDays(10),
        ]);

        // Masih menunggu verifikasi admin: belum boleh memesan.
        $this->akun('sari@kriuk.test', [
            'name' => 'Sari Wulandari',
            'no_hp' => '081234567802',
            'role' => Role::Pelanggan,
            'status_akun' => StatusAkun::Menunggu,
        ]);

        // Pendaftaran ditolak, lengkap dengan alasannya.
        $this->akun('andi@kriuk.test', [
            'name' => 'Andi Pratama',
            'no_hp' => '081234567803',
            'role' => Role::Pelanggan,
            'status_akun' => StatusAkun::Ditolak,
            'catatan_verifikasi' => 'Nomor HP tidak dapat dihubungi saat verifikasi. Silakan daftar ulang dengan nomor yang aktif.',
            'diverifikasi_oleh' => $admin->id,
            'diverifikasi_pada' => now()->subDays(3),
        ]);
    }

    /**
     * role, status_akun, dan kolom verifikasi tidak ada di $fillable (mencegah mass assignment dari form),
     * jadi seeder mengisinya dengan unguarded().
     */
    private function akun(string $email, array $data): User
    {
        return User::unguarded(fn () => User::updateOrCreate(
            ['email' => $email],
            $data + ['password' => self::PASSWORD, 'email_verified_at' => now()],
        ));
    }
}
