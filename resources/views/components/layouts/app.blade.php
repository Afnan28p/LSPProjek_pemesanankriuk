@props(['title' => null, 'cartCount' => null, 'penuh' => false])

@php
    // Keadaan keranjang dari server (satu query, objek Keranjang dipakai bersama selama permintaan ini).
    // Dikirim ke store Alpine lewat x-init di <body>, dan jumlahnya ikut dirender di badge agar benar tanpa JavaScript.
    $ringkasan = app(\App\Support\Keranjang::class)->ringkasan();
    $cartCount ??= $ringkasan['jumlah'];

    // Di halaman /keranjang tombol keranjang cukup menautkan ke halaman itu; di halaman lain membuka sheet.
    $bukaSheet = request()->routeIs('keranjang') ? null : "\$dispatch('modal-buka', 'keranjang')";

    // Menu utama; dipakai navigasi header (desktop), menu layar penuh (mobile), dan navigasi bawah.
    $menu = [
        ['label' => 'Menu', 'href' => url('/menu'), 'ikon' => 'utensils', 'aktif' => request()->is('menu*')],
        ['label' => 'Promo', 'href' => url('/').'#promo', 'ikon' => 'ticket-percent', 'aktif' => false],
        ['label' => 'Pengumuman', 'href' => url('/pengumuman'), 'ikon' => 'megaphone', 'aktif' => request()->is('pengumuman*')],
        ['label' => 'Pesanan saya', 'href' => route('pesanan.index'), 'ikon' => 'receipt-text', 'aktif' => request()->is('pesanan*')],
    ];

    $kelasNav = 'inline-flex min-h-11 items-center gap-1 rounded-full px-4 text-sm font-semibold outline-none transition-colors hover:bg-krem focus-visible:ring-2 focus-visible:ring-ring';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title])
</head>
{{-- x-data di <body>: membuat seluruh halaman menjadi area Alpine, jadi $dispatch('modal-buka', ...) bisa dipakai di mana saja. --}}
<body class="bg-background font-sans" x-data x-init="$store.keranjang.isi({{ \Illuminate\Support\Js::from($ringkasan) }})">
    <a href="#konten" class="sr-only z-[70] rounded-lg bg-primary px-3 py-2 text-sm text-primary-foreground focus:not-sr-only focus:fixed focus:top-2 focus:left-2">Lewati ke konten</a>

    {{-- pb pada mobile: ruang untuk navigasi bawah yang menempel di dasar layar. --}}
    <div class="relative isolate flex min-h-dvh flex-col pb-[calc(4rem+env(safe-area-inset-bottom))] md:pb-0">

        {{-- Bar pengumuman tipis: pengumuman terbit terbaru. Pilihan "tutup" diingat per pengumuman (pengumuman baru muncul lagi).
             Tidak tampil di halaman pengumuman sendiri, karena di sana pengumumannya sudah terlihat. --}}
        @if ($pengumumanBaru && ! request()->is('pengumuman*'))
            @php $kunciBar = 'bar-tutup-'.$pengumumanBaru->id; @endphp
            <div x-data="{ tampil: true }"
                 x-init="tampil = bacaLokal(@js($kunciBar)) !== '1'"
                 x-show="tampil" class="bg-kuning text-kuning-foreground">
                <div class="mx-auto flex max-w-6xl items-center gap-2 px-4 text-sm">
                    <x-icon name="megaphone" class="shrink-0" />
                    <a href="{{ route('pengumuman.show', $pengumumanBaru->slug) }}" class="min-w-0 flex-1 truncate py-3 font-semibold underline-offset-2 outline-none hover:underline focus-visible:ring-2 focus-visible:ring-ring">
                        {{ $pengumumanBaru->judul }}
                    </a>
                    <button type="button" aria-label="Tutup pengumuman"
                            x-on:click="tampil = false; simpanLokal(@js($kunciBar), '1')"
                            class="-mr-2 flex size-11 shrink-0 items-center justify-center rounded-full outline-none hover:bg-black/10 focus-visible:ring-2 focus-visible:ring-ring">
                        <x-icon name="x" />
                    </button>
                </div>
            </div>
        @endif

        {{-- Header: mengecil dan mendapat bayangan saat halaman di-scroll. --}}
        <header x-data="{ kecil: false, mega: false, tutupNanti: null, dibukaPada: 0,
                          bukaMega() { clearTimeout(this.tutupNanti); if (! this.mega) this.dibukaPada = Date.now(); this.mega = true },
                          {{-- Klik sesaat setelah panel terbuka karena hover tidak boleh langsung menutupnya. --}}
                          klikMega() { this.mega && Date.now() - this.dibukaPada > 400 ? this.tutupMega(true) : this.bukaMega() },
                          tutupMega(segera = false) { clearTimeout(this.tutupNanti); segera ? this.mega = false : this.tutupNanti = setTimeout(() => this.mega = false, 150) } }"
                x-init="const cek = () => kecil = scrollY > 8; cek(); addEventListener('scroll', cek, { passive: true })"
                x-on:keydown.escape="if (mega) { tutupMega(true); $refs.tombolMega.focus() }"
                x-bind:class="kecil ? 'shadow-md' : ''"
                class="sticky top-0 z-40 bg-background transition-shadow">
            <div class="mx-auto flex max-w-6xl items-center gap-2 px-4 transition-[height] duration-200 md:gap-4"
                 x-bind:class="kecil ? 'h-16' : 'h-16 md:h-20'">
                <x-wordmark />

                {{-- Navigasi tengah (desktop). "Menu" membuka mega-menu kategori. --}}
                <nav aria-label="Navigasi utama" class="mx-auto max-md:hidden">
                    <ul class="flex items-center gap-1">
                        <li x-on:mouseenter="bukaMega()" x-on:mouseleave="tutupMega()">
                            <button type="button" x-ref="tombolMega" aria-controls="mega-menu" x-bind:aria-expanded="mega.toString()" aria-expanded="false"
                                    x-on:click="klikMega()"
                                    class="{{ $kelasNav }} {{ $menu[0]['aktif'] ? 'text-brand-text' : '' }}">
                                Menu <x-icon name="chevron-down" class="size-4 transition-transform" x-bind:class="mega && 'rotate-180'" />
                            </button>
                        </li>
                        @foreach (array_slice($menu, 1) as $item)
                            <li>
                                <a href="{{ $item['href'] }}" @if ($item['aktif']) aria-current="page" @endif
                                   class="{{ $kelasNav }} {{ $item['aktif'] ? 'text-brand-text' : '' }}">{{ $item['label'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                </nav>

                <div class="flex items-center gap-1 max-md:ml-auto">
                    <x-button href="{{ route('menu') }}" variant="brand" pill class="max-lg:hidden">Pesan sekarang</x-button>

                    {{-- Keranjang: tautan ke /keranjang (berfungsi tanpa JavaScript) yang dengan JavaScript membuka sheet.
                         Badge jumlah hanya tampil bila keranjang berisi (x-cloak saat 0 agar tidak berkedip sebelum Alpine siap).
                         data-target-keranjang: tujuan animasi "terbang ke keranjang" di desktop. --}}
                    <x-button href="{{ route('keranjang') }}" variant="ghost" size="icon" class="relative max-md:hidden" data-target-keranjang
                              aria-label="Keranjang belanja, {{ $cartCount }} item"
                              x-bind:aria-label="'Keranjang belanja, ' + $store.keranjang.jumlah + ' item'"
                              :x-on:click.prevent="$bukaSheet">
                        <x-icon name="shopping-bag" class="size-5" />
                        <span class="absolute top-0.5 right-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-brand px-1 text-[11px] leading-none font-bold text-brand-foreground tabular-nums" aria-hidden="true" data-badge-keranjang x-show="$store.keranjang.jumlah > 0" @if ($cartCount < 1) x-cloak @endif x-text="$store.keranjang.jumlah">{{ $cartCount }}</span>
                        <span data-maskot-keranjang class="pointer-events-none absolute -top-9 left-1/2 w-9 opacity-0" aria-hidden="true"><x-logo jenis="maskot" alt="" class="h-auto w-9" /></span>
                    </x-button>

                    <x-theme-toggle />

                    {{-- Tamu: Masuk. Sudah login: menu akun (termasuk Keluar). --}}
                    <div class="max-md:hidden">
                        @auth
                            <x-menu-akun />
                        @else
                            <x-button href="{{ route('login') }}" variant="outline" pill>Masuk</x-button>
                        @endauth
                    </div>

                    <x-button size="icon" variant="ghost" class="md:hidden" aria-label="Buka menu navigasi" aria-controls="menu-mobile"
                              x-on:click="$dispatch('modal-buka', 'menu-mobile')">
                        <x-icon name="menu" class="size-6" />
                    </x-button>
                </div>
            </div>

            {{-- Mega-menu: ubin kategori bergambar. Tertutup saat Esc, klik di luar, atau kursor keluar. --}}
            <div id="mega-menu" x-cloak x-show="mega" x-transition.opacity.duration.150ms
                 x-on:mouseenter="bukaMega()" x-on:mouseleave="tutupMega()" x-on:click.outside="if (! $refs.tombolMega.contains($event.target)) tutupMega(true)"
                 class="absolute inset-x-0 top-full border-t border-line bg-background shadow-lg max-md:hidden">
                <div class="mx-auto grid max-w-6xl gap-6 px-4 py-6 lg:grid-cols-[1fr_16rem]">
                    <ul class="grid grid-cols-3 gap-3 lg:grid-cols-6" aria-label="Kategori menu">
                        @foreach ($navKategori as $k)
                            <li><x-ubin-kategori :kategori="$k" kecil /></li>
                        @endforeach
                    </ul>
                    <div class="flex flex-col justify-between gap-4 rounded-2xl bg-brand p-5 text-brand-foreground">
                        <p class="text-lg leading-snug font-extrabold">Lapar? Ayam kriyuk siap dalam 15 menit setelah pembayaran diterima.</p>
                        <x-button href="{{ route('menu') }}" variant="kuning" pill>Lihat semua menu <x-icon name="arrow-right" /></x-button>
                    </div>
                </div>
            </div>
        </header>

        <main id="konten" class="max-w-screen flex-1 overflow-x-clip">
            @if ($penuh)
                {{ $slot }}
            @else
                <div class="mx-auto max-w-3xl px-2 py-4">
                    {{ $slot }}
                </div>
            @endif
        </main>

        {{-- Footer multi-kolom; di mobile tiap kolom menjadi accordion. --}}
        <footer class="bg-coklat text-coklat-foreground">
            <div class="mx-auto max-w-6xl px-4 py-10">
                {{-- Logo versi gelap: logo berwarna tidak boleh di atas latar coklat. --}}
                <a href="{{ url('/') }}" aria-label="Kriyuk, ke beranda" class="mb-8 inline-flex rounded-2xl outline-none focus-visible:ring-2 focus-visible:ring-kuning">
                    <x-logo jenis="lengkap" latar="gelap" alt="" class="h-28 w-auto" />
                </a>
                <div class="grid gap-2 md:grid-cols-4 md:gap-8">
                    @foreach ([
                        'Tentang Kriyuk' => [['Menu', url('/menu')], ['Promo', url('/').'#promo'], ['Pengumuman', url('/pengumuman')]],
                        'Layanan' => [['Pesan sekarang', url('/menu')], ['Pesanan saya', route('pesanan.index')], ...(auth()->check() ? [] : [['Daftar akun', route('daftar')]])],
                        'Bantuan' => [['Cara pesan', url('/').'#cara-pesan'], ['Cek status pendaftaran', route('status-pendaftaran')], auth()->check() ? ['Akun saya', route('akun')] : ['Masuk', route('login')]],
                    ] as $judul => $tautan)
                        <div x-data="{ buka: matchMedia('(min-width: 48rem)').matches }" class="border-b border-coklat-foreground/15 md:border-0">
                            <h2>
                                <button type="button" x-on:click="buka = ! buka" x-bind:aria-expanded="buka.toString()"
                                        class="flex min-h-11 w-full items-center justify-between text-left font-bold text-coklat-foreground outline-none focus-visible:ring-2 focus-visible:ring-kuning md:pointer-events-none">
                                    {{ $judul }}
                                    <x-icon name="chevron-down" class="transition-transform md:hidden" x-bind:class="buka && 'rotate-180'" />
                                </button>
                            </h2>
                            <ul class="space-y-1 pb-4 text-sm md:block" x-bind:class="buka ? 'block' : 'hidden md:block'">
                                @foreach ($tautan as [$label, $href])
                                    <li><a href="{{ $href }}" class="inline-flex min-h-11 min-w-11 items-center outline-none hover:text-kuning hover:underline focus-visible:ring-2 focus-visible:ring-kuning">{{ $label }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach

                    <div class="pt-4 text-sm md:pt-0">
                        <h2 class="flex min-h-11 items-center font-bold text-coklat-foreground">Kunjungi kami</h2>
                        <address class="not-italic">Jl. Contoh No. 12, Bandung 40123<br><span class="text-xs text-coklat-foreground/80">Alamat contoh untuk demo</span></address>
                        <p class="mt-2">Setiap hari <span class="font-semibold text-coklat-foreground tabular-nums">10.00 - 22.00</span> WIB</p>
                        {{-- Akun media sosial contoh (proyek demo): tautan menuju situs platformnya. --}}
                        <ul class="mt-4 flex gap-2" aria-label="Media sosial Kriyuk (contoh)">
                            @foreach ([['Instagram', 'camera', 'https://www.instagram.com'], ['YouTube', 'play', 'https://www.youtube.com'], ['WhatsApp', 'message-circle', 'https://www.whatsapp.com']] as [$nama, $ikon, $href])
                                <li>
                                    <a href="{{ $href }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $nama }} Kriyuk (contoh, tab baru)"
                                       class="flex size-11 items-center justify-center rounded-full bg-coklat-foreground/10 outline-none hover:bg-brand hover:text-white focus-visible:ring-2 focus-visible:ring-kuning">
                                        <x-icon :name="$ikon" class="size-5" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                <p class="mt-8 border-t border-coklat-foreground/15 pt-6 text-xs text-coklat-foreground/80">&copy; {{ date('Y') }} Kriyuk. Proyek uji kompetensi LSP. Semua data hanya untuk demo.</p>
            </div>
        </footer>

        {{-- Ruang untuk bar total mobile agar tidak menutupi akhir halaman. --}}
        <div x-cloak x-show="$store.keranjang.jumlah > 0" class="h-16 bg-coklat md:hidden" aria-hidden="true"></div>
    </div>

    {{-- Navigasi bawah, hanya mobile. Keranjang di tengah: tujuan animasi "terbang ke keranjang" di mobile. --}}
    <nav aria-label="Navigasi bawah" class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-background pb-[env(safe-area-inset-bottom)] md:hidden">
        <ul class="mx-auto grid max-w-3xl grid-cols-5">
            @php
                $bawah = [
                    $menu[0],
                    $menu[2],
                    null,
                    $menu[3],
                    auth()->check()
                        ? ['label' => 'Akun', 'href' => route('akun'), 'ikon' => 'user', 'aktif' => request()->is('akun*')]
                        : ['label' => 'Masuk', 'href' => route('login'), 'ikon' => 'user', 'aktif' => request()->is('masuk*')],
                ];
            @endphp
            @foreach ($bawah as $item)
                <li>
                    @if ($item === null)
                        <a href="{{ route('keranjang') }}" @if ($bukaSheet) x-on:click.prevent="{{ $bukaSheet }}" @else aria-current="page" @endif
                           x-bind:aria-label="'Keranjang, ' + $store.keranjang.jumlah + ' item'" aria-label="Keranjang, {{ $cartCount }} item"
                           class="flex h-16 flex-col items-center justify-center gap-0.5 text-[11px] font-semibold outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset">
                            <span class="relative flex size-10 items-center justify-center rounded-full bg-brand text-brand-foreground" data-target-keranjang-mobile>
                                <x-icon name="shopping-bag" class="size-5" />
                                <span class="absolute -top-1 -right-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-kuning px-1 text-[11px] leading-none font-bold text-kuning-foreground tabular-nums" aria-hidden="true" data-badge-keranjang x-show="$store.keranjang.jumlah > 0" @if ($cartCount < 1) x-cloak @endif x-text="$store.keranjang.jumlah">{{ $cartCount }}</span>
                                <span data-maskot-keranjang class="pointer-events-none absolute -top-9 left-1/2 w-9 opacity-0" aria-hidden="true"><x-logo jenis="maskot" alt="" class="h-auto w-9" /></span>
                            </span>
                            <span aria-hidden="true">Keranjang</span>
                        </a>
                    @else
                        {{-- Item aktif: garis merah di atas dan teks merah. --}}
                        <a href="{{ $item['href'] }}" @if ($item['aktif']) aria-current="page" @endif
                           class="relative flex h-16 flex-col items-center justify-center gap-0.5 text-[11px] outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset {{ $item['aktif'] ? 'font-bold text-brand-text before:absolute before:inset-x-4 before:top-0 before:h-1 before:rounded-b-full before:bg-brand' : 'text-muted-foreground' }}">
                            <x-icon :name="$item['ikon']" class="size-5" />
                            {{ $item['label'] }}
                        </a>
                    @endif
                </li>
            @endforeach
        </ul>
    </nav>

    {{-- Menu layar penuh (mobile): <dialog> bawaan, jadi fokus terkunci, Esc menutup, dan halaman di belakangnya tidak ter-scroll. --}}
    <dialog id="menu-mobile" x-data aria-label="Menu navigasi"
            x-on:modal-buka.window="if ($event.detail === 'menu-mobile') $el.showModal()"
            x-on:modal-tutup.window="if ($event.detail === 'menu-mobile') $el.close()"
            class="menu-mobile fixed inset-0 m-0 ml-auto h-dvh max-h-none w-full max-w-sm flex-col bg-background p-0 text-foreground backdrop:bg-black/50 open:flex">
        <div class="flex h-16 shrink-0 items-center justify-between px-4">
            <x-wordmark />
            <x-button size="icon" variant="ghost" aria-label="Tutup menu navigasi" x-on:click="$el.closest('dialog').close()">
                <x-icon name="x" class="size-6" />
            </x-button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto px-4">
            <nav aria-label="Navigasi utama">
                <ol class="divide-y divide-line">
                    @foreach ($menu as $i => $item)
                        <li>
                            <a href="{{ $item['href'] }}" x-on:click="$el.closest('dialog').close()" @if ($item['aktif']) aria-current="page" @endif
                               class="flex min-h-16 items-center gap-4 text-2xl font-extrabold tracking-tight outline-none focus-visible:ring-2 focus-visible:ring-ring {{ $item['aktif'] ? 'text-brand-text' : '' }}">
                                <span class="w-8 text-base font-bold text-muted-foreground tabular-nums">{{ sprintf('%02d', $i + 1) }}</span>
                                {{ $item['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ol>
            </nav>

            <h2 class="mt-6 text-sm font-bold text-muted-foreground">Kategori</h2>
            <ul class="mt-2 flex flex-wrap gap-2">
                @foreach ($navKategori as $k)
                    <li><a href="{{ route('menu', ['kategori' => $k->slug]) }}" class="inline-flex min-h-11 items-center rounded-full bg-krem px-4 text-sm font-semibold outline-none focus-visible:ring-2 focus-visible:ring-ring">{{ $k->nama }}</a></li>
                @endforeach
            </ul>

            <div class="mt-6 pb-4">
                @auth
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-button type="submit" variant="outline" pill class="w-full"><x-icon name="log-out" /> Keluar ({{ auth()->user()->name }})</x-button>
                    </form>
                @else
                    <x-button href="{{ route('daftar') }}" variant="outline" pill class="w-full">Daftar akun baru</x-button>
                @endauth
            </div>
        </div>

        <div class="shrink-0 border-t border-line p-4 pb-[calc(1rem+env(safe-area-inset-bottom))]">
            <x-button href="{{ route('menu') }}" variant="brand" pill size="lg" class="w-full">Pesan sekarang</x-button>
        </div>
    </dialog>

    {{-- Bar total (mobile): meluncur naik saat keranjang terisi; tidak tampil di halaman keranjang dan checkout. --}}
    @unless (request()->routeIs('keranjang', 'checkout'))
        <div x-cloak x-show="$store.keranjang.jumlah > 0"
             x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-full opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
             x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="translate-y-full opacity-0"
             class="fixed inset-x-3 bottom-[calc(4.5rem+env(safe-area-inset-bottom))] z-30 md:hidden">
            <button type="button" x-on:click="$dispatch('modal-buka', 'keranjang')"
                    class="flex min-h-14 w-full items-center justify-between gap-3 rounded-full bg-brand px-5 text-brand-foreground shadow-lg outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2">
                <span class="text-sm font-semibold"><span class="tabular-nums" x-text="$store.keranjang.jumlah"></span> porsi di keranjang</span>
                <span class="inline-flex items-center gap-2 font-extrabold tabular-nums"><span x-text="$store.keranjang.totalFormat"></span> <x-icon name="arrow-right" /></span>
            </button>
        </div>
    @endunless

    {{-- Konfirmasi hapus menu dari keranjang (tombol tempat sampah di sheet dan halaman keranjang). --}}
    <x-modal name="hapus-item-keranjang" confirm tone="destructive" title="Hapus menu dari keranjang?" confirm-label="Ya, hapus" cancel-label="Batal">
        <p>Menu <strong x-text="$store.keranjang.calonHapus?.nama"></strong> akan dikeluarkan dari keranjangmu. Kamu masih bisa mengurungkannya dari notifikasi selama 5 detik.</p>
    </x-modal>
    <div x-data hidden x-on:modal-lanjut.window="if ($event.detail === 'hapus-item-keranjang' && $store.keranjang.calonHapus) $store.keranjang.hapus($store.keranjang.calonHapus.id)"></div>

    {{-- Sheet keranjang: dibuka dari tombol keranjang (kanan di desktop, bawah di mobile). --}}
    <x-sheet name="keranjang" title="Keranjang belanja">
        <x-keranjang-daftar />

        <x-slot:footer>
            <x-keranjang-total>
                <x-button href="{{ route('keranjang') }}" variant="outline" class="w-full">Buka halaman keranjang</x-button>
            </x-keranjang-total>
        </x-slot:footer>
    </x-sheet>

    <x-toast />
</body>
</html>
