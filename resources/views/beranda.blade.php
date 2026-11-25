<x-layouts.app title="Beranda">

    {{-- 1. Hero --}}
    <section aria-labelledby="judul-hero" class="screen-line-top screen-line-bottom border-x border-x-line">
        <div class="grid gap-6 p-4 md:grid-cols-2 md:items-center md:gap-8 md:p-6">
            <div>
                <p class="font-mono text-sm text-muted-foreground">Buka setiap hari, 10.00 - 22.00 WIB</p>
                <h1 id="judul-hero" class="mt-2 text-4xl font-semibold tracking-tight text-balance md:text-5xl">Ayam kriuk, panas dari dapur.</h1>
                <p class="mt-4 text-base text-pretty text-muted-foreground">
                    Pesan dari meja atau dari rumah. Setelah pesananmu dikonfirmasi dan dibayar, biasanya siap dalam 15 menit.
                </p>

                <div class="mt-6 flex flex-wrap gap-2">
                    <x-button href="{{ route('menu') }}" variant="brand" size="lg">Lihat menu <x-icon name="arrow-right" /></x-button>
                    <x-button href="{{ url('/pesanan') }}" variant="outline" size="lg">Cek status pesanan</x-button>
                </div>
            </div>

            {{-- Video hero (multimedia). Tiga keadaan: ada video, hanya ada poster, atau belum ada keduanya. --}}
            @if ($videoAda)
                <div class="relative aspect-video overflow-hidden rounded-xl border border-line bg-surface"
                     x-data="{ main: true }"
                     x-init="if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { $refs.video.pause(); main = false }">
                    <video x-ref="video" class="size-full object-cover" autoplay muted loop playsinline preload="metadata"
                           @if ($posterAda) poster="{{ asset('images/hero-poster.jpg') }}" @endif
                           aria-label="Video suasana dapur Kriuk">
                        <source src="{{ asset('videos/hero.mp4') }}" type="video/mp4">
                    </video>

                    {{-- Tombol jeda/putar: video bergerak otomatis lebih dari 5 detik, jadi pengguna harus bisa menghentikannya (WCAG 2.2.2).
                         Pengguna yang memilih "kurangi gerakan" di sistemnya mendapat video dalam keadaan berhenti. --}}
                    <x-button size="icon" variant="outline" class="absolute right-2 bottom-2 bg-background/90"
                              aria-label="Jeda video" x-bind:aria-label="main ? 'Jeda video' : 'Putar video'"
                              x-on:click="main ? $refs.video.pause() : $refs.video.play().catch(() => {}); main = ! main">
                        <x-icon name="pause" x-show="main" />
                        <x-icon name="play" x-show="! main" x-cloak />
                    </x-button>
                </div>
            @elseif ($posterAda)
                <img src="{{ asset('images/hero-poster.jpg') }}" alt="Ayam goreng kriuk yang baru diangkat dari wajan"
                     class="aspect-video w-full rounded-xl border border-line object-cover" width="1280" height="720" fetchpriority="high">
            @else
                <x-image-placeholder name="Kriuk" class="aspect-video" />
            @endif
        </div>
    </section>

    <div class="stripe-divider border-x border-x-line"></div>

    {{-- 2. Strip kategori: chip horizontal, bisa digeser di layar sempit --}}
    <section aria-labelledby="judul-kategori" class="screen-line-top screen-line-bottom border-x border-x-line">
        <h2 id="judul-kategori" class="sr-only">Kategori menu</h2>
        <ul class="flex gap-2 overflow-x-auto p-4 [scrollbar-width:thin]">
            <li class="shrink-0">
                <a href="{{ route('menu') }}" class="inline-flex h-10 items-center rounded-lg border border-foreground bg-foreground px-3 text-sm font-medium whitespace-nowrap text-background outline-none focus-visible:ring-2 focus-visible:ring-ring">Semua menu</a>
            </li>
            @foreach ($kategori as $k)
                <li class="shrink-0">
                    <a href="{{ route('menu', ['kategori' => $k->slug]) }}" class="inline-flex h-10 items-center rounded-lg border border-border bg-background px-3 text-sm whitespace-nowrap outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring">{{ $k->nama }}</a>
                </li>
            @endforeach
        </ul>
    </section>

    <div class="stripe-divider border-x border-x-line"></div>

    {{-- 3. Menu populer --}}
    <x-panel>
        <x-slot:title>Menu populer</x-slot:title>
        <x-slot:sup>{{ $populer->count() }}</x-slot:sup>
        <x-slot:description>Yang paling sering dipesan pelanggan Kriuk.</x-slot:description>

        @if ($populer->isEmpty())
            <x-empty-state title="Belum ada menu populer" description="Menu yang ditandai populer oleh admin akan muncul di sini." icon="utensils">
                <x-button href="{{ route('menu') }}" variant="outline">Lihat semua menu</x-button>
            </x-empty-state>
        @else
            <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach ($populer as $m)
                    <li class="flex flex-col rounded-xl border border-border bg-card p-2 text-card-foreground">
                        @if ($m->gambar_url)
                            <img src="{{ $m->gambar_url }}" alt="{{ $m->nama }}" loading="lazy" width="400" height="300"
                                 class="aspect-[4/3] w-full rounded-lg border border-line object-cover">
                        @else
                            <x-image-placeholder :name="$m->nama" />
                        @endif

                        <div class="flex flex-1 flex-col gap-1 px-1 pt-3 pb-1">
                            <p class="text-xs text-muted-foreground">{{ $m->kategori->nama }}</p>
                            <h3 class="text-sm font-medium break-words">{{ $m->nama }}</h3>
                            <div class="mt-auto flex flex-wrap items-center justify-between gap-2 pt-2">
                                <x-price :value="$m->harga" class="text-sm" />
                                {{-- Tombol tambah ke keranjang dibuat di Langkah 21; sementara menautkan ke halaman menu. --}}
                                <x-button href="{{ route('menu') }}" size="sm" variant="outline" aria-label="Pesan {{ $m->nama }} di halaman menu">Pesan</x-button>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="mt-4">
                <x-button href="{{ route('menu') }}" variant="link" class="px-0">Lihat semua menu <x-icon name="arrow-right" /></x-button>
            </div>
        @endif
    </x-panel>

    <div class="stripe-divider border-x border-x-line"></div>

    {{-- 4. Pengumuman terbaru --}}
    <x-panel>
        <x-slot:title>Pengumuman terbaru</x-slot:title>
        <x-slot:description>Kabar menu baru, jam buka, dan cara pembayaran.</x-slot:description>

        @if ($pengumuman->isEmpty())
            <x-empty-state title="Belum ada pengumuman" description="Pengumuman dari admin akan muncul di sini." icon="megaphone" />
        @else
            <ul class="grid gap-3">
                @foreach ($pengumuman as $p)
                    <li>
                        <article class="flex gap-3 rounded-xl border border-border bg-card p-3 text-card-foreground">
                            <div class="w-24 shrink-0 max-sm:w-20">
                                @if ($p->gambar_url)
                                    <img src="{{ $p->gambar_url }}" alt="" loading="lazy" width="200" height="150"
                                         class="aspect-[4/3] w-full rounded-lg border border-line object-cover">
                                @else
                                    <x-image-placeholder :name="$p->judul" class="[&_span]:text-base" />
                                @endif
                            </div>
                            <div class="min-w-0">
                                <time datetime="{{ $p->diterbitkan_pada->toDateString() }}" class="font-mono text-xs text-muted-foreground tabular-nums">{{ $p->diterbitkan_pada->translatedFormat('d F Y') }}</time>
                                <h3 class="mt-0.5 text-sm font-medium break-words">
                                    <a href="{{ route('pengumuman.show', $p->slug) }}" class="rounded-sm outline-none hover:underline focus-visible:ring-2 focus-visible:ring-ring">{{ $p->judul }}</a>
                                </h3>
                                <p class="mt-1 text-sm text-muted-foreground">{{ $p->ringkasan }}</p>
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>

            <div class="mt-4">
                <x-button href="{{ route('pengumuman.index') }}" variant="link" class="px-0">Semua pengumuman <x-icon name="arrow-right" /></x-button>
            </div>
        @endif
    </x-panel>

    <div class="stripe-divider border-x border-x-line"></div>

    {{-- 5. Cara pesan: empat langkah sesuai alur status pesanan (docs/ALUR-STATUS.md) --}}
    <x-panel>
        <x-slot:title>Cara pesan</x-slot:title>
        <x-slot:description>Empat langkah dari memilih menu sampai pesananmu diproses.</x-slot:description>

        <ol class="[counter-reset:step] space-y-5 md:pl-10">
            <li class="step relative">
                <h3 class="text-sm leading-6 font-medium">Pilih menu</h3>
                <p class="text-sm text-muted-foreground">Telusuri menu, masukkan ke keranjang, lalu pilih makan di tempat atau bawa pulang.</p>
            </li>
            <li class="step relative">
                <h3 class="text-sm leading-6 font-medium">Kirim pesanan</h3>
                <p class="text-sm text-muted-foreground">Periksa keranjang, tambahkan catatan bila perlu, lalu kirim. Kamu perlu akun yang sudah diterima admin.</p>
            </li>
            <li class="step relative">
                <h3 class="text-sm leading-6 font-medium">Admin mengonfirmasi</h3>
                <p class="text-sm text-muted-foreground">Admin memeriksa pesananmu. Bila diterima, statusnya berubah menjadi menunggu pembayaran.</p>
            </li>
            <li class="step relative">
                <h3 class="text-sm leading-6 font-medium">Bayar dan unggah bukti</h3>
                <p class="text-sm text-muted-foreground">Bayar lewat transfer bank, QRIS, atau e-wallet, lalu unggah buktinya. Setelah diverifikasi, pesananmu diproses.</p>
            </li>
        </ol>

        @guest
            <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-line pt-4">
                <p class="text-sm text-muted-foreground">Belum punya akun? Admin biasanya memverifikasinya dalam hitungan jam.</p>
                <x-button href="{{ route('daftar') }}" variant="outline" size="sm">Daftar</x-button>
            </div>
        @endguest
    </x-panel>
</x-layouts.app>
