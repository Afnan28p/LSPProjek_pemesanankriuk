@php
    // Slide hero: slide merek dengan maskot (selalu pertama), slide dapur (video/poster), lalu pengumuman terbit yang punya
    // gambar (maks. 5).
    // Tanpa pengumuman bergambar: dua slide tetap yang isinya diambil dari data nyata (menu populer termurah, metode bayar).
    $slidePengumuman = $pengumumanTerbaru->filter(fn ($p) => $p->gambar_url)->take(5)->values();
    $menuHemat = $populer->filter(fn ($m) => $m->gambar_url)->sortBy('harga')->first();
    $promo = $pengumumanTerbaru->take(3);
    $jumlahSlide = 2 + ($slidePengumuman->isNotEmpty() ? $slidePengumuman->count() : 1 + ($menuHemat ? 1 : 0));
    $nomorSlide = 1;
    $kelasSlide = 'relative w-full shrink-0 snap-start';
@endphp

<x-layouts.app title="Beranda" penuh>

    {{-- 0. Banner promo utama (gambar dari pemilik brand). Teks di dalam gambar juga ditulis di alt agar terbaca pembaca layar.
         Tidak lazy dan fetchpriority tinggi: ini yang pertama dilihat. 800 px untuk ponsel, 1600 px untuk layar lebar. --}}
    <section aria-label="Promo Desember" class="bg-krem pt-4 md:pt-6">
        <div class="mx-auto max-w-6xl px-4">
            <a href="{{ route('menu') }}" class="kartu-angkat block overflow-hidden rounded-2xl outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2">
                <picture>
                    <source type="image/webp" srcset="{{ asset('images/promo/promo-desember-800.webp') }} 800w, {{ asset('images/promo/promo-desember-1600.webp') }} 1600w" sizes="(min-width: 72rem) 70rem, calc(100vw - 2rem)">
                    <img src="{{ asset('images/promo/promo-desember-1600.jpg') }}" width="1600" height="791" fetchpriority="high" decoding="async"
                         alt="Promo Kriyuk: diskon 25% sampai Rp30.000, khusus pemesanan online, 1 sampai 31 Desember 2026, bayar pakai QRIS. Syarat dan ketentuan berlaku. Lihat menu."
                         class="h-auto w-full">
                </picture>
            </a>
        </div>
    </section>

    {{-- 1. Hero carousel: CSS scroll-snap (geser jari di mobile) + Alpine untuk tombol, titik, dan autoplay (resources/js/gerak.js). --}}
    <section aria-roledescription="carousel" aria-label="Sorotan Kriyuk" class="bg-krem"
             x-data="carousel({ jumlah: {{ $jumlahSlide }} })"
             x-on:mouseenter="jeda('hover')" x-on:mouseleave="lanjut('hover')"
             x-on:focusin="jeda('fokus')" x-on:focusout="lanjut('fokus')">
        <div class="mx-auto max-w-6xl px-4 py-6 md:py-10">
            <div x-ref="jalur" x-on:scroll.debounce.80ms="sinkron()" class="tanpa-scrollbar flex snap-x snap-mandatory overflow-x-auto scroll-smooth" aria-live="off" tabindex="-1">

                {{-- Slide 1: merek, dengan video/poster hero. --}}
                <div class="{{ $kelasSlide }}" role="group" aria-roledescription="slide" aria-label="{{ $nomorSlide++ }} dari {{ $jumlahSlide }}">
                    <div class="grid items-center gap-6 md:grid-cols-2 md:gap-10">
                        <div>
                            <p class="inline-flex items-center gap-2 rounded-full bg-background px-3 py-1 text-sm font-semibold"><x-icon name="clock" class="text-brand-text" /> Buka setiap hari, 10.00 - 22.00 WIB</p>
                            <h1 class="judul-besar mt-4">Ayam kriyuk, panas dari dapur.</h1>
                            <p class="mt-4 max-w-md text-lg text-pretty text-muted-foreground">
                                Pesan dari meja atau dari rumah. Setelah pesananmu dikonfirmasi dan dibayar, biasanya siap dalam 15 menit.
                            </p>
                            <div class="mt-6 flex flex-wrap gap-2">
                                <x-button href="{{ route('menu') }}" variant="brand" size="lg" pill>Lihat menu <x-icon name="arrow-right" /></x-button>
                                <x-button href="{{ url('/pesanan') }}" variant="outline" size="lg" pill>Cek status pesanan</x-button>
                            </div>
                        </div>

                        {{-- Ilustrasi utama: maskot Kriyuk di atas lingkaran kuning lembut (bukan foto stok). Tidak lazy: terlihat pertama.
                             Wadah persegi: lingkaran harus muat utuh, karena jalur carousel (overflow-x-auto) memotong apa pun yang
                             meluber ke atas atau bawah. --}}
                        <div class="relative mx-auto flex aspect-square w-full max-w-[18rem] items-center justify-center sm:max-w-sm md:max-w-md" aria-hidden="true">
                            <span class="absolute inset-[4%] rounded-full bg-kuning/45"></span>
                            <x-logo jenis="maskot" alt="" muat="eager" class="relative h-auto w-[86%]" />
                        </div>
                    </div>
                </div>

                {{-- Slide 2: suasana dapur (video hero, atau poster foto, atau pengganti). --}}
                <div class="{{ $kelasSlide }}" role="group" aria-roledescription="slide" aria-label="{{ $nomorSlide++ }} dari {{ $jumlahSlide }}">
                    <div class="grid items-center gap-6 md:grid-cols-2 md:gap-10">
                        <div>
                            <p class="inline-flex rounded-full bg-kuning px-3 py-1 text-sm font-bold text-kuning-foreground">Langsung dari dapur</p>
                            <h2 class="judul-besar mt-4">Digoreng saat dipesan, bukan dihangatkan.</h2>
                            <p class="mt-4 max-w-md text-lg text-pretty text-muted-foreground">Setiap porsi baru masuk wajan setelah pesananmu dikonfirmasi admin, jadi tetap renyah sampai ke meja.</p>
                            <x-button href="{{ route('menu') }}" variant="brand" size="lg" pill class="mt-6">Pesan sekarang <x-icon name="arrow-right" /></x-button>
                        </div>

                        {{-- Video hero (multimedia). Tiga keadaan: ada video, hanya ada poster, atau belum ada keduanya. --}}
                        @if ($videoAda)
                            <div class="relative aspect-video overflow-hidden rounded-2xl bg-surface shadow-lg"
                                 x-data="{ main: true }"
                                 x-init="if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { $refs.video.pause(); main = false }">
                                <video x-ref="video" class="size-full object-cover" autoplay muted loop playsinline preload="metadata"
                                       @if ($posterAda) poster="{{ asset('images/hero-poster.jpg') }}" @endif
                                       aria-label="Video suasana dapur Kriyuk">
                                    <source src="{{ asset('videos/hero.mp4') }}" type="video/mp4">
                                </video>

                                {{-- Tombol jeda/putar: video bergerak otomatis lebih dari 5 detik, jadi pengguna harus bisa menghentikannya (WCAG 2.2.2). --}}
                                <x-button size="icon" variant="outline" class="absolute right-3 bottom-3 bg-background/90"
                                          aria-label="Jeda video" x-bind:aria-label="main ? 'Jeda video' : 'Putar video'"
                                          x-on:click="main ? $refs.video.pause() : $refs.video.play().catch(() => {}); main = ! main">
                                    <x-icon name="pause" x-show="main" />
                                    <x-icon name="play" x-show="! main" x-cloak />
                                </x-button>
                            </div>
                        @elseif ($posterAda)
                            <img src="{{ asset('images/hero-poster.jpg') }}" alt="Ayam goreng kriyuk yang baru diangkat dari wajan"
                                 class="aspect-video w-full rounded-2xl object-cover shadow-lg" width="1280" height="720" loading="lazy">
                        @else
                            <x-image-placeholder name="Kriyuk" class="aspect-video rounded-2xl" />
                        @endif
                    </div>
                </div>

                @forelse ($slidePengumuman as $p)
                    <div class="{{ $kelasSlide }}" role="group" aria-roledescription="slide" aria-label="{{ $nomorSlide++ }} dari {{ $jumlahSlide }}">
                        <div class="grid items-center gap-6 md:grid-cols-2 md:gap-10">
                            <div>
                                <p class="inline-flex rounded-full bg-kuning px-3 py-1 text-sm font-bold text-kuning-foreground">Kabar terbaru</p>
                                <h2 class="judul-besar mt-4">{{ $p->judul }}</h2>
                                <p class="mt-4 max-w-md text-lg text-pretty text-muted-foreground">{{ $p->ringkasan }}</p>
                                <x-button href="{{ route('pengumuman.show', $p->slug) }}" variant="kuning" size="lg" pill class="mt-6">Lihat promo <x-icon name="arrow-right" /></x-button>
                            </div>
                            <img src="{{ $p->gambar_url }}" alt="" loading="lazy" width="1280" height="720" class="aspect-video w-full rounded-2xl object-cover shadow-lg">
                        </div>
                    </div>
                @empty
                    @if ($menuHemat)
                        <div class="{{ $kelasSlide }}" role="group" aria-roledescription="slide" aria-label="{{ $nomorSlide++ }} dari {{ $jumlahSlide }}">
                            <div class="grid items-center gap-6 md:grid-cols-2 md:gap-10">
                                <div>
                                    <p class="inline-flex rounded-full bg-kuning px-3 py-1 text-sm font-bold text-kuning-foreground">Menu favorit paling hemat</p>
                                    <h2 class="judul-besar mt-4">{{ $menuHemat->nama }}, cuma {{ rupiah($menuHemat->harga) }}</h2>
                                    <p class="mt-4 max-w-md text-lg text-pretty text-muted-foreground">{{ $menuHemat->deskripsi }}</p>
                                    <x-button href="{{ route('menu', ['kategori' => $menuHemat->kategori->slug]) }}" variant="brand" size="lg" pill class="mt-6">Pesan sekarang <x-icon name="arrow-right" /></x-button>
                                </div>
                                <img src="{{ $menuHemat->gambar_url }}" alt="{{ $menuHemat->nama }}" loading="lazy" width="1200" height="900" class="aspect-video w-full rounded-2xl object-cover shadow-lg">
                            </div>
                        </div>
                    @endif

                    <div class="{{ $kelasSlide }}" role="group" aria-roledescription="slide" aria-label="{{ $nomorSlide++ }} dari {{ $jumlahSlide }}">
                        <div class="grid items-center gap-6 md:grid-cols-2 md:gap-10">
                            <div>
                                <p class="inline-flex rounded-full bg-kuning px-3 py-1 text-sm font-bold text-kuning-foreground">Bayar tanpa ribet</p>
                                <h2 class="judul-besar mt-4">Transfer bank, QRIS, atau e-wallet.</h2>
                                <p class="mt-4 max-w-md text-lg text-pretty text-muted-foreground">Setelah pesanan diterima admin, bayar lalu unggah buktinya dari halaman pesananmu. Pesanan langsung diproses setelah diverifikasi.</p>
                                <x-button href="{{ url('/').'#cara-pesan' }}" variant="kuning" size="lg" pill class="mt-6">Lihat cara pesan <x-icon name="arrow-right" /></x-button>
                            </div>
                            <div class="flex aspect-video items-center justify-center gap-6 rounded-2xl bg-brand text-brand-foreground shadow-lg">
                                @foreach (['landmark' => 'Transfer', 'qr-code' => 'QRIS', 'wallet' => 'E-wallet'] as $ikon => $label)
                                    <span class="flex flex-col items-center gap-2 text-sm font-bold"><span class="flex size-16 items-center justify-center rounded-full bg-background/15 md:size-20"><x-icon :name="$ikon" class="size-8 md:size-10" /></span>{{ $label }}</span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforelse
            </div>

            {{-- Kontrol: sebelumnya/berikutnya, titik indikator, dan jeda autoplay (WCAG 2.2.2: gerakan otomatis harus bisa dihentikan). --}}
            <div class="mt-5 flex items-center justify-center gap-2">
                <x-button size="icon" variant="outline" aria-label="Slide sebelumnya" x-on:click="ke(indeks - 1)"><x-icon name="chevron-left" /></x-button>
                <div class="flex items-center">
                    @for ($i = 0; $i < $jumlahSlide; $i++)
                        <button type="button" x-on:click="ke({{ $i }})" aria-label="Ke slide {{ $i + 1 }}" aria-current="{{ $i === 0 ? 'true' : 'false' }}" x-bind:aria-current="indeks === {{ $i }} ? 'true' : 'false'"
                                class="group flex size-11 items-center justify-center rounded-full outline-none focus-visible:ring-2 focus-visible:ring-ring">
                            <span class="h-2.5 w-2.5 rounded-full bg-foreground/25 transition-all group-aria-[current=true]:w-7 group-aria-[current=true]:bg-brand"></span>
                        </button>
                    @endfor
                </div>
                <x-button size="icon" variant="outline" aria-label="Slide berikutnya" x-on:click="ke(indeks + 1)"><x-icon name="chevron-right" /></x-button>
                <x-button size="icon" variant="ghost" x-show="bisaAutoplay" x-cloak
                          aria-label="Hentikan putar otomatis" x-bind:aria-label="dihentikan ? 'Putar otomatis' : 'Hentikan putar otomatis'"
                          x-on:click="dihentikan = ! dihentikan">
                    <x-icon name="pause" x-show="! dihentikan" />
                    <x-icon name="play" x-show="dihentikan" x-cloak />
                </x-button>
            </div>
        </div>
    </section>

    {{-- 2. Promo menarik: dari pengumuman terbit terbaru. --}}
    <section id="promo" aria-labelledby="judul-promo" class="scroll-mt-24 py-12" data-muncul>
        <div class="mx-auto max-w-6xl px-4">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 id="judul-promo" class="judul-section flex items-center gap-2"><x-garis-kejut class="size-7 text-brand-text" />Promo menarik<x-garis-kejut sisi="kanan" class="size-7 text-brand-text" /></h2>
                    <p class="mt-1 text-muted-foreground">Kabar menu baru, jam buka, dan cara pembayaran terbaru.</p>
                </div>
                <x-button href="{{ route('pengumuman.index') }}" variant="outline" pill class="max-sm:hidden">Lihat semua promo <x-icon name="arrow-right" /></x-button>
            </div>

            @if ($promo->isEmpty())
                <div class="mt-6">
                    <x-empty-state maskot title="Belum ada pengumuman" description="Pengumuman dan promo dari admin akan muncul di sini." icon="megaphone" />
                </div>
            @else
                <ul class="tanpa-scrollbar -mx-4 mt-6 flex snap-x snap-mandatory gap-4 overflow-x-auto px-4 pb-2 md:mx-0 md:grid md:grid-cols-3 md:overflow-visible md:px-0">
                    @foreach ($promo as $p)
                        <li class="w-[82%] shrink-0 snap-start md:w-auto">
                            <article class="kartu-angkat group relative flex h-full flex-col overflow-hidden rounded-2xl border border-border bg-card has-focus-visible:ring-2 has-focus-visible:ring-ring">
                                <div class="overflow-hidden">
                                    @if ($p->gambar_url)
                                        <img src="{{ $p->gambar_url }}" alt="" loading="lazy" width="640" height="360" data-zoom class="aspect-video w-full object-cover">
                                    @else
                                        <div class="flex aspect-video items-center justify-center bg-kuning text-kuning-foreground" data-zoom aria-hidden="true">
                                            <x-icon name="megaphone" class="size-14" />
                                        </div>
                                    @endif
                                </div>
                                <div class="flex flex-1 flex-col p-4">
                                    <h3 class="text-lg leading-snug font-bold break-words">
                                        <a href="{{ route('pengumuman.show', $p->slug) }}" class="outline-none after:absolute after:inset-0 hover:underline">{{ $p->judul }}</a>
                                    </h3>
                                    <p class="mt-1 line-clamp-2 text-sm text-muted-foreground">{{ $p->ringkasan }}</p>
                                    <p class="mt-auto flex items-center gap-1.5 pt-3 text-xs text-muted-foreground">
                                        <x-icon name="calendar" class="size-3.5" />
                                        Diterbitkan <time datetime="{{ $p->diterbitkan_pada->toDateString() }}" class="tabular-nums">{{ $p->diterbitkan_pada->translatedFormat('d F Y') }}</time>
                                    </p>
                                </div>
                            </article>
                        </li>
                    @endforeach
                </ul>
                <x-button href="{{ route('pengumuman.index') }}" variant="outline" pill class="mt-4 w-full sm:hidden">Lihat semua promo <x-icon name="arrow-right" /></x-button>
            @endif
        </div>
    </section>

    {{-- 3. Menu favorit: menu populer, tombol Tambah langsung di kartu. --}}
    <section aria-labelledby="judul-favorit" class="bg-krem py-12" data-muncul>
        <div class="mx-auto max-w-6xl px-4">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 id="judul-favorit" class="judul-section flex items-center gap-2"><x-garis-kejut class="size-7 text-brand-text" /><span>Menu favorit<sup class="top-[-0.9em] ml-1 font-sans text-sm font-bold tracking-normal text-muted-foreground">{{ $populer->count() }}</sup></span></h2>
                    <p class="mt-1 text-muted-foreground">Yang paling sering dipesan pelanggan Kriyuk.</p>
                </div>
                <x-button href="{{ route('menu') }}" variant="outline" pill class="max-sm:hidden">Lihat semua menu <x-icon name="arrow-right" /></x-button>
            </div>

            @if ($populer->isEmpty())
                <div class="mt-6">
                    <x-empty-state maskot title="Belum ada menu populer" description="Menu yang ditandai populer oleh admin akan muncul di sini." icon="utensils">
                        <x-button href="{{ route('menu') }}" variant="outline" pill>Lihat semua menu</x-button>
                    </x-empty-state>
                </div>
            @else
                <ul class="mt-6 grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-5">
                    @foreach ($populer as $m)
                        <x-kartu-menu :item="$m" />
                    @endforeach
                </ul>
                <x-button href="{{ route('menu') }}" variant="outline" pill class="mt-4 w-full sm:hidden">Lihat semua menu <x-icon name="arrow-right" /></x-button>
            @endif
        </div>
    </section>

    {{-- 4. Ubin kategori bergambar. --}}
    <section aria-labelledby="judul-kategori" class="py-12" data-muncul>
        <div class="mx-auto max-w-6xl px-4">
            <h2 id="judul-kategori" class="judul-section flex items-center gap-2"><x-garis-kejut class="size-7 text-brand-text" />Mau makan apa hari ini?</h2>
            <ul class="mt-6 grid grid-cols-3 gap-3 sm:grid-cols-4 lg:grid-cols-7">
                <li>
                    <a href="{{ route('menu') }}" class="kartu-angkat flex h-full flex-col items-center justify-center gap-2 rounded-2xl bg-brand p-3 text-center text-brand-foreground outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2">
                        <span class="flex aspect-square w-full max-w-32 items-center justify-center rounded-full bg-background/15"><x-icon name="utensils" class="size-1/2" /></span>
                        <span class="text-base font-bold">Semua menu</span>
                    </a>
                </li>
                @foreach ($navKategori as $k)
                    <li><x-ubin-kategori :kategori="$k" class="h-full" /></li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- 5. Cara pesan: empat langkah sesuai alur status pesanan (docs/ALUR-STATUS.md). --}}
    <section id="cara-pesan" aria-labelledby="judul-cara" class="scroll-mt-24 bg-krem py-12" data-muncul>
        <div class="mx-auto max-w-6xl px-4">
            <h2 id="judul-cara" class="judul-section flex items-center gap-2"><x-garis-kejut class="size-7 text-brand-text" />Cara pesan<x-garis-kejut sisi="kanan" class="size-7 text-brand-text" /></h2>
            <p class="mt-1 text-muted-foreground">Empat langkah dari memilih menu sampai pesananmu diproses.</p>

            <ol class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['utensils', 'Pilih menu', 'Telusuri menu, masukkan ke keranjang, lalu pilih makan di tempat atau bawa pulang.'],
                    ['send', 'Kirim pesanan', 'Periksa keranjang, tambahkan catatan bila perlu, lalu kirim. Kamu perlu akun yang sudah diterima admin.'],
                    ['badge-check', 'Admin mengonfirmasi', 'Admin memeriksa pesananmu. Bila diterima, statusnya berubah menjadi menunggu pembayaran.'],
                    ['wallet', 'Bayar dan unggah bukti', 'Bayar lewat transfer bank, QRIS, atau e-wallet, lalu unggah buktinya. Setelah diverifikasi, pesananmu diproses.'],
                ] as $i => [$ikon, $judul, $teks])
                    <li class="langkah-pesan relative rounded-2xl bg-card p-5 text-card-foreground shadow-sm">
                        <span class="absolute top-4 right-5 text-4xl font-extrabold text-brand/15 tabular-nums" aria-hidden="true">{{ $i + 1 }}</span>
                        <span class="flex size-14 items-center justify-center rounded-full bg-brand text-brand-foreground"><x-icon :name="$ikon" class="size-7" /></span>
                        <h3 class="mt-4 text-lg font-bold"><span class="sr-only">Langkah {{ $i + 1 }}: </span>{{ $judul }}</h3>
                        <p class="mt-1 text-sm text-muted-foreground">{{ $teks }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- 6. Band ajakan bertindak berwarna kuning. --}}
    <section aria-labelledby="judul-ajakan" class="bg-kuning py-12 text-kuning-foreground" data-muncul>
        <div class="mx-auto flex max-w-6xl flex-col items-start gap-6 px-4 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 id="judul-ajakan" class="judul-section">Pesan dari meja atau bawa pulang, tanpa antre.</h2>
                @guest
                    <p class="mt-2 font-medium">Belum punya akun? Admin biasanya memverifikasinya dalam hitungan jam.</p>
                @endguest
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button href="{{ route('menu') }}" variant="brand" size="lg" pill>Pesan sekarang <x-icon name="arrow-right" /></x-button>
                @guest
                    <a href="{{ route('daftar') }}" class="inline-flex h-12 items-center rounded-full border-2 border-kuning-foreground px-6 font-semibold outline-none hover:bg-black/5 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2">Daftar</a>
                @endguest
            </div>
        </div>
    </section>

    {{-- 7. Lokasi dan jam buka. Peta dari Google Maps (dimuat saat mendekati layar). --}}
    <section aria-labelledby="judul-lokasi" class="py-12" data-muncul>
        <div class="mx-auto grid max-w-6xl gap-6 px-4 md:grid-cols-[1fr_1.5fr] md:items-center">
            <div>
                <h2 id="judul-lokasi" class="judul-section">Datang langsung ke Kriyuk</h2>
                <dl class="mt-6 grid gap-4">
                    <div class="flex gap-3">
                        <dt><x-icon name="map-pin" class="mt-0.5 size-6 text-brand-text" /><span class="sr-only">Alamat</span></dt>
                        <dd><address class="not-italic">Jl. Contoh No. 12, Bandung 40123</address><span class="text-sm text-muted-foreground">Alamat contoh untuk demo</span></dd>
                    </div>
                    <div class="flex gap-3">
                        <dt><x-icon name="clock" class="mt-0.5 size-6 text-brand-text" /><span class="sr-only">Jam buka</span></dt>
                        <dd>Setiap hari, <span class="font-bold tabular-nums">10.00 - 22.00</span> WIB</dd>
                    </div>
                    <div class="flex gap-3">
                        <dt><x-icon name="store" class="mt-0.5 size-6 text-brand-text" /><span class="sr-only">Layanan</span></dt>
                        <dd>Makan di tempat atau bawa pulang</dd>
                    </div>
                </dl>
            </div>
            <iframe src="https://www.google.com/maps?q=Bandung&amp;output=embed" title="Peta lokasi Kriyuk (contoh: Bandung)" loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade" class="aspect-video w-full rounded-2xl border border-border bg-muted"></iframe>
        </div>
    </section>

    {{-- Popup promo kunjungan pertama: 3 detik setelah beranda dibuka, sekali saja per promo, tidak untuk admin. --}}
    @if ($pengumumanBaru && ! auth()->user()?->isAdmin())
        {{-- Latar kuning, judul display merah besar (merah di atas kuning hanya untuk teks besar: 3,42:1), teks coklat. --}}
        <x-modal name="promo-pertama" latar="kuning" kelas-judul="font-display text-3xl leading-tight text-brand pr-2" title="{{ $pengumumanBaru->judul }}" description="{{ $pengumumanBaru->ringkasan }}">
            @php $kunciPromo = 'promo-dilihat-'.$pengumumanBaru->id; @endphp
            <div class="relative" x-data x-init="if (! bacaLokal(@js($kunciPromo))) setTimeout(() => { simpanLokal(@js($kunciPromo), '1'); $dispatch('modal-buka', 'promo-pertama') }, 3000)">
                @if ($pengumumanBaru->gambar_url)
                    <img src="{{ $pengumumanBaru->gambar_url }}" alt="" loading="lazy" width="640" height="360" class="aspect-video w-full rounded-2xl object-cover">
                @else
                    <div class="flex aspect-video items-center justify-center gap-3 rounded-2xl bg-background text-brand-text" aria-hidden="true">
                        <x-garis-kejut class="size-10 text-kuning-foreground" />
                        <x-icon name="ticket-percent" class="size-16" />
                        <x-garis-kejut sisi="kanan" class="size-10 text-kuning-foreground" />
                    </div>
                @endif
                {{-- Maskot di pojok (dekoratif). --}}
                <x-logo jenis="maskot" latar="terang" alt="" class="absolute -right-3 -bottom-6 h-auto w-24" />
            </div>
            <x-slot:footer>
                <x-button variant="outline" pill x-on:click="$el.closest('dialog').close()">Nanti saja</x-button>
                <x-button href="{{ route('pengumuman.show', $pengumumanBaru->slug) }}" variant="brand" pill>Lihat promo</x-button>
            </x-slot:footer>
        </x-modal>
    @endif
</x-layouts.app>
