<?php

/*
| Tujuan pembayaran yang ditampilkan di halaman bayar. Semua data di sini CONTOH untuk demo,
| bukan rekening atau akun sungguhan. Ganti nilainya di sini bila aplikasi dipakai sungguhan.
*/
return [
    'bank' => [
        'nama' => 'Bank Kriyuk Contoh',
        'nomor' => '1234567890',
        'atas_nama' => 'PT Kriyuk Rasa Nusantara',
    ],

    'qris' => [
        'gambar' => 'images/qris-contoh.svg',
        'nama_merchant' => 'Kriyuk (contoh)',
    ],

    'ewallet' => [
        'nama' => 'DANA, OVO, atau GoPay',
        'nomor' => '081234567890',
        'atas_nama' => 'Kriyuk Rasa',
    ],

    // Batas ukuran bukti pembayaran (kilobyte, sesuai aturan validasi max) dan jenis file yang diterima.
    'bukti_maks_kb' => 2048,
    'bukti_jenis' => ['jpg', 'jpeg', 'png', 'webp'],
];
