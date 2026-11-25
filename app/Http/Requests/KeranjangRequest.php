<?php

namespace App\Http\Requests;

use App\Support\AsalAman;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Dasar untuk permintaan keranjang. Permintaan dari JavaScript (JSON) yang gagal divalidasi mendapat 422 JSON
 * (perilaku bawaan). Permintaan dari form biasa (JavaScript mati) dikembalikan ke halaman asal dengan toast error,
 * bukan halaman kosong.
 */
abstract class KeranjangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function failedValidation(Validator $validator): void
    {
        if ($this->expectsJson()) {
            parent::failedValidation($validator);
        }

        throw new HttpResponseException(
            redirect()->to(AsalAman::url($this, route('keranjang')))->with('error', $validator->errors()->first())
        );
    }
}
