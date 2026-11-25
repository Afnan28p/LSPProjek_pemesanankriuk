@php
    use Illuminate\Support\Js;

    // Tautan yang mempertahankan filter lain. Nilai bawaan (urutan populer) tidak ditulis agar URL tetap pendek.
    $tautan = fn (array $ganti = []) => route('menu', array_filter(array_merge([
        'kategori' => $kategoriAktif?->slug,
        'q' => $cari !== '' ? $cari : null,
        'urutan' => $urutan !== 'populer' ? $urutan : null,
    ], $ganti)));

    // Data satu menu untuk modal detail. Dibuat di PHP karena directive Blade (@js) tidak diproses di atribut komponen.
    $buka = fn ($m) => 'm = '.Js::from([
        'id' => $m->id,
        'nama' => $m->nama,
        'kategori' => $m->kategori->nama,
        'deskripsi' => $m->deskripsi,
        'harga' => rupiah($m->harga),
        'gambar' => $m->gambar_url,
        'populer' => $m->populer,
        'tersedia' => $m->tersedia,
    ])."; \$dispatch('modal-buka', 'detail-menu')";

    $opsiUrutan = ['populer' => 'Terpopuler', 'termurah' => 'Harga termurah', 'termahal' => 'Harga termahal'];
@endphp

<x-layouts.app title="Menu">
    <div x-data="{
            m: { id: null, nama: '', kategori: '', deskripsi: '', harga: '', gambar: null, populer: false, tersedia: true },
            inisial(n) { return n.split(' ').filter(Boolean).slice(0, 2).map((k) => k[0].toUpperCase()).join('') },
         }">

        {{-- Judul dan pencarian --}}
        <section aria-labelledby="judul-menu" class="screen-line-top screen-line-bottom border-x border-x-line">
            <div class="p-4 md:p-6">
                <h1 id="judul-menu" class="text-3xl font-semibold tracking-tight">Menu Kriuk</h1>
                <p class="mt-1 text-muted-foreground">Pilih ayam, burger, paket hemat, rice bowl, minuman, dan dessert.</p>

                <form method="GET" action="{{ route('menu') }}" role="search" class="mt-5 grid gap-2 sm:grid-cols-[1fr_auto_auto]">
                    @if ($kategoriAktif)
                        <input type="hidden" name="kategori" value="{{ $kategoriAktif->slug }}">
                    @endif

                    <div class="relative">
                        <label for="cari" class="sr-only">Cari nama menu</label>
                        <x-icon name="search" class="pointer-events-none absolute top-1/2 left-2.5 -translate-y-1/2 text-muted-foreground" />
                        <x-input id="cari" name="q" value="{{ $cari }}" placeholder="Cari nama menu" class="pl-8" />
                    </div>

                    <div>
                        <label for="urutan" class="sr-only">Urutkan</label>
                        <x-select id="urutan" name="urutan" x-on:change="$el.form.requestSubmit()">
                            @foreach ($opsiUrutan as $nilai => $label)
                                <option value="{{ $nilai }}" @selected($urutan === $nilai)>{{ $label }}</option>
                            @endforeach
                        </x-select>
                    </div>

                    <x-button type="submit" variant="outline">Cari</x-button>
                </form>
            </div>
        </section>

        {{-- Filter kategori --}}
        <section aria-labelledby="judul-filter" class="screen-line-bottom border-x border-x-line">
            <h2 id="judul-filter" class="sr-only">Filter kategori</h2>
            <ul class="flex gap-2 overflow-x-auto p-4 [scrollbar-width:thin]">
                <li class="shrink-0">
                    <a href="{{ $tautan(['kategori' => null]) }}" @if (! $kategoriAktif) aria-current="page" @endif
                       class="inline-flex h-10 items-center rounded-lg border px-3 text-sm whitespace-nowrap outline-none focus-visible:ring-2 focus-visible:ring-ring {{ ! $kategoriAktif ? 'border-foreground bg-foreground font-medium text-background' : 'border-border bg-background hover:bg-muted' }}">Semua menu</a>
                </li>
                @foreach ($kategori as $k)
                    <li class="shrink-0">
                        <a href="{{ $tautan(['kategori' => $k->slug]) }}" @if ($kategoriAktif?->is($k)) aria-current="page" @endif
                           class="inline-flex h-10 items-center rounded-lg border px-3 text-sm whitespace-nowrap outline-none focus-visible:ring-2 focus-visible:ring-ring {{ $kategoriAktif?->is($k) ? 'border-foreground bg-foreground font-medium text-background' : 'border-border bg-background hover:bg-muted' }}">{{ $k->nama }}</a>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- Hasil --}}
        <section aria-labelledby="judul-hasil" class="screen-line-bottom border-x border-x-line">
            <div class="p-4 md:p-6">
                <h2 id="judul-hasil" class="sr-only">Daftar menu</h2>

                {{-- aria-live: pembaca layar mengumumkan jumlah hasil setelah filter berubah. --}}
                <p class="mb-4 flex flex-wrap items-center gap-x-2 text-sm text-muted-foreground" role="status">
                    <span><span class="font-medium text-foreground tabular-nums">{{ $menu->total() }}</span> menu ditemukan
                        @if ($kategoriAktif) di {{ $kategoriAktif->nama }} @endif
                        @if ($cari !== '') untuk &ldquo;{{ $cari }}&rdquo; @endif
                    </span>
                    @if ($adaFilter)
                        <a href="{{ route('menu', array_filter(['urutan' => $urutan !== 'populer' ? $urutan : null])) }}" class="link-underline text-foreground">Hapus filter</a>
                    @endif
                </p>

                @if ($menu->isEmpty())
                    @if ($adaFilter)
                        <x-empty-state title="Tidak ada menu yang cocok" description="Coba kata kunci lain atau pilih kategori yang berbeda." icon="search-x">
                            <x-button href="{{ route('menu') }}" variant="outline">Lihat semua menu</x-button>
                        </x-empty-state>
                    @else
                        <x-empty-state title="Menu belum tersedia" description="Admin sedang menyiapkan daftar menu. Silakan kembali lagi nanti." icon="utensils" />
                    @endif
                @else
                    <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach ($menu as $item)
                            <li class="relative flex flex-col rounded-xl border border-border bg-card p-2 text-card-foreground has-focus-within:ring-2 has-focus-within:ring-ring">
                                {{-- Foto 4:3. Menu habis: foto diredupkan (teks tetap terbaca). --}}
                                <div class="relative">
                                    @if ($item->gambar_url)
                                        <img src="{{ $item->gambar_url }}" alt="{{ $item->nama }}" loading="lazy" width="400" height="300"
                                             class="aspect-[4/3] w-full rounded-lg border border-line object-cover {{ $item->tersedia ? '' : 'opacity-40 grayscale' }}">
                                    @else
                                        <x-image-placeholder :name="$item->nama" class="{{ $item->tersedia ? '' : 'opacity-40' }}" />
                                    @endif

                                    <div class="absolute top-1.5 left-1.5 flex flex-wrap gap-1">
                                        @if ($item->populer)
                                            <x-badge tone="brand">Populer</x-badge>
                                        @endif
                                        @unless ($item->tersedia)
                                            <x-badge tone="neutral" class="bg-background">Habis</x-badge>
                                        @endunless
                                    </div>
                                </div>

                                <div class="flex flex-1 flex-col gap-1 px-1 pt-3 pb-1">
                                    <p class="text-xs text-muted-foreground">{{ $item->kategori->nama }}</p>

                                    {{-- Satu elemen fokus per kartu: ::after memperluas area klik judul ke seluruh kartu untuk membuka detail.
                                         Tombol "Tambah" diberi relative z-10 agar tetap bisa diklik sendiri. --}}
                                    <h3 class="text-sm font-medium break-words">
                                        <button type="button" x-on:click="{{ $buka($item) }}"
                                                class="text-left outline-none after:absolute after:inset-0 after:rounded-xl hover:underline {{ $item->tersedia ? '' : 'text-muted-foreground' }}">{{ $item->nama }}<span class="sr-only">, lihat detail</span></button>
                                    </h3>

                                    <p class="line-clamp-2 text-xs text-muted-foreground">{{ $item->deskripsi }}</p>

                                    <div class="mt-auto flex flex-wrap items-center justify-between gap-2 pt-2">
                                        <x-price :value="$item->harga" class="text-sm" />

                                        {{-- Belum ada di keranjang: tombol Tambah. Tanpa JavaScript ini form POST biasa yang kembali ke halaman ini;
                                             dengan JavaScript, pengiriman dicegah dan dilakukan lewat fetch (tanpa memuat ulang halaman). --}}
                                        <form method="POST" action="{{ route('keranjang.tambah') }}" class="relative z-10"
                                              x-show="$store.keranjang.qty({{ $item->id }}) === 0"
                                              x-on:submit.prevent="$store.keranjang.tambahSekali({{ $item->id }})">
                                            @csrf
                                            <input type="hidden" name="menu_id" value="{{ $item->id }}">
                                            <x-button type="submit" size="sm" variant="outline"
                                                      data-aksi="tambah-keranjang" data-menu-id="{{ $item->id }}" data-menu-nama="{{ $item->nama }}" data-menu-harga="{{ $item->harga }}"
                                                      aria-label="Tambah {{ $item->nama }} ke keranjang" :disabled="! $item->tersedia">Tambah</x-button>
                                        </form>

                                        {{-- Sudah di keranjang: berubah menjadi stepper. "-" pada jumlah 1 menghapus dari keranjang. --}}
                                        <div class="relative z-10" x-cloak x-show="$store.keranjang.qty({{ $item->id }}) > 0">
                                            <x-stepper jumlah="$store.keranjang.qty({{ $item->id }})"
                                                       kurang="$store.keranjang.kurangi({{ $item->id }})"
                                                       tambah="$store.keranjang.naikkan({{ $item->id }})"
                                                       nama="{{ $item->nama }}" />
                                        </div>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-6">{{ $menu->links() }}</div>
                @endif
            </div>
        </section>

        {{-- Detail menu: satu modal dipakai bersama, isinya diambil dari state Alpine (m). --}}
        <x-modal name="detail-menu" title="Detail menu">
            <div class="grid gap-4">
                <template x-if="m.gambar">
                    <img x-bind:src="m.gambar" x-bind:alt="m.nama" class="aspect-[4/3] w-full rounded-lg border border-line object-cover">
                </template>
                <template x-if="! m.gambar">
                    <div role="img" x-bind:aria-label="'Foto ' + m.nama + ' belum tersedia'" class="diagonal-stripes flex aspect-[4/3] items-center justify-center rounded-lg border border-line bg-surface">
                        <span class="font-mono text-2xl font-medium tracking-widest text-muted-foreground" aria-hidden="true" x-text="inisial(m.nama)"></span>
                    </div>
                </template>

                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="text-xs text-muted-foreground" x-text="m.kategori"></p>
                        <x-badge tone="brand" x-show="m.populer" x-cloak>Populer</x-badge>
                        <x-badge tone="neutral" x-show="! m.tersedia" x-cloak>Habis</x-badge>
                    </div>
                    <h3 class="mt-1 text-lg font-medium" x-text="m.nama"></h3>
                    <p class="mt-2 text-sm whitespace-pre-line" x-text="m.deskripsi"></p>
                </div>

                <div class="flex items-center justify-between gap-3 border-t border-line pt-4">
                    <span class="font-mono text-lg font-medium tabular-nums" x-text="m.harga"></span>
                    <x-button variant="brand" data-aksi="tambah-keranjang" x-bind:data-menu-id="m.id" x-bind:disabled="! m.tersedia"
                              x-on:click="$store.keranjang.tambah(m.id); $dispatch('modal-tutup', 'detail-menu')">Tambah ke keranjang</x-button>
                </div>
            </div>
        </x-modal>
    </div>
</x-layouts.app>
