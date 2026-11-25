<?php

/*
| Pengaturan alert notification (Langkah 32). Lihat App\Support\AlertGalat.
*/
return [
    // Mailer untuk email alert. "log" menulis email ke file log (tanpa SMTP); ganti ke "smtp" bila server email tersedia.
    'mailer' => env('ALERT_MAILER', 'log'),

    // Penerima cadangan bila daftar admin tidak bisa dibaca dari database (misalnya karena database itulah yang mati).
    'penerima_cadangan' => env('ALERT_EMAIL', 'admin@kriuk.test'),

    // Jarak minimum antar email alert, supaya satu masalah yang berulang tidak membanjiri kotak masuk admin.
    'jeda_email_menit' => 10,

    // Jendela waktu untuk hitungan di banner admin.
    'jendela_jam' => 24,
];
