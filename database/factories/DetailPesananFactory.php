<?php

namespace Database\Factories;

use App\Models\DetailPesanan;
use App\Models\Menu;
use App\Models\Pesanan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DetailPesanan>
 */
class DetailPesananFactory extends Factory
{
    public function definition(): array
    {
        return [
            'pesanan_id' => Pesanan::factory(),
            'menu_id' => Menu::factory(),
            'nama_menu' => fake()->words(3, true),
            'harga' => 25000,
            'jumlah' => 2,
            // subtotal selalu mengikuti harga x jumlah, juga saat salah satunya diubah lewat state.
            'subtotal' => fn (array $atribut) => $atribut['harga'] * $atribut['jumlah'],
        ];
    }
}
