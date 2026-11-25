<?php

namespace Database\Factories;

use App\Enums\StatusPesanan;
use App\Enums\TipeLayanan;
use App\Models\Menu;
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

    /**
     * Membuat detail pesanan dan mengisi total = jumlah subtotal semua detail.
     * Harga dan nama diambil dari menu saat ini sebagai snapshot, seperti saat checkout sungguhan.
     *
     * @param  array<int, array{0: Menu, 1: int}>  $item  Pasangan [menu, jumlah]. Kosong: dua menu acak.
     */
    public function denganDetail(array $item = []): static
    {
        return $this->afterCreating(function (Pesanan $pesanan) use ($item) {
            $item = $item ?: Menu::factory()->count(2)->create()->map(fn (Menu $m) => [$m, fake()->numberBetween(1, 3)])->all();

            $total = 0;

            foreach ($item as [$menu, $jumlah]) {
                $subtotal = $menu->harga * $jumlah;
                $total += $subtotal;

                $pesanan->detail()->create([
                    'menu_id' => $menu->id,
                    'nama_menu' => $menu->nama,
                    'harga' => $menu->harga,
                    'jumlah' => $jumlah,
                    'subtotal' => $subtotal,
                ]);
            }

            $pesanan->update(['total' => $total]);
        });
    }
}
