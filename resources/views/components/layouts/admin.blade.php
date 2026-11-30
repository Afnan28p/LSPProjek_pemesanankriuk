@props(['title' => null, 'badges' => [], 'admin' => 'Admin Kriyuk'])

@php
    // Jumlah badge: akun, pesanan, dan pembayaran menunggu diisi view composer (AppServiceProvider) di semua halaman admin;
    // prop $badges dari pemanggil menimpa nilai itu. key dipakai untuk mencocokkan, misalnya ['akun' => 2, 'pesanan' => 5].
    $badgeSemua = array_merge($menunggu ?? ['akun' => 0, 'pesanan' => 0, 'pembayaran' => 0], $badges);
    // Badge yang diperbarui polling lewat store Alpine "menunggu". Halaman uji desain (yang mengirim $badges sendiri) tidak dipoling.
    $berhubungan = ['akun', 'pesanan', 'pembayaran'];
    $pantau = auth()->check() && $badges === [];
    $menu = [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => route('admin.dashboard'), 'ikon' => 'layout-dashboard', 'aktif' => request()->is('admin')],
        ['key' => 'akun', 'label' => 'Akun', 'href' => route('admin.akun.index'), 'ikon' => 'users', 'aktif' => request()->is('admin/akun*')],
        ['key' => 'pesanan', 'label' => 'Pesanan', 'href' => url('/admin/pesanan'), 'ikon' => 'receipt-text', 'aktif' => request()->is('admin/pesanan*')],
        ['key' => 'pembayaran', 'label' => 'Pembayaran', 'href' => url('/admin/pembayaran'), 'ikon' => 'credit-card', 'aktif' => request()->is('admin/pembayaran*')],
        ['key' => 'menu', 'label' => 'Menu', 'href' => route('admin.menu.index'), 'ikon' => 'utensils', 'aktif' => request()->is('admin/menu*')],
        ['key' => 'pengumuman', 'label' => 'Pengumuman', 'href' => url('/admin/pengumuman'), 'ikon' => 'megaphone', 'aktif' => request()->is('admin/pengumuman*')],
        ['key' => 'kesehatan', 'label' => 'Kesehatan sistem', 'href' => route('admin.kesehatan'), 'ikon' => 'activity', 'aktif' => request()->is('admin/kesehatan*')],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title ? $title.' (Admin)' : 'Admin'])
</head>
{{-- menu: panel menu admin di ponsel, turun tepat di bawah header dan ikut menempel saat halaman di-scroll.
     atas = posisi bawah header saat ini (header bisa berada di bawah banner alert), diperbarui saat dibuka dan saat scroll. --}}
<body class="bg-background font-sans"
      x-data="{ menu: false, atas: 56,
                aturAtas() { this.atas = Math.max(0, this.$refs.kepala.getBoundingClientRect().bottom) },
                bukaTutup() { this.aturAtas(); this.menu = ! this.menu },
                tutupMenu() { this.menu = false; this.$nextTick(() => this.$refs.tombolMenu?.focus()) } }"
      x-on:scroll.window.passive="menu && aturAtas()" x-on:resize.window="menu && aturAtas()"
      x-on:keydown.escape="if (menu) tutupMenu()"
      x-init="$store.menunggu.isi(@js($badgeSemua))">
    {{-- Banner alert: tampil di semua halaman admin bila ada error serius dalam 24 jam terakhir (dari berkas alert.log). --}}
    @if (($jumlahGalat ?? 0) > 0)
        <div role="alert" class="bg-destructive px-4 py-2 text-center text-sm font-medium text-white">
            Terjadi <span class="font-mono tabular-nums">{{ $jumlahGalat }}</span> error dalam 24 jam terakhir &ndash;
            <a href="{{ route('admin.kesehatan') }}" class="inline-flex min-h-11 items-center underline underline-offset-2 hover:no-underline focus-visible:ring-2 focus-visible:ring-white">lihat Kesehatan sistem</a>
        </div>
    @endif

    <a href="#konten" class="sr-only z-[70] rounded-lg bg-primary px-3 py-2 text-sm text-primary-foreground focus:not-sr-only focus:fixed focus:top-2 focus:left-2">Lewati ke konten</a>

    {{-- Mobile: header, lalu sidebar (bisa dilipat), lalu konten. Desktop (md+): sidebar di kolom kiri, header dan konten di kolom kanan. --}}
    <div class="min-h-dvh md:grid md:grid-cols-[15rem_minmax(0,1fr)] md:grid-rows-[auto_1fr]">

        <header x-ref="kepala" class="sticky top-0 z-30 flex h-14 items-center gap-2 border-b border-line bg-background px-3 md:col-start-2 md:row-start-1 md:px-6">
            <x-button size="icon" variant="ghost" class="md:hidden" aria-label="Buka menu admin" aria-controls="sidebar-admin"
                      x-ref="tombolMenu" x-on:click="bukaTutup()" x-bind:aria-expanded="menu.toString()">
                <x-icon name="menu" x-show="! menu" />
                <x-icon name="x" x-show="menu" x-cloak />
            </x-button>

            <x-wordmark href="{{ url('/admin') }}" class="md:hidden" />
            {{-- Penanda area admin di ponsel (di desktop penanda yang sama ada di sidebar). --}}
            <span class="rounded-full border border-border bg-muted px-2 py-0.5 text-[11px] font-semibold text-foreground md:hidden">admin</span>
            <p class="text-sm font-medium max-md:hidden">{{ $title ?? 'Admin' }}</p>

            <div class="flex-1"></div>

            {{-- Nama admin diambil dari akun yang sedang login ($admin hanya cadangan untuk halaman uji desain). --}}
            <span class="flex items-center gap-1.5 text-sm text-muted-foreground max-sm:hidden">
                <x-icon name="user" />
                {{ auth()->user()?->name ?? $admin }}
            </span>
            <x-theme-toggle />

            @auth
                {{-- Keluar lewat form POST, bukan tautan. --}}
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-button type="submit" variant="outline" size="sm"><x-icon name="log-out" />Keluar</x-button>
                </form>
            @else
                <x-button variant="outline" size="sm"><x-icon name="log-out" />Keluar</x-button>
            @endauth
        </header>

        <aside id="sidebar-admin" aria-label="Menu admin"
               class="flex-col bg-coklat text-coklat-foreground shadow-lg max-md:fixed max-md:inset-x-0 max-md:z-30 max-md:hidden max-md:overflow-y-auto md:sticky md:shadow-none md:top-0 md:col-start-1 md:row-span-2 md:row-start-1 md:flex md:h-dvh md:self-start md:overflow-y-auto"
               x-bind:class="menu && 'max-md:flex!'"
               x-bind:style="menu ? `top: ${atas}px; max-height: calc(100dvh - ${atas}px)` : ''"
               x-on:click.outside="if (menu && ! $refs.tombolMenu.contains($event.target)) menu = false">
            {{-- Sidebar coklat: wordmark putih (logo berwarna tidak boleh di atas coklat). Di ponsel sidebar menjadi panel yang
                 turun di bawah header (fixed), jadi tetap terlihat dan ikut menempel walau halaman di-scroll. --}}
            <div class="hidden h-14 items-center gap-2 border-b border-coklat-foreground/15 px-4 md:flex">
                <x-wordmark href="{{ url('/admin') }}" latar="gelap" class="[&_img]:md:h-7" />
                <span class="rounded-full bg-coklat-foreground/15 px-2 py-0.5 text-[11px] font-semibold">admin</span>
            </div>

            <nav aria-label="Navigasi admin" class="p-2">
                <ul class="space-y-0.5">
                    @foreach ($menu as $item)
                        @php $jumlah = (int) ($badgeSemua[$item['key']] ?? 0); @endphp
                        <li>
                            <a href="{{ $item['href'] }}" @if ($item['aktif']) aria-current="page" @endif
                               class="flex min-h-11 items-center gap-2.5 rounded-xl px-2.5 py-2 text-sm outline-none hover:bg-coklat-foreground/10 focus-visible:ring-2 focus-visible:ring-kuning {{ $item['aktif'] ? 'bg-coklat-foreground/15 font-bold text-coklat-foreground before:mr-0.5 before:h-5 before:w-1 before:rounded-full before:bg-kuning' : 'text-coklat-foreground/85 hover:text-coklat-foreground' }}">
                                <x-icon :name="$item['ikon']" />
                                <span class="flex-1">{{ $item['label'] }}</span>
                                @if ($pantau && in_array($item['key'], $berhubungan, true))
                                    {{-- Angka dari store Alpine (diperbarui polling); nilai dari server tampil dulu dan tanpa JavaScript. --}}
                                    <x-badge tone="brand" class="font-mono tabular-nums" x-show="$store.menunggu.{{ $item['key'] }} > 0" :x-cloak="$jumlah === 0">
                                        <span x-text="$store.menunggu.{{ $item['key'] }}">{{ $jumlah }}</span><span class="sr-only"> menunggu</span>
                                    </x-badge>
                                @elseif ($jumlah > 0)
                                    <x-badge tone="brand" class="font-mono tabular-nums">{{ $jumlah }}<span class="sr-only"> menunggu</span></x-badge>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        </aside>

        <main id="konten" class="min-w-0 p-4 md:col-start-2 md:row-start-2 md:p-6">
            {{ $slot }}
        </main>
    </div>

    @if ($pantau)
        <div x-data="pantauAdmin(@js(['url' => route('admin.menunggu')]))" x-on:visibilitychange.document="kembaliTerlihat()" hidden></div>
    @endif

    <x-toast />
</body>
</html>
