<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MasukRequest extends FormRequest
{
    /** Gagal login maksimal 5 kali per menit untuk satu pasangan email + alamat IP. */
    private const MAKS_PERCOBAAN = 5;

    private const DETIK_BLOKIR = 60;

    /**
     * Hash bcrypt acak yang tidak cocok dengan kata sandi siapa pun. Dipakai sebagai pembanding bila email
     * tidak terdaftar, supaya waktu respons "email tidak ada" sama lambatnya dengan "kata sandi salah"
     * (tanpa ini, penyerang bisa menebak email mana yang terdaftar dari kecepatan respons).
     */
    private const HASH_PALSU = '$2y$12$RwBbzBd4qOZ3J4S9iIr2ZOIyLiTprJDe3lAQ4notnKVU5sgrjChc2';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email belum benar. Contoh: nama@email.com',
            'password.required' => 'Kata sandi wajib diisi.',
        ];
    }

    /**
     * Memeriksa email dan kata sandi, dengan pembatasan percobaan. Mengembalikan user bila kredensialnya benar.
     * Method ini TIDAK melakukan login: pemanggil yang memeriksa status akun lebih dulu, supaya akun yang
     * belum diterima tidak pernah sempat memiliki sesi login atau cookie "ingat saya".
     *
     * @throws ValidationException bila terkunci (terlalu banyak percobaan) atau kredensial salah
     */
    public function kredensialValid(): User
    {
        $kunci = $this->kunciThrottle();

        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_PERCOBAAN)) {
            event(new Lockout($this));

            throw $this->gagal(trans('auth.throttle', ['seconds' => RateLimiter::availableIn($kunci)]));
        }

        $user = User::where('email', $this->input('email'))->first();

        // Hash::check selalu dijalankan (lihat HASH_PALSU), lalu dua kemungkinan gagal diberi pesan yang sama.
        $cocok = Hash::check((string) $this->input('password'), $user?->password ?? self::HASH_PALSU);

        if (! $user || ! $cocok) {
            RateLimiter::hit($kunci, self::DETIK_BLOKIR);

            throw $this->gagal(trans('auth.failed'));
        }

        // Kata sandi benar: hitungan gagal dihapus.
        RateLimiter::clear($kunci);

        return $user;
    }

    /**
     * Galat pada kolom email. Pengalihan ditulis eksplisit ke /masuk: bila tidak, Laravel kembali ke URL
     * "sebelumnya" dari header Referer, dan pengguna yang browsernya tidak mengirim Referer akan mendarat di beranda.
     */
    private function gagal(string $pesan): ValidationException
    {
        return ValidationException::withMessages(['email' => $pesan])->redirectTo(route('login'));
    }

    /** Kunci pembatas: email (huruf kecil) + IP. Penyerang tidak bisa menghabiskan jatah email orang lain dari IP berbeda. */
    private function kunciThrottle(): string
    {
        return Str::transliterate($this->input('email').'|'.$this->ip());
    }
}
