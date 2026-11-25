VIDEO HERO BERANDA KRIUK
========================

Letakkan file video di folder ini dengan nama persis:

    hero.mp4

Saran spesifikasi:
- Format      : MP4 (kodek video H.264, "AVC"). Ini format yang paling luas didukung browser.
- Resolusi    : 1280 x 720 piksel (rasio 16:9). Tidak perlu lebih besar.
- Durasi      : 8 sampai 20 detik. Video diputar berulang (loop), jadi usahakan awal dan akhirnya menyambung.
- Ukuran file : sebaiknya di bawah 5 MB (maksimal 10 MB) agar halaman cepat dibuka di data seluler.
- Audio       : tidak perlu. Video diputar tanpa suara (muted), jadi audio dibuang saja untuk memperkecil ukuran.
- Isi         : suasana dapur, ayam digoreng, atau proses menyajikan pesanan. Hindari teks kecil di dalam video.

Cara mengecilkan ukuran (opsional, memakai HandBrake atau ffmpeg):
    ffmpeg -i asli.mp4 -vf scale=1280:-2 -c:v libx264 -crf 28 -preset slow -an hero.mp4

Selama file hero.mp4 belum ada, beranda menampilkan poster (public/images/hero-poster.jpg)
atau kotak placeholder. Tidak ada galat di halaman.
