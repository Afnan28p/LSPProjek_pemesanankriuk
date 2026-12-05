<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Penyiapan otomatis di hosting tanpa terminal
    |--------------------------------------------------------------------------
    | Beberapa hosting (misalnya Wasmer) menjalankan `php artisan migrate` sendiri setelah deploy tanpa --force dan tanpa
    | terminal. Di APP_ENV=production, Laravel lalu menunggu jawaban "yes" yang tidak pernah datang dan migrasi tidak jalan.
    | Bila PRODUKSI_OTOMATIS=true: migrate tidak meminta konfirmasi, dan setelah migrate sukses data katalog (kategori, menu)
    | serta akun admin awal diisi. Bawaan false, jadi komputer pengembang dan test tidak terpengaruh.
    */

    'otomatis' => (bool) env('PRODUKSI_OTOMATIS', false),

    // Admin awal. Dibuat hanya bila belum ada admin sama sekali; kata sandi minimal 10 karakter. Simpan sebagai secret di hosting.
    'admin_email' => env('ADMIN_EMAIL'),
    'admin_password' => env('ADMIN_PASSWORD'),
    'admin_nama' => env('ADMIN_NAMA', 'Admin Kriyuk'),
    'admin_no_hp' => env('ADMIN_NO_HP', '081200000000'),
];
