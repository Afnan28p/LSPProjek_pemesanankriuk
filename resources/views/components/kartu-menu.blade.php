@props(['item', 'detail' => null])

{{-- Kartu satu menu (beranda dan halaman menu). "detail" = ekspresi Alpine untuk membuka popup detail; bila diisi,
     ::after pada judul memperluas area klik ke seluruh kartu, dan tombol aksi diberi relative z-10 agar tetap bisa diklik sendiri.
     data-kartu-menu dan gambar [data-foto]: sumber animasi "terbang ke keranjang" (resources/js/gerak.js). --}}
<li data-kartu-menu {{ $attributes->merge(['class' => 'kartu-angkat relative flex flex-col overflow-hidden rounded-2xl border border-border bg-card text-card-foreground has-focus-visible:ring-2 has-focus-visible:ring-ring']) }}>
    <div class="relative bg-krem p-3">
        @if ($item->gambar_url)
            <div class="overflow-hidden rounded-xl">
                <img src="{{ $item->gambar_url }}" alt="{{ $item->nama }}" loading="lazy" width="400" height="300" data-foto data-zoom
                     class="aspect-[4/3] w-full object-cover {{ $item->tersedia ? '' : 'opacity-40 grayscale' }}">
            </div>
        @else
            <x-image-placeholder :name="$item->nama" class="rounded-xl {{ $item->tersedia ? '' : 'opacity-40' }}" />
        @endif

        <div class="absolute top-5 left-5 flex flex-wrap gap-1">
            @if ($item->populer)
                <x-badge tone="kuning">Populer</x-badge>
            @endif
            @unless ($item->tersedia)
                <x-badge tone="neutral" class="bg-background">Habis</x-badge>
            @endunless
        </div>
    </div>

    <div class="flex flex-1 flex-col gap-1 p-3 pt-2">
        <p class="text-xs text-muted-foreground">{{ $item->kategori->nama }}</p>

        <h3 class="font-bold break-words">
            @if ($detail)
                <button type="button" x-on:click="{{ $detail }}"
                        class="text-left outline-none after:absolute after:inset-0 hover:underline {{ $item->tersedia ? '' : 'text-muted-foreground' }}">{{ $item->nama }}<span class="sr-only">, lihat detail</span></button>
            @else
                {{ $item->nama }}
            @endif
        </h3>

        @if ($detail)
            <p class="line-clamp-2 text-xs text-muted-foreground">{{ $item->deskripsi }}</p>
        @endif

        <div class="mt-auto flex flex-wrap items-center justify-between gap-2 pt-2">
            <span class="harga-besar text-xl">{{ rupiah($item->harga) }}</span>

            {{-- Belum ada di keranjang: tombol Tambah. Tanpa JavaScript ini form POST biasa yang kembali ke halaman ini;
                 dengan JavaScript, pengiriman dicegah dan dilakukan lewat fetch (tanpa memuat ulang halaman). --}}
            <form method="POST" action="{{ route('keranjang.tambah') }}" class="relative z-10"
                  x-show="$store.keranjang.qty({{ $item->id }}) === 0"
                  x-on:submit.prevent="$store.keranjang.tambahSekali({{ $item->id }}, $el)">
                @csrf
                <input type="hidden" name="menu_id" value="{{ $item->id }}">
                <x-button type="submit" size="sm" variant="brand" pill
                          data-aksi="tambah-keranjang" data-menu-id="{{ $item->id }}" data-menu-nama="{{ $item->nama }}" data-menu-harga="{{ $item->harga }}"
                          aria-label="Tambah {{ $item->nama }} ke keranjang" :disabled="! $item->tersedia"><x-icon name="plus" /> Tambah</x-button>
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
