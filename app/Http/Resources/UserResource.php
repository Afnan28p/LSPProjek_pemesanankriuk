<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Data akun untuk API. Kata sandi dan remember_token tidak pernah ikut (dipilih satu per satu, bukan toArray model).
 *
 * @mixin \App\Models\User
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->name,
            'email' => $this->email,
            'no_hp' => $this->no_hp,
            'role' => ['nilai' => $this->role->value, 'label' => $this->role->label()],
            'status_akun' => ['nilai' => $this->status_akun->value, 'label' => $this->status_akun->label(), 'tone' => $this->status_akun->tone()],
            'catatan_verifikasi' => $this->catatan_verifikasi,
            'didaftar_pada' => $this->created_at?->toIso8601String(),
            'diverifikasi_pada' => $this->diverifikasi_pada?->toIso8601String(),
        ];
    }
}
