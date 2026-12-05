<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Satu baris pesanan. Nama dan harga adalah snapshot saat memesan, bukan harga menu sekarang.
 *
 * @mixin \App\Models\DetailPesanan
 */
class DetailPesananResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'menu_id' => $this->menu_id,
            'nama_menu' => $this->nama_menu,
            'harga' => $this->harga,
            'jumlah' => $this->jumlah,
            'subtotal' => $this->subtotal,
            'subtotal_format' => rupiah($this->subtotal),
        ];
    }
}
