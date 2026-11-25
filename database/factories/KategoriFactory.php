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
        // Daftar nama nyata, bukan teks acak: Faker id_ID tidak punya data kata Indonesia dan jatuh ke lorem ipsum.
        // slug tidak diisi: dibuat otomatis oleh trait MembuatSlug (nama kembar diberi akhiran -2, -3).
        return [
            'nama' => fake()->randomElement(['Ayam goreng', 'Burger', 'Paket hemat', 'Rice bowl', 'Minuman', 'Dessert']),
            'urutan' => fake()->numberBetween(0, 9),
        ];
    }
}
