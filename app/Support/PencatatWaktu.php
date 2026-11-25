<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Menyimpan durasi 100 permintaan terakhir (diisi middleware CatatWaktuRespons) dan merangkumnya: rata-rata dan
 * permintaan yang terlambat. Disimpan di cache store "file" (config kesehatan.cache_store), bukan database, supaya
 * pencatatan tidak menambah query pada setiap halaman dan tetap bekerja saat database mati.
 *
 * Batas yang disadari: membaca lalu menulis daftar bukan operasi atomik, jadi dua permintaan yang selesai bersamaan
 * bisa saling menimpa dan satu sampel hilang. Untuk statistik kasar seperti ini kehilangan satu-dua sampel dapat diterima.
 */
class PencatatWaktu
{
    private const KUNCI = 'kesehatan:waktu-respons';

    public static function catat(float $milidetik, string $metode, string $jalur, int $status): void
    {
        try {
            $simpan = Cache::store(config('kesehatan.cache_store'));
            $sampel = $simpan->get(self::KUNCI, []);

            $sampel[] = ['ms' => round($milidetik, 1), 'metode' => $metode, 'jalur' => $jalur, 'status' => $status, 'waktu' => time()];

            // Hanya N terakhir yang disimpan.
            $simpan->forever(self::KUNCI, array_slice($sampel, -(int) config('kesehatan.maks_sampel')));
        } catch (Throwable) {
            // Pencatat tidak boleh menjatuhkan permintaan.
        }
    }

    /** @return array{jumlah: int, rata: ?float, tertinggi: ?float, lambat: array<int, array<string, mixed>>} */
    public static function ringkasan(): array
    {
        try {
            $sampel = Cache::store(config('kesehatan.cache_store'))->get(self::KUNCI, []);
        } catch (Throwable) {
            $sampel = [];
        }

        if ($sampel === []) {
            return ['jumlah' => 0, 'rata' => null, 'tertinggi' => null, 'lambat' => []];
        }

        $durasi = array_column($sampel, 'ms');
        $lambat = array_values(array_filter($sampel, fn ($s) => $s['ms'] > config('kesehatan.ambang_lambat_ms')));
        usort($lambat, fn ($a, $b) => $b['ms'] <=> $a['ms']);

        return [
            'jumlah' => count($sampel),
            'rata' => round(array_sum($durasi) / count($durasi), 1),
            'tertinggi' => max($durasi),
            'lambat' => array_slice($lambat, 0, 5),
        ];
    }

    public static function kosongkan(): void
    {
        try {
            Cache::store(config('kesehatan.cache_store'))->forget(self::KUNCI);
        } catch (Throwable) {
        }
    }
}
