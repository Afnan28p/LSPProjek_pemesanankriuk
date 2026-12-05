<?php

namespace App\Http\Requests;

use App\Enums\TipeLayanan;
use App\Support\Keranjang;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Membuat pesanan lewat API. Yang diterima hanya id menu dan jumlah per baris, plus tipe layanan dan catatan.
 * Harga, nama menu, dan total tidak pernah dibaca dari request: semuanya diambil dari tabel menu (lihat BuatPesanan).
 */
class BuatPesananApiRequest extends FormRequest
{
    public const MAKS_BARIS = 30;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipe_layanan' => ['required', Rule::enum(TipeLayanan::class)],
            'catatan' => ['nullable', 'string', 'max:255'],
            'item' => ['required', 'array', 'min:1', 'max:'.self::MAKS_BARIS],
            'item.*.menu_id' => ['required', 'integer', 'min:1'],
            'item.*.jumlah' => ['required', 'integer', 'between:1,'.Keranjang::MAKS_PER_MENU],
        ];
    }

    public function messages(): array
    {
        return [
            'tipe_layanan.required' => 'Pilih tipe layanan: dine_in (makan di tempat) atau take_away (bawa pulang).',
            'tipe_layanan.enum' => 'Tipe layanan harus dine_in atau take_away.',
            'catatan.max' => 'Catatan maksimal 255 karakter.',
            'item.required' => 'Pesanan harus berisi minimal satu menu.',
            'item.array' => 'item harus berupa daftar: [{"menu_id": 1, "jumlah": 2}].',
            'item.min' => 'Pesanan harus berisi minimal satu menu.',
            'item.max' => 'Pesanan maksimal berisi '.self::MAKS_BARIS.' baris menu.',
            'item.*.menu_id.required' => 'Setiap baris wajib berisi menu_id.',
            'item.*.menu_id.integer' => 'menu_id harus berupa angka.',
            'item.*.jumlah.required' => 'Setiap baris wajib berisi jumlah.',
            'item.*.jumlah.integer' => 'Jumlah harus berupa angka.',
            'item.*.jumlah.between' => 'Jumlah per menu antara 1 dan '.Keranjang::MAKS_PER_MENU.'.',
        ];
    }
}
