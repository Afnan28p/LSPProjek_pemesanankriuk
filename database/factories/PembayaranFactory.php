<?php

namespace Database\Factories;

use App\Enums\MetodePembayaran;
use App\Enums\StatusPembayaran;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pembayaran>
 */
class PembayaranFactory extends Factory
{
    public function definition(): array
    {
        return [
            'pesanan_id' => Pesanan::factory(),
            'metode' => fake()->randomElement(MetodePembayaran::cases()),
            'jumlah' => 50000,
            'nama_pengirim' => fake()->name(),
            'bukti' => 'bukti-pembayaran/'.fake()->uuid().'.jpg',
            'status' => StatusPembayaran::Menunggu,
        ];
    }
}
