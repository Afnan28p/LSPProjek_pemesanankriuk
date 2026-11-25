<?php

/*
| Pengaturan halaman Kesehatan sistem (/admin/kesehatan) dan pencatat waktu respons. Lihat App\Support\KesehatanSistem.
*/
return [
    // Penyimpanan sampel waktu respons. Sengaja "file", bukan database: mencatat tiap permintaan ke cache database
    // akan menambah query pada setiap halaman, dan penyimpanan itu ikut mati saat database mati.
    'cache_store' => env('KESEHATAN_CACHE_STORE', 'file'),

    // Banyak permintaan terakhir yang dihitung untuk rata-rata.
    'maks_sampel' => 100,

    // Permintaan dianggap terlambat bila lebih lambat dari ini (milidetik), dan rata-rata di atas ambang peringatan.
    'ambang_lambat_ms' => 1000,
    'ambang_rata_ms' => 500,

    // Ruang disk tersisa (persen): di bawah ambang peringatan = Peringatan, di bawah ambang gagal = Gagal.
    'disk_peringatan_persen' => 10,
    'disk_gagal_persen' => 3,

    // Baris terakhir alert.log yang ditampilkan.
    'baris_log' => 20,
];
