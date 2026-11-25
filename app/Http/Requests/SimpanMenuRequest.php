<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Aturan bersama untuk menambah dan mengubah menu (StoreMenuRequest dan UpdateMenuRequest). */
abstract class SimpanMenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Menu yang sedang diubah (null saat menambah), supaya nama miliknya sendiri tidak dianggap kembar. */
    abstract protected function menuSaatIni(): mixed;

    protected function prepareForValidation(): void
    {
        // "28.000", "Rp 28.000", dan "28000" semuanya dibaca sebagai 28000. Titik dan koma di sini pemisah ribuan.
        $angka = preg_replace('/\D+/', '', (string) $this->input('harga'));

        $this->merge([
            'nama' => trim((string) $this->input('nama')),
            'harga' => $angka === '' ? null : (int) $angka,
        ]);
    }

    public function rules(): array
    {
        return [
            'kategori_id' => ['required', 'integer', Rule::exists('kategori', 'id')],
            // Kembar hanya dihitung di antara menu yang belum dihapus.
            'nama' => ['required', 'string', 'min:3', 'max:100', Rule::unique('menu', 'nama')->whereNull('deleted_at')->ignore($this->menuSaatIni())],
            'deskripsi' => ['required', 'string', 'min:10', 'max:500'],
            'harga' => ['required', 'integer', 'min:500', 'max:1000000'],
            'gambar' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048'],
            'tersedia' => ['sometimes', 'boolean'],
            'populer' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'kategori_id.required' => 'Pilih kategori.',
            'kategori_id.exists' => 'Kategori tidak ditemukan.',
            'nama.required' => 'Nama menu wajib diisi.',
            'nama.min' => 'Nama menu minimal 3 karakter.',
            'nama.max' => 'Nama menu maksimal 100 karakter.',
            'nama.unique' => 'Sudah ada menu dengan nama ini.',
            'deskripsi.required' => 'Deskripsi wajib diisi.',
            'deskripsi.min' => 'Deskripsi minimal 10 karakter.',
            'deskripsi.max' => 'Deskripsi maksimal 500 karakter.',
            'harga.required' => 'Harga wajib diisi.',
            'harga.integer' => 'Harga harus berupa angka.',
            'harga.min' => 'Harga minimal Rp 500.',
            'harga.max' => 'Harga maksimal Rp 1.000.000.',
            'gambar.file' => 'Gambar harus berupa file.',
            'gambar.uploaded' => 'Gambar gagal diunggah. Periksa ukurannya (maksimal 2 MB), lalu coba lagi.',
            'gambar.mimes' => 'Gambar harus berupa JPG, PNG, atau WebP.',
            'gambar.mimetypes' => 'Gambar harus berupa JPG, PNG, atau WebP.',
            'gambar.max' => 'Ukuran gambar maksimal 2 MB.',
        ];
    }

    /** @return array{kategori_id: int, nama: string, deskripsi: string, harga: int, tersedia: bool, populer: bool} */
    public function dataMenu(): array
    {
        $v = $this->validated();

        return [
            'kategori_id' => (int) $v['kategori_id'],
            'nama' => $v['nama'],
            'deskripsi' => $v['deskripsi'],
            'harga' => (int) $v['harga'],
            'tersedia' => $this->boolean('tersedia'),
            'populer' => $this->boolean('populer'),
        ];
    }
}
