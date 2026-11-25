<?php

namespace App\Http\Requests;

use App\Enums\TipeLayanan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Hanya tipe layanan, catatan, dan token yang diterima dari browser. Harga, total, dan isi pesanan tidak pernah
 * dibaca dari request: semuanya diambil dari keranjang (session) dan tabel menu.
 */
class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipe_layanan' => ['required', Rule::enum(TipeLayanan::class)],
            'catatan' => ['nullable', 'string', 'max:255'],
            'token' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'tipe_layanan.required' => 'Pilih tipe layanan: makan di tempat atau bawa pulang.',
            'tipe_layanan.enum' => 'Tipe layanan tidak dikenal. Pilih salah satu dari pilihan yang tersedia.',
            'catatan.max' => 'Catatan maksimal 255 karakter.',
            'catatan.string' => 'Catatan harus berupa teks.',
            'token.required' => 'Formulir sudah kedaluwarsa. Muat ulang halaman checkout.',
        ];
    }
}
