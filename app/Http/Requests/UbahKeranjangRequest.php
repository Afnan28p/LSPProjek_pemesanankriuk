<?php

namespace App\Http\Requests;

use App\Support\Keranjang;

class UbahKeranjangRequest extends KeranjangRequest
{
    public function rules(): array
    {
        return [
            'jumlah' => ['required', 'integer', 'between:1,'.Keranjang::MAKS_PER_MENU],
        ];
    }

    public function messages(): array
    {
        return [
            'jumlah.required' => 'Jumlah wajib diisi.',
            'jumlah.integer' => 'Jumlah harus berupa angka.',
            'jumlah.between' => 'Jumlah harus antara 1 dan '.Keranjang::MAKS_PER_MENU.'.',
        ];
    }
}
