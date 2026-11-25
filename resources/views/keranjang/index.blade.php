<x-layouts.app title="Keranjang">
    {{-- max-md:pb-32: ruang agar bar total yang menempel di bawah (mobile) tidak menutupi isi. --}}
    <div class="max-md:pb-32">
        <x-panel>
            <x-slot:title>Keranjang</x-slot:title>
            <x-slot:description>Periksa pesananmu. Harga dan total dihitung ulang oleh server setiap kali keranjang berubah.</x-slot:description>

            {{-- Dengan JavaScript: daftar interaktif (Alpine). --}}
            <x-keranjang-daftar />

            {{-- Ringkasan total. Mobile: menempel di atas navigasi bawah. Desktop: mengalir biasa di bawah daftar. --}}
            <div x-cloak x-show="$store.keranjang.items.length > 0" class="max-md:fixed max-md:inset-x-0 max-md:bottom-[calc(3.5rem+1px+env(safe-area-inset-bottom))] max-md:z-30 max-md:border-t max-md:border-line max-md:bg-background max-md:px-4 max-md:py-3 md:mt-2 md:border-t md:border-line md:pt-4">
                <x-keranjang-total>
                    <x-button href="{{ route('menu') }}" variant="outline" class="w-full max-md:hidden">Tambah menu lagi</x-button>
                </x-keranjang-total>
            </div>

            {{-- Tanpa JavaScript: versi form biasa. Setiap tombol mengirim form ke server dan kembali ke halaman ini. --}}
            <noscript>
                @if (empty($ringkasan['items']))
                    <p class="py-6 text-center text-sm text-muted-foreground">Keranjangmu masih kosong. <a href="{{ route('menu') }}" class="link-underline text-foreground">Lihat menu</a></p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($ringkasan['items'] as $item)
                            <li class="grid gap-2 py-4">
                                <p class="text-sm font-medium">{{ $item['nama'] }} <span class="font-mono text-xs font-normal text-muted-foreground">{{ $item['hargaFormat'] }}</span></p>
                                <div class="flex flex-wrap items-center gap-2">
                                    <form method="POST" action="{{ route('keranjang.ubah', $item['id']) }}" class="flex items-center gap-2">
                                        @csrf @method('PATCH')
                                        <label class="text-sm" for="jumlah-{{ $item['id'] }}">Jumlah</label>
                                        <x-input id="jumlah-{{ $item['id'] }}" name="jumlah" type="number" min="1" max="20" value="{{ $item['jumlah'] }}" class="w-20" />
                                        <x-button type="submit" size="sm" variant="outline">Ubah</x-button>
                                    </form>
                                    <form method="POST" action="{{ route('keranjang.hapus', $item['id']) }}">
                                        @csrf @method('DELETE')
                                        <x-button type="submit" size="sm" variant="ghost" aria-label="Hapus {{ $item['nama'] }} dari keranjang">Hapus</x-button>
                                    </form>
                                    <span class="ml-auto font-mono text-sm font-medium tabular-nums">{{ $item['subtotalFormat'] }}</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-4 flex items-baseline justify-between border-t border-line pt-4">
                        <span class="text-sm text-muted-foreground">Total ({{ $ringkasan['jumlah'] }} porsi)</span>
                        <span class="font-mono text-lg font-semibold tabular-nums">{{ $ringkasan['totalFormat'] }}</span>
                    </div>
                    <x-button href="{{ route('checkout') }}" variant="brand" size="lg" class="mt-3 w-full">Lanjut ke checkout</x-button>
                @endif
            </noscript>
        </x-panel>
    </div>
</x-layouts.app>
