<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Kategori */
class KategoriResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'slug' => $this->slug,
            'urutan' => $this->urutan,
            // Hanya ada bila query memakai withCount('menu'), supaya tidak ada query tambahan per baris.
            'jumlah_menu' => $this->whenCounted('menu'),
        ];
    }
}
