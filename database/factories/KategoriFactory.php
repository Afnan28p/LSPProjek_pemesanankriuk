<?php

namespace Database\Factories;

use App\Models\Kategori;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kategori>
 */
class KategoriFactory extends Factory
{
    public function definition(): array
    {
        // slug tidak diisi: dibuat otomatis oleh trait MembuatSlug.
        return [
            'nama' => fake()->unique()->words(2, true),
            'urutan' => fake()->numberBetween(0, 9),
        ];
    }
}
