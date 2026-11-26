<x-layouts.app title="Checkout">
    <x-panel>
        <x-slot:title>Checkout</x-slot:title>
        <x-slot:description>Pilih cara menikmati pesananmu, periksa isinya, lalu kirim. Admin akan memeriksa pesananmu lebih dulu sebelum kamu membayar.</x-slot:description>

        {{-- Dengan JavaScript, tombol dinonaktifkan begitu form dikirim supaya tidak terkirim dua kali. Tanpa JavaScript,
             token sekali pakai di server yang mencegahnya. pageshow: tombol aktif lagi bila pengguna kembali dengan tombol back. --}}
        <form method="POST" action="{{ route('checkout.simpan') }}" novalidate class="grid gap-8"
              x-data="{ mengirim: false }"
              x-on:submit="if (mengirim) { $event.preventDefault() } else { mengirim = true }"
              x-on:pageshow.window="mengirim = false">
            @csrf
            <x-ringkasan-galat :kolom="['tipe_layanan', 'catatan', 'token']" />
            <input type="hidden" name="token" value="{{ $token }}">

            {{-- 1. Tipe layanan --}}
            <fieldset class="grid gap-3" @error('tipe_layanan') aria-describedby="tipe_layanan-error" @enderror>
                <legend class="text-lg font-medium tracking-tight">Tipe layanan</legend>

                <div class="grid gap-3 sm:grid-cols-2">
                    <x-radio-card name="tipe_layanan" value="dine_in" title="Makan di tempat" description="Pesanan diantar ke mejamu." icon="utensils" checked />
                    <x-radio-card name="tipe_layanan" value="take_away" title="Bawa pulang" description="Ambil di kasir saat pesanan siap." icon="shopping-bag" />
                </div>

                @error('tipe_layanan')
                    <p id="tipe_layanan-error" class="text-sm text-destructive-text" role="alert">{{ $message }}</p>
                @enderror
            </fieldset>

            {{-- 2. Catatan --}}
            <div x-data="{ jumlah: {{ \Illuminate\Support\Js::from(mb_strlen((string) old('catatan'))) }} }">
                <x-field label="Catatan untuk dapur (opsional)" name="catatan" hint="Maksimal 255 karakter.">
                    <x-textarea name="catatan" rows="3" maxlength="255" placeholder="Contoh: Tanpa sambal, ayam bagian paha"
                                x-on:input="jumlah = $el.value.length" />
                </x-field>
                <p class="mt-1 text-right font-mono text-xs text-muted-foreground tabular-nums" aria-hidden="true"><span x-text="jumlah">0</span>/255</p>
            </div>

            {{-- 3. Ringkasan pesanan. Harga dan total dari server; dihitung ulang sekali lagi saat pesanan dibuat. --}}
            <section aria-labelledby="judul-ringkasan">
                <h2 id="judul-ringkasan" class="text-lg font-medium tracking-tight">Ringkasan pesanan</h2>

                <ul class="mt-2 divide-y divide-line border-y border-line">
                    @foreach ($ringkasan['items'] as $item)
                        <li class="flex items-start justify-between gap-3 py-3">
                            <div class="min-w-0">
                                <p class="text-sm font-medium break-words">{{ $item['nama'] }}</p>
                                <p class="font-mono text-xs text-muted-foreground tabular-nums">{{ $item['jumlah'] }} &times; {{ $item['hargaFormat'] }}</p>
                            </div>
                            <p class="font-mono text-sm font-medium tabular-nums">{{ $item['subtotalFormat'] }}</p>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-3 flex items-baseline justify-between gap-3">
                    <span class="text-sm text-muted-foreground">Total ({{ $ringkasan['jumlah'] }} porsi)</span>
                    <span class="font-mono text-xl font-semibold tabular-nums">{{ $ringkasan['totalFormat'] }}</span>
                </div>

                <p class="mt-2 text-sm text-muted-foreground">Pembayaran dilakukan setelah admin menerima pesananmu.</p>
            </section>

            <div class="grid gap-2 sm:flex sm:items-center sm:justify-between">
                <x-button href="{{ route('keranjang') }}" variant="outline" size="lg">Kembali ke keranjang</x-button>
                <x-button type="submit" variant="brand" size="lg" x-bind:disabled="mengirim" x-bind:aria-busy="mengirim">
                    <span x-show="! mengirim">Kirim pesanan</span>
                    <x-memuat x-show="mengirim" x-cloak teks="Sebentar ya… pesananmu dikirim" />
                </x-button>
            </div>
        </form>
    </x-panel>
</x-layouts.app>
