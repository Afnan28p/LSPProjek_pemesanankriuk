Halo admin Kriyuk,

Aplikasi mencatat sebuah error serius.

Pesan   : {{ $pesan }}
Jenis   : {{ $konteks['kelas'] ?? '-' }}
Lokasi  : {{ $konteks['lokasi'] ?? '-' }}
Alamat  : {{ $konteks['metode'] ?? '-' }} {{ $konteks['url'] ?? '-' }}
Pengguna: {{ ($konteks['user_id'] ?? null) ? 'ID '.$konteks['user_id'] : 'tamu atau tidak diketahui' }}
Waktu   : {{ $konteks['waktu'] ?? '-' }}

Total error dalam {{ config('alert.jendela_jam') }} jam terakhir: {{ $jumlah24Jam }}.

Email alert dikirim paling banyak satu kali setiap {{ config('alert.jeda_email_menit') }} menit, jadi error berikutnya dalam rentang itu tidak dikirim lewat email. Rinciannya ada di storage/logs/alert-*.log dan halaman Kesehatan sistem.
