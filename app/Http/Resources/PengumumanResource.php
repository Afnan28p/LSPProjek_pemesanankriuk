<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Pengumuman */
class PengumumanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'judul' => $this->judul,
            'slug' => $this->slug,
            'ringkasan' => $this->ringkasan,
            // Isi lengkap hanya di halaman detail; daftar cukup ringkasan supaya responsnya ringan.
            'isi' => $this->when($request->routeIs('api.pengumuman.show'), $this->isi),
            'gambar_url' => $this->gambar_url,
            'video_url' => $this->video_src,
            'diterbitkan_pada' => $this->diterbitkan_pada?->toIso8601String(),
            'penulis' => $this->whenLoaded('penulis', fn () => $this->penulis->name),
        ];
    }
}
