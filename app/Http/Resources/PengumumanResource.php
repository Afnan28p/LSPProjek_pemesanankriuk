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
            // Isi lengkap hanya di detail (dan di endpoint admin); daftar publik cukup ringkasan supaya responsnya ringan.
            'isi' => $this->when($request->routeIs('api.pengumuman.show', 'api.admin.pengumuman.*'), $this->isi),
            'gambar_url' => $this->gambar_url,
            'video_url' => $this->video_src,
            'diterbitkan_pada' => $this->diterbitkan_pada?->toIso8601String(),
            // Hanya untuk admin: publik tidak pernah melihat draf, jadi statusnya tidak perlu dikirim ke sana.
            'status' => $this->when($request->routeIs('api.admin.pengumuman.*'), fn () => match (true) {
                $this->diterbitkan_pada === null => 'draf',
                $this->diterbitkan_pada->isFuture() => 'dijadwalkan',
                default => 'terbit',
            }),
            'penulis' => $this->whenLoaded('penulis', fn () => $this->penulis->name),
        ];
    }
}
