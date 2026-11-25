<?php

namespace Database\Factories;

use App\Models\Kategori;
use App\Models\Menu;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Menu>
 */
class MenuFactory extends Factory
{
    public function definition(): array
    {
        return [
            'kategori_id' => Kategori::factory(),
            'nama' => fake()->unique()->words(3, true),
            'deskripsi' => fake()->sentence(),
            'harga' => fake()->numberBetween(8, 60) * 1000,
            'tersedia' => true,
            'populer' => false,
        ];
    }

    public function habis(): static
    {
        return $this->state(fn () => ['tersedia' => false]);
    }

    public function populer(): static
    {
        return $this->state(fn () => ['populer' => true]);
    }
}
