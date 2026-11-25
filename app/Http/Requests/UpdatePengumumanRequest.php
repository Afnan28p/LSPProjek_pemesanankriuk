<?php

namespace App\Http\Requests;

/** Mengubah pengumuman: selain aturan bersama, admin boleh menghapus gambar atau video yang sudah ada. */
class UpdatePengumumanRequest extends SimpanPengumumanRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'hapus_gambar' => ['sometimes', 'boolean'],
            'hapus_video' => ['sometimes', 'boolean'],
        ];
    }
}
