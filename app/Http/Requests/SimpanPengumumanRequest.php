<?php

namespace App\Http\Requests;

use App\Models\Pengumuman;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Aturan bersama untuk menambah dan mengubah pengumuman (StorePengumumanRequest dan UpdatePengumumanRequest).
 *
 * Keamanan isi: isi pengumuman diterima sebagai TEKS BIASA dan ditampilkan dengan {{ }} (di-escape) di halaman publik,
 * dipecah per baris kosong menjadi paragraf. Tidak ada HTML dan tidak ada markdown yang diubah menjadi HTML, jadi
 * tidak ada jalan untuk menyisipkan script. Pilihan ini sengaja: sederhana dan aman dibanding memasang parser markdown.
 */
abstract class SimpanPengumumanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'judul' => trim((string) $this->input('judul')),
            'video_url' => ($url = trim((string) $this->input('video_url'))) === '' ? null : $url,
        ]);
    }

    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'min:5', 'max:150'],
            'ringkasan' => ['required', 'string', 'min:10', 'max:255'],
            'isi' => ['required', 'string', 'min:20', 'max:5000'],
            'gambar' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048'],
            'video' => ['nullable', 'file', 'mimes:mp4', 'mimetypes:video/mp4,application/mp4', 'max:20480'],
            'video_url' => ['nullable', 'string', 'max:255', function (string $atribut, mixed $nilai, \Closure $gagal) {
                // Hanya youtube.com atau youtu.be yang valid; domain lain (termasuk yang menyerupai) ditolak.
                if (Pengumuman::idYoutube((string) $nilai) === null) {
                    $gagal('Tautan harus dari YouTube (youtube.com atau youtu.be), misalnya https://www.youtube.com/watch?v=jNQXAC9IVRw.');
                }
            }],
            'aksi' => ['required', 'in:terbit,draf'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->hasFile('video') && $this->filled('video_url') && ! $validator->errors()->has('video_url')) {
                    $validator->errors()->add('video_url', 'Pilih salah satu: unggah file video ATAU isi tautan YouTube, jangan keduanya.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'judul.required' => 'Judul wajib diisi.',
            'judul.min' => 'Judul minimal 5 karakter.',
            'judul.max' => 'Judul maksimal 150 karakter.',
            'ringkasan.required' => 'Ringkasan wajib diisi.',
            'ringkasan.min' => 'Ringkasan minimal 10 karakter.',
            'ringkasan.max' => 'Ringkasan maksimal 255 karakter.',
            'isi.required' => 'Isi pengumuman wajib diisi.',
            'isi.min' => 'Isi pengumuman minimal 20 karakter.',
            'isi.max' => 'Isi pengumuman maksimal 5000 karakter.',
            'gambar.file' => 'Gambar harus berupa file.',
            'gambar.uploaded' => 'Gambar gagal diunggah. Periksa ukurannya (maksimal 2 MB), lalu coba lagi.',
            'gambar.mimes' => 'Gambar harus berupa JPG, PNG, atau WebP.',
            'gambar.mimetypes' => 'Gambar harus berupa JPG, PNG, atau WebP.',
            'gambar.max' => 'Ukuran gambar maksimal 2 MB.',
            'video.file' => 'Video harus berupa file.',
            'video.uploaded' => 'Video gagal diunggah. Periksa ukurannya (maksimal 20 MB), lalu coba lagi.',
            'video.mimes' => 'Video harus berupa file MP4.',
            'video.mimetypes' => 'Video harus berupa file MP4.',
            'video.max' => 'Ukuran video maksimal 20 MB.',
            'video_url.max' => 'Tautan maksimal 255 karakter.',
            'aksi.required' => 'Pilih terbitkan sekarang atau simpan sebagai draf.',
            'aksi.in' => 'Pilihan penerbitan tidak dikenal.',
        ];
    }

    /** @return array{judul: string, ringkasan: string, isi: string, video_url: ?string, terbit: bool} */
    public function dataPengumuman(): array
    {
        $v = $this->validated();

        return [
            'judul' => $v['judul'],
            'ringkasan' => $v['ringkasan'],
            'isi' => $v['isi'],
            'video_url' => $v['video_url'] ?? null,
            'terbit' => $v['aksi'] === 'terbit',
        ];
    }
}
