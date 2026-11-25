@props(['title' => null, 'cartCount' => null])

@php
    // Keadaan keranjang dari server (satu query, objek Keranjang dipakai bersama selama permintaan ini).
    // Dikirim ke store Alpine lewat x-init di <body>, dan jumlahnya ikut dirender di badge agar benar tanpa JavaScript.
    $ringkasan = app(\App\Support\Keranjang::class)->ringkasan();
    $cartCount ??= $ringkasan['jumlah'];

    // Di halaman /keranjang tombol keranjang di header cukup menautkan ke halaman itu; di halaman lain membuka sheet.
    $bukaSheet = request()->routeIs('keranjang') ? null : "\$dispatch('modal-buka', 'keranjang')";

    // Menu utama; dipakai oleh navigasi header (desktop) dan navigasi bawah (mobile).
    $menu = [
        ['label' => 'Menu', 'href' => url('/menu'), 'ikon' => 'utensils', 'aktif' => request()->is('menu*')],
        ['label' => 'Pengumuman', 'href' => url('/pengumuman'), 'ikon' => 'megaphone', 'aktif' => request()->is('pengumuman*')],
        ['label' => 'Pesanan saya', 'href' => route('pesanan.index'), 'ikon' => 'receipt-text', 'aktif' => request()->is('pesanan*')],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title])
</head>
{{-- x-data di <body>: membuat seluruh halaman menjadi area Alpine, jadi x-on:click="$dispatch('modal-buka', ...)" dan sejenisnya bisa dipakai di mana saja. --}}
<body class="bg-background font-sans" x-data x-init="$store.keranjang.isi({{ \Illuminate\Support\Js::from($ringkasan) }})">
    <a href="#konten" class="sr-only z-[70] rounded-lg bg-primary px-3 py-2 text-sm text-primary-foreground focus:not-sr-only focus:fixed focus:top-2 focus:left-2">Lewati ke konten</a>

    {{-- pb pada mobile: ruang untuk navigasi bawah yang menempel di dasar layar. --}}
    <div class="relative isolate flex min-h-dvh flex-col pb-[calc(3.5rem+env(safe-area-inset-bottom))] md:pb-0">

        {{-- Header: menempel di atas; kolom tengah ber-border-x dengan garis screen-line di atas dan bawah. --}}
        <header class="sticky top-0 z-40 h-14 max-w-screen overflow-x-clip bg-background px-2 pt-1">
            <div class="screen-line-top screen-line-bottom mx-auto flex h-full max-w-3xl items-center gap-2 border-x border-line pr-2 pl-4 sm:gap-3">
                <x-wordmark />

                <div class="flex-1"></div>

                <nav aria-label="Navigasi utama" class="max-md:hidden">
                    <ul class="flex items-center gap-1">
                        @foreach ($menu as $item)
                            <li>
                                <a href="{{ $item['href'] }}" @if ($item['aktif']) aria-current="page" @endif
                                   class="inline-flex min-h-10 items-center rounded-lg px-2.5 text-sm outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring {{ $item['aktif'] ? 'font-medium text-foreground' : 'text-muted-foreground hover:text-foreground' }}">{{ $item['label'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                </nav>

                <span class="h-5 w-px bg-line max-md:hidden" aria-hidden="true"></span>

                <div class="flex items-center gap-1">
                    {{-- Keranjang: tautan ke /keranjang (berfungsi tanpa JavaScript) yang dengan JavaScript membuka sheet.
                         Angka di badge diperbarui store Alpine; nilai awalnya dari server. --}}
                    <x-button href="{{ route('keranjang') }}" variant="ghost" size="icon" class="relative"
                              aria-label="Keranjang belanja, {{ $cartCount }} item"
                              x-bind:aria-label="'Keranjang belanja, ' + $store.keranjang.jumlah + ' item'"
                              :x-on:click.prevent="$bukaSheet">
                        <x-icon name="shopping-bag" />
                        <span class="absolute -top-0.5 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-md bg-brand px-1 font-mono text-[10px] leading-none font-medium text-brand-foreground tabular-nums" aria-hidden="true" x-text="$store.keranjang.jumlah">{{ $cartCount }}</span>
                    </x-button>

                    <x-theme-toggle />

                    {{-- Tamu: tombol Masuk dan Daftar. Sudah login: nama dan menu akun (termasuk Keluar). --}}
                    @auth
                        <x-menu-akun />
                    @else
                        <x-button href="{{ route('login') }}" variant="ghost" size="sm">Masuk</x-button>
                        <x-button href="{{ route('daftar') }}" size="sm" class="max-sm:hidden">Daftar</x-button>
                    @endauth
                </div>
            </div>
        </header>

        <main id="konten" class="max-w-screen flex-1 overflow-x-clip px-2">
            <div class="mx-auto max-w-3xl">
                {{ $slot }}
            </div>
        </main>

        <footer class="max-w-screen overflow-x-clip px-2">
            <div class="screen-line-top mx-auto max-w-3xl border-x border-line px-4 py-8">
                <div class="grid gap-6 text-sm sm:grid-cols-3">
                    <div>
                        <x-wordmark />
                        <p class="mt-2 text-muted-foreground">Ayam goreng kriuk yang dipesan dari meja atau dari rumah.</p>
                    </div>
                    <div>
                        <h2 class="font-medium">Alamat</h2>
                        <address class="mt-2 text-muted-foreground not-italic">
                            Jl. Contoh No. 12<br>
                            Bandung 40123<br>
                            <span class="text-xs">Alamat contoh untuk demo</span>
                        </address>
                    </div>
                    <div>
                        <h2 class="font-medium">Jam buka</h2>
                        <p class="mt-2 text-muted-foreground">Setiap hari<br><span class="font-mono tabular-nums">10.00 - 22.00</span> WIB</p>
                    </div>
                </div>
            </div>
            <div class="screen-line-top screen-line-bottom mx-auto flex max-w-3xl flex-wrap items-center justify-between gap-x-4 gap-y-2 border-x border-line px-4 py-3 text-xs text-muted-foreground">
                <p>&copy; {{ date('Y') }} Kriuk. Proyek uji kompetensi LSP.</p>
                <nav aria-label="Tautan footer">
                    <ul class="flex gap-4">
                        <li><a href="{{ url('/menu') }}" class="link-underline">Menu</a></li>
                        <li><a href="{{ url('/pengumuman') }}" class="link-underline">Pengumuman</a></li>
                        @guest
                            <li><a href="{{ route('login') }}" class="link-underline">Masuk</a></li>
                        @endguest
                    </ul>
                </nav>
            </div>
        </footer>
    </div>

    {{-- Navigasi bawah, hanya mobile. Tombol keranjang sudah ada di header, jadi 4 tujuan saja. --}}
    <nav aria-label="Navigasi bawah" class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-background pb-[env(safe-area-inset-bottom)] md:hidden">
        <ul class="mx-auto grid max-w-3xl grid-cols-4">
            {{-- Item keempat: "Masuk" untuk tamu, "Akun" untuk pengguna yang sudah login (Keluar ada di menu akun header). --}}
            @foreach ([...$menu, auth()->check()
                ? ['label' => 'Akun', 'href' => route('akun'), 'ikon' => 'user', 'aktif' => request()->is('akun*')]
                : ['label' => 'Masuk', 'href' => route('login'), 'ikon' => 'user', 'aktif' => request()->is('masuk*')]] as $item)
                <li>
                    <a href="{{ $item['href'] }}" @if ($item['aktif']) aria-current="page" @endif
                       class="flex h-14 flex-col items-center justify-center gap-0.5 text-[11px] outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset {{ $item['aktif'] ? 'font-medium text-foreground' : 'text-muted-foreground' }}">
                        <x-icon :name="$item['ikon']" class="size-5" />
                        {{ $item['label'] }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    {{-- Sheet keranjang: dibuka dari tombol keranjang di header (kanan di desktop, bawah di mobile). --}}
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
