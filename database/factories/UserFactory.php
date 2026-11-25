<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Bawaan: pelanggan yang akunnya sudah diterima admin (siap memesan).
     * Factory membuat model tanpa pembatasan fillable, jadi role dan status_akun bisa diisi di sini.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'no_hp' => '08'.fake()->numerify('##########'),
            'role' => Role::Pelanggan,
            'status_akun' => StatusAkun::Diterima,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => Role::Admin, 'status_akun' => StatusAkun::Diterima]);
    }

    public function menunggu(): static
    {
        return $this->state(fn () => ['status_akun' => StatusAkun::Menunggu]);
    }

    public function ditolak(): static
    {
        return $this->state(fn () => ['status_akun' => StatusAkun::Ditolak]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
