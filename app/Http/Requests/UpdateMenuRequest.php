<?php

namespace App\Http\Requests;

/** Mengubah menu: selain aturan bersama, admin boleh menghapus gambar yang sudah ada. */
class UpdateMenuRequest extends SimpanMenuRequest
{
    protected function menuSaatIni(): mixed
    {
        return $this->route('menu');
    }

    public function rules(): array
    {
        return parent::rules() + ['hapus_gambar' => ['sometimes', 'boolean']];
    }
}
