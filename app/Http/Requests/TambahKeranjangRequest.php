<?php

namespace App\Http\Requests;

use App\Support\Keranjang;

class TambahKeranjangRequest extends KeranjangRequest
{
    public function rules(): array
    {
        return [
            // Hanya id menu dan jumlah yang diterima dari browser. Harga, nama, dan ketersediaan tidak pernah
            // dibaca dari permintaan: Keranjang mengambilnya dari database.
            'menu_id' => ['required', 'integer', 'min:1'],
            'jumlah' => ['sometimes', 'integer', 'between:1,'.Keranjang::MAKS_PER_MENU],
        ];
    }

    public function messages(): array
    {
        return [
            'menu_id.required' => 'Menu yang ditambahkan tidak jelas. Muat ulang halaman lalu coba lagi.',
            'menu_id.integer' => 'Menu yang ditambahkan tidak valid.',
            'menu_id.min' => 'Menu yang ditambahkan tidak valid.',
            'jumlah.integer' => 'Jumlah harus berupa angka.',
            'jumlah.between' => 'Jumlah harus antara 1 dan '.Keranjang::MAKS_PER_MENU.'.',
        ];
    }
}
