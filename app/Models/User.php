<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Role;
use App\Enums\StatusAkun;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

// role, status_akun, dan kolom verifikasi sengaja TIDAK ada di fillable: kalau ada, pendaftar bisa
// mengirim role=admin lewat form dan menjadi admin (mass assignment). Kolom itu diisi eksplisit oleh kode.
#[Fillable(['name', 'email', 'no_hp', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'status_akun' => StatusAkun::class,
            'diverifikasi_pada' => 'datetime',
        ];
    }

    /** Hanya akun pelanggan (admin tidak ikut daftar verifikasi). */
    public function scopePelanggan(Builder $query): void
    {
        $query->where('role', Role::Pelanggan);
    }

    public function pesanan(): HasMany
    {
        return $this->hasMany(Pesanan::class);
    }

    /** Admin yang memverifikasi pendaftaran akun ini. */
    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    /** Pelanggan baru hanya boleh memesan setelah admin menerima pendaftarannya. */
    public function akunDiterima(): bool
    {
        return $this->status_akun === StatusAkun::Diterima;
    }

    /**
     * Pendaftar untuk halaman/endpoint cek status. Email DAN nomor HP harus cocok pada baris yang sama, jadi
     * mengetahui email saja tidak cukup untuk mengintip status orang lain. Akun admin tidak ikut dicari.
     */
    public static function cariPendaftaran(string $email, string $noHp): ?self
    {
        return static::query()
            ->where('email', $email)
            ->where('no_hp', $noHp)
            ->where('role', Role::Pelanggan)
            ->first();
    }
}
