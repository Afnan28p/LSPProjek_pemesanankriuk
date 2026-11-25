{{-- Daftar isi keranjang, dirender Alpine dari store "keranjang" (cerminan keranjang di server).
     Dipakai di sheet keranjang dan halaman /keranjang. x-cloak: tanpa JavaScript bagian ini tersembunyi
     (halaman /keranjang menyediakan versi <noscript> berbasis form). --}}
<div x-cloak>
    <div x-show="$store.keranjang.items.length === 0" class="py-6">
        <x-empty-state title="Keranjangmu masih kosong" description="Pilih menu dulu, lalu kembali ke sini untuk checkout." icon="shopping-bag">
            <x-button href="{{ route('menu') }}" variant="brand" x-on:click="$dispatch('modal-tutup', 'keranjang')">Lihat menu</x-button>
        </x-empty-state>
    </div>

    <ul x-show="$store.keranjang.items.length > 0" class="divide-y divide-line" aria-label="Isi keranjang">
        <template x-for="item in $store.keranjang.items" x-bind:key="item.id">
            <li class="flex gap-3 py-4">
                <div class="w-16 shrink-0 sm:w-20">
                    <template x-if="item.gambar">
                        <img x-bind:src="item.gambar" alt="" loading="lazy" class="aspect-[4/3] w-full rounded-xl object-cover">
                    </template>
                    <template x-if="! item.gambar">
                        <div aria-hidden="true" class="diagonal-stripes flex aspect-[4/3] items-center justify-center rounded-lg border border-line bg-surface">
                            <span class="font-mono text-sm font-medium tracking-widest text-muted-foreground" x-text="$store.keranjang.inisial(item.nama)"></span>
                        </div>
                    </template>
                </div>

                <div class="min-w-0 flex-1">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-sm font-bold break-words" x-text="item.nama"></p>
                        {{-- Hapus lewat dialog konfirmasi (layouts.app); setelah dihapus, toast "Urungkan" bisa mengembalikannya. --}}
                        <button type="button" x-on:click="$store.keranjang.calonHapus = item; $dispatch('modal-buka', 'hapus-item-keranjang')" x-bind:aria-label="'Hapus ' + item.nama + ' dari keranjang'"
                                class="-m-2 flex size-11 shrink-0 items-center justify-center rounded-full text-muted-foreground outline-none hover:bg-destructive/10 hover:text-destructive-text focus-visible:ring-2 focus-visible:ring-ring">
                            <x-icon name="trash-2" />
                        </button>
                    </div>
                    <p class="mt-0.5 font-mono text-xs text-muted-foreground tabular-nums" x-text="item.hargaFormat + ' per porsi'"></p>

                    <div class="mt-3 flex items-center justify-between gap-2">
                        <x-stepper jumlah="item.jumlah" kurang="$store.keranjang.kurangi(item.id)" tambah="$store.keranjang.naikkan(item.id)" nama-expr="item.nama" />
                        <p class="font-mono text-sm font-medium tabular-nums" x-text="item.subtotalFormat"></p>
                    </div>
                </div>
            </li>
        </template>
    </ul>
</div>
