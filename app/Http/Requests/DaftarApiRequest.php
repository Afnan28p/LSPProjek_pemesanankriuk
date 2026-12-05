<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Parameter query untuk daftar di API (menu dan pengumuman). Nilai tak valid menghasilkan 422 berisi daftar errors. */
class DaftarApiRequest extends FormRequest
{
    public const MAKS_PER_HALAMAN = 50;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kategori' => ['sometimes', 'string', 'max:100'],
            'q' => ['sometimes', 'string', 'max:100'],
            'urutan' => ['sometimes', 'in:populer,termurah,termahal'],
            'tersedia' => ['sometimes', 'boolean'],
            'per_halaman' => ['sometimes', 'integer', 'between:1,'.self::MAKS_PER_HALAMAN],
        ];
    }

    public function messages(): array
    {
        return [
            'urutan.in' => 'Urutan harus salah satu dari: populer, termurah, termahal.',
            'per_halaman.between' => 'per_halaman harus antara 1 dan '.self::MAKS_PER_HALAMAN.'.',
            'per_halaman.integer' => 'per_halaman harus berupa angka.',
            'tersedia.boolean' => 'tersedia harus berisi 1 atau 0.',
        ];
    }

    public function perHalaman(int $bawaan): int
    {
        return (int) $this->validated('per_halaman', $bawaan);
    }
}
