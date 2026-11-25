<?php

namespace App\Http\Requests;

use App\Support\NomorHp;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class DaftarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Dirapikan sebelum divalidasi: email huruf kecil tanpa spasi, nomor HP dalam bentuk lokal 08xx. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => Str::lower(trim((string) $this->input('email'))),
            'no_hp' => NomorHp::normalisasi($this->input('no_hp')),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'no_hp' => ['required', 'regex:/^08\d{8,13}$/'],
            // Password::defaults() diatur di AppServiceProvider (minimal 8 karakter).
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 3 karakter.',
            'name.max' => 'Nama lengkap maksimal 100 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email belum benar. Contoh: nama@email.com',
            'email.unique' => 'Email ini sudah terdaftar. Cek status pendaftaranmu, atau masuk bila akunmu sudah diterima.',
            'no_hp.required' => 'Nomor HP wajib diisi.',
            'no_hp.regex' => 'Nomor HP harus diawali 08 atau +62 dan terdiri dari 10 sampai 15 digit.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ];
    }
}
