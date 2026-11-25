<?php

namespace Database\Factories;

use App\Enums\StatusPesanan;
use App\Enums\TipeLayanan;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pesanan>
 */
class PesananFactory extends Factory
{
    public function definition(): array
    {
        // kode tidak diisi: dibuat otomatis oleh model Pesanan (KRK-YYMMDD-XXXX).
        return [
            'user_id' => User::factory(),
            'tipe_layanan' => fake()->randomElement(TipeLayanan::cases()),
            'total' => 0,
            'status' => StatusPesanan::MenungguVerifikasi,
        ];
    }

    public function status(StatusPesanan $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
