<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Uji token desain - {{ config('app.name') }}</title>
    @include('partials.theme-script')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans">
    @php
        // Daftar token untuk swatch: [nama variabel, kegunaan singkat].
        $token = [
            ['background', 'Latar halaman'],
            ['foreground', 'Teks utama'],
            ['primary', 'Tombol utama netral'],
            ['primary-foreground', 'Teks di atas primary'],
            ['secondary', 'Latar tombol sekunder'],
            ['secondary-foreground', 'Teks di atas secondary'],
            ['muted', 'Latar redup (badge, nomor langkah)'],
            ['muted-foreground', 'Teks pendukung'],
            ['card', 'Latar kartu'],
            ['card-foreground', 'Teks di kartu'],
            ['popover', 'Latar menu dan dialog'],
            ['popover-foreground', 'Teks di popover'],
            ['accent', 'Latar hover item'],
            ['accent-foreground', 'Teks di atas accent'],
            ['border', 'Garis tepi komponen'],
            ['line', 'Garis pemisah section'],
            ['input', 'Garis tepi input'],
            ['ring', 'Cincin fokus'],
            ['surface', 'Latar blok berbeda dari halaman'],
            ['surface-foreground', 'Teks di surface'],
            ['success', 'Status berhasil'],
            ['info', 'Status informasi'],
            ['warning', 'Status perhatian'],
            ['destructive', 'Status gagal atau hapus'],
            ['brand', 'Aksen merah Kriuk'],
            ['brand-foreground', 'Teks di atas brand'],
            ['selection', 'Latar teks terblok'],
            ['selection-foreground', 'Teks terblok'],
        ];
    @endphp

    <main class="mx-auto max-w-3xl border-x border-line">

        {{-- Judul --}}
        <header class="screen-line-bottom px-4 py-10 sm:px-8">
            <p class="font-mono text-sm text-muted-foreground">Langkah 6 &middot; halaman uji sementara</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight text-balance">Token desain Kriuk</h1>
            <p class="mt-3 max-w-xl text-pretty text-muted-foreground">
                Halaman ini hanya untuk memeriksa warna, font, dan utility CSS dalam mode terang dan gelap.
                Akan diganti dengan beranda sungguhan di langkah berikutnya.
            </p>

            <div class="mt-6 flex flex-wrap items-center gap-2" role="group" aria-label="Pilih tema">
                <button type="button" data-tema="light" class="rounded-lg border border-input bg-background px-3 py-1.5 text-sm hover:bg-accent aria-pressed:bg-primary aria-pressed:text-primary-foreground">Terang</button>
                <button type="button" data-tema="dark" class="rounded-lg border border-input bg-background px-3 py-1.5 text-sm hover:bg-accent aria-pressed:bg-primary aria-pressed:text-primary-foreground">Gelap</button>
                <button type="button" data-tema="system" class="rounded-lg border border-input bg-background px-3 py-1.5 text-sm hover:bg-accent aria-pressed:bg-primary aria-pressed:text-primary-foreground">Ikuti sistem</button>
                <span class="ml-1 text-sm text-muted-foreground">Pilihan disimpan di localStorage <span class="code-inline">tema</span></span>
            </div>
        </header>

        <div class="stripe-divider"></div>

        {{-- Swatch token --}}
        <section class="screen-line-top px-4 py-8 sm:px-8" aria-labelledby="judul-token">
            <h2 id="judul-token" class="text-xl font-medium tracking-tight">Token warna</h2>
            <p class="mt-1 text-sm text-muted-foreground">Setiap kotak membaca variabel CSS langsung, jadi ikut berubah saat tema ditukar.</p>

            <ul class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach ($token as [$nama, $guna])
                    <li class="rounded-xl border border-border bg-card p-2 text-card-foreground">
                        <div class="h-12 rounded-lg border border-border" style="background-color: var(--{{ $nama }})"></div>
                        <p class="mt-2 font-mono text-xs">--{{ $nama }}</p>
                        <p class="text-xs text-muted-foreground">{{ $guna }}</p>
                    </li>
                @endforeach
            </ul>
        </section>

        <div class="stripe-divider"></div>

        {{-- Tipografi --}}
        <section class="screen-line-top px-4 py-8 sm:px-8" aria-labelledby="judul-font">
            <h2 id="judul-font" class="text-xl font-medium tracking-tight">Tipografi</h2>

            <div class="mt-6 space-y-6">
                <div>
                    <p class="font-mono text-xs text-muted-foreground">Geist Sans, tebal 400 sampai 700</p>
                    <p class="mt-1 text-lg font-normal">Ayam Kriuk Original, 2 potong, nasi, dan es teh</p>
                    <p class="text-lg font-medium">Ayam Kriuk Original, 2 potong, nasi, dan es teh</p>
                    <p class="text-lg font-semibold">Ayam Kriuk Original, 2 potong, nasi, dan es teh</p>
                    <p class="text-lg font-bold">Ayam Kriuk Original, 2 potong, nasi, dan es teh</p>
                </div>
                <div>
                    <p class="font-mono text-xs text-muted-foreground">Geist Mono dengan angka nol bergaris (zero) dan tabular-nums</p>
                    <p class="mt-1 font-mono text-lg tabular-nums">KRK-20261125-0001 &middot; Rp 25.000 &middot; Rp 108.500</p>
                    <p class="font-mono text-lg tabular-nums">0123456789</p>
                </div>
            </div>
        </section>

        <div class="stripe-divider"></div>

        {{-- Utility --}}
        <section class="screen-line-top px-4 py-8 sm:px-8" aria-labelledby="judul-utility">
            <h2 id="judul-utility" class="text-xl font-medium tracking-tight">Utility hasil adaptasi</h2>

            <div class="mt-6 space-y-8">
                <div>
                    <p class="font-mono text-xs text-muted-foreground">screen-line-top dan screen-line-bottom</p>
                    <div class="screen-line-top screen-line-bottom mt-3 px-4 py-6 text-sm">
                        Garis tipis di atas dan bawah blok ini menembus sampai tepi layar.
                    </div>
                </div>

                <div>
                    <p class="font-mono text-xs text-muted-foreground">screen-dashed-line-top dan screen-dashed-line-bottom</p>
                    <div class="screen-dashed-line-top screen-dashed-line-bottom mt-3 px-4 py-6 text-sm">
                        Versi putus-putus untuk pemisah yang lebih ringan.
                    </div>
                </div>

                <div>
                    <p class="font-mono text-xs text-muted-foreground">diagonal-stripes</p>
                    <div class="diagonal-stripes mt-3 h-12 rounded-lg border border-line"></div>
                </div>

                <div>
                    <p class="font-mono text-xs text-muted-foreground">dot-grid</p>
                    <div class="dot-grid mt-3 flex h-24 items-center justify-center rounded-lg border border-line text-sm text-muted-foreground">
                        Latar bertitik untuk area kosong
                    </div>
                </div>

                <div>
                    <p class="font-mono text-xs text-muted-foreground">stripe-divider (pita di antara section, seperti yang memisahkan blok-blok di halaman ini)</p>
                    <div class="stripe-divider mt-3"></div>
                </div>

                <div>
                    <p class="font-mono text-xs text-muted-foreground">step</p>
                    <ol class="mt-3 space-y-3 [counter-reset:step] md:pl-10">
                        <li class="step relative text-sm leading-6">Pilih menu dari katalog, misalnya Paket Hemat 1.</li>
                        <li class="step relative text-sm leading-6">Kirim pesanan lalu tunggu konfirmasi admin.</li>
                        <li class="step relative text-sm leading-6">Unggah bukti pembayaran setelah pesanan diterima.</li>
                    </ol>
                </div>

                <div>
                    <p class="font-mono text-xs text-muted-foreground">link-underline dan code-inline</p>
                    <p class="mt-3 text-sm leading-6">
                        Lihat <a href="#judul-token" class="link-underline">daftar token warna</a> di atas, atau cek nilai
                        <span class="code-inline">--brand</span> di <span class="code-inline">resources/css/app.css</span>.
                    </p>
                </div>

                <div>
                    <p class="font-mono text-xs text-muted-foreground">Aksen brand, dipakai hemat</p>
                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        <button type="button" class="rounded-lg bg-brand px-4 py-2 text-sm font-medium text-brand-foreground hover:opacity-90">Tambah ke keranjang</button>
                        <span class="rounded-md bg-brand px-2 py-0.5 text-xs font-medium text-brand-foreground">Promo</span>
                        <span class="rounded-md border border-success/40 px-2 py-0.5 text-xs text-success">Diterima</span>
                        <span class="rounded-md border border-warning/40 px-2 py-0.5 text-xs text-warning">Menunggu</span>
                        <span class="rounded-md border border-destructive/40 px-2 py-0.5 text-xs text-destructive">Ditolak</span>
                        <span class="rounded-md border border-info/40 px-2 py-0.5 text-xs text-info">Diproses</span>
                    </div>
                </div>
            </div>
        </section>

        <footer class="screen-line-top px-4 py-6 text-sm text-muted-foreground sm:px-8">
            Coba blok teks ini untuk melihat selection terbalik: latar mengikuti warna teks.
        </footer>
    </main>

    {{-- Tombol tema sementara. Logika final tema dibuat bersama komponen header nanti. --}}
    <script>
        (function () {
            var tombol = document.querySelectorAll('[data-tema]');
            var mq = window.matchMedia('(prefers-color-scheme: dark)');

            function terapkan(tema) {
                var gelap = tema === 'dark' || (tema === 'system' && mq.matches);
                document.documentElement.classList.toggle('dark', gelap);
                tombol.forEach(function (b) {
                    b.setAttribute('aria-pressed', b.dataset.tema === tema ? 'true' : 'false');
                });
            }

            function baca() {
                try { return localStorage.getItem('tema') || 'system'; } catch (e) { return 'system'; }
            }

            tombol.forEach(function (b) {
                b.addEventListener('click', function () {
                    try { localStorage.setItem('tema', b.dataset.tema); } catch (e) {}
                    terapkan(b.dataset.tema);
                });
            });

            // Saat memilih "Ikuti sistem", tema ikut berubah ketika pengaturan OS berubah.
            mq.addEventListener('change', function () {
                if (baca() === 'system') terapkan('system');
            });

            terapkan(baca());
        })();
    </script>
</body>
</html>
