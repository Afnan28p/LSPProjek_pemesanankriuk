<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Pesanan untuk API. Relasi (pelanggan, detail, pembayaran terbaru) hanya ikut bila sudah dimuat oleh controller,
 * supaya daftar tidak memicu query tambahan per baris (N+1).
 *
 * @mixin \App\Models\Pesanan
 */
class PesananResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'kode' => $this->kode,
            'status' => [
                'nilai' => $this->status->value,
                'label' => $this->status->label(),
                'tone' => $this->status->tone(),
                'final' => $this->status->isFinal(),
            ],
            'tipe_layanan' => ['nilai' => $this->tipe_layanan->value, 'label' => $this->tipe_layanan->label()],
            'catatan' => $this->catatan,
            'total' => $this->total,
            'total_format' => rupiah($this->total),
            'jumlah_item' => $this->when(isset($this->jumlah_item), fn () => (int) $this->jumlah_item),
            'alasan_penolakan' => $this->alasan_penolakan,
            'bisa_dibayar' => $this->bisaDibayar(),
            'bisa_dibatalkan' => $this->status->bisaDibatalkan(),
            'dibuat_pada' => $this->created_at?->toIso8601String(),
            'diperbarui_pada' => $this->updated_at?->toIso8601String(),
            'diverifikasi_pada' => $this->diverifikasi_pada?->toIso8601String(),
            'pelanggan' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'nama' => $this->user->name,
                'email' => $this->user->email,
                'no_hp' => $this->user->no_hp,
            ]),
            'detail' => DetailPesananResource::collection($this->whenLoaded('detail')),
            'pembayaran_terbaru' => $this->whenLoaded('pembayaranTerbaru', fn () => $this->pembayaranTerbaru
                ? new PembayaranResource($this->pembayaranTerbaru)
                : null),
        ];
    }
}
