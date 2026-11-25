<?php

namespace App\Http\Requests;

use App\Support\NomorHp;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Ubah profil: hanya nama dan nomor HP. Email tidak bisa diubah (dipakai untuk masuk dan mencocokkan pendaftaran),
 * dan role atau status akun tidak pernah berasal dari input: rules() hanya memuat dua kolom ini, dan
 * controller memakai validated(), jadi field lain yang dikirim diabaikan.
 */
class UbahProfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'no_hp' => NomorHp::normalisasi($this->input('no_hp')),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'no_hp' => ['required', 'regex:/^08\d{8,13}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 3 karakter.',
            'name.max' => 'Nama lengkap maksimal 100 karakter.',
            'no_hp.required' => 'Nomor HP wajib diisi.',
            'no_hp.regex' => 'Nomor HP harus diawali 08 atau +62 dan terdiri dari 10 sampai 15 digit.',
        ];
    }
}
