<?php

namespace Database\Factories;

use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pengumuman>
 */
class PengumumanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'judul' => fake()->unique()->sentence(4),
            'ringkasan' => fake()->sentence(10),
            'isi' => fake()->paragraphs(2, true),
            'diterbitkan_pada' => now()->subDay(),
            'user_id' => User::factory()->admin(),
        ];
    }

    /** Draf: belum terbit (diterbitkan_pada kosong). */
    public function draf(): static
    {
        return $this->state(fn () => ['diterbitkan_pada' => null]);
    }
}
