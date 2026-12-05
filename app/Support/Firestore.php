<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Klien kecil untuk Cloud Firestore lewat REST API, memakai Http client bawaan Laravel.
 *
 * Kenapa bukan paket kreait/laravel-firebase: Firestore di paket itu memakai google/cloud-firestore yang mewajibkan
 * ekstensi PHP gRPC, dan ekstensi itu tidak ada di PHP Laragon proyek ini. REST + token OAuth dari service account
 * hanya butuh ekstensi openssl (sudah aktif) dan tidak menambah dependency composer.
 */
class Firestore
{
    private const SCOPE = 'https://www.googleapis.com/auth/datastore';

    /** Membuat atau mengganti seluruh dokumen (upsert). Dokumen lama dengan ID sama ditimpa. */
    public function simpan(string $koleksi, string|int $id, array $data): void
    {
        $respons = Http::withToken($this->token())
            ->timeout(config('firebase.timeout'))
            ->patch($this->urlDokumen($koleksi, $id), ['fields' => array_map($this->nilai(...), $data)]);

        if ($respons->failed()) {
            throw new RuntimeException("Firestore menolak simpan {$koleksi}/{$id}: HTTP {$respons->status()} ".$this->pesanGalat($respons->json()));
        }
    }

    /** Menghapus dokumen. Dokumen yang memang tidak ada (404) dianggap berhasil. */
    public function hapus(string $koleksi, string|int $id): void
    {
        $respons = Http::withToken($this->token())
            ->timeout(config('firebase.timeout'))
            ->delete($this->urlDokumen($koleksi, $id));

        if ($respons->failed() && $respons->status() !== 404) {
            throw new RuntimeException("Firestore menolak hapus {$koleksi}/{$id}: HTTP {$respons->status()} ".$this->pesanGalat($respons->json()));
        }
    }

    public function berkasKunciAda(): bool
    {
        return is_file($this->lokasiKunci());
    }

    private function urlDokumen(string $koleksi, string|int $id): string
    {
        $proyek = rawurlencode((string) config('firebase.project_id'));

        return "https://firestore.googleapis.com/v1/projects/{$proyek}/databases/(default)/documents/".rawurlencode($koleksi).'/'.rawurlencode((string) $id);
    }

    /** Token akses OAuth disimpan 50 menit (masa berlakunya 60 menit), jadi tidak diminta ulang tiap dokumen. */
    private function token(): string
    {
        return Cache::remember('firebase.token', now()->addMinutes(50), function () {
            $kunci = $this->bacaKunci();
            $sekarang = time();
            $badan = $this->base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']))
                .'.'.$this->base64Url(json_encode([
                    'iss' => $kunci['client_email'],
                    'scope' => self::SCOPE,
                    'aud' => $kunci['token_uri'] ?? 'https://oauth2.googleapis.com/token',
                    'iat' => $sekarang,
                    'exp' => $sekarang + 3600,
                ]));

            if (! openssl_sign($badan, $tandatangan, $kunci['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('Tanda tangan JWT gagal dibuat: private_key pada berkas kunci Firebase tidak valid.');
            }

            $respons = Http::asForm()->timeout(config('firebase.timeout'))->post($kunci['token_uri'] ?? 'https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $badan.'.'.$this->base64Url($tandatangan),
            ]);

            if ($respons->failed() || ! $respons->json('access_token')) {
                throw new RuntimeException('Google menolak permintaan token: HTTP '.$respons->status().' '.$this->pesanGalat($respons->json()));
            }

            return $respons->json('access_token');
        });
    }

    /** @return array{client_email: string, private_key: string, token_uri?: string} */
    private function bacaKunci(): array
    {
        if (! $this->berkasKunciAda()) {
            throw new RuntimeException('Berkas kunci Firebase tidak ditemukan di '.$this->lokasiKunci().'.');
        }

        $kunci = json_decode((string) file_get_contents($this->lokasiKunci()), true);

        if (! is_array($kunci) || empty($kunci['client_email']) || empty($kunci['private_key'])) {
            throw new RuntimeException('Berkas kunci Firebase tidak berisi client_email dan private_key. Unduh ulang dari Project settings > Service accounts.');
        }

        return $kunci;
    }

    private function lokasiKunci(): string
    {
        return base_path((string) config('firebase.credentials'));
    }

    private function base64Url(string $isi): string
    {
        return rtrim(strtr(base64_encode($isi), '+/', '-_'), '=');
    }

    private function pesanGalat(mixed $json): string
    {
        return is_array($json) ? (string) ($json['error']['message'] ?? $json['error_description'] ?? $json['error'] ?? '') : '';
    }

    /** Mengubah nilai PHP ke format bertipe milik Firestore ({"stringValue": "..."} dan sejenisnya). */
    private function nilai(mixed $v): array
    {
        return match (true) {
            $v === null => ['nullValue' => null],
            is_bool($v) => ['booleanValue' => $v],
            is_int($v) => ['integerValue' => (string) $v],
            is_float($v) => ['doubleValue' => $v],
            $v instanceof DateTimeInterface => ['timestampValue' => $v->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z')],
            default => ['stringValue' => (string) $v],
        };
    }
}
