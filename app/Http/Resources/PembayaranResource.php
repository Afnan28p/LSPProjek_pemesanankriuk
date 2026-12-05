<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Pembayaran untuk API. Lokasi file bukti di server tidak dikirim; yang dikirim adalah URL endpoint terproteksi yang
 * memeriksa izin (pemilik pesanan atau admin) setiap kali dibuka.
 *
 * @mixin \App\Models\Pembayaran
 */
class PembayaranResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kode_pesanan' => $this->whenLoaded('pesanan', fn () => $this->pesanan->kode),
            'total_pesanan' => $this->whenLoaded('pesanan', fn () => $this->pesanan->total),
            'metode' => ['nilai' => $this->metode->value, 'label' => $this->metode->label()],
            'jumlah' => $this->jumlah,
            'jumlah_format' => rupiah($this->jumlah),
            'nama_pengirim' => $this->nama_pengirim,
            'status' => ['nilai' => $this->status->value, 'label' => $this->status->label(), 'tone' => $this->status->tone()],
            'catatan_admin' => $this->catatan_admin,
            'bukti_url' => route('api.pembayaran.bukti', $this->id),
            'dikirim_pada' => $this->created_at?->toIso8601String(),
            'diverifikasi_pada' => $this->diverifikasi_pada?->toIso8601String(),
        ];
    }
}
