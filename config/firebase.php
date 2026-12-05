<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cermin Firebase (Cloud Firestore)
    |--------------------------------------------------------------------------
    | MySQL tetap sumber data utama. Bila cermin menyala, setiap perubahan kategori, menu, dan pengumuman yang terbit
    | juga disalin ke Firestore lewat REST API. Mati secara bawaan, jadi aplikasi dan test berjalan tanpa Firebase.
    */

    'cermin' => (bool) env('FIREBASE_CERMIN', false),

    // ID proyek di konsol Firebase (bagian URL console.firebase.google.com/project/<id>).
    'project_id' => env('FIREBASE_PROJECT_ID', 'kriuk-52425'),

    // Berkas kunci service account (JSON), relatif terhadap folder proyek. Rahasia: sudah ada di .gitignore.
    'credentials' => env('FIREBASE_CREDENTIALS', 'storage/app/firebase/service-account.json'),

    // Batas waktu tiap permintaan ke Firebase (detik). Pendek supaya form admin tidak menggantung bila internet bermasalah.
    'timeout' => (int) env('FIREBASE_TIMEOUT', 5),

    // Nama koleksi di Firestore.
    'koleksi' => [
        'kategori' => 'kategori',
        'menu' => 'menu',
        'pengumuman' => 'pengumuman',
    ],
];
