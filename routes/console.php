<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Pemanasan setelah komputer dinyalakan. Kunjungan pertama ke tiap halaman bisa 3-5 detik karena Windows membaca ratusan
| berkas PHP dari disk dan Windows Defender memindai tiap berkas saat pertama dibuka (lihat docs/LOG-PENGERJAAN.md R2-fix12).
| Perintah ini membaca semua berkas itu sekali, sehingga cache berkas Windows dan hasil pindai antivirus sudah terisi sebelum
| halaman dibuka. Hanya membaca; tidak mengubah berkas atau data apa pun.
*/
Artisan::command('kriyuk:panaskan', function () {
    $mulai = microtime(true);
    $jumlah = 0;
    $bita = 0;

    foreach (['app', 'bootstrap', 'config', 'routes', 'resources/views', 'storage/framework/views', 'vendor'] as $folder) {
        $berkas = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path($folder), FilesystemIterator::SKIP_DOTS));

        foreach ($berkas as $b) {
            if ($b->getExtension() === 'php') {
                $bita += strlen((string) @file_get_contents($b->getPathname()));
                $jumlah++;
            }
        }
    }

    $this->info(sprintf('%d berkas PHP (%.1f MB) dibaca dalam %.1f detik. Halaman pertama kini terbuka tanpa menunggu.', $jumlah, $bita / 1048576, microtime(true) - $mulai));
})->purpose('Membaca semua berkas PHP sekali setelah komputer menyala agar kunjungan pertama tiap halaman cepat');

// Menyalin semua kategori, menu, dan pengumuman terbit dari MySQL ke Firestore. Dijalankan sekali setelah cermin dinyalakan
// (data lama belum tersalin), dan kapan pun cermin perlu disegarkan (misalnya setelah nama kategori diubah).
Artisan::command('kriyuk:firebase-sinkron', function (\App\Support\CerminFirebase $cermin) {
    if (! $cermin->aktif()) {
        $this->error('Cermin Firebase belum aktif. Isi FIREBASE_CERMIN=true di .env dan letakkan kunci service account (lihat docs/FIREBASE.md).');

        return 1;
    }

    try {
        $hitung = $cermin->sinkronSemua();
    } catch (Throwable $e) {
        $this->error('Sinkron gagal: '.$e->getMessage());

        return 1;
    }

    $this->info(sprintf('Tersalin ke Firestore proyek %s: %d kategori, %d menu, %d pengumuman terbit.', config('firebase.project_id'), $hitung['kategori'], $hitung['menu'], $hitung['pengumuman']));
})->purpose('Menyalin kategori, menu, dan pengumuman terbit dari MySQL ke Cloud Firestore');
