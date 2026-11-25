<?php

namespace App\Http\Requests;

use App\Support\NomorHp;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class CekStatusPendaftaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => Str::lower(trim((string) $this->input('email'))),
            'no_hp' => NomorHp::normalisasi($this->input('no_hp')),
        ]);
    }

    /**
     * Sengaja hanya memeriksa bahwa kedua isian ada dan bentuknya wajar, tanpa aturan unique/exists:
     * kalau tidak, pesan error bisa membocorkan apakah sebuah email sudah terdaftar.
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email:rfc', 'max:255'],
            'no_hp' => ['required', 'string', 'max:30'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email belum benar. Contoh: nama@email.com',
            'no_hp.required' => 'Nomor HP wajib diisi.',
        ];
    }
}
