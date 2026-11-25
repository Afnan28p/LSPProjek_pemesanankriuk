<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/** Admin menolak pendaftaran akun: alasan wajib, karena pendaftar akan membacanya di halaman cek status. */
class TolakAkunRequest extends FormRequest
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
     * Saat gagal, daftar dibuka lagi dengan filter yang sama dan modal tolak untuk akun itu dibuka ulang
     * (lewat flash "tolak_gagal"), supaya pesan error terlihat tepat di tempat admin mengetiknya.
     */
    protected function failedValidation(Validator $validator): void
    {
        session()->flash('tolak_gagal', $this->route('user')->getKey());

        parent::failedValidation($validator);
    }

    protected function getRedirectUrl(): string
    {
        return route('admin.akun.index', $this->only(['status', 'q', 'page']));
    }
}
