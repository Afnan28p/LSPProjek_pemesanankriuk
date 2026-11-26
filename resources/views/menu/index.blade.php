@php
    use Illuminate\Support\Js;

    // Tautan yang mempertahankan filter lain. Nilai bawaan (urutan populer) tidak ditulis agar URL tetap pendek.
    $tautan = fn (array $ganti = []) => route('menu', array_filter(array_merge([
        'kategori' => $kategoriAktif?->slug,
        'q' => $cari !== '' ? $cari : null,
        'urutan' => $urutan !== 'populer' ? $urutan : null,
    ], $ganti)));

    // Data satu menu untuk popup detail. Dibuat di PHP karena directive Blade (@js) tidak diproses di atribut komponen.
    $buka = fn ($m) => 'm = '.Js::from([
        'id' => $m->id,
        'nama' => $m->nama,
        'kategori' => $m->kategori->nama,
        'deskripsi' => $m->deskripsi,
        'harga' => rupiah($m->harga),
        'hargaAngka' => $m->harga,
        'gambar' => $m->gambar_url,
        'populer' => $m->populer,
        'tersedia' => $m->tersedia,
    ])."; jumlah = 1; keadaan = 'siap'; \$dispatch('modal-buka', 'detail-menu')";

    $opsiUrutan = ['populer' => 'Terpopuler', 'termurah' => 'Harga termurah', 'termahal' => 'Harga termahal'];

    $kelasChip = 'inline-flex h-11 items-center rounded-full px-5 text-sm font-bold whitespace-nowrap outline-none focus-visible:ring-2 focus-visible:ring-ring';
@endphp

<x-layouts.app title="Menu" penuh>
    <div x-data="{
            m: { id: null, nama: '', kategori: '', deskripsi: '', harga: '', hargaAngka: 0, gambar: null, populer: false, tersedia: true },
            jumlah: 1,
            keadaan: 'siap',
            inisial(n) { return n.split(' ').filter(Boolean).slice(0, 2).map((k) => k[0].toUpperCase()).join('') },
            {{-- Total di popup hanya tampilan; total yang berlaku dihitung server dari harga di database. --}}
            get totalFormat() { return 'Rp ' + (this.m.hargaAngka * this.jumlah).toLocaleString('id-ID') },
            async tambahDetail() {
                this.keadaan = 'memuat';
                const ok = await $store.keranjang.tambah(this.m.id, this.jumlah, this.$refs.fotoDetail);
                if (! ok) { this.keadaan = 'siap'; return }
                this.keadaan = 'selesai';
                setTimeout(() => { this.$dispatch('modal-tutup', 'detail-menu'); this.keadaan = 'siap' }, 900);
            },
         }">

        {{-- Judul dan pencarian --}}
        <section aria-labelledby="judul-menu" class="bg-krem">
            <div class="mx-auto max-w-6xl px-4 py-8 md:py-10">
                <h1 id="judul-menu" class="judul-besar">Menu Kriyuk</h1>
                <p class="mt-2 text-lg text-muted-foreground">Pilih ayam, burger, paket hemat, rice bowl, minuman, dan dessert.</p>

                <form method="GET" action="{{ route('menu') }}" role="search" class="mt-6 grid gap-2 sm:grid-cols-[1fr_auto_auto]">
                    @if ($kategoriAktif)
                        <input type="hidden" name="kategori" value="{{ $kategoriAktif->slug }}">
                    @endif

                    <div class="relative">
                        <label for="cari" class="sr-only">Cari nama menu</label>
                        <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-muted-foreground" />
                        <x-input id="cari" name="q" value="{{ $cari }}" placeholder="Cari nama menu" class="rounded-full bg-background pl-10" />
                    </div>

                    <div>
                        <label for="urutan" class="sr-only">Urutkan</label>
                        <x-select id="urutan" name="urutan" class="rounded-full bg-background" x-on:change="$el.form.requestSubmit()">
                            @foreach ($opsiUrutan as $nilai => $label)
                                <option value="{{ $nilai }}" @selected($urutan === $nilai)>{{ $label }}</option>
                            @endforeach
                        </x-select>
                    </div>

                    <x-button type="submit" variant="brand" pill>Cari</x-button>
                </form>
            </div>
        </section>

        {{-- Filter kategori: menempel di bawah header saat di-scroll; chip aktif digulir ke dalam pandangan. --}}
        <section aria-labelledby="judul-filter" class="sticky top-16 z-30 border-b border-line bg-background">
            <h2 id="judul-filter" class="sr-only">Filter kategori</h2>
            <ul class="tanpa-scrollbar mx-auto flex max-w-6xl gap-2 overflow-x-auto px-4 py-3">
                <li class="shrink-0" @if (! $kategoriAktif) x-init="$el.parentElement.scrollLeft = $el.offsetLeft - 16" @endif>
                    <a href="{{ $tautan(['kategori' => null]) }}" @if (! $kategoriAktif) aria-current="page" @endif
                       class="{{ $kelasChip }} {{ ! $kategoriAktif ? 'bg-brand text-brand-foreground' : 'bg-krem hover:bg-kuning/40' }}">Semua menu</a>
                </li>
                @foreach ($kategori as $k)
                    <li class="shrink-0" @if ($kategoriAktif?->is($k)) x-init="$el.parentElement.scrollLeft = $el.offsetLeft - 16" @endif>
                        <a href="{{ $tautan(['kategori' => $k->slug]) }}" @if ($kategoriAktif?->is($k)) aria-current="page" @endif
                           class="{{ $kelasChip }} {{ $kategoriAktif?->is($k) ? 'bg-brand text-brand-foreground' : 'bg-krem hover:bg-kuning/40' }}">{{ $k->nama }}</a>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- Hasil --}}
        <section aria-labelledby="judul-hasil">
            <div class="mx-auto max-w-6xl px-4 py-6 md:py-8">
                <h2 id="judul-hasil" class="sr-only">Daftar menu</h2>

                {{-- aria-live: pembaca layar mengumumkan jumlah hasil setelah filter berubah. --}}
                <p class="mb-4 flex flex-wrap items-center gap-x-2 text-sm text-muted-foreground" role="status">
                    <span><span class="font-bold text-foreground tabular-nums">{{ $menu->total() }}</span> menu ditemukan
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
                            <x-button href="{{ route('menu') }}" variant="outline" pill>Lihat semua menu</x-button>
                        </x-empty-state>
                    @else
                        <x-empty-state title="Menu belum tersedia" description="Admin sedang menyiapkan daftar menu. Silakan kembali lagi nanti." icon="utensils" />
                    @endif
                @else
                    <ul class="grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-5 lg:grid-cols-4">
                        @foreach ($menu as $item)
                            <x-kartu-menu :item="$item" :detail="$buka($item)" />
                        @endforeach
                    </ul>

                    <div class="mt-8">{{ $menu->links() }}</div>
                @endif
            </div>
        </section>

        {{-- Detail menu: satu popup dipakai bersama, isinya dari state Alpine (m). Stepper jumlah dengan total yang ikut berubah;
             tombol berubah menjadi "Menambahkan" lalu tanda centang "Ditambahkan" sebelum popup menutup sendiri. --}}
        <x-modal name="detail-menu" title="Detail menu">
            <div class="grid gap-4">
                <div class="overflow-hidden rounded-2xl bg-krem">
                    <template x-if="m.gambar">
                        <img x-ref="fotoDetail" x-bind:src="m.gambar" x-bind:alt="m.nama" width="1200" height="900" class="aspect-[4/3] w-full object-cover">
                    </template>
                    <template x-if="! m.gambar">
                        <div role="img" x-bind:aria-label="'Foto ' + m.nama + ' belum tersedia'" class="diagonal-stripes flex aspect-[4/3] items-center justify-center">
                            <span class="font-mono text-2xl font-medium tracking-widest text-muted-foreground" aria-hidden="true" x-text="inisial(m.nama)"></span>
                        </div>
                    </template>
                </div>

                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="text-xs text-muted-foreground" x-text="m.kategori"></p>
                        <x-badge tone="brand" x-show="m.populer" x-cloak>Populer</x-badge>
                        <x-badge tone="neutral" x-show="! m.tersedia" x-cloak>Habis</x-badge>
                    </div>
                    <h3 class="mt-1 text-2xl font-extrabold tracking-tight" x-text="m.nama"></h3>
                    <p class="mt-2 text-sm whitespace-pre-line text-muted-foreground" x-text="m.deskripsi"></p>
                    <p class="mt-2 font-bold tabular-nums"><span x-text="m.harga"></span> <span class="text-sm font-normal text-muted-foreground">per porsi</span></p>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
                    <x-stepper jumlah="jumlah" kurang="jumlah = Math.max(1, jumlah - 1)" tambah="jumlah = Math.min(20, jumlah + 1)" nama-expr="m.nama" />
                    <p class="text-right">
                        <span class="block text-xs text-muted-foreground">Total</span>
                        <output class="text-xl font-extrabold tabular-nums" x-text="totalFormat"></output>
                    </p>
                </div>

                <x-button variant="brand" size="lg" pill class="w-full" data-aksi="tambah-keranjang" x-bind:data-menu-id="m.id"
                          x-bind:disabled="! m.tersedia || keadaan !== 'siap'" x-on:click="tambahDetail()">
                    <span x-show="keadaan === 'siap'" class="inline-flex items-center gap-2"><x-icon name="plus" /> <span x-text="m.tersedia ? 'Tambah ke keranjang' : 'Sedang habis'">Tambah ke keranjang</span></span>
                    <span x-show="keadaan === 'memuat'" x-cloak class="inline-flex items-center gap-2"><x-icon name="loader-circle" class="animate-spin" /> Menambahkan</span>
                    <span x-show="keadaan === 'selesai'" x-cloak class="inline-flex items-center gap-2"><x-icon name="check" class="ikon-pop" /> Ditambahkan</span>
                </x-button>
            </div>
        </x-modal>
    </div>
</x-layouts.app>
