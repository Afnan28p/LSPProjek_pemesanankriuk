<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Menambah atau mengubah kategori (satu class: aturannya sama, hanya "abaikan diri sendiri" saat mengubah).
 * Bila gagal, halaman menu dibuka lagi dan modal kategori dibuka ulang lewat flash "kategori_gagal".
 */
class SimpanKategoriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['nama' => trim((string) $this->input('nama')), 'urutan' => $this->input('urutan') === '' ? 0 : $this->input('urutan')]);
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'min:3', 'max:60', Rule::unique('kategori', 'nama')->ignore($this->route('kategori'))],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama kategori wajib diisi.',
            'nama.min' => 'Nama kategori minimal 3 karakter.',
            'nama.max' => 'Nama kategori maksimal 60 karakter.',
            'nama.unique' => 'Sudah ada kategori dengan nama ini.',
            'urutan.integer' => 'Urutan harus berupa angka.',
            'urutan.min' => 'Urutan minimal 0.',
            'urutan.max' => 'Urutan maksimal 999.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        session()->flash('kategori_gagal', $this->route('kategori')?->getKey() ?? 0);

        parent::failedValidation($validator);
    }

    protected function getRedirectUrl(): string
    {
        return route('admin.menu.index').'#kategori';
    }
}
