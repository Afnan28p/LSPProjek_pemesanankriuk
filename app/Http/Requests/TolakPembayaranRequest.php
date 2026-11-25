<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/** Admin menolak pembayaran: catatan wajib, karena pelanggan membacanya di atas form unggah ulang. */
class TolakPembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['catatan' => ['required', 'string', 'min:5', 'max:500']];
    }

    public function messages(): array
    {
        return [
            'catatan.required' => 'Catatan penolakan wajib diisi.',
            'catatan.min' => 'Catatan penolakan minimal 5 karakter.',
            'catatan.max' => 'Catatan penolakan maksimal 500 karakter.',
        ];
    }

    /** Saat gagal, halaman asal dibuka lagi dan modal tolak dibuka ulang lewat flash "tolak_gagal". */
    protected function failedValidation(Validator $validator): void
    {
        session()->flash('tolak_gagal', $this->route('pembayaran')->getKey());

        parent::failedValidation($validator);
    }

    protected function getRedirectUrl(): string
    {
        $pembayaran = $this->route('pembayaran');

        return $this->input('ke') === 'detail'
            ? route('admin.pembayaran.show', $pembayaran)
            : route('admin.pembayaran.index', $this->only(['status', 'q', 'page']));
    }
}
