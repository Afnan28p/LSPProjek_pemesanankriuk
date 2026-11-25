<?php

use Illuminate\Support\ViewErrorBag;

if (! function_exists('rupiah')) {
    /**
     * Format bilangan bulat rupiah: 25000 menjadi "Rp 25.000".
     * Uang di seluruh aplikasi disimpan sebagai integer rupiah, jadi tidak ada desimal.
     */
    function rupiah(int $n): string
    {
        $angka = number_format(abs($n), 0, ',', '.');

        return ($n < 0 ? '-' : '').'Rp '.$angka;
    }
}

if (! function_exists('lucide_icon')) {
    /**
     * Ambil isi (elemen di dalam <svg>) ikon Lucide dari paket npm lucide-static.
     * Dibaca dari disk di sisi server dan disimpan per proses, jadi tidak perlu JavaScript
     * dan ikon langsung tampil tanpa berkedip.
     */
    function lucide_icon(string $name): string
    {
        static $cache = [];

        if (isset($cache[$name])) {
            return $cache[$name];
        }

        // Nama hanya boleh huruf kecil, angka, dan strip: mencegah path traversal.
        if (! preg_match('/^[a-z0-9-]+$/', $name)) {
            throw new InvalidArgumentException("Nama ikon tidak valid: {$name}");
        }

        $path = base_path("node_modules/lucide-static/icons/{$name}.svg");

        if (! is_file($path)) {
            throw new InvalidArgumentException("Ikon Lucide tidak ditemukan: {$name}. Jalankan npm install atau cek namanya.");
        }

        preg_match('/<svg[^>]*>(.*)<\/svg>/s', file_get_contents($path), $cocok);

        return $cache[$name] = trim($cocok[1] ?? '');
    }
}

if (! function_exists('field_aria')) {
    /**
     * Atribut id, aria-invalid, dan aria-describedby untuk kontrol formulir.
     * Dipakai bersama oleh input, textarea, dan select supaya pesan error dan hint
     * di komponen field terhubung ke kontrolnya (dibaca pembaca layar).
     */
    function field_aria(?string $name, ?string $id, bool $adaHint, ?ViewErrorBag $errors): array
    {
        $id ??= $name;
        $error = $name !== null && $errors !== null && $errors->has($name);

        $deskripsi = trim(($adaHint && $id ? "{$id}-hint " : '').($error ? "{$id}-error" : ''));

        return [
            'id' => $id,
            'aria-invalid' => $error ? 'true' : null,
            'aria-describedby' => $deskripsi !== '' ? $deskripsi : null,
        ];
    }
}
