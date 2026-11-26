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
    /** Pasangan nama => deskripsi singkat dan faktual (tanpa lorem ipsum). */
    private const CONTOH = [
        'Ayam Kriyuk Original 2 pcs' => 'Dua potong ayam goreng tepung dengan bumbu original.',
        'Kriyuk Burger Original' => 'Roti burger dengan fillet ayam goreng tepung, selada, dan saus mayones.',
        'Rice Bowl Ayam Teriyaki' => 'Nasi putih dengan potongan ayam goreng tepung dan saus teriyaki.',
        'Es Teh Manis' => 'Teh manis dingin dalam gelas 350 ml.',
        'Sundae Cokelat' => 'Es krim vanila dengan saus cokelat.',
        'Sayap Kriyuk 6 pcs' => 'Enam potong sayap ayam goreng tepung dengan bumbu original.',
    ];

    public function definition(): array
    {
        $nama = fake()->randomElement(array_keys(self::CONTOH));

        return [
            'kategori_id' => Kategori::factory(),
            'nama' => $nama,
            'deskripsi' => self::CONTOH[$nama],
            'harga' => fake()->numberBetween(10, 65) * 1000,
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
