<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/** Admin menolak pesanan: alasan wajib, karena pelanggan akan membacanya di halaman pesanannya. */
class TolakPesananRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'alasan.required' => 'Alasan penolakan wajib diisi.',
            'alasan.min' => 'Alasan penolakan minimal 5 karakter.',
            'alasan.max' => 'Alasan penolakan maksimal 500 karakter.',
        ];
    }

    /**
     * Saat gagal, halaman asal (daftar dengan filter yang sama, atau detail) dibuka lagi dan modal tolak dibuka ulang
     * lewat flash "tolak_gagal", supaya pesan galat terlihat di tempat admin mengetiknya.
     */
    protected function failedValidation(Validator $validator): void
    {
        session()->flash('tolak_gagal', $this->route('pesanan')->getKey());

        parent::failedValidation($validator);
    }

    protected function getRedirectUrl(): string
    {
        $pesanan = $this->route('pesanan');

        return $this->input('ke') === 'detail'
            ? route('admin.pesanan.show', $pesanan)
            : route('admin.pesanan.index', $this->only(['status', 'q', 'dari', 'sampai', 'page']));
    }
}
