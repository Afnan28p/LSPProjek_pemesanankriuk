<?php

namespace App\Support;

use App\Models\Menu;

/** Satu baris keranjang: menu (dari database) dan berapa porsi. Harga selalu milik $menu, bukan dari session. */
readonly class BarisKeranjang
{
    public function __construct(
        public Menu $menu,
        public int $jumlah,
    ) {}

    public function subtotal(): int
    {
        return $this->menu->harga * $this->jumlah;
    }
}
