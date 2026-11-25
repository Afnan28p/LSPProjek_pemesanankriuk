<?php

namespace App\Http\Requests;

use App\Enums\MetodePembayaran;
use App\Models\Pesanan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Konfirmasi pembayaran. Urutan pemeriksaan: pemilik pesanan (403), status pesanan (kembali ke detail dengan pesan),
 * baru kemudian isi formulir. Jumlah tidak pernah dipercaya: harus sama dengan total pesanan di database.
 */
class BayarRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pesanan = $this->pesanan();

        // "Siapa": hanya pemilik pesanan (PesananPolicy::bayar).
        Gate::authorize('bayar', $pesanan);

        // "Kapan": status harus masih menunggu pembayaran. Dicek sebelum validasi supaya pelanggan yang menekan
        // tombol di halaman lama langsung diberi tahu status sebenarnya, bukan daftar galat isian.
        if (! $pesanan->bisaDibayar()) {
            throw new HttpResponseException(
                redirect()->route('pesanan.show', $pesanan)->with('error', 'Pesanan ini tidak sedang menunggu pembayaran ('.$pesanan->status->label().').'),
            );
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        // "52.000", "Rp 52.000", atau "52000" semuanya dibaca sebagai 52000. Titik dan koma di sini pemisah ribuan.
        $angka = preg_replace('/\D+/', '', (string) $this->input('jumlah'));

        $this->merge([
            'nama_pengirim' => trim((string) $this->input('nama_pengirim')),
            'jumlah' => $angka === '' ? null : (int) $angka,
        ]);
    }

    public function rules(): array
    {
        return [
            'metode' => ['required', Rule::enum(MetodePembayaran::class)],
            'nama_pengirim' => ['required', 'string', 'min:3', 'max:100'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'bukti' => [
                'required', 'file',
                'mimes:'.implode(',', config('pembayaran.bukti_jenis')),
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:'.config('pembayaran.bukti_maks_kb'),
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $jumlah = $this->input('jumlah');
                $total = $this->pesanan()->total;

                if ($validator->errors()->has('jumlah') || $jumlah === null || (int) $jumlah === $total) {
                    return;
                }

                $validator->errors()->add(
                    'jumlah',
                    'Jumlah yang kamu isi ('.rupiah((int) $jumlah).') tidak sama dengan total pesanan ('.rupiah($total).'). Isi jumlah yang tepat sesuai total.',
                );
            },
        ];
    }

    public function messages(): array
    {
        return [
            'metode.required' => 'Pilih metode pembayaran.',
            'metode.enum' => 'Metode pembayaran tidak dikenal. Pilih salah satu dari pilihan yang tersedia.',
            'nama_pengirim.required' => 'Nama pengirim wajib diisi.',
            'nama_pengirim.min' => 'Nama pengirim minimal 3 karakter.',
            'nama_pengirim.max' => 'Nama pengirim maksimal 100 karakter.',
            'jumlah.required' => 'Jumlah pembayaran wajib diisi.',
            'jumlah.integer' => 'Jumlah pembayaran harus berupa angka.',
            'jumlah.min' => 'Jumlah pembayaran harus lebih dari nol.',
            'bukti.required' => 'Unggah foto bukti pembayaran.',
            'bukti.file' => 'Bukti pembayaran harus berupa file.',
            'bukti.uploaded' => 'Bukti pembayaran gagal diunggah. Periksa ukurannya (maksimal 2 MB), lalu coba lagi.',
            'bukti.mimes' => 'Bukti pembayaran harus berupa gambar JPG, PNG, atau WebP.',
            'bukti.mimetypes' => 'Bukti pembayaran harus berupa gambar JPG, PNG, atau WebP.',
            'bukti.max' => 'Ukuran bukti pembayaran maksimal 2 MB. Perkecil gambarnya, lalu unggah lagi.',
        ];
    }

    private function pesanan(): Pesanan
    {
        return $this->route('pesanan');
    }
}
